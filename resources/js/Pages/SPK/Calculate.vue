<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import axios from 'axios';
import { 
    Calculator, 
    ChevronRight, 
    AlertTriangle, 
    CheckCircle, 
    ArrowRight,
    Info
} from '@lucide/vue';

const props = defineProps({
    disasters: Array,
    selectedDisasterId: Number,
    criteria: Array,
    pairs: Array,
    topsisSteps: Object
});

const currentDisaster = computed(() => {
    return props.disasters.find(d => d.id === props.selectedDisasterId) || props.disasters[0];
});

// AHP State
// Pairwise Comparisons local state initialized from loaded props
const pairsList = ref([]);

const initPairs = () => {
    const list = [];
    props.pairs.forEach(p => {
        const c1 = props.criteria.find(c => c.id === p.c1_id);
        const c2 = props.criteria.find(c => c.id === p.c2_id);
        list.push({
            c1_id: p.c1_id,
            c2_id: p.c2_id,
            c1: c1,
            c2: c2,
            value: p.value
        });
    });
    pairsList.value = list;
};

// Convert slider value to Saaty scale value
const getSaatyValue = (val) => {
    if (val === 0) return 1;
    if (val < 0) return Math.abs(val) + 1;
    return 1 / (val + 1);
};

// Build AHP Matrix (Frontend reactive check)
const ahpMatrix = computed(() => {
    const n = props.criteria.length;
    const matrix = Array(n).fill(0).map(() => Array(n).fill(1));
    
    let pairIdx = 0;
    for (let i = 0; i < n; i++) {
        for (let j = i + 1; j < n; j++) {
            const pair = pairsList.value[pairIdx];
            if (pair) {
                const saatyVal = getSaatyValue(pair.value);
                matrix[i][j] = saatyVal;
                matrix[j][i] = 1 / saatyVal;
            }
            pairIdx++;
        }
    }
    return matrix;
});

// AHP Calculations (Frontend reactive check)
const ahpResults = computed(() => {
    const n = props.criteria.length;
    if (pairsList.value.length === 0) {
        return { isConsistent: false, weights: Array(n).fill(0), cr: 0, lambdaMax: 0, ci: 0 };
    }
    
    const matrix = ahpMatrix.value;
    
    const colSums = Array(n).fill(0);
    for (let j = 0; j < n; j++) {
        for (let i = 0; i < n; i++) {
            colSums[j] += matrix[i][j];
        }
    }
    
    const normMatrix = Array(n).fill(0).map(() => Array(n).fill(0));
    const weights = Array(n).fill(0);
    for (let i = 0; i < n; i++) {
        let rowSum = 0;
        for (let j = 0; j < n; j++) {
            normMatrix[i][j] = matrix[i][j] / colSums[j];
            rowSum += normMatrix[i][j];
        }
        weights[i] = rowSum / n;
    }
    
    const mw = Array(n).fill(0);
    for (let i = 0; i < n; i++) {
        for (let j = 0; j < n; j++) {
            mw[i] += matrix[i][j] * weights[j];
        }
    }
    
    const lambdas = Array(n).fill(0);
    let lambdaSum = 0;
    for (let i = 0; i < n; i++) {
        lambdas[i] = mw[i] / weights[i];
        lambdaSum += lambdas[i];
    }
    
    const lambdaMax = lambdaSum / n;
    const ci = (lambdaMax - n) / (n - 1);
    const ri = 1.32;
    const cr = ci / ri;
    
    return {
        weights,
        lambdaMax,
        ci,
        cr,
        isConsistent: cr < 0.1
    };
});

const saveAhpWeights = () => {
    const simplifiedPairs = pairsList.value.map(p => ({
        c1_id: p.c1_id,
        c2_id: p.c2_id,
        value: p.value
    }));

    axios.post(route('spk.ahp-weights'), { pairs: simplifiedPairs })
        .then(response => {
            if (response.data.success) {
                alert('Bobot kriteria AHP berhasil disimpan secara global di database!');
                // Reload the page to recalculate TOPSIS steps based on new weights
                router.reload();
            } else {
                alert(response.data.error);
            }
        })
        .catch(err => {
            alert('Gagal menyimpan bobot kriteria. Cek koneksi Anda.');
        });
};

const changeDisaster = (id) => {
    router.get(route('spk.calculate'), { disaster_id: id });
};

// Wizard Tab State
const activeTab = ref('ahp');

onMounted(() => {
    initPairs();
});
</script>

<template>
    <Head title="Kalkulasi SPK AHP-TOPSIS" />

    <AuthenticatedLayout>
        <template #header-title>Kalkulasi Prioritas SPK</template>

        <!-- Disaster Selector (Tabs Style) -->
        <div class="bg-white p-2.5 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap gap-2 mb-8">
            <button 
                v-for="disaster in disasters" 
                :key="disaster.id"
                @click="changeDisaster(disaster.id)"
                class="flex items-center space-x-2 px-4 py-2.5 rounded-xl text-sm font-semibold transition"
                :class="selectedDisasterId === disaster.id 
                    ? 'bg-blue-600 text-white shadow-sm shadow-blue-100' 
                    : 'text-slate-600 hover:bg-slate-50'"
            >
                <span>{{ disaster.name }}</span>
                <span class="px-2 py-0.5 text-xs rounded-lg"
                    :class="selectedDisasterId === disaster.id 
                        ? 'bg-blue-700 text-blue-100' 
                        : 'bg-slate-100 text-slate-500'">
                    {{ disaster.victims_count }}
                </span>
            </button>
        </div>

        <!-- Tab Headers -->
        <div class="border-b border-slate-200 mb-8">
            <nav class="flex space-x-8" aria-label="Tabs">
                <button 
                    @click="activeTab = 'ahp'"
                    class="py-4 px-1 border-b-2 font-bold text-sm transition"
                    :class="activeTab === 'ahp' 
                        ? 'border-blue-500 text-blue-600' 
                        : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                >
                    1. Matriks Pembobotan AHP
                </button>
                <button 
                    @click="activeTab = 'topsis'"
                    :disabled="!topsisSteps"
                    class="py-4 px-1 border-b-2 font-bold text-sm transition disabled:opacity-50"
                    :class="activeTab === 'topsis' 
                        ? 'border-blue-500 text-blue-600' 
                        : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                >
                    2. Langkah TOPSIS
                </button>
                <button 
                    @click="activeTab = 'results'"
                    :disabled="!topsisSteps"
                    class="py-4 px-1 border-b-2 font-bold text-sm transition disabled:opacity-50"
                    :class="activeTab === 'results' 
                        ? 'border-blue-500 text-blue-600' 
                        : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                >
                    3. Hasil Perangkingan Akhir
                </button>
            </nav>
        </div>

        <!-- TAB 1: AHP MATRIX COMPARISON -->
        <div v-if="activeTab === 'ahp'" class="space-y-8 animate-fadeIn">
            <div v-if="$page.props.auth.user.role === 'admin'" class="bg-blue-50 border border-blue-150 rounded-2xl p-5 flex items-start space-x-3 text-sm text-blue-700">
                <Info class="h-5 w-5 text-blue-600 flex-shrink-0 mt-0.5" />
                <div>
                    <strong class="font-bold block mb-1">Panduan Pengisian AHP:</strong>
                    Tentukan perbandingan kepentingan relatif antarkriteria evakuasi korban bencana. Geser slider ke arah kriteria yang dinilai lebih penting. 
                    Konsistensi matriks akan dihitung secara real-time di bagian kanan bawah. Rasio Konsistensi (CR) harus kurang dari 0.10 untuk dinyatakan valid.
                </div>
            </div>

            <div v-else class="bg-amber-50 border border-amber-150 rounded-2xl p-5 flex items-start space-x-3 text-sm text-amber-700">
                <AlertTriangle class="h-5 w-5 text-amber-600 flex-shrink-0 mt-0.5" />
                <div>
                    <strong class="font-bold block mb-1">Mode Lihat Saja (Read-Only):</strong>
                    Anda masuk sebagai Petugas Lapangan. Anda hanya dapat melihat matriks pembobotan kriteria AHP saat ini. Hanya Administrator yang dapat mengubah perbandingan berpasangan dan menyimpan bobot baru ke database.
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Left: Sliders list -->
                <div class="lg:col-span-2 space-y-6 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <h3 class="font-bold text-slate-800 text-base border-b border-slate-100 pb-3">Perbandingan Berpasangan</h3>
                    
                    <div class="space-y-6 max-h-[500px] overflow-y-auto pr-2">
                        <div v-for="(pair, index) in pairsList" :key="index" class="p-4 bg-slate-50 rounded-xl border border-slate-150/60 space-y-3">
                            <div class="flex items-center justify-between font-semibold text-xs text-slate-600">
                                <span :class="pair.value < 0 ? 'text-blue-700 font-bold' : ''">{{ pair.c1?.name }} ({{ pair.c1?.code }})</span>
                                <span class="bg-white px-2 py-0.5 border rounded-lg text-slate-500">
                                    {{ pair.value === 0 ? 'Sama Penting (1)' : (pair.value < 0 ? `${pair.c1?.code} Penting (${Math.abs(pair.value)+1})` : `${pair.c2?.code} Penting (${pair.value+1})`) }}
                                </span>
                                <span :class="pair.value > 0 ? 'text-blue-700 font-bold' : ''">{{ pair.c2?.name }} ({{ pair.c2?.code }})</span>
                            </div>
                            
                            <!-- Slider bar -->
                            <div class="flex items-center space-x-4">
                                <span class="text-[10px] text-slate-400 font-bold">9</span>
                                <input 
                                    type="range" 
                                    v-model.number="pair.value" 
                                    min="-8" 
                                    max="8" 
                                    :disabled="$page.props.auth.user.role !== 'admin'"
                                    class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-blue-600 disabled:opacity-50" 
                                />
                                <span class="text-[10px] text-slate-400 font-bold">9</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Weights & Consistency Check -->
                <div class="space-y-6">
                    <!-- Weights Output -->
                    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                        <h3 class="font-bold text-slate-800 text-base border-b border-slate-100 pb-3">Bobot Kriteria (Eigenvector)</h3>
                        <div class="space-y-3">
                            <div v-for="(crit, index) in criteria" :key="crit.code" class="space-y-1">
                                <div class="flex justify-between text-xs font-semibold text-slate-600">
                                    <span>{{ crit.name }} ({{ crit.code }})</span>
                                    <span class="font-mono text-slate-800 font-bold">{{ (ahpResults.weights[index] * 100).toFixed(2) }}%</span>
                                </div>
                                <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-blue-600 h-full rounded-full transition-all" :style="{ width: `${ahpResults.weights[index]*100}%` }"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Consistency Validation card -->
                    <div class="p-6 rounded-2xl border shadow-sm space-y-4"
                        :class="ahpResults.isConsistent 
                            ? 'bg-emerald-50 border-emerald-200 text-emerald-800' 
                            : 'bg-rose-50 border-rose-200 text-rose-800'">
                        <div class="flex items-center space-x-2">
                            <CheckCircle v-if="ahpResults.isConsistent" class="h-6 w-6 text-emerald-600" />
                            <AlertTriangle v-else class="h-6 w-6 text-rose-600" />
                            <span class="font-bold text-base">Rasio Konsistensi (CR)</span>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4 text-xs font-mono">
                            <div>
                                <p class="text-slate-500">λ Max</p>
                                <p class="text-base font-bold text-slate-800">{{ ahpResults.lambdaMax.toFixed(4) }}</p>
                            </div>
                            <div>
                                <p class="text-slate-500">Consistency Index (CI)</p>
                                <p class="text-base font-bold text-slate-800">{{ ahpResults.ci.toFixed(4) }}</p>
                            </div>
                            <div>
                                <p class="text-slate-500">Random Index (RI)</p>
                                <p class="text-base font-bold text-slate-800">1.32</p>
                            </div>
                            <div>
                                <p class="text-slate-500">Consistency Ratio (CR)</p>
                                <p class="text-lg font-extrabold" :class="ahpResults.isConsistent ? 'text-emerald-700' : 'text-rose-700'">
                                    {{ ahpResults.cr.toFixed(4) }}
                                </p>
                            </div>
                        </div>

                        <div class="pt-2 border-t font-sans" :class="ahpResults.isConsistent ? 'border-emerald-150' : 'border-rose-150'">
                            <p v-if="ahpResults.isConsistent" class="text-xs">
                                Matriks memenuhi kriteria konsistensi (CR &lt; 0.1). Simpan bobot kriteria untuk memperbarui perhitungan TOPSIS.
                            </p>
                            <p v-else class="text-xs font-medium">
                                Matriks tidak konsisten! Sesuaikan kembali perbandingan berpasangan agar CR &lt; 0.1.
                            </p>
                        </div>
                        
                        <button 
                            v-if="ahpResults.isConsistent && $page.props.auth.user.role === 'admin'"
                            @click="saveAhpWeights"
                            class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs flex items-center justify-center transition shadow-sm mb-2"
                        >
                            Simpan Bobot ke Database
                            <CheckCircle class="h-4 w-4 ml-1.5" />
                        </button>

                        <button 
                            v-if="ahpResults.isConsistent"
                            @click="activeTab = 'topsis'"
                            class="w-full py-2.5 px-4 bg-slate-700 hover:bg-slate-800 text-white font-semibold rounded-xl text-xs flex items-center justify-center transition shadow-sm"
                        >
                            Lanjut ke Perhitungan TOPSIS
                            <ChevronRight class="h-4 w-4 ml-1.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: TOPSIS STEP BY STEP CALCULATIONS -->
        <div v-if="activeTab === 'topsis'" class="space-y-8 animate-fadeIn">
            <div v-if="topsisSteps">
                <!-- Step 1: Decision Matrix -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
                    <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-800 text-base">1. Matriks Keputusan Awal <i>X<sub>ij</sub></i></h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead>
                                <tr class="bg-slate-50/40 font-bold text-slate-500 text-xs uppercase">
                                    <th class="px-6 py-3 text-left">Nama Korban</th>
                                    <th v-for="c in criteria" :key="c.code" class="px-6 py-3 text-center">
                                        {{ c.code }} <span class="text-[10px] text-slate-400">({{ c.type === 'benefit' ? 'B' : 'C' }})</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                                <tr v-for="(v, vIdx) in topsisSteps.rankings" :key="v.victim.id">
                                    <td class="px-6 py-4 whitespace-nowrap font-bold text-slate-800">{{ v.victim.name }}</td>
                                    <td v-for="(c, cIdx) in criteria" :key="c.code" class="px-6 py-4 text-center font-mono">
                                        {{ topsisSteps.xMatrix[vIdx][cIdx] }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Step 2: Normalized Matrix -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
                    <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-800 text-base">2. Matriks Ternormalisasi <i>R<sub>ij</sub></i></h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead>
                                <tr class="bg-slate-50/40 font-bold text-slate-500 text-xs uppercase">
                                    <th class="px-6 py-3 text-left">Nama Korban</th>
                                    <th v-for="c in criteria" :key="c.code" class="px-6 py-3 text-center">{{ c.code }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium text-slate-700 font-mono">
                                <tr v-for="(v, vIdx) in topsisSteps.rankings" :key="v.victim.id">
                                    <td class="px-6 py-4 whitespace-nowrap font-bold text-slate-800 font-sans">{{ v.victim.name }}</td>
                                    <td v-for="(c, cIdx) in criteria" :key="c.code" class="px-6 py-4 text-center">
                                        {{ topsisSteps.rMatrix[vIdx][cIdx].toFixed(4) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Step 3: Weighted Normalized Matrix -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
                    <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-800 text-base">3. Matriks Terbobot <i>V<sub>ij</sub></i> dan Solusi Ideal (A+ & A-)</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead>
                                <tr class="bg-slate-50/40 font-bold text-slate-500 text-xs uppercase">
                                    <th class="px-6 py-3 text-left">Nama Korban / Solusi</th>
                                    <th v-for="c in criteria" :key="c.code" class="px-6 py-3 text-center">{{ c.code }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium text-slate-700 font-mono">
                                <tr v-for="(v, vIdx) in topsisSteps.rankings" :key="v.victim.id">
                                    <td class="px-6 py-4 whitespace-nowrap font-bold text-slate-800 font-sans">{{ v.victim.name }}</td>
                                    <td v-for="(c, cIdx) in criteria" :key="c.code" class="px-6 py-4 text-center">
                                        {{ topsisSteps.yMatrix[vIdx][cIdx].toFixed(4) }}
                                    </td>
                                </tr>
                                <!-- Positive Ideal A+ -->
                                <tr class="bg-blue-50/50 font-bold text-blue-800">
                                    <td class="px-6 py-4 whitespace-nowrap font-sans">Solusi Ideal Positif (A+)</td>
                                    <td v-for="(val, cIdx) in topsisSteps.aPositive" :key="cIdx" class="px-6 py-4 text-center">
                                        {{ val.toFixed(4) }}
                                    </td>
                                </tr>
                                <!-- Negative Ideal A- -->
                                <tr class="bg-red-50/50 font-bold text-red-800">
                                    <td class="px-6 py-4 whitespace-nowrap font-sans">Solusi Ideal Negatif (A-)</td>
                                    <td v-for="(val, cIdx) in topsisSteps.aNegative" :key="cIdx" class="px-6 py-4 text-center">
                                        {{ val.toFixed(4) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button 
                        @click="activeTab = 'results'"
                        class="py-3 px-6 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-sm flex items-center transition shadow-sm"
                    >
                        Lihat Hasil Perankingan
                        <ArrowRight class="h-4 w-4 ml-1" />
                    </button>
                </div>
            </div>
            <div v-else class="text-center p-12 bg-white rounded-2xl border border-slate-200">
                Data korban kosong. Silakan tambahkan korban terlebih dahulu di halaman Data Korban.
            </div>
        </div>

        <!-- TAB 3: FINAL RESULTS AND RANKING -->
        <div v-if="activeTab === 'results'" class="space-y-8 animate-fadeIn">
            <div v-if="topsisSteps" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                    <h3 class="font-bold text-slate-800 text-base">Hasil Perankingan Prioritas Korban</h3>
                    <Link :href="route('spk.rankings', { disaster_id: selectedDisasterId })" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition shadow-sm">
                        Buka Dashboard Peta Utama
                    </Link>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead>
                            <tr class="bg-slate-50/40 font-bold text-slate-500 text-xs uppercase">
                                <th class="px-6 py-3.5 text-center w-20">Rank</th>
                                <th class="px-6 py-3.5 text-left">Nama Korban</th>
                                <th class="px-6 py-3.5 text-center font-mono">D+ (Jarak Ideal Positif)</th>
                                <th class="px-6 py-3.5 text-center font-mono">D- (Jarak Ideal Negatif)</th>
                                <th class="px-6 py-3.5 text-center font-mono">Skor Preferensi (Vi)</th>
                                <th class="px-6 py-3.5 text-center">Prioritas Evakuasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                            <tr v-for="(rank, idx) in topsisSteps.rankings" :key="rank.victim.id" class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center h-7 w-7 rounded-full font-bold text-xs" 
                                        :class="idx === 0 
                                            ? 'bg-rose-100 text-rose-700 border border-rose-200' 
                                            : (idx === 1 ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500')">
                                        {{ idx + 1 }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <p class="font-bold text-slate-800">{{ rank.victim.name }}</p>
                                    <p class="text-xs text-slate-400">{{ rank.victim.age }} tahun / {{ rank.victim.gender }}</p>
                                </td>
                                <td class="px-6 py-4 text-center font-mono text-slate-500">{{ rank.dPos.toFixed(5) }}</td>
                                <td class="px-6 py-4 text-center font-mono text-slate-500">{{ rank.dNeg.toFixed(5) }}</td>
                                <td class="px-6 py-4 text-center font-mono font-bold text-blue-700">{{ rank.v.toFixed(5) }}</td>
                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full border"
                                        :class="idx < 2 
                                            ? 'bg-rose-50 border-rose-200 text-rose-700' 
                                            : (idx < 4 ? 'bg-amber-50 border-amber-200 text-amber-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700')">
                                        {{ idx < 2 ? 'Prioritas Tinggi (Kritis)' : (idx < 4 ? 'Prioritas Sedang' : 'Prioritas Rendah') }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div v-else class="text-center p-12 bg-white rounded-2xl border border-slate-200">
                Data korban kosong. Silakan tambahkan korban terlebih dahulu.
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-fadeIn {
    animation: fadeIn 0.3s ease-out forwards;
}
</style>
