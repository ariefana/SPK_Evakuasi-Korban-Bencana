<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, nextTick } from 'vue';
import L from 'leaflet';

import { 
    Printer, 
    MapPin, 
    Users, 
    Check, 
    Activity, 
    FileText,
    TrendingUp,
    HardHat
} from '@lucide/vue';

const props = defineProps({
    criteria: Array,
    victims: Array,
});

const victimsList = ref([...props.victims]);
const selectedDisasterId = ref(1);

const currentVictims = computed(() => {
    return victimsList.value.filter(v => v.disaster_id === selectedDisasterId.value);
});

// Default weights for instant TOPSIS calculation
const defaultWeights = [0.30, 0.15, 0.20, 0.10, 0.15, 0.06, 0.04]; // C1 to C7

// Live TOPSIS calculation
const topsisRankings = computed(() => {
    const victims = currentVictims.value;
    const criteria = props.criteria;
    const weights = defaultWeights;
    
    if (victims.length === 0) return [];
    
    const m = victims.length;
    const n = criteria.length;
    const xMatrix = Array(m).fill(0).map(() => Array(n).fill(0));
    
    for (let i = 0; i < m; i++) {
        for (let j = 0; j < n; j++) {
            const critCode = criteria[j].code;
            xMatrix[i][j] = victims[i].scores[critCode];
        }
    }
    
    const ss = Array(n).fill(0);
    for (let j = 0; j < n; j++) {
        for (let i = 0; i < m; i++) {
            ss[j] += xMatrix[i][j] * xMatrix[i][j];
        }
    }
    
    const rMatrix = Array(m).fill(0).map(() => Array(n).fill(0));
    for (let j = 0; j < n; j++) {
        const denom = Math.sqrt(ss[j]);
        for (let i = 0; i < m; i++) {
            rMatrix[i][j] = denom === 0 ? 0 : xMatrix[i][j] / denom;
        }
    }
    
    const yMatrix = Array(m).fill(0).map(() => Array(n).fill(0));
    for (let i = 0; i < m; i++) {
        for (let j = 0; j < n; j++) {
            yMatrix[i][j] = rMatrix[i][j] * weights[j];
        }
    }
    
    const aPositive = Array(n).fill(0);
    const aNegative = Array(n).fill(0);
    
    for (let j = 0; j < n; j++) {
        const critType = criteria[j].type;
        const columnValues = [];
        for (let i = 0; i < m; i++) {
            columnValues.push(yMatrix[i][j]);
        }
        
        if (critType === 'benefit') {
            aPositive[j] = Math.max(...columnValues);
            aNegative[j] = Math.min(...columnValues);
        } else {
            aPositive[j] = Math.min(...columnValues);
            aNegative[j] = Math.max(...columnValues);
        }
    }
    
    const dPositive = Array(m).fill(0);
    const dNegative = Array(m).fill(0);
    for (let i = 0; i < m; i++) {
        let sumPos = 0;
        let sumNeg = 0;
        for (let j = 0; j < n; j++) {
            sumPos += Math.pow(yMatrix[i][j] - aPositive[j], 2);
            sumNeg += Math.pow(yMatrix[i][j] - aNegative[j], 2);
        }
        dPositive[i] = Math.sqrt(sumPos);
        dNegative[i] = Math.sqrt(sumNeg);
    }
    
    const rankings = [];
    for (let i = 0; i < m; i++) {
        const denom = dPositive[i] + dNegative[i];
        const v = denom === 0 ? 0 : dNegative[i] / denom;
        rankings.push({
            victim: victims[i],
            dPos: dPositive[i],
            dNeg: dNegative[i],
            v: v
        });
    }
    
    // Sort descending
    rankings.sort((a, b) => b.v - a.v);
    return rankings;
});

// Map management
let rankMap = null;
let markersLayer = null;

const createCustomMarker = (priority) => {
    let color = '#ef4444'; // Red for High
    let pulseClass = 'animate-pulse';
    if (priority === 'Sedang') {
        color = '#f59e0b'; // Amber
        pulseClass = '';
    } else if (priority === 'Rendah') {
        color = '#10b981'; // Green
        pulseClass = '';
    }
    
    return L.divIcon({
        className: 'custom-div-icon',
        html: `<div class="relative flex items-center justify-center h-8 w-8 rounded-full border-2 border-white shadow-lg bg-white">
                 <span class="absolute h-5 w-5 rounded-full ${pulseClass}" style="background-color: ${color}20"></span>
                 <span class="relative inline-flex rounded-full h-3.5 w-3.5" style="background-color: ${color}"></span>
               </div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 16],
        popupAnchor: [0, -16]
    });
};

const initMap = () => {
    nextTick(() => {
        if (rankMap) {
            rankMap.remove();
        }
        
        rankMap = L.map('rank-map').setView([-7.8875, 110.3271], 13);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(rankMap);

        markersLayer = L.layerGroup().addTo(rankMap);
        drawMarkers();
    });
};

const drawMarkers = () => {
    if (!markersLayer) return;
    markersLayer.clearLayers();
    
    const rankings = topsisRankings.value;
    if (rankings.length > 0) {
        const bounds = [];
        rankings.forEach((r, idx) => {
            const priority = idx < 2 ? 'Tinggi' : (idx < 4 ? 'Sedang' : 'Rendah');
            const customIcon = createCustomMarker(priority);
            
            const marker = L.marker([r.victim.lat, r.victim.lng], { icon: customIcon })
                .bindPopup(`
                    <div class="font-sans p-1">
                        <p class="font-bold text-slate-800 text-sm">Rank #${idx + 1}: ${r.victim.name}</p>
                        <p class="text-xs text-slate-500 font-semibold mt-1">Skor: ${r.v.toFixed(4)}</p>
                        <p class="text-xs text-slate-500">Prioritas: ${priority}</p>
                    </div>
                `);
            markersLayer.addLayer(marker);
            bounds.push([r.victim.lat, r.victim.lng]);
        });
        rankMap.fitBounds(bounds, { padding: [40, 40] });
    }
};

const getPriorityLabel = (idx) => {
    return idx < 2 ? 'Tinggi (Kritis)' : (idx < 4 ? 'Sedang' : 'Rendah');
};

const getPriorityClass = (idx) => {
    if (idx < 2) return 'bg-rose-50 text-rose-700 border-rose-200';
    if (idx < 4) return 'bg-amber-50 text-amber-700 border-amber-200';
    return 'bg-emerald-50 text-emerald-700 border-emerald-200';
};

const printReport = () => {
    window.print();
};

onMounted(() => {
    initMap();
});
</script>

<template>
    <Head title="Hasil Ranking Evakuasi" />

    <AuthenticatedLayout>
        <template #header-title>Hasil & Peta Prioritas Evakuasi</template>

        <!-- Main actions (Hidden in print) -->
        <div class="flex items-center justify-between gap-4 mb-6 no-print">
            <h2 class="text-slate-500 text-sm">Hasil rekomendasi prioritas evakuasi berdasarkan perhitungan AHP-TOPSIS.</h2>
            <button 
                @click="printReport"
                class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl transition shadow-sm"
            >
                <Printer class="h-5 w-5 mr-2" />
                Cetak Laporan PDF
            </button>
        </div>

        <!-- Print-only header -->
        <div class="hidden print:block mb-8 text-center space-y-2 border-b-2 border-slate-900 pb-4">
            <h1 class="text-2xl font-bold uppercase tracking-wide">Laporan Prioritas Evakuasi Korban Bencana</h1>
            <p class="text-sm font-medium text-slate-600">Hasil Analisis Keputusan Sistem Menggunakan Metode AHP-TOPSIS</p>
            <p class="text-xs text-slate-400">Dicetak pada: {{ new Date().toLocaleString('id-ID') }}</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left: Table Output (Takes 2 cols on screen, full on print) -->
            <div class="lg:col-span-2 space-y-6 print-card lg:print:col-span-3">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden print:border-none">
                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50 print:bg-white print:border-none print:px-0">
                        <h3 class="font-bold text-slate-800 text-base">
                            Tabel Urutan Prioritas Penyelamatan
                        </h3>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead>
                                <tr class="bg-slate-50/40 font-bold text-slate-500 text-xs uppercase print:bg-slate-100">
                                    <th class="px-6 py-3.5 text-center w-20">Rank</th>
                                    <th class="px-6 py-3.5 text-left">Nama Korban</th>
                                    <th class="px-6 py-3.5 text-center">Usia / Gender</th>
                                    <th class="px-6 py-3.5 text-center font-mono">Skor Preferensi (Vi)</th>
                                    <th class="px-6 py-3.5 text-center">Prioritas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700 font-medium bg-white">
                                <tr v-for="(rank, idx) in topsisRankings" :key="rank.victim.id">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center justify-center h-8 w-8 rounded-full font-bold text-sm border"
                                            :class="idx === 0 
                                                ? 'bg-rose-100 text-rose-700 border-rose-200' 
                                                : (idx === 1 ? 'bg-amber-100 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-500 border-slate-200')">
                                            {{ idx + 1 }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <p class="font-bold text-slate-800">{{ rank.victim.name }}</p>
                                        <p class="text-xs text-slate-400 font-mono">{{ rank.victim.lat.toFixed(5) }}, {{ rank.victim.lng.toFixed(5) }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">{{ rank.victim.age }} Thn / {{ rank.victim.gender }}</td>
                                    <td class="px-6 py-4 text-center font-mono font-bold text-blue-700">{{ rank.v.toFixed(5) }}</td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full border"
                                            :class="getPriorityClass(idx)">
                                            {{ getPriorityLabel(idx) }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right: Leaflet Map visualization (Hidden in print) -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col h-[520px] no-print">
                <h3 class="font-bold text-slate-800 text-base mb-4 flex items-center">
                    <MapPin class="h-5 w-5 text-red-500 mr-2" />
                    Peta Evakuasi (Marker Prioritas)
                </h3>
                
                <div id="rank-map" class="flex-1 rounded-xl border border-slate-100 overflow-hidden relative z-0"></div>
                
                <div class="mt-4 space-y-2 border-t pt-3">
                    <p class="text-xs font-bold text-slate-500 uppercase">Keterangan Marker:</p>
                    <div class="grid grid-cols-3 gap-2 text-xs font-semibold">
                        <div class="flex items-center space-x-1.5 text-rose-700">
                            <span class="h-3 w-3 rounded-full bg-rose-500 border border-white shadow-sm inline-block"></span>
                            <span>Kritis/Tinggi</span>
                        </div>
                        <div class="flex items-center space-x-1.5 text-amber-700">
                            <span class="h-3 w-3 rounded-full bg-amber-500 border border-white shadow-sm inline-block"></span>
                            <span>Sedang</span>
                        </div>
                        <div class="flex items-center space-x-1.5 text-emerald-700">
                            <span class="h-3 w-3 rounded-full bg-emerald-500 border border-white shadow-sm inline-block"></span>
                            <span>Rendah</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
