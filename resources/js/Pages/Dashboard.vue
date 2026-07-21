<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    Users, 
    ShieldAlert, 
    Clock, 
    Activity, 
    CheckCircle2, 
    Plus, 
    Calculator, 
    MapPin, 
    ArrowRight 
} from '@lucide/vue';

const props = defineProps({
    stats: Object,
    disasters: Array,
    victims: Array,
});

// Helper for status badge class
const getStatusClass = (status) => {
    switch (status) {
        case 'Menunggu':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'Proses':
            return 'bg-blue-50 text-blue-700 border-blue-200';
        case 'Selesai':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        default:
            return 'bg-slate-50 text-slate-700 border-slate-200';
    }
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header-title>Ringkasan Dashboard</template>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-5 mb-8">
            <!-- Total Bencana Aktif -->
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200 p-5 flex items-center space-x-4">
                <div class="p-3 bg-red-50 rounded-xl text-red-600">
                    <ShieldAlert class="h-6 w-6" />
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-400">Bencana Aktif</p>
                    <p class="text-2xl font-bold text-slate-800">{{ stats.active_disasters }}</p>
                </div>
            </div>

            <!-- Total Korban Terdata -->
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200 p-5 flex items-center space-x-4">
                <div class="p-3 bg-blue-50 rounded-xl text-blue-600">
                    <Users class="h-6 w-6" />
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-400">Total Korban</p>
                    <p class="text-2xl font-bold text-slate-800">{{ stats.total_victims }}</p>
                </div>
            </div>

            <!-- Menunggu Evakuasi -->
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200 p-5 flex items-center space-x-4">
                <div class="p-3 bg-amber-50 rounded-xl text-amber-600">
                    <Clock class="h-6 w-6" />
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-400">Menunggu</p>
                    <p class="text-2xl font-bold text-slate-800">{{ stats.waiting }}</p>
                </div>
            </div>

            <!-- Dalam Proses Evakuasi -->
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200 p-5 flex items-center space-x-4">
                <div class="p-3 bg-indigo-50 rounded-xl text-indigo-600">
                    <Activity class="h-6 w-6" />
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-400">Proses</p>
                    <p class="text-2xl font-bold text-slate-800">{{ stats.process }}</p>
                </div>
            </div>

            <!-- Selesai Evakuasi -->
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200 p-5 flex items-center space-x-4">
                <div class="p-3 bg-emerald-50 rounded-xl text-emerald-600">
                    <CheckCircle2 class="h-6 w-6" />
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-400">Selesai</p>
                    <p class="text-2xl font-bold text-slate-800">{{ stats.done }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left & Middle: Disasters and Victims list -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Active Incidents -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                        <h3 class="font-bold text-slate-800 flex items-center">
                            <ShieldAlert class="h-5 w-5 text-red-500 mr-2" />
                            Daftar Kejadian Bencana
                        </h3>
                        <Link :href="route('disasters.index')" class="text-xs font-semibold text-blue-600 hover:text-blue-700 flex items-center">
                            Kelola
                            <ArrowRight class="h-3 w-3 ml-1" />
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <div v-for="disaster in disasters" :key="disaster.id" class="p-6 flex items-center justify-between hover:bg-slate-50 transition">
                            <div class="space-y-1">
                                <div class="flex items-center space-x-2">
                                    <span class="text-base font-bold text-slate-800">{{ disaster.name }}</span>
                                    <span class="px-2 py-0.5 text-xs font-semibold border rounded-full" 
                                        :class="disaster.status === 'Aktif' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-slate-50 text-slate-500 border-slate-200'">
                                        {{ disaster.status }}
                                    </span>
                                </div>
                                <p class="text-sm text-slate-500 flex items-center">
                                    <MapPin class="h-4 w-4 text-slate-400 mr-1" />
                                    {{ disaster.location }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-medium text-slate-400">Tanggal Kejadian</p>
                                <p class="text-sm font-bold text-slate-700">{{ disaster.date }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Victims -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                        <h3 class="font-bold text-slate-800 flex items-center">
                            <Users class="h-5 w-5 text-blue-500 mr-2" />
                            Korban Bencana Terbaru
                        </h3>
                        <Link :href="route('victims.index')" class="text-xs font-semibold text-blue-600 hover:text-blue-700 flex items-center">
                            Lihat Semua
                            <ArrowRight class="h-3 w-3 ml-1" />
                        </Link>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead>
                                <tr class="bg-slate-50/40">
                                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-slate-400 uppercase tracking-wider">Nama Korban</th>
                                    <th scope="col" class="px-6 py-3.5 class text-left text-xs font-bold text-slate-400 uppercase tracking-wider">Usia / Gender</th>
                                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-slate-400 uppercase tracking-wider">Titik Koordinat</th>
                                    <th scope="col" class="px-6 py-3.5 text-center text-xs font-bold text-slate-400 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="victim in victims.slice(0, 4)" :key="victim.id" class="hover:bg-slate-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-slate-800">{{ victim.name }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">{{ victim.age }} tahun / {{ victim.gender }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 font-mono text-xs">{{ victim.lat.toFixed(5) }}, {{ victim.lng.toFixed(5) }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                        <span class="px-2.5 py-1 text-xs font-semibold border rounded-full inline-block" :class="getStatusClass(victim.status)">
                                            {{ victim.status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column: Quick Actions & Status Distribution (SVG Chart) -->
            <div class="space-y-8">
                <!-- Quick Action Panel -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
                    <h3 class="font-bold text-slate-800 text-base">Aksi Cepat</h3>
                    
                    <div class="space-y-3">
                        <Link :href="route('victims.index')" class="flex items-center justify-between p-3.5 rounded-xl border border-slate-150 hover:border-blue-500 hover:bg-blue-50/10 group transition text-left">
                            <div class="flex items-center space-x-3">
                                <div class="h-9 w-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center group-hover:bg-blue-100">
                                    <Plus class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-700">Input Data Korban</p>
                                    <p class="text-xs text-slate-400">Tambahkan korban & koordinat</p>
                                </div>
                            </div>
                            <ArrowRight class="h-4 w-4 text-slate-300 group-hover:text-blue-500 transition-colors" />
                        </Link>

                        <Link :href="route('spk.calculate')" class="flex items-center justify-between p-3.5 rounded-xl border border-slate-150 hover:border-indigo-500 hover:bg-indigo-50/10 group transition text-left">
                            <div class="flex items-center space-x-3">
                                <div class="h-9 w-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center group-hover:bg-indigo-100">
                                    <Calculator class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-700">Hitung Prioritas SPK</p>
                                    <p class="text-xs text-slate-400">Jalankan perhitungan AHP-TOPSIS</p>
                                </div>
                            </div>
                            <ArrowRight class="h-4 w-4 text-slate-300 group-hover:text-indigo-500 transition-colors" />
                        </Link>

                        <Link :href="route('spk.rankings')" class="flex items-center justify-between p-3.5 rounded-xl border border-slate-150 hover:border-emerald-500 hover:bg-emerald-50/10 group transition text-left">
                            <div class="flex items-center space-x-3">
                                <div class="h-9 w-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-100">
                                    <MapPin class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-700">Peta & Hasil Ranking</p>
                                    <p class="text-xs text-slate-400">Lihat urutan evakuasi di peta</p>
                                </div>
                            </div>
                            <ArrowRight class="h-4 w-4 text-slate-300 group-hover:text-emerald-500 transition-colors" />
                        </Link>
                    </div>
                </div>

                <!-- SVG Status Chart -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <h3 class="font-bold text-slate-800 text-base mb-6">Distribusi Status Korban</h3>
                    
                    <div class="flex justify-center mb-6">
                        <!-- Custom SVG Pie/Donut Chart -->
                        <svg class="w-40 h-40 transform -rotate-90" viewBox="0 0 32 32">
                            <!-- Circular background -->
                            <circle cx="16" cy="16" r="14" fill="transparent" stroke="#f1f5f9" stroke-width="4" />
                            
                            <!-- Waiting slice (yellow) - 3/5 = 60% -->
                            <!-- dasharray = 2 * pi * r = 2 * 3.1415 * 14 = 87.96 -->
                            <!-- waiting = 60% = 52.7, offset = 0 -->
                            <circle cx="16" cy="16" r="14" fill="transparent" stroke="#f59e0b" stroke-width="4"
                                    stroke-dasharray="52.7 87.96" stroke-dashoffset="0" />

                            <!-- Process slice (blue) - 1/5 = 20% = 17.6 -->
                            <!-- offset = 52.7 -->
                            <circle cx="16" cy="16" r="14" fill="transparent" stroke="#3b82f6" stroke-width="4"
                                    stroke-dasharray="17.6 87.96" stroke-dashoffset="-52.7" />

                            <!-- Done slice (green) - 1/5 = 20% = 17.6 -->
                            <!-- offset = 52.7 + 17.6 = 70.3 -->
                            <circle cx="16" cy="16" r="14" fill="transparent" stroke="#10b981" stroke-width="4"
                                    stroke-dasharray="17.6 87.96" stroke-dashoffset="-70.3" />
                        </svg>
                    </div>

                    <!-- Chart Legends -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <div class="h-3.5 w-3.5 rounded-full bg-amber-500"></div>
                                <span class="text-sm font-medium text-slate-600">Menunggu Evakuasi</span>
                            </div>
                            <span class="text-sm font-bold text-slate-800">{{ stats.waiting }} Korban ({{ Math.round(stats.waiting/stats.total_victims*100) }}%)</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <div class="h-3.5 w-3.5 rounded-full bg-blue-500"></div>
                                <span class="text-sm font-medium text-slate-600">Dalam Proses</span>
                            </div>
                            <span class="text-sm font-bold text-slate-800">{{ stats.process }} Korban ({{ Math.round(stats.process/stats.total_victims*100) }}%)</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <div class="h-3.5 w-3.5 rounded-full bg-emerald-500"></div>
                                <span class="text-sm font-medium text-slate-600">Selesai</span>
                            </div>
                            <span class="text-sm font-bold text-slate-800">{{ stats.done }} Korban ({{ Math.round(stats.done/stats.total_victims*100) }}%)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
