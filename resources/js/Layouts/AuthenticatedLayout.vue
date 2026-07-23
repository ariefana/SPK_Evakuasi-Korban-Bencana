<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { 
    LayoutDashboard, 
    ShieldAlert, 
    Users, 
    Calculator, 
    Map, 
    LogOut, 
    Menu, 
    X, 
    User as UserIcon, 
    ChevronDown,
    Activity
} from '@lucide/vue';

const page = usePage();
const user = page.props.auth.user;

const isMobileMenuOpen = ref(false);
const isProfileDropdownOpen = ref(false);

const navItems = [
    { name: 'Dashboard', routeName: 'dashboard', icon: LayoutDashboard },
    { name: 'Data Bencana', routeName: 'disasters.index', icon: ShieldAlert },
    { name: 'Data Korban', routeName: 'victims.index', icon: Users },
    { name: 'Hitung SPK', routeName: 'spk.calculate', icon: Calculator },
    { name: 'Peta & Ranking', routeName: 'spk.rankings', icon: Map },
];

const visibleNavItems = computed(() => {
    return navItems.filter(item => {
        if (item.routeName === 'disasters.index') {
            return user.role === 'admin';
        }
        return true;
    });
});

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="min-h-screen bg-slate-50 flex">
        <!-- Sidebar for Desktop -->
        <aside class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 bg-white border-r border-slate-200">
            <div class="flex flex-col flex-grow pt-5 pb-4 overflow-y-auto">
                <!-- Logo Brand -->
                <div class="flex items-center flex-shrink-0 px-6 space-x-3 mb-6">
                    <div class="h-10 w-10 rounded-xl overflow-hidden shadow-sm border border-slate-100 bg-white flex-shrink-0">
                        <img src="/images/logo.jpg" alt="SPK Evakuasi Logo" class="h-full w-full object-cover" />
                    </div>
                    <span class="text-lg font-bold text-slate-800 tracking-tight">SPK Evakuasi</span>
                </div>

                <!-- Navigation -->
                <nav class="mt-4 flex-1 px-4 space-y-1">
                    <Link
                        v-for="item in visibleNavItems"
                        :key="item.name"
                        :href="route(item.routeName)"
                        :class="[
                            route().current(item.routeName)
                                ? 'bg-blue-50 text-blue-700 font-semibold'
                                : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                            'group flex items-center px-4 py-3 text-sm rounded-xl transition duration-150 ease-in-out'
                        ]"
                    >
                        <component
                            :is="item.icon"
                            :class="[
                                route().current(item.routeName) ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-500',
                                'mr-3 h-5 w-5 flex-shrink-0 transition-colors'
                            ]"
                            aria-hidden="true"
                        />
                        {{ item.name }}
                    </Link>
                </nav>

                <!-- Sidebar Footer -->
                <div class="flex-shrink-0 flex border-t border-slate-100 p-4">
                    <button
                        @click="logout"
                        class="group flex items-center w-full px-4 py-3 text-sm rounded-xl text-red-600 hover:bg-red-50 hover:text-red-700 transition duration-150 ease-in-out font-medium"
                    >
                        <LogOut class="mr-3 h-5 w-5 text-red-400 group-hover:text-red-600 transition-colors" />
                        Keluar Aplikasi
                    </button>
                </div>
            </div>
        </aside>

        <!-- Mobile Header / Navbar -->
        <div class="md:hidden flex flex-col w-full bg-white border-b border-slate-200 fixed top-0 left-0 right-0 z-30 h-16">
            <div class="flex items-center justify-between px-4 h-full">
                <div class="flex items-center space-x-3">
                    <div class="h-9 w-9 rounded-lg overflow-hidden shadow-sm border border-slate-150 bg-white flex-shrink-0">
                        <img src="/images/logo.jpg" alt="SPK Evakuasi Logo" class="h-full w-full object-cover" />
                    </div>
                    <span class="text-base font-bold text-slate-800">SPK Evakuasi</span>
                </div>
                <button
                    @click="isMobileMenuOpen = !isMobileMenuOpen"
                    class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 focus:outline-none"
                >
                    <Menu v-if="!isMobileMenuOpen" class="h-6 w-6" />
                    <X v-else class="h-6 w-6" />
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown Navigation -->
        <div 
            v-if="isMobileMenuOpen" 
            class="md:hidden fixed inset-0 z-20 bg-slate-900/40 backdrop-blur-sm pt-16"
            @click="isMobileMenuOpen = false"
        >
            <div class="bg-white px-4 py-4 space-y-1 shadow-xl border-b border-slate-200" @click.stop>
                <Link
                    v-for="item in visibleNavItems"
                    :key="item.name"
                    :href="route(item.routeName)"
                    @click="isMobileMenuOpen = false;"
                    :class="[
                        route().current(item.routeName)
                            ? 'bg-blue-50 text-blue-700 font-semibold'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                        'flex items-center px-4 py-3 text-base rounded-xl transition duration-150'
                    ]"
                >
                    <component
                        :is="item.icon"
                        :class="[
                            route().current(item.routeName) ? 'text-blue-600' : 'text-slate-400',
                            'mr-3 h-5 w-5'
                        ]"
                    />
                    {{ item.name }}
                </Link>
                <div class="border-t border-slate-100 pt-3 mt-3">
                    <button
                        @click="logout"
                        class="flex items-center w-full px-4 py-3 text-base rounded-xl text-red-600 hover:bg-red-50 font-medium"
                    >
                        <LogOut class="mr-3 h-5 w-5 text-red-400" />
                        Keluar Aplikasi
                    </button>
                </div>
            </div>
        </div>

        <!-- Main Wrapper -->
        <div class="flex flex-col flex-1 md:pl-64 pt-16 md:pt-0">
            <!-- Topbar (Desktop) -->
            <header class="hidden md:flex h-16 bg-white border-b border-slate-200 items-center justify-between px-8 sticky top-0 z-10">
                <!-- Page Title Placeholder -->
                <div>
                    <h1 class="text-lg font-bold text-slate-800">
                        <slot name="header-title">Sistem Pendukung Keputusan</slot>
                    </h1>
                </div>

                <!-- User profile dropdown -->
                <div class="relative">
                    <button 
                        @click="isProfileDropdownOpen = !isProfileDropdownOpen"
                        class="flex items-center space-x-3 p-1.5 px-3 rounded-xl border border-slate-200 hover:bg-slate-50 transition duration-150"
                    >
                        <div class="h-7 w-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xs uppercase shadow-inner">
                            {{ user.name.charAt(0) }}
                        </div>
                        <span class="text-sm font-semibold text-slate-700">{{ user.name }}</span>
                        <ChevronDown class="h-4 w-4 text-slate-400 transition-transform" :class="{ 'rotate-180': isProfileDropdownOpen }" />
                    </button>

                    <!-- Dropdown Panel -->
                    <div 
                        v-if="isProfileDropdownOpen" 
                        class="absolute right-0 mt-2 w-48 bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-20 origin-top-right transform scale-100"
                        @click="isProfileDropdownOpen = false"
                    >
                        <div class="px-4 py-2 border-b border-slate-100">
                            <p class="text-xs text-slate-400 uppercase font-semibold">Peran</p>
                            <p class="text-sm font-bold text-slate-800 capitalize">{{ user.role }}</p>
                        </div>
                        <Link :href="route('profile.edit')" class="block px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-800">
                            Profil Akun
                        </Link>
                        <button @click="logout" class="block w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50">
                            Keluar
                        </button>
                    </div>
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="flex-1 p-6 md:p-8 max-w-7xl w-full mx-auto">
                <slot />
            </main>
        </div>
    </div>
</template>
