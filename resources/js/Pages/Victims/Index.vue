<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, computed, onMounted, nextTick } from 'vue';
import L from 'leaflet';

// Fix Leaflet marker icon issue in Vite
import markerIconUrl from 'leaflet/dist/images/marker-icon.png';
import markerIconRetinaUrl from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadowUrl from 'leaflet/dist/images/marker-shadow.png';

import { 
    Plus, 
    Search, 
    Trash2, 
    Edit, 
    MapPin, 
    X, 
    AlertCircle, 
    ChevronRight,
    List,
    Map as MapIcon,
    HardHat
} from '@lucide/vue';

const props = defineProps({
    disasters: Array,
    victims: Array,
    criteria: Array,
});

// Reactivity for mock CRUD
const items = ref([...props.victims]);
const disastersList = ref([...props.disasters]);
const selectedDisasterId = ref(1); // Default to Banjir Bandang Imogiri

const searchQuery = ref('');
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

// Form State
const form = ref({
    name: '',
    age: 30,
    gender: 'Laki-laki',
    lat: -7.8890,
    lng: 110.3280,
    status: 'Menunggu',
    scores: {
        C1: 50,
        C2: 50,
        C3: 50,
        C4: 50,
        C5: 1.0,
        C6: 50,
        C7: 50
    }
});

// Leaflet Map instances
let formMap = null;
let formMarker = null;
let listMap = null;
let listMarkersLayer = null;

const currentDisaster = computed(() => {
    return disastersList.value.find(d => d.id === selectedDisasterId.value) || disastersList.value[0];
});

const filteredVictims = computed(() => {
    let result = items.value.filter(v => v.disaster_id === selectedDisasterId.value);
    if (searchQuery.value) {
        result = result.filter(v => 
            v.name.toLowerCase().includes(searchQuery.value.toLowerCase())
        );
    }
    return result;
});

// Setup default marker icons
const setupMarkerIcon = () => {
    delete L.Icon.Default.prototype._getIconUrl;
    L.Icon.Default.mergeOptions({
        iconRetinaUrl: markerIconRetinaUrl,
        iconUrl: markerIconUrl,
        shadowUrl: markerShadowUrl,
    });
};

// Initialize Map in Form Modal
const initFormMap = () => {
    nextTick(() => {
        if (formMap) {
            formMap.remove();
        }
        
        // Center of map near Bantul
        formMap = L.map('form-map').setView([form.value.lat, form.value.lng], 14);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(formMap);

        formMarker = L.marker([form.value.lat, form.value.lng], { draggable: true }).addTo(formMap);

        // Update coordinate input when marker is dragged
        formMarker.on('dragend', (e) => {
            const position = formMarker.getLatLng();
            form.value.lat = parseFloat(position.lat.toFixed(6));
            form.value.lng = parseFloat(position.lng.toFixed(6));
        });

        // Update marker when map is clicked
        formMap.on('click', (e) => {
            const position = e.latlng;
            formMarker.setLatLng(position);
            form.value.lat = parseFloat(position.lat.toFixed(6));
            form.value.lng = parseFloat(position.lng.toFixed(6));
        });
        
        // Trigger map resize fix
        setTimeout(() => {
            formMap.invalidateSize();
        }, 100);
    });
};

// Initialize Sebaran Map on list view
const initListMap = () => {
    nextTick(() => {
        if (listMap) {
            listMap.remove();
        }

        // Center on default disaster area coordinates
        const defaultCenter = [-7.8875, 110.3271];
        listMap = L.map('list-map').setView(defaultCenter, 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(listMap);

        listMarkersLayer = L.layerGroup().addTo(listMap);
        updateListMapMarkers();
    });
};

const updateListMapMarkers = () => {
    if (!listMarkersLayer) return;
    listMarkersLayer.clearLayers();

    const currentVictims = filteredVictims.value;
    if (currentVictims.length > 0) {
        const bounds = [];
        currentVictims.forEach(v => {
            const marker = L.marker([v.lat, v.lng])
                .bindPopup(`
                    <div class="font-sans">
                        <p class="font-bold text-slate-800 text-sm">${v.name}</p>
                        <p class="text-xs text-slate-500">${v.age} tahun | ${v.gender}</p>
                        <p class="text-xs font-semibold mt-1">Status: ${v.status}</p>
                    </div>
                `);
            listMarkersLayer.addLayer(marker);
            bounds.push([v.lat, v.lng]);
        });
        listMap.fitBounds(bounds, { padding: [30, 30] });
    }
};

const openAddModal = () => {
    isEditing.value = false;
    editingId.value = null;
    form.value = {
        name: '',
        age: 30,
        gender: 'Laki-laki',
        lat: -7.8875,
        lng: 110.3271,
        status: 'Menunggu',
        scores: {
            C1: 50,
            C2: 50,
            C3: 50,
            C4: 50,
            C5: 1.0,
            C6: 50,
            C7: 50
        }
    };
    showModal.value = true;
    initFormMap();
};

const openEditModal = (victim) => {
    isEditing.value = true;
    editingId.value = victim.id;
    form.value = JSON.parse(JSON.stringify(victim)); // deep clone
    showModal.value = true;
    initFormMap();
};

const saveVictim = () => {
    if (!form.value.name) {
        alert('Nama korban wajib diisi!');
        return;
    }

    if (isEditing.value) {
        const index = items.value.findIndex(v => v.id === editingId.value);
        if (index !== -1) {
            items.value[index] = {
                ...items.value[index],
                ...form.value
            };
        }
    } else {
        const newId = items.value.length ? Math.max(...items.value.map(v => v.id)) + 1 : 1;
        items.value.push({
            id: newId,
            disaster_id: selectedDisasterId.value,
            ...form.value
        });
    }

    // Recalculate victims count for disaster
    const disasterIdx = disastersList.value.findIndex(d => d.id === selectedDisasterId.value);
    if (disasterIdx !== -1) {
        disastersList.value[disasterIdx].victims_count = items.value.filter(v => v.disaster_id === selectedDisasterId.value).length;
    }

    showModal.value = false;
    // Update map markers
    setTimeout(() => {
        updateListMapMarkers();
    }, 100);
};

const deleteVictim = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus data korban ini?')) {
        items.value = items.value.filter(v => v.id !== id);
        
        // Recalculate victims count
        const disasterIdx = disastersList.value.findIndex(d => d.id === selectedDisasterId.value);
        if (disasterIdx !== -1) {
            disastersList.value[disasterIdx].victims_count = items.value.filter(v => v.disaster_id === selectedDisasterId.value).length;
        }

        setTimeout(() => {
            updateListMapMarkers();
        }, 100);
    }
};

const changeDisaster = (id) => {
    selectedDisasterId.value = id;
    nextTick(() => {
        updateListMapMarkers();
    });
};

onMounted(() => {
    setupMarkerIcon();
    initListMap();
});

const getStatusClass = (status) => {
    switch (status) {
        case 'Menunggu': return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'Proses': return 'bg-blue-50 text-blue-700 border-blue-200';
        case 'Selesai': return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        default: return 'bg-slate-50 text-slate-700 border-slate-200';
    }
};
</script>

<template>
    <Head title="Kelola Data Korban" />

    <AuthenticatedLayout>
        <template #header-title>Kelola Data Korban Bencana</template>

        <!-- Disaster Selector (Tabs Style) -->
        <div class="bg-white p-2.5 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap gap-2 mb-8">
            <button 
                v-for="disaster in disastersList" 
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Side: Table List of Victims -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-50/50">
                        <h3 class="font-bold text-slate-800 flex items-center">
                            <List class="h-5 w-5 text-blue-500 mr-2" />
                            Daftar Korban: {{ currentDisaster?.name }}
                        </h3>
                        
                        <div class="flex items-center space-x-2">
                            <!-- Search -->
                            <div class="relative">
                                <input 
                                    type="text" 
                                    v-model="searchQuery"
                                    placeholder="Cari nama korban..."
                                    class="pl-3 pr-8 py-1.5 w-44 sm:w-60 border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm text-xs"
                                />
                                <Search class="absolute right-2.5 top-2.5 h-4.5 w-4.5 text-slate-400" />
                            </div>
                            
                            <!-- Add Button -->
                            <button 
                                @click="openAddModal"
                                class="inline-flex items-center px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition"
                            >
                                <Plus class="h-4 w-4 mr-1" />
                                Korban Baru
                            </button>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead>
                                <tr class="bg-slate-50/30">
                                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-slate-400 uppercase">Nama Korban</th>
                                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-slate-400 uppercase">Profil</th>
                                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-slate-400 uppercase">Skor Kriteria (C1-C7)</th>
                                    <th scope="col" class="px-6 py-3.5 text-center text-xs font-bold text-slate-400 uppercase">Status</th>
                                    <th scope="col" class="px-6 py-3.5 text-center text-xs font-bold text-slate-400 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="victim in filteredVictims" :key="victim.id" class="hover:bg-slate-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <p class="font-bold text-slate-800">{{ victim.name }}</p>
                                        <p class="text-xs text-slate-400 font-mono mt-0.5">{{ victim.lat.toFixed(5) }}, {{ victim.lng.toFixed(5) }}</p>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-slate-500">
                                        {{ victim.age }} Thn / {{ victim.gender }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <!-- Mini tag grid for scores -->
                                        <div class="flex flex-wrap gap-1 max-w-[240px]">
                                            <span v-for="(val, ccode) in victim.scores" :key="ccode" class="px-1.5 py-0.5 bg-slate-50 border border-slate-200 text-[10px] rounded font-mono text-slate-600" :title="criteria.find(c => c.code === ccode)?.name">
                                                <strong>{{ ccode }}</strong>:{{ val }}{{ ccode === 'C5' ? 'km' : '' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                        <span class="px-2.5 py-1 font-semibold border rounded-full inline-block" :class="getStatusClass(victim.status)">
                                            {{ victim.status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-xs space-x-1">
                                        <button @click="openEditModal(victim)" class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-slate-50 rounded-lg transition" title="Edit">
                                            <Edit class="h-4 w-4" />
                                        </button>
                                        <button @click="deleteVictim(victim.id)" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-slate-50 rounded-lg transition" title="Hapus">
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="!filteredVictims.length">
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-400">
                                        Belum ada data korban untuk kejadian bencana ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Side: Sebaran Map Preview -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col h-[500px]">
                <h3 class="font-bold text-slate-800 text-base mb-4 flex items-center">
                    <MapIcon class="h-5 w-5 text-emerald-500 mr-2" />
                    Peta Sebaran Korban
                </h3>
                
                <div id="list-map" class="flex-1 rounded-xl border border-slate-100 overflow-hidden relative z-0"></div>
                <div class="mt-3 text-xs text-slate-400 flex items-center">
                    <AlertCircle class="h-4 w-4 mr-1 text-slate-400 flex-shrink-0" />
                    Semua marker mewakili posisi korban yang terdaftar di kejadian saat ini.
                </div>
            </div>
        </div>

        <!-- Modal CRUD Korban -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-4xl w-full overflow-hidden my-8">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-800">
                        {{ isEditing ? 'Ubah Data Korban' : 'Tambah Data Korban Baru' }}
                    </h3>
                    <button @click="showModal = false" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <!-- Modal Body (Two columns: details & map) -->
                <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6 max-h-[70vh] overflow-y-auto">
                    <!-- Left: Form details -->
                    <div class="space-y-4">
                        <h4 class="text-xs font-bold uppercase text-slate-400 tracking-wider">Informasi Personal</h4>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Korban</label>
                                <input 
                                    type="text" 
                                    v-model="form.name"
                                    placeholder="Nama lengkap korban"
                                    class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-sm"
                                    required
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Evakuasi</label>
                                <select 
                                    v-model="form.status"
                                    class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-sm"
                                >
                                    <option value="Menunggu">Menunggu</option>
                                    <option value="Proses">Proses</option>
                                    <option value="Selesai">Selesai</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Usia Korban (Tahun)</label>
                                <input 
                                    type="number" 
                                    v-model.number="form.age"
                                    class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-sm"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                                <select 
                                    v-model="form.gender"
                                    class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-sm"
                                >
                                    <option value="Laki-laki">Laki-laki</option>
                                    <option value="Perempuan">Perempuan</option>
                                </select>
                            </div>
                        </div>

                        <!-- Criteria Inputs (Dynamic Grid) -->
                        <h4 class="text-xs font-bold uppercase text-slate-400 tracking-wider pt-2">Penilaian 7 Kriteria SPK</h4>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- C1 - Cedera -->
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                                    <span>C1: Tingkat Cedera (0-100)</span>
                                    <span class="text-blue-600">{{ form.scores.C1 }}</span>
                                </div>
                                <input type="range" v-model.number="form.scores.C1" min="0" max="100" class="w-full h-1 bg-slate-100 rounded-lg appearance-none cursor-pointer accent-blue-600" />
                                <span class="text-[10px] text-slate-400 block mt-0.5">10=Ringan | 50=Sedang | 90=Kritis/Gawat</span>
                            </div>

                            <!-- C2 - Usia -->
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                                    <span>C2: Kerentanan Usia (0-100)</span>
                                    <span class="text-blue-600">{{ form.scores.C2 }}</span>
                                </div>
                                <input type="range" v-model.number="form.scores.C2" min="0" max="100" class="w-full h-1 bg-slate-100 rounded-lg appearance-none cursor-pointer accent-blue-600" />
                                <span class="text-[10px] text-slate-400 block mt-0.5">Prioritas: Balita/Anak (80+) & Lansia (90+)</span>
                            </div>

                            <!-- C3 - Kesadaran -->
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                                    <span>C3: Kesadaran (0-100)</span>
                                    <span class="text-blue-600">{{ form.scores.C3 }}</span>
                                </div>
                                <input type="range" v-model.number="form.scores.C3" min="0" max="100" class="w-full h-1 bg-slate-100 rounded-lg appearance-none cursor-pointer accent-blue-600" />
                                <span class="text-[10px] text-slate-400 block mt-0.5">100=Sadar | 50=Apatis | 10=Koma/Kritis</span>
                            </div>

                            <!-- C4 - Risiko Lokasi -->
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                                    <span>C4: Risiko Lokasi (0-100)</span>
                                    <span class="text-blue-600">{{ form.scores.C4 }}</span>
                                </div>
                                <input type="range" v-model.number="form.scores.C4" min="0" max="100" class="w-full h-1 bg-slate-100 rounded-lg appearance-none cursor-pointer accent-blue-600" />
                                <span class="text-[10px] text-slate-400 block mt-0.5">10=Aman | 50=Sedang | 90=Sangat Berbahaya</span>
                            </div>

                            <!-- C5 - Jarak -->
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                                    <span>C5: Jarak Tim (KM)</span>
                                    <span class="text-blue-600 font-mono">{{ form.scores.C5 }} km</span>
                                </div>
                                <input type="number" step="0.1" v-model.number="form.scores.C5" min="0.1" max="50" class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-xs py-1" />
                            </div>

                            <!-- C6 - Akses Jalan -->
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                                    <span>C6: Akses Jalan (0-100)</span>
                                    <span class="text-blue-600">{{ form.scores.C6 }}</span>
                                </div>
                                <input type="range" v-model.number="form.scores.C6" min="0" max="100" class="w-full h-1 bg-slate-100 rounded-lg appearance-none cursor-pointer accent-blue-600" />
                                <span class="text-[10px] text-slate-400 block mt-0.5">10=Jalan Putus | 50=Rusak | 100=Bisa Dilalui</span>
                            </div>

                            <!-- C7 - Kondisi Cuaca -->
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                                    <span>C7: Cuaca Area (0-100)</span>
                                    <span class="text-blue-600">{{ form.scores.C7 }}</span>
                                </div>
                                <input type="range" v-model.number="form.scores.C7" min="0" max="100" class="w-full h-1 bg-slate-100 rounded-lg appearance-none cursor-pointer accent-blue-600" />
                                <span class="text-[10px] text-slate-400 block mt-0.5">10=Badai | 50=Hujan Lebat | 100=Cerah</span>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Map coordination pinning -->
                    <div class="flex flex-col h-[350px] lg:h-auto min-h-[300px]">
                        <h4 class="text-xs font-bold uppercase text-slate-400 tracking-wider mb-2">Tentukan Lokasi Korban (Peta)</h4>
                        <div id="form-map" class="flex-1 border border-slate-150 rounded-xl overflow-hidden mb-3 relative z-0"></div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500">Latitude</label>
                                <input type="number" step="0.000001" v-model.number="form.lat" class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm text-xs py-1" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500">Longitude</label>
                                <input type="number" step="0.000001" v-model.number="form.lng" class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm text-xs py-1" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2">
                    <button 
                        @click="showModal = false"
                        class="px-4 py-2 border border-slate-200 hover:bg-slate-100 text-slate-600 text-sm font-semibold rounded-xl transition"
                    >
                        Batal
                    </button>
                    <button 
                        @click="saveVictim"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl transition shadow-sm"
                    >
                        {{ isEditing ? 'Simpan Perubahan' : 'Tambahkan Korban' }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
