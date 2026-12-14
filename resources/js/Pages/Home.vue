<script setup>
import { ref, watch, computed, onMounted, onUnmounted } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

// ─── Props dari Inertia ─────────────────────────────────────────────────────
const props = defineProps({
    products:   Array,
    categories: Array,
    brands:     Array,
    filters:    Object,
})

const page     = usePage()
const authUser = computed(() => page.props.auth?.user ?? null)
const isAdmin  = computed(() => authUser.value?.role === 'admin')
const userInitial = computed(() => {
    const name = authUser.value?.name?.trim()
    return name ? name.charAt(0).toUpperCase() : 'U'
})

// ─── Dropdown Profil Navbar ─────────────────────────────────────────────────
const profileMenuOpen = ref(false)
const profileMenuRef  = ref(null)

function handleClickOutside(e) {
    if (profileMenuRef.value && !profileMenuRef.value.contains(e.target)) {
        profileMenuOpen.value = false
    }
}

function handleEscapeKey(e) {
    if (e.key === 'Escape') {
        profileMenuOpen.value = false
    }
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside)
    document.addEventListener('keydown', handleEscapeKey)
})

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside)
    document.removeEventListener('keydown', handleEscapeKey)
})

function logout() {
    profileMenuOpen.value = false
    router.post(route('logout'))
}

// ─── State lokal ────────────────────────────────────────────────────────────
const search     = ref(props.filters?.search    ?? '')
const categoryId = ref(props.filters?.category  ?? '')
const brandId    = ref(props.filters?.brand_id  ?? '')
const condition  = ref(props.filters?.condition ?? '')
const location   = ref(props.filters?.location  ?? '')

// ─── Helpers Pencarian & Filter ─────────────────────────────────────────────
let debounceTimer = null

function doSearch() {
    router.get(
        '/',
        {
            search:    search.value     || undefined,
            category:  categoryId.value || undefined,
            brand_id:  brandId.value    || undefined,
            condition: condition.value  || undefined,
            location:  location.value   || undefined,
        },
        { preserveState: true, replace: true }
    )
}

function debounce(fn, delay = 400) {
    clearTimeout(debounceTimer)
    debounceTimer = setTimeout(fn, delay)
}

// Watchers reaktif
watch(search, () => debounce(doSearch))
watch(categoryId, doSearch)
watch(brandId, doSearch)
watch(condition, doSearch)
watch(location, doSearch)

function resetFilters() {
    search.value = ''
    categoryId.value = ''
    brandId.value = ''
    condition.value = ''
    location.value = ''
}

// ─── Format Harga Rupiah Singkat ────────────────────────────────────────────
function formatPrice(price) {
    if (price >= 1_000_000) {
        const val = price / 1_000_000
        return 'Rp' + (Number.isInteger(val) ? val : val.toFixed(1)) + ' jt'
    }
    if (price >= 1_000) {
        return 'Rp' + (price / 1_000).toFixed(0) + ' rb'
    }
    return 'Rp' + Number(price).toLocaleString('id-ID')
}

// ─── Label Kondisi ───────────────────────────────────────────────────────────
function conditionLabel(cond) {
    return cond === 'new' ? 'BARU' : 'BEKAS'
}

// ─── Fallback Foto Produk ───────────────────────────────────────────────────
function productImage(product) {
    return product.image_url
        ? product.image_url
        : `https://placehold.co/400x400/1e293b/94a3b8?text=${encodeURIComponent(product.name.substring(0, 10))}`
}
</script>

<template>
    <div class="min-h-screen bg-slate-900 text-white flex flex-col antialiased">

        <!-- ════════════════════════════════════════════════════════════
             1. TOP GLOBAL NAVBAR (ALA FACEBOOK MARKETPLACE HEADER)
             ════════════════════════════════════════════════════════════ -->
        <header class="sticky top-0 z-50 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 shadow-lg">
            <div class="w-full px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between gap-4 h-16">

                    <!-- Sisi Kiri: Brand Logo & Title -->
                    <div class="flex items-center gap-3">
                        <Link href="/" class="flex items-center gap-2.5 group">
                            <!-- Marketplace Icon ala Facebook -->
                            <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-indigo-600 to-blue-500 flex items-center justify-center shadow-md shadow-indigo-600/30 group-hover:scale-105 transition-transform">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
                                    <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
                                    <path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/>
                                    <path d="M2 7h20"/>
                                </svg>
                            </div>
                            <div>
                                <span class="text-lg font-black tracking-tight block leading-tight text-white group-hover:text-indigo-300 transition-colors">
                                    RePart
                                </span>
                                <span class="text-[10px] text-indigo-400 font-semibold tracking-wider uppercase block">
                                    SUKU CADANG HP LOKAL
                                </span>
                            </div>
                        </Link>
                    </div>

                    <!-- Tengah: Search Bar di Mobile & Tablet (< lg) -->
                    <div class="flex-1 max-w-md lg:hidden mx-2">
                        <div class="relative w-full">
                            <svg xmlns="http://www.w3.org/2000/svg" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                            </svg>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Telusuri RePart..."
                                class="w-full bg-slate-800 text-white placeholder-slate-400 text-xs rounded-full pl-9 pr-8 py-2 outline-none border border-slate-700 focus:border-indigo-500 transition-all"
                            />
                            <button v-if="search" @click="search = ''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white text-xs">
                                ✕
                            </button>
                        </div>
                    </div>

                    <!-- Sisi Kanan: Action Buttons, Status Akun & Auth -->
                    <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                        <!-- JIKA SUDAH LOGIN -->
                        <template v-if="authUser">
                            <!-- Tombol Tambah / Jual Barang -->
                            <Link
                                href="/seller/products/create"
                                class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-full bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-xs font-bold shadow-md shadow-indigo-600/30 transition-all flex items-center gap-1.5 shrink-0"
                                title="Jual Suku Cadang"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="12" y1="5" x2="12" y2="19"/>
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                </svg>
                                <span class="hidden sm:inline">Jual Barang</span>
                            </Link>

                            <!-- Shortcut Toko Saya -->
                            <Link
                                href="/seller/products"
                                class="hidden md:flex items-center gap-1.5 px-3 py-2 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold border border-slate-700 transition-colors shrink-0"
                                title="Toko / Inventaris Saya"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                                    <path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>
                                </svg>
                                <span>Toko Saya</span>
                            </Link>

                            <!-- Shortcut Pesan / Chat -->
                            <Link
                                href="/chat"
                                class="hidden md:flex items-center gap-1.5 px-3 py-2 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold border border-slate-700 transition-colors shrink-0"
                                title="Pesan / Chat COD"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
                                </svg>
                                <span>Pesan / Chat</span>
                            </Link>

                            <!-- Profil Dropdown Pill -->
                            <div ref="profileMenuRef" class="relative">
                                <button
                                    type="button"
                                    @click="profileMenuOpen = !profileMenuOpen"
                                    class="flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-full bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-colors"
                                    :aria-expanded="profileMenuOpen"
                                    title="Menu Akun"
                                >
                                    <!-- Avatar Inisial -->
                                    <span
                                        class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-black text-white shadow-sm shrink-0"
                                        :class="isAdmin ? 'bg-gradient-to-tr from-amber-500 to-orange-500' : 'bg-gradient-to-tr from-indigo-600 to-blue-500'"
                                    >
                                        {{ userInitial }}
                                    </span>

                                    <!-- Nama User -->
                                    <span class="hidden sm:inline text-xs font-bold text-slate-100 max-w-[120px] truncate">
                                        {{ authUser.name }}
                                    </span>

                                    <!-- Badge Admin -->
                                    <span
                                        v-if="isAdmin"
                                        class="px-1.5 py-0.5 text-[10px] font-black uppercase tracking-wide rounded-md bg-amber-500/20 text-amber-300 border border-amber-500/40 shrink-0"
                                    >
                                        Admin
                                    </span>

                                    <!-- Chevron -->
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150 shrink-0"
                                        :class="{ 'rotate-180': profileMenuOpen }"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                    >
                                        <path d="m6 9 6 6 6-6"/>
                                    </svg>
                                </button>

                                <!-- Dropdown Menu -->
                                <Transition
                                    enter-active-class="transition ease-out duration-150"
                                    enter-from-class="opacity-0 scale-95 -translate-y-1"
                                    enter-to-class="opacity-100 scale-100 translate-y-0"
                                    leave-active-class="transition ease-in duration-100"
                                    leave-from-class="opacity-100 scale-100 translate-y-0"
                                    leave-to-class="opacity-0 scale-95 -translate-y-1"
                                >
                                    <div
                                        v-if="profileMenuOpen"
                                        class="absolute right-0 mt-2 w-64 rounded-2xl bg-slate-800 border border-slate-700 shadow-2xl overflow-hidden z-50"
                                    >
                                        <!-- Info Singkat User -->
                                        <div class="px-4 py-3 border-b border-slate-700/70 bg-slate-900/40">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-sm font-bold text-white truncate">{{ authUser.name }}</p>
                                                <span
                                                    v-if="isAdmin"
                                                    class="px-1.5 py-0.5 text-[10px] font-black uppercase rounded bg-amber-500/20 text-amber-300 border border-amber-500/40 shrink-0"
                                                >
                                                    Admin
                                                </span>
                                            </div>
                                            <p class="text-xs text-slate-400 truncate mt-0.5">{{ authUser.email }}</p>
                                        </div>

                                        <!-- Links Navigasi -->
                                        <div class="p-1.5 space-y-0.5">
                                            <Link
                                                v-if="isAdmin"
                                                href="/admin/dashboard"
                                                @click="profileMenuOpen = false"
                                                class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-amber-300 hover:bg-amber-500/15 transition-colors"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                                </svg>
                                                <span>Panel Admin</span>
                                            </Link>

                                            <Link
                                                href="/seller/products"
                                                @click="profileMenuOpen = false"
                                                class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-200 hover:bg-slate-700/60 hover:text-white transition-colors"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                                                    <path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>
                                                </svg>
                                                <span>Toko Saya</span>
                                            </Link>

                                            <Link
                                                href="/chat"
                                                @click="profileMenuOpen = false"
                                                class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-200 hover:bg-slate-700/60 hover:text-white transition-colors"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
                                                </svg>
                                                <span>Pesan / Chat</span>
                                            </Link>
                                        </div>

                                        <!-- Tombol Keluar (Logout) -->
                                        <div class="p-1.5 border-t border-slate-700/70">
                                            <button
                                                type="button"
                                                @click="logout"
                                                class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-red-400 hover:bg-red-500/15 hover:text-red-300 transition-colors text-left"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                                    <polyline points="16 17 21 12 16 7"/>
                                                    <line x1="21" x2="9" y1="12" y2="12"/>
                                                </svg>
                                                <span>Keluar (Logout)</span>
                                            </button>
                                        </div>
                                    </div>
                                </Transition>
                            </div>
                        </template>

                        <!-- JIKA BELUM LOGIN (GUEST) -->
                        <template v-else>
                            <Link
                                href="/login"
                                class="px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white text-xs font-semibold border border-slate-700 transition-colors shrink-0"
                            >
                                Masuk
                            </Link>
                            <Link
                                href="/register"
                                class="px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-full bg-blue-600 hover:bg-blue-500 active:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-600/30 transition-all shrink-0"
                            >
                                Daftar
                            </Link>
                        </template>
                    </div>

                </div>

                <!-- Navigasi Cepat Mobile Pills (< lg) -->
                <div class="lg:hidden pb-3 pt-1 space-y-2 border-t border-slate-800/80">
                    <!-- Brand Pills Horizontal Scroll -->
                    <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none py-1">
                        <button
                            @click="brandId = ''"
                            :class="[
                                'shrink-0 text-xs font-semibold px-3 py-1 rounded-full transition-all',
                                !brandId ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-800 text-slate-300 border border-slate-700'
                            ]"
                        >
                            Semua Merek
                        </button>
                        <button
                            v-for="brand in brands"
                            :key="brand.id"
                            @click="brandId = brandId === String(brand.id) ? '' : String(brand.id)"
                            :class="[
                                'shrink-0 text-xs font-semibold px-3 py-1 rounded-full transition-all',
                                brandId === String(brand.id) ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-800 text-slate-300 border border-slate-700'
                            ]"
                        >
                            {{ brand.name }}
                        </button>
                    </div>
                </div>

            </div>
        </header>

        <!-- ════════════════════════════════════════════════════════════
             2. KONTEN UTAMA: LAYOUT SIDEBAR NAVBAR + FEED (FACEBOOK STYLE)
             ════════════════════════════════════════════════════════════ -->
        <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-5">
            <div class="flex gap-6 items-start">

                <!-- ─── NAVBAR SAMPING (SIDEBAR ALA FACEBOOK MARKETPLACE) ─── -->
                <aside class="hidden lg:block w-72 xl:w-80 shrink-0 sticky top-20 max-h-[calc(100vh-5.5rem)] overflow-y-auto no-scrollbar [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                    <div class="bg-slate-800/80 rounded-2xl p-4 border border-slate-700/70 shadow-lg space-y-4">

                        <!-- Header Sidebar: Judul Marketplace & Gear Icon -->
                        <div class="flex items-center justify-between pb-1">
                            <h2 class="text-xl font-black text-white tracking-tight">RePart</h2>
                            <button
                                @click="resetFilters"
                                class="w-8 h-8 rounded-full bg-slate-700/60 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition-colors"
                                title="Reset / Pengaturan Filter"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>

                        <!-- 1. Search Box Utama Sidebar (ala FB Marketplace) -->
                        <div class="relative w-full">
                            <svg xmlns="http://www.w3.org/2000/svg" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                            </svg>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Telusuri RePart..."
                                class="w-full bg-slate-900/90 text-white placeholder-slate-400 text-xs sm:text-sm rounded-full pl-10 pr-9 py-2.5 outline-none border border-slate-700/80 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all shadow-inner"
                            />
                            <button
                                v-if="search"
                                @click="search = ''"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white text-xs"
                                title="Hapus"
                            >
                                ✕
                            </button>
                        </div>

                        <!-- 2. Menu Navigasi Utama (Dengan Icon Lingkaran ala FB) -->
                        <div class="space-y-1 pt-1">
                            <!-- Telusuri Semua (Active Pill ala FB) -->
                            <button
                                type="button"
                                @click="resetFilters"
                                :class="[
                                    'w-full flex items-center gap-3 px-3 py-2 rounded-xl text-left transition-colors font-semibold text-xs sm:text-sm',
                                    (!search && !categoryId && !brandId && !condition && !location)
                                        ? 'bg-indigo-600/20 text-indigo-300 font-bold border border-indigo-500/30'
                                        : 'text-slate-300 hover:bg-slate-700/50 hover:text-white'
                                ]"
                            >
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm shrink-0" :class="(!search && !categoryId && !brandId && !condition && !location) ? 'bg-indigo-600 text-white' : 'bg-slate-700 text-slate-300'">
                                    🏪
                                </div>
                                <span class="flex-1">Telusuri semua</span>
                            </button>

                            <!-- Pesan / Chat (Kotak Masuk COD) -->
                            <Link
                                href="/chat"
                                class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-colors text-xs sm:text-sm font-medium"
                            >
                                <div class="w-8 h-8 rounded-full bg-slate-700 text-slate-300 flex items-center justify-center text-sm shrink-0">
                                    💬
                                </div>
                                <span class="flex-1">Pesan / Chat</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m9 18 6-6-6-6"/>
                                </svg>
                            </Link>

                            <!-- Notifikasi -->
                            <div class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-colors text-xs sm:text-sm font-medium cursor-pointer">
                                <div class="w-8 h-8 rounded-full bg-slate-700 text-slate-300 flex items-center justify-center text-sm shrink-0">
                                    🔔
                                </div>
                                <span class="flex-1">Notifikasi</span>
                            </div>

                            <!-- Toko Saya / Kelola Iklan -->
                            <Link
                                href="/seller/products"
                                class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-colors text-xs sm:text-sm font-medium"
                            >
                                <div class="w-8 h-8 rounded-full bg-slate-700 text-slate-300 flex items-center justify-center text-sm shrink-0">
                                    🏷️
                                </div>
                                <span class="flex-1">Toko Saya</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m9 18 6-6-6-6"/>
                                </svg>
                            </Link>

                            <!-- Panel Admin (Hanya untuk Role Admin) -->
                            <Link
                                v-if="isAdmin"
                                href="/admin/dashboard"
                                class="w-full flex items-center gap-3 px-3 py-2 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 hover:text-amber-200 border border-amber-500/30 transition-colors text-xs sm:text-sm font-bold"
                            >
                                <div class="w-8 h-8 rounded-full bg-amber-500/20 text-amber-300 flex items-center justify-center text-sm shrink-0">
                                    🛡️
                                </div>
                                <span class="flex-1">Panel Admin</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m9 18 6-6-6-6"/>
                                </svg>
                            </Link>
                        </div>

                        <!-- 3. Tombol Aksi "+ Jual Barang" (Pill Lebar ala FB Marketplace) -->
                        <div class="pt-1">
                            <Link
                                href="/seller/products/create"
                                class="w-full py-2.5 px-4 rounded-xl bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white font-bold text-xs sm:text-sm border border-indigo-500/40 shadow-sm flex items-center justify-center gap-2 transition-all active:scale-[0.99]"
                            >
                                <span class="text-base font-bold leading-none">+</span>
                                <span>Jual Barang / Sparepart</span>
                            </Link>
                        </div>

                        <div class="border-t border-slate-700/60 my-2"></div>

                        <!-- 4. Section Lokasi (ala FB Marketplace: Padang, Indonesia · Radius 9 km) -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Lokasi COD</span>
                                <button v-if="location" @click="location = ''" class="text-[11px] text-indigo-400 hover:underline">
                                    Reset
                                </button>
                            </div>

                            <div class="text-xs text-slate-300 flex items-center gap-1.5 font-medium">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                                </svg>
                                <span class="text-white font-semibold">{{ location ? location : 'Semua Wilayah' }}</span>
                                <span class="text-slate-400 text-[11px]">• Dalam Radius COD</span>
                            </div>

                            <!-- Pilihan Cepat Kota COD -->
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                <button
                                    @click="location = ''"
                                    :class="[
                                        'px-2.5 py-1 text-[11px] font-semibold rounded-lg transition-colors border',
                                        !location ? 'bg-indigo-600 text-white border-indigo-500' : 'bg-slate-900/60 text-slate-400 border-slate-700 hover:text-white'
                                    ]"
                                >
                                    Semua
                                </button>
                                <button
                                    @click="location = 'Jakarta'"
                                    :class="[
                                        'px-2.5 py-1 text-[11px] font-semibold rounded-lg transition-colors border',
                                        location === 'Jakarta' ? 'bg-indigo-600 text-white border-indigo-500' : 'bg-slate-900/60 text-slate-400 border-slate-700 hover:text-white'
                                    ]"
                                >
                                    Jakarta
                                </button>
                                <button
                                    @click="location = 'Bandung'"
                                    :class="[
                                        'px-2.5 py-1 text-[11px] font-semibold rounded-lg transition-colors border',
                                        location === 'Bandung' ? 'bg-indigo-600 text-white border-indigo-500' : 'bg-slate-900/60 text-slate-400 border-slate-700 hover:text-white'
                                    ]"
                                >
                                    Bandung
                                </button>
                                <button
                                    @click="location = 'Surabaya'"
                                    :class="[
                                        'px-2.5 py-1 text-[11px] font-semibold rounded-lg transition-colors border',
                                        location === 'Surabaya' ? 'bg-indigo-600 text-white border-indigo-500' : 'bg-slate-900/60 text-slate-400 border-slate-700 hover:text-white'
                                    ]"
                                >
                                    Surabaya
                                </button>
                            </div>
                        </div>

                        <div class="border-t border-slate-700/60 my-2"></div>

                        <!-- 5. Section Kondisi Barang -->
                        <div class="space-y-2">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Kondisi Barang</span>
                            <div class="grid grid-cols-3 gap-1.5">
                                <button
                                    @click="condition = ''"
                                    :class="[
                                        'py-1.5 text-xs font-semibold rounded-lg transition-colors text-center border',
                                        !condition
                                            ? 'bg-indigo-600 text-white border-indigo-500 shadow-sm'
                                            : 'bg-slate-900/60 text-slate-300 border-slate-700 hover:bg-slate-700 hover:text-white'
                                    ]"
                                >
                                    Semua
                                </button>
                                <button
                                    @click="condition = condition === 'new' ? '' : 'new'"
                                    :class="[
                                        'py-1.5 text-xs font-semibold rounded-lg transition-colors text-center border',
                                        condition === 'new'
                                            ? 'bg-emerald-600 text-white border-emerald-500 shadow-sm'
                                            : 'bg-slate-900/60 text-slate-300 border-slate-700 hover:bg-slate-700 hover:text-white'
                                    ]"
                                >
                                    Baru
                                </button>
                                <button
                                    @click="condition = condition === 'used' ? '' : 'used'"
                                    :class="[
                                        'py-1.5 text-xs font-semibold rounded-lg transition-colors text-center border',
                                        condition === 'used'
                                            ? 'bg-amber-600 text-white border-amber-500 shadow-sm'
                                            : 'bg-slate-900/60 text-slate-300 border-slate-700 hover:bg-slate-700 hover:text-white'
                                    ]"
                                >
                                    Bekas
                                </button>
                            </div>
                        </div>

                        <div class="border-t border-slate-700/60 my-2"></div>

                        <!-- 6. Section Merek HP (Brand) -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Merek HP (Brand)</span>
                                <button v-if="brandId" @click="brandId = ''" class="text-[11px] text-indigo-400 hover:underline">
                                    Reset
                                </button>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    @click="brandId = ''"
                                    :class="[
                                        'text-xs font-semibold px-2.5 py-1 rounded-lg transition-all border',
                                        !brandId
                                            ? 'bg-indigo-600 text-white border-indigo-500 shadow-sm'
                                            : 'bg-slate-900/60 text-slate-300 border-slate-700 hover:bg-slate-700 hover:text-white'
                                    ]"
                                >
                                    Semua Merek
                                </button>
                                <button
                                    v-for="brand in brands"
                                    :key="brand.id"
                                    @click="brandId = brandId === String(brand.id) ? '' : String(brand.id)"
                                    :class="[
                                        'text-xs font-semibold px-2.5 py-1 rounded-lg transition-all border',
                                        brandId === String(brand.id)
                                            ? 'bg-indigo-600 text-white border-indigo-500 shadow-sm'
                                            : 'bg-slate-900/60 text-slate-300 border-slate-700 hover:bg-slate-700 hover:text-white'
                                    ]"
                                >
                                    {{ brand.name }}
                                </button>
                            </div>
                        </div>

                        <div class="border-t border-slate-700/60 my-2"></div>

                        <!-- 7. Section Kategori Komponen (Icon Lingkaran ala FB Marketplace) -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Kategori</span>
                                <button v-if="categoryId" @click="categoryId = ''" class="text-[11px] text-indigo-400 hover:underline">
                                    Semua
                                </button>
                            </div>

                            <div class="space-y-1">
                                <button
                                    @click="categoryId = ''"
                                    :class="[
                                        'w-full flex items-center gap-3 px-2.5 py-1.5 rounded-xl text-left transition-colors text-xs font-medium',
                                        !categoryId
                                            ? 'bg-indigo-600/20 text-indigo-300 font-bold border border-indigo-500/30'
                                            : 'text-slate-300 hover:bg-slate-700/50 hover:text-white'
                                    ]"
                                >
                                    <div class="w-7 h-7 rounded-full bg-slate-700 flex items-center justify-center text-xs shrink-0">
                                        📦
                                    </div>
                                    <span class="flex-1">Semua Kategori</span>
                                    <span v-if="!categoryId" class="text-indigo-400 text-xs">●</span>
                                </button>

                                <button
                                    v-for="cat in categories"
                                    :key="cat.id"
                                    @click="categoryId = categoryId === String(cat.id) ? '' : String(cat.id)"
                                    :class="[
                                        'w-full flex items-center gap-3 px-2.5 py-1.5 rounded-xl text-left transition-colors text-xs font-medium',
                                        categoryId === String(cat.id)
                                            ? 'bg-indigo-600/20 text-indigo-300 font-bold border border-indigo-500/30'
                                            : 'text-slate-300 hover:bg-slate-700/50 hover:text-white'
                                    ]"
                                >
                                    <div class="w-7 h-7 rounded-full bg-slate-700 flex items-center justify-center text-xs shrink-0">
                                        {{ cat.icon || '📱' }}
                                    </div>
                                    <span class="flex-1 truncate">{{ cat.name }}</span>
                                    <span v-if="categoryId === String(cat.id)" class="text-indigo-400 text-xs">●</span>
                                </button>
                            </div>
                        </div>

                    </div>
                </aside>

                <!-- ─── FEED UTAMA (KANAN: PILIHAN HARI INI ALA FACEBOOK) ─── -->
                <div class="flex-1 min-w-0 space-y-4">

                    <!-- Bar Judul Feed: "Pilihan hari ini" + Indikator Lokasi -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-1">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">
                                    Pilihan hari ini
                                </h1>
                                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ products.length }} suku cadang
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Suku cadang handphone terdekat siap transaksi tunai (COD) langsung tatap muka.
                            </p>
                        </div>

                        <!-- Pill Lokasi Kanan (ala Facebook: Padang · 9 km) -->
                        <div class="self-start sm:self-auto">
                            <button
                                @click="location = location ? '' : 'Jakarta'"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 border border-blue-500/30 text-xs font-semibold transition-colors"
                                title="Klik untuk beralih filter lokasi"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                                </svg>
                                <span>{{ location ? location + ' · Area COD' : 'Semua Lokasi COD' }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Filter Tag Aktif (Jika ada pencarian atau filter) -->
                    <div v-if="filters?.search || filters?.category || filters?.brand_id || filters?.condition || filters?.location"
                         class="flex items-center gap-2 flex-wrap text-xs bg-slate-800/60 p-2.5 rounded-xl border border-slate-700/60">
                        <span class="text-slate-400 font-medium">Filter Aktif:</span>

                        <!-- Tag Search -->
                        <span v-if="filters?.search" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-500/40 font-medium">
                            <span>"{{ filters.search }}"</span>
                            <button @click="search = ''" class="hover:text-white ml-0.5">✕</button>
                        </span>

                        <!-- Tag Brand -->
                        <span v-if="filters?.brand_id" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-500/40 font-medium">
                            <span>Merek: {{ brands?.find(b => String(b.id) === String(filters.brand_id))?.name }}</span>
                            <button @click="brandId = ''" class="hover:text-white ml-0.5">✕</button>
                        </span>

                        <!-- Tag Kategori -->
                        <span v-if="filters?.category" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-500/40 font-medium">
                            <span>Kategori: {{ categories?.find(c => String(c.id) === String(filters.category))?.name }}</span>
                            <button @click="categoryId = ''" class="hover:text-white ml-0.5">✕</button>
                        </span>

                        <!-- Tag Kondisi -->
                        <span v-if="filters?.condition" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-500/40 font-medium">
                            <span>Kondisi: {{ conditionLabel(filters.condition) }}</span>
                            <button @click="condition = ''" class="hover:text-white ml-0.5">✕</button>
                        </span>

                        <!-- Tag Lokasi -->
                        <span v-if="filters?.location" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-blue-500/20 text-blue-300 border border-blue-500/40 font-medium">
                            <span>Kota: {{ filters.location }}</span>
                            <button @click="location = ''" class="hover:text-white ml-0.5">✕</button>
                        </span>

                        <button @click="resetFilters" class="text-indigo-400 hover:text-indigo-300 text-xs font-semibold hover:underline ml-auto">
                            Reset Semua
                        </button>
                    </div>

                    <!-- Empty State jika produk kosong -->
                    <div v-if="products.length === 0"
                         class="flex flex-col items-center justify-center py-20 px-4 bg-slate-800/40 rounded-2xl border border-slate-700/60 text-center">
                        <div class="w-16 h-16 rounded-2xl bg-slate-800 flex items-center justify-center text-slate-500 mb-4 border border-slate-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                            </svg>
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-white">Suku cadang tidak ditemukan</h3>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1 max-w-sm">
                            Tidak ada suku cadang yang sesuai dengan kriteria filter yang Anda pilih.
                        </p>
                        <button
                            @click="resetFilters"
                            class="mt-4 px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md transition-colors"
                        >
                            Tampilkan Semua Suku Cadang
                        </button>
                    </div>

                    <!-- ── GRID PRODUK (KARTU ALA FACEBOOK MARKETPLACE) ── -->
                    <div v-else class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 min-[1700px]:grid-cols-6 gap-3.5 sm:gap-4">
                        <Link
                            v-for="product in products"
                            :key="product.id"
                            :href="'/product/' + product.id"
                            class="bg-slate-800 rounded-xl overflow-hidden border border-slate-700/60 
                                   hover:border-slate-500 hover:shadow-xl hover:-translate-y-1 
                                   transition-all duration-200 flex flex-col group cursor-pointer"
                        >
                            <!-- 1. Foto Produk Aspek 1:1 -->
                            <div class="aspect-square relative overflow-hidden bg-slate-850">
                                <img
                                    :src="productImage(product)"
                                    :alt="product.name"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                />

                                <!-- Badge Kondisi ala FB "Baru terdaftar" di Kiri Atas -->
                                <span
                                    :class="[
                                        'absolute top-2 left-2 text-[10px] sm:text-xs px-2 py-0.5 rounded font-extrabold uppercase tracking-wider shadow-md backdrop-blur-sm',
                                        product.condition === 'new'
                                            ? 'bg-emerald-500 text-white'
                                            : 'bg-white text-slate-900'
                                    ]"
                                >
                                    {{ conditionLabel(product.condition) }}
                                </span>

                                <!-- Badge Merek HP di Kanan Atas -->
                                <span
                                    v-if="product.brand"
                                    class="absolute top-2 right-2 bg-slate-900/85 backdrop-blur-sm text-indigo-300 text-[10px] px-2 py-0.5 rounded font-semibold border border-indigo-500/40 shadow"
                                >
                                    {{ product.brand.name }}
                                </span>
                            </div>

                            <!-- 2. Info Detail Kartu ala Facebook Marketplace -->
                            <div class="p-3 flex flex-col flex-1 justify-between gap-1">
                                <div>
                                    <!-- Harga Tebal (Bold & Menonjol ala FB Marketplace) -->
                                    <div class="text-sm sm:text-base font-extrabold text-white tracking-tight">
                                        {{ formatPrice(product.price) }}
                                    </div>

                                    <!-- Nama Produk (Truncate 1 baris) -->
                                    <h3 class="text-xs sm:text-sm text-slate-200 font-medium truncate mt-0.5 group-hover:text-indigo-300 transition-colors" :title="product.name">
                                        {{ product.name }}
                                    </h3>
                                </div>

                                <!-- Lokasi Penjual (Di baris bawah seperti FB Padang, Indonesia) -->
                                <div class="text-[11px] text-slate-400 truncate flex items-center gap-1 pt-1 border-t border-slate-700/50 mt-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-slate-500 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                                    </svg>
                                    <span class="truncate">{{ product.location_area || product.seller?.location || 'ITC Roxy, Jakarta' }}</span>
                                </div>
                            </div>
                        </Link>
                    </div>

                </div>

            </div>
        </main>

        <!-- ════════════════════════════════════════════════════════════
             3. FOOTER
             ════════════════════════════════════════════════════════════ -->
        <footer class="border-t border-slate-800 bg-slate-900/80 py-8 mt-12 text-xs text-slate-400">
            <div class="w-full px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-indigo-600 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                        </svg>
                    </div>
                    <span class="font-bold text-white text-sm">Marketplace Suku Cadang HP</span>
                    <span class="text-slate-500">| Transaksi COD Aman</span>
                </div>

                <p class="text-slate-500 text-center sm:text-right">
                    Platform C2C Khusus Sparepart Handphone Berbasis Lokasi & Kesepakatan COD.
                </p>
            </div>
        </footer>

    </div>
</template>

<style scoped>
/* Hilangkan scrollbar default di Chrome, Safari, Opera, Edge, Firefox */
.no-scrollbar::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}
.no-scrollbar {
    -ms-overflow-style: none !important;
    scrollbar-width: none !important;
}
</style>
