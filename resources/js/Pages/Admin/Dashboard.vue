<script setup>
import { ref, computed } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'

// ─── Props dari Inertia ─────────────────────────────────────────────────────
const props = defineProps({
    stats:         Object,
    users:         Array,
    products:      Array,
    conversations: Array,
    brands:        Array,
    categories:    Array,
})

const page     = usePage()
const authUser = computed(() => page.props.auth?.user)

// ─── Tabs & Filters ─────────────────────────────────────────────────────────
const activeTab       = ref('products') // 'products' | 'users' | 'master' | 'conversations'
const productSearch   = ref('')
const userSearch      = ref('')
const convSearch      = ref('')
const convStatus      = ref('all') // 'all' | 'open' | 'sold'

const filteredProducts = computed(() => {
    const q = productSearch.value.trim().toLowerCase()
    if (!q) return props.products
    return props.products.filter((p) =>
        (p.name ?? '').toLowerCase().includes(q) ||
        (p.seller?.name ?? '').toLowerCase().includes(q) ||
        (p.brand?.name ?? '').toLowerCase().includes(q) ||
        (p.category?.name ?? '').toLowerCase().includes(q)
    )
})

const filteredUsers = computed(() => {
    const q = userSearch.value.trim().toLowerCase()
    if (!q) return props.users
    return props.users.filter((u) =>
        (u.name ?? '').toLowerCase().includes(q) ||
        (u.email ?? '').toLowerCase().includes(q) ||
        (u.location ?? '').toLowerCase().includes(q)
    )
})

const filteredConversations = computed(() => {
    const q = convSearch.value.trim().toLowerCase()
    return props.conversations.filter((c) => {
        if (convStatus.value !== 'all' && c.status !== convStatus.value) return false
        if (!q) return true
        return (
            (c.product?.name ?? '').toLowerCase().includes(q) ||
            (c.buyer?.name ?? '').toLowerCase().includes(q) ||
            (c.seller?.name ?? '').toLowerCase().includes(q)
        )
    })
})

// ─── Helpers ────────────────────────────────────────────────────────────────
function formatRupiah(price) {
    if (!price && price !== 0) return 'Rp0'
    return 'Rp' + Number(price).toLocaleString('id-ID')
}

function formatDate(iso) {
    if (!iso) return '-'
    return new Date(iso).toLocaleDateString('id-ID', {
        day: 'numeric', month: 'short', year: 'numeric',
    })
}

function productImage(product) {
    return product?.image_url
        ? product.image_url
        : `https://placehold.co/120x120/1e293b/94a3b8?text=${encodeURIComponent((product?.name ?? 'P').substring(0, 6))}`
}

function productStatusClass(status) {
    return {
        active:   'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
        sold:     'bg-blue-500/20 text-blue-300 border-blue-500/40',
        inactive: 'bg-slate-600/30 text-slate-300 border-slate-600/50',
    }[status] ?? 'bg-slate-700 text-slate-300 border-slate-600'
}

function productStatusLabel(status) {
    return {
        active:   'Aktif',
        sold:     'Terjual',
        inactive: 'Nonaktif',
    }[status] ?? status
}

// ─── Aksi Moderasi Produk & User ────────────────────────────────────────────
const deletingProductId = ref(null)
function deleteProduct(product) {
    if (!confirm(`Hapus listing "${product.name}" secara permanen?\nFoto lokal juga akan dihapus dari penyimpanan.`)) return
    deletingProductId.value = product.id
    router.delete(`/admin/products/${product.id}`, {
        preserveScroll: true,
        onFinish: () => { deletingProductId.value = null },
    })
}

const deletingUserId = ref(null)
function deleteUser(user) {
    if (user.id === authUser.value?.id) return
    if (!confirm(`Hapus akun "${user.name}" (${user.email})?\nSemua produk dan percakapan milik user ini juga akan dihapus.`)) return
    deletingUserId.value = user.id
    router.delete(`/admin/users/${user.id}`, {
        preserveScroll: true,
        onFinish: () => { deletingUserId.value = null },
    })
}

// ─── Form Data Master: Brands ───────────────────────────────────────────────
const brandForm = useForm({
    name: '',
})

function submitBrand() {
    brandForm.post('/admin/brands', {
        preserveScroll: true,
        onSuccess: () => brandForm.reset(),
    })
}

const deletingBrandId = ref(null)
function deleteBrand(brand) {
    if (!confirm(`Hapus merek "${brand.name}"?`)) return
    deletingBrandId.value = brand.id
    router.delete(`/admin/brands/${brand.id}`, {
        preserveScroll: true,
        onFinish: () => { deletingBrandId.value = null },
    })
}

// ─── Form Data Master: Categories ───────────────────────────────────────────
const iconPresets = ['🔋', '📱', '🛡️', '📷', '🔌', '🔊', '🔬', '🎧', '⚙️', '📦']

const categoryForm = useForm({
    name: '',
    icon: '📦',
})

function submitCategory() {
    categoryForm.post('/admin/categories', {
        preserveScroll: true,
        onSuccess: () => categoryForm.reset(),
    })
}

const deletingCategoryId = ref(null)
function deleteCategory(cat) {
    if (!confirm(`Hapus kategori "${cat.name}"?`)) return
    deletingCategoryId.value = cat.id
    router.delete(`/admin/categories/${cat.id}`, {
        preserveScroll: true,
        onFinish: () => { deletingCategoryId.value = null },
    })
}
</script>

<template>
<div class="min-h-screen bg-slate-900 text-white antialiased flex flex-col">

    <!-- ═══ HEADER ═══════════════════════════════════════════════════════════ -->
    <header class="sticky top-0 z-40 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 shadow-md">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">

            <!-- Kiri: Back + Judul -->
            <div class="flex items-center gap-3 min-w-0">
                <Link href="/"
                    class="shrink-0 p-2 -ml-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors flex items-center gap-1.5"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                    <span class="text-xs sm:text-sm font-semibold hidden sm:inline">Katalog</span>
                </Link>

                <div class="h-5 w-px bg-slate-700 hidden sm:block shrink-0"></div>

                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-amber-300 shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h1 class="text-base sm:text-lg font-black text-white truncate leading-tight">Panel Administrator</h1>
                            <span class="hidden sm:inline-block px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded bg-amber-500/20 text-amber-300 border border-amber-500/40">
                                ADMIN
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 hidden sm:block truncate">
                            Moderasi produk, kelola user, data master &amp; rekap negosiasi COD
                        </p>
                    </div>
                </div>
            </div>

            <!-- Kanan: Shortcut & Profil Admin -->
            <div class="flex items-center gap-2 shrink-0">
                <Link href="/chat"
                    class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold border border-slate-700 transition-colors flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                    <span class="hidden md:inline">Pesan / Chat</span>
                </Link>
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-800/80 border border-slate-700/70 text-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span class="font-semibold text-slate-200 max-w-[140px] truncate">{{ authUser?.name }}</span>
                </div>
            </div>
        </div>
    </header>

    <!-- ═══ MAIN CONTENT ═════════════════════════════════════════════════════ -->
    <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6 space-y-6">

        <!-- Flash Messages -->
        <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
            <div v-if="page.props.flash?.success"
                class="flex items-center gap-3 p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-sm font-medium"
            >
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                <span>{{ page.props.flash.success }}</span>
            </div>
        </Transition>

        <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
            <div v-if="page.props.flash?.error"
                class="flex items-center gap-3 p-4 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300 text-sm font-medium"
            >
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
                <span>{{ page.props.flash.error }}</span>
            </div>
        </Transition>

        <!-- ─── 4 KARTU STATISTIK ──────────────────────────────────────────── -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- Total User -->
            <div class="bg-slate-800/80 rounded-2xl p-4 sm:p-5 border border-slate-700/70 shadow-lg flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Total User</p>
                    <p class="text-2xl sm:text-3xl font-black text-white mt-1">{{ stats.total_users }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Pembeli &amp; Penjual</p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-indigo-500/20 border border-indigo-500/30 flex items-center justify-center text-indigo-300 shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
            </div>

            <!-- Total Sparepart -->
            <div class="bg-slate-800/80 rounded-2xl p-4 sm:p-5 border border-slate-700/70 shadow-lg flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Total Sparepart</p>
                    <p class="text-2xl sm:text-3xl font-black text-white mt-1">{{ stats.total_products }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Iklan Terdaftar</p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-blue-500/20 border border-blue-500/30 flex items-center justify-center text-blue-300 shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                </div>
            </div>

            <!-- Total Negosiasi Chat -->
            <div class="bg-slate-800/80 rounded-2xl p-4 sm:p-5 border border-slate-700/70 shadow-lg flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Negosiasi Chat</p>
                    <p class="text-2xl sm:text-3xl font-black text-amber-300 mt-1">{{ stats.total_conversations }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Ruang Percakapan</p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-amber-500/20 border border-amber-500/30 flex items-center justify-center text-amber-300 shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                </div>
            </div>

            <!-- Total Terjual -->
            <div class="bg-slate-800/80 rounded-2xl p-4 sm:p-5 border border-slate-700/70 shadow-lg flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">Total Terjual</p>
                    <p class="text-2xl sm:text-3xl font-black text-emerald-400 mt-1">{{ stats.total_sold }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Transaksi COD Selesai</p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-emerald-500/20 border border-emerald-500/30 flex items-center justify-center text-emerald-300 shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                </div>
            </div>
        </section>

        <!-- ─── NAVIGASI TAB RESPONSIF ─────────────────────────────────────── -->
        <div class="flex gap-1.5 overflow-x-auto p-1.5 bg-slate-800/70 rounded-2xl border border-slate-700/70 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <button
                @click="activeTab = 'products'"
                :class="activeTab === 'products' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-700/50'"
                class="shrink-0 flex-1 min-w-[140px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2"
            >
                <span>📦 Moderasi Produk</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-black/25">{{ products.length }}</span>
            </button>

            <button
                @click="activeTab = 'users'"
                :class="activeTab === 'users' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-700/50'"
                class="shrink-0 flex-1 min-w-[130px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2"
            >
                <span>👥 Kelola User</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-black/25">{{ users.length }}</span>
            </button>

            <button
                @click="activeTab = 'master'"
                :class="activeTab === 'master' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-700/50'"
                class="shrink-0 flex-1 min-w-[130px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2"
            >
                <span>⚙️ Data Master</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-black/25">{{ brands.length + categories.length }}</span>
            </button>

            <button
                @click="activeTab = 'conversations'"
                :class="activeTab === 'conversations' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-700/50'"
                class="shrink-0 flex-1 min-w-[160px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2"
            >
                <span>💬 Rekap Transaksi / Chat</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-black/25">{{ conversations.length }}</span>
            </button>
        </div>

        <!-- ════════════════════════════════════════════════════════════════════
             TAB 1: MODERASI PRODUK
             ════════════════════════════════════════════════════════════════════ -->
        <section v-if="activeTab === 'products'" class="bg-slate-800/80 rounded-2xl border border-slate-700/70 shadow-lg overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-700/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-black text-white">Moderasi Produk Sparepart</h2>
                    <p class="text-xs text-slate-400">Tinjau atau hapus iklan yang melanggar ketentuan marketplace.</p>
                </div>
                <input
                    v-model="productSearch"
                    type="text"
                    placeholder="Cari nama produk, penjual, merek..."
                    class="w-full sm:w-72 bg-slate-900/90 text-white placeholder-slate-500 text-xs sm:text-sm rounded-xl px-3.5 py-2 border border-slate-700 focus:border-indigo-500 outline-none"
                />
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-900/60 text-[11px] uppercase tracking-wider text-slate-400 border-b border-slate-700/70">
                        <tr>
                            <th class="px-4 py-3">Sparepart</th>
                            <th class="px-4 py-3">Penjual</th>
                            <th class="px-4 py-3">Harga</th>
                            <th class="px-4 py-3">Merek / Kategori</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/50">
                        <tr v-if="!filteredProducts.length">
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">Tidak ada produk yang cocok.</td>
                        </tr>
                        <tr v-for="p in filteredProducts" :key="p.id" class="hover:bg-slate-700/25 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3 min-w-[200px]">
                                    <img :src="productImage(p)" :alt="p.name" class="w-11 h-11 rounded-xl object-cover bg-slate-900 border border-slate-700 shrink-0"/>
                                    <div class="min-w-0">
                                        <Link :href="`/product/${p.id}`" class="font-bold text-white hover:text-indigo-300 line-clamp-1">
                                            {{ p.name }}
                                        </Link>
                                        <p class="text-[11px] text-slate-400">
                                            {{ p.condition === 'new' ? 'Baru' : 'Bekas' }} · {{ p.location_area || 'Tanpa lokasi' }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="font-semibold text-slate-200">{{ p.seller?.name ?? '-' }}</p>
                                <p class="text-[11px] text-slate-400">{{ p.seller?.email ?? '' }}</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-bold text-indigo-300">
                                {{ formatRupiah(p.price) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex flex-wrap gap-1.5">
                                    <span v-if="p.brand" class="px-2 py-0.5 text-[11px] rounded-md bg-slate-700 text-slate-200 font-semibold">
                                        {{ p.brand.name }}
                                    </span>
                                    <span v-if="p.category" class="px-2 py-0.5 text-[11px] rounded-md bg-indigo-500/20 text-indigo-300 font-semibold">
                                        {{ p.category.icon }} {{ p.category.name }}
                                    </span>
                                    <span v-if="!p.brand && !p.category" class="text-slate-500 text-xs">-</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span :class="['px-2.5 py-1 text-[11px] font-bold rounded-lg border', productStatusClass(p.status)]">
                                    {{ productStatusLabel(p.status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button
                                    @click="deleteProduct(p)"
                                    :disabled="deletingProductId === p.id"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-500/15 hover:bg-red-500/30 text-red-300 border border-red-500/30 text-xs font-bold transition-colors disabled:opacity-50"
                                >
                                    <svg v-if="deletingProductId === p.id" class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                    <svg v-else class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ════════════════════════════════════════════════════════════════════
             TAB 2: KELOLA USER
             ════════════════════════════════════════════════════════════════════ -->
        <section v-if="activeTab === 'users'" class="bg-slate-800/80 rounded-2xl border border-slate-700/70 shadow-lg overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-700/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-black text-white">Kelola Pengguna</h2>
                    <p class="text-xs text-slate-400">Pantau reputasi penjual/pembeli dan hapus akun bermasalah.</p>
                </div>
                <input
                    v-model="userSearch"
                    type="text"
                    placeholder="Cari nama, email, lokasi..."
                    class="w-full sm:w-72 bg-slate-900/90 text-white placeholder-slate-500 text-xs sm:text-sm rounded-xl px-3.5 py-2 border border-slate-700 focus:border-indigo-500 outline-none"
                />
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-900/60 text-[11px] uppercase tracking-wider text-slate-400 border-b border-slate-700/70">
                        <tr>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3 text-center">Produk</th>
                            <th class="px-4 py-3 text-center">Total Penjualan</th>
                            <th class="px-4 py-3 text-center">Rating</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/50">
                        <tr v-if="!filteredUsers.length">
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">Tidak ada user yang cocok.</td>
                        </tr>
                        <tr v-for="u in filteredUsers" :key="u.id" class="hover:bg-slate-700/25 transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="font-bold text-white">{{ u.name }}</p>
                                <p class="text-[11px] text-slate-400">{{ u.location || 'Lokasi belum diisi' }}</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-300">{{ u.email }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span
                                    :class="u.role === 'admin'
                                        ? 'bg-amber-500/20 text-amber-300 border-amber-500/40'
                                        : 'bg-slate-700/60 text-slate-300 border-slate-600/60'"
                                    class="px-2.5 py-0.5 text-[11px] font-black uppercase rounded-md border"
                                >
                                    {{ u.role }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-300">{{ u.products_count }}</td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-400">{{ u.total_sales }}</td>
                            <td class="px-4 py-3 text-center whitespace-nowrap font-bold text-amber-300">
                                ⭐ {{ Number(u.rating || 0).toFixed(1) }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <span v-if="u.id === authUser?.id"
                                    class="inline-flex items-center px-3 py-1 rounded-xl bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 text-xs font-semibold"
                                >
                                    Akun Anda
                                </span>
                                <button
                                    v-else
                                    @click="deleteUser(u)"
                                    :disabled="deletingUserId === u.id"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-500/15 hover:bg-red-500/30 text-red-300 border border-red-500/30 text-xs font-bold transition-colors disabled:opacity-50"
                                >
                                    <svg v-if="deletingUserId === u.id" class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                    <svg v-else class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ════════════════════════════════════════════════════════════════════
             TAB 3: DATA MASTER (MEREK HP & KATEGORI)
             ════════════════════════════════════════════════════════════════════ -->
        <section v-if="activeTab === 'master'" class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Kolom Kiri: Merek HP -->
            <div class="bg-slate-800/80 rounded-2xl border border-slate-700/70 shadow-lg flex flex-col overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-700/70">
                    <h2 class="text-base font-black text-white">📱 Merek HP (Brands)</h2>
                    <p class="text-xs text-slate-400">Tambah atau hapus daftar merek smartphone pada katalog.</p>
                </div>

                <!-- Form Tambah Brand -->
                <form @submit.prevent="submitBrand" class="p-4 sm:p-5 border-b border-slate-700/60 bg-slate-900/30 space-y-2">
                    <div class="flex gap-2">
                        <input
                            v-model="brandForm.name"
                            type="text"
                            placeholder="Contoh: Realme, Asus ROG, Google Pixel..."
                            class="flex-1 bg-slate-900 text-white placeholder-slate-500 text-sm rounded-xl px-3.5 py-2.5 border outline-none transition-all"
                            :class="brandForm.errors.name ? 'border-red-500' : 'border-slate-700 focus:border-indigo-500'"
                        />
                        <button
                            type="submit"
                            :disabled="brandForm.processing"
                            class="shrink-0 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs sm:text-sm font-bold transition-colors"
                        >
                            {{ brandForm.processing ? 'Menyimpan...' : '+ Tambah' }}
                        </button>
                    </div>
                    <p v-if="brandForm.errors.name" class="text-xs text-red-400">{{ brandForm.errors.name }}</p>
                </form>

                <!-- List Brands -->
                <div class="divide-y divide-slate-700/50 max-h-[420px] overflow-y-auto">
                    <div v-if="!brands.length" class="p-8 text-center text-sm text-slate-400">Belum ada data merek.</div>
                    <div v-for="brand in brands" :key="brand.id" class="px-4 sm:px-5 py-3 flex items-center justify-between gap-3 hover:bg-slate-700/25">
                        <div>
                            <p class="font-bold text-white text-sm">{{ brand.name }}</p>
                            <p class="text-[11px] text-slate-400">{{ brand.products_count }} produk terkait</p>
                        </div>
                        <button
                            @click="deleteBrand(brand)"
                            :disabled="deletingBrandId === brand.id"
                            class="px-3 py-1.5 rounded-xl bg-red-500/15 hover:bg-red-500/30 text-red-300 border border-red-500/30 text-xs font-bold transition-colors disabled:opacity-50"
                        >
                            {{ deletingBrandId === brand.id ? '...' : 'Hapus' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Kategori Sparepart -->
            <div class="bg-slate-800/80 rounded-2xl border border-slate-700/70 shadow-lg flex flex-col overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-700/70">
                    <h2 class="text-base font-black text-white">🏷️ Kategori Sparepart</h2>
                    <p class="text-xs text-slate-400">Kelola kategori suku cadang HP yang tampil di sidebar katalog.</p>
                </div>

                <!-- Form Tambah Category -->
                <form @submit.prevent="submitCategory" class="p-4 sm:p-5 border-b border-slate-700/60 bg-slate-900/30 space-y-2.5">
                    <div class="flex gap-2">
                        <input
                            v-model="categoryForm.icon"
                            type="text"
                            maxlength="10"
                            title="Icon emoji kategori"
                            class="w-14 text-center bg-slate-900 text-white text-base rounded-xl px-2 py-2.5 border border-slate-700 focus:border-indigo-500 outline-none"
                        />
                        <input
                            v-model="categoryForm.name"
                            type="text"
                            placeholder="Nama kategori baru (misal: Kabel Fleksibel)"
                            class="flex-1 bg-slate-900 text-white placeholder-slate-500 text-sm rounded-xl px-3.5 py-2.5 border outline-none transition-all"
                            :class="categoryForm.errors.name ? 'border-red-500' : 'border-slate-700 focus:border-indigo-500'"
                        />
                        <button
                            type="submit"
                            :disabled="categoryForm.processing"
                            class="shrink-0 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs sm:text-sm font-bold transition-colors"
                        >
                            {{ categoryForm.processing ? 'Menyimpan...' : '+ Tambah' }}
                        </button>
                    </div>
                    <!-- Pilihan cepat emoji icon -->
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="text-[11px] text-slate-400 mr-1">Pilih ikon:</span>
                        <button
                            v-for="emoji in iconPresets"
                            :key="emoji"
                            type="button"
                            @click="categoryForm.icon = emoji"
                            :class="categoryForm.icon === emoji ? 'bg-indigo-600/40 border-indigo-500' : 'bg-slate-800 border-slate-700 hover:bg-slate-700'"
                            class="w-7 h-7 rounded-lg border text-sm flex items-center justify-center transition-colors"
                        >
                            {{ emoji }}
                        </button>
                    </div>
                    <p v-if="categoryForm.errors.name" class="text-xs text-red-400">{{ categoryForm.errors.name }}</p>
                </form>

                <!-- List Categories -->
                <div class="divide-y divide-slate-700/50 max-h-[380px] overflow-y-auto">
                    <div v-if="!categories.length" class="p-8 text-center text-sm text-slate-400">Belum ada data kategori.</div>
                    <div v-for="cat in categories" :key="cat.id" class="px-4 sm:px-5 py-3 flex items-center justify-between gap-3 hover:bg-slate-700/25">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-slate-900 border border-slate-700 flex items-center justify-center text-base shrink-0">
                                {{ cat.icon || '📦' }}
                            </span>
                            <div class="min-w-0">
                                <p class="font-bold text-white text-sm truncate">{{ cat.name }}</p>
                                <p class="text-[11px] text-slate-400 truncate">slug: {{ cat.slug }} · {{ cat.products_count }} produk</p>
                            </div>
                        </div>
                        <button
                            @click="deleteCategory(cat)"
                            :disabled="deletingCategoryId === cat.id"
                            class="shrink-0 px-3 py-1.5 rounded-xl bg-red-500/15 hover:bg-red-500/30 text-red-300 border border-red-500/30 text-xs font-bold transition-colors disabled:opacity-50"
                        >
                            {{ deletingCategoryId === cat.id ? '...' : 'Hapus' }}
                        </button>
                    </div>
                </div>
            </div>

        </section>

        <!-- ════════════════════════════════════════════════════════════════════
             TAB 4: REKAP TRANSAKSI / CHAT (CONVERSATIONS)
             ════════════════════════════════════════════════════════════════════ -->
        <section v-if="activeTab === 'conversations'" class="bg-slate-800/80 rounded-2xl border border-slate-700/70 shadow-lg overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-700/70 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-black text-white">Rekap Percakapan &amp; Transaksi COD</h2>
                    <p class="text-xs text-slate-400">Pantau negosiasi chat, status terjual, dan rating dari pembeli.</p>
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <select
                        v-model="convStatus"
                        class="bg-slate-900 text-white text-xs sm:text-sm rounded-xl px-3 py-2 border border-slate-700 focus:border-indigo-500 outline-none"
                    >
                        <option value="all">Semua Status</option>
                        <option value="open">Terbuka (Open)</option>
                        <option value="sold">Terjual (Sold)</option>
                    </select>
                    <input
                        v-model="convSearch"
                        type="text"
                        placeholder="Cari produk, pembeli, penjual..."
                        class="w-full sm:w-64 bg-slate-900/90 text-white placeholder-slate-500 text-xs sm:text-sm rounded-xl px-3.5 py-2 border border-slate-700 focus:border-indigo-500 outline-none"
                    />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-900/60 text-[11px] uppercase tracking-wider text-slate-400 border-b border-slate-700/70">
                        <tr>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3">Pembeli</th>
                            <th class="px-4 py-3">Penjual</th>
                            <th class="px-4 py-3 text-center">Pesan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Rating</th>
                            <th class="px-4 py-3">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700/50">
                        <tr v-if="!filteredConversations.length">
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada data percakapan / transaksi.</td>
                        </tr>
                        <tr v-for="c in filteredConversations" :key="c.id" class="hover:bg-slate-700/25 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3 min-w-[200px]">
                                    <img :src="productImage(c.product)" :alt="c.product?.name" class="w-10 h-10 rounded-xl object-cover bg-slate-900 border border-slate-700 shrink-0"/>
                                    <div class="min-w-0">
                                        <p class="font-bold text-white line-clamp-1">{{ c.product?.name ?? 'Produk dihapus' }}</p>
                                        <p class="text-[11px] font-bold text-blue-400">{{ formatRupiah(c.product?.price ?? 0) }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="font-semibold text-slate-200">{{ c.buyer?.name ?? '-' }}</p>
                                <p class="text-[11px] text-slate-400">{{ c.buyer?.email ?? '' }}</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="font-semibold text-slate-200">{{ c.seller?.name ?? '-' }}</p>
                                <p class="text-[11px] text-slate-400">{{ c.seller?.email ?? '' }}</p>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full bg-slate-700/70 text-slate-200 text-xs font-bold">
                                    {{ c.messages_count ?? 0 }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span
                                    :class="c.status === 'sold'
                                        ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'
                                        : 'bg-amber-500/20 text-amber-300 border-amber-500/40'"
                                    class="px-2.5 py-1 text-[11px] font-bold rounded-lg border"
                                >
                                    {{ c.status === 'sold' ? '✅ Terjual' : '💬 Negosiasi' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span v-if="c.rating" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-300 border border-amber-500/30 text-xs font-bold">
                                    ⭐ {{ c.rating }}/5
                                </span>
                                <span v-else class="text-xs text-slate-500">Belum dinilai</span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-400">
                                {{ formatDate(c.updated_at) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

</div>
</template>
