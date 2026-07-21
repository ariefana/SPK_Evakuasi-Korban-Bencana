<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    Plus, 
    Search, 
    Calendar, 
    MapPin, 
    Trash2, 
    Edit, 
    ShieldAlert, 
    CheckCircle,
    X,
    AlertCircle
} from '@lucide/vue';

const props = defineProps({
    disasters: Array,
});

// Reactivity for mock CRUD
const items = ref([...props.disasters]);
const searchQuery = ref('');
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

const form = ref({
    name: '',
    location: '',
    date: new Date().toISOString().split('T')[0],
    status: 'Aktif'
});

const filteredDisasters = computed(() => {
    if (!searchQuery.value) return items.value;
    return items.value.filter(item => 
        item.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        item.location.toLowerCase().includes(searchQuery.value.toLowerCase())
    );
});

const openAddModal = () => {
    isEditing.value = false;
    editingId.value = null;
    form.value = {
        name: '',
        location: '',
        date: new Date().toISOString().split('T')[0],
        status: 'Aktif'
    };
    showModal.value = true;
};

const openEditModal = (disaster) => {
    isEditing.value = true;
    editingId.value = disaster.id;
    form.value = { ...disaster };
    showModal.value = true;
};

const saveDisaster = () => {
    if (!form.value.name || !form.value.location) {
        alert('Nama bencana dan lokasi wajib diisi!');
        return;
    }

    if (isEditing.value) {
        const index = items.value.findIndex(d => d.id === editingId.value);
        if (index !== -1) {
            items.value[index] = {
                ...items.value[index],
                ...form.value
            };
        }
    } else {
        const newId = items.value.length ? Math.max(...items.value.map(d => d.id)) + 1 : 1;
        items.value.push({
            id: newId,
            ...form.value,
            victims_count: 0
        });
    }
    showModal.value = false;
};

const deleteDisaster = (id) => {
    if (confirm('Apakah Anda yakin ingin menghapus kejadian bencana ini?')) {
        items.value = items.value.filter(d => d.id !== id);
    }
};
</script>

<template>
    <Head title="Manajemen Kejadian Bencana" />

    <AuthenticatedLayout>
        <template #header-title>Manajemen Kejadian Bencana</template>

        <!-- Tool bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <!-- Search Input -->
            <div class="relative max-w-md w-full">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <Search class="h-5 w-5" />
                </div>
                <input 
                    type="text" 
                    v-model="searchQuery"
                    placeholder="Cari kejadian bencana atau lokasi..."
                    class="pl-10 block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-sm"
                />
            </div>

            <!-- Add Button -->
            <button 
                @click="openAddModal"
                class="inline-flex items-center px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl transition shadow-sm"
            >
                <Plus class="h-5 w-5 mr-2" />
                Bencana Baru
            </button>
        </div>

        <!-- Disaster Cards Grid -->
        <div v-if="filteredDisasters.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div 
                v-for="disaster in filteredDisasters" 
                :key="disaster.id"
                class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between hover:shadow-md transition duration-200"
            >
                <div class="p-6 space-y-4">
                    <!-- Status Badge and Actions -->
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border"
                            :class="disaster.status === 'Aktif' 
                                ? 'bg-red-50 text-red-700 border-red-200' 
                                : 'bg-slate-50 text-slate-500 border-slate-200'">
                            <span class="h-1.5 w-1.5 rounded-full mr-1.5" :class="disaster.status === 'Aktif' ? 'bg-red-500' : 'bg-slate-400'"></span>
                            {{ disaster.status }}
                        </span>
                        
                        <div class="flex items-center space-x-1">
                            <button @click="openEditModal(disaster)" class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-slate-50 rounded-lg transition" title="Ubah">
                                <Edit class="h-4.5 w-4.5" />
                            </button>
                            <button @click="deleteDisaster(disaster.id)" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-slate-50 rounded-lg transition" title="Hapus">
                                <Trash2 class="h-4.5 w-4.5" />
                            </button>
                        </div>
                    </div>

                    <!-- Title & Location -->
                    <div>
                        <h4 class="text-lg font-bold text-slate-800 line-clamp-1">{{ disaster.name }}</h4>
                        <p class="text-sm text-slate-500 flex items-center mt-1">
                            <MapPin class="h-4 w-4 text-slate-400 mr-1 flex-shrink-0" />
                            {{ disaster.location }}
                        </p>
                    </div>

                    <!-- Statistics -->
                    <div class="grid grid-cols-2 gap-4 pt-2">
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <p class="text-xs text-slate-400 font-medium">Tanggal</p>
                            <p class="text-sm font-bold text-slate-700 flex items-center mt-0.5">
                                <Calendar class="h-4 w-4 text-slate-400 mr-1" />
                                {{ disaster.date }}
                            </p>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <p class="text-xs text-slate-400 font-medium">Korban Terdata</p>
                            <p class="text-sm font-bold text-slate-700 mt-0.5">{{ disaster.victims_count }} Korban</p>
                        </div>
                    </div>
                </div>

                <!-- Footer action -->
                <div class="bg-slate-50 border-t border-slate-100 px-6 py-4 flex items-center justify-between">
                    <span class="text-xs text-slate-400">ID Bencana: #{{ disaster.id }}</span>
                    <Link :href="route('victims.index')" class="text-xs font-bold text-blue-600 hover:text-blue-700">
                        Kelola Korban &rarr;
                    </Link>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div v-else class="bg-white rounded-2xl border border-slate-200 shadow-sm p-12 text-center max-w-xl mx-auto mt-8">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-slate-50 text-slate-400 mb-4 border border-slate-100">
                <AlertCircle class="h-6 w-6" />
            </div>
            <h3 class="text-base font-bold text-slate-800">Tidak ada kejadian bencana</h3>
            <p class="text-sm text-slate-500 mt-1">
                Data bencana masih kosong atau tidak ditemukan dengan pencarian tersebut.
            </p>
            <button 
                @click="openAddModal"
                class="mt-4 inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition shadow-sm"
            >
                Tambah Kejadian Pertama
            </button>
        </div>

        <!-- Modal CRUD (Tailwind CSS Modal Dialog) -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-800">
                        {{ isEditing ? 'Ubah Kejadian Bencana' : 'Tambah Kejadian Bencana Baru' }}
                    </h3>
                    <button @click="showModal = false" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <!-- Modal Body / Form -->
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Kejadian Bencana</label>
                        <input 
                            type="text" 
                            v-model="form.name"
                            placeholder="Misal: Banjir Bandang Bantul"
                            class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-sm"
                            required
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Lokasi Wilayah</label>
                        <input 
                            type="text" 
                            v-model="form.location"
                            placeholder="Kecamatan, Kabupaten, Provinsi"
                            class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-sm"
                            required
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Kejadian</label>
                            <input 
                                type="date" 
                                v-model="form.date"
                                class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-sm"
                                required
                            />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Status Keaktifan</label>
                            <select 
                                v-model="form.status"
                                class="block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-xl shadow-sm text-sm"
                            >
                                <option value="Aktif">Aktif</option>
                                <option value="Selesai">Selesai</option>
                            </select>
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
                        @click="saveDisaster"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl transition shadow-sm"
                    >
                        {{ isEditing ? 'Simpan Perubahan' : 'Tambahkan' }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
