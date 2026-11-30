<script setup>
import { ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const props = defineProps({
    products: Array,
    stats:    Object,
})

const page = usePage()

function formatRupiah(price) {
    if (!price && price !== 0) return 'Rp 0'
    if (price >= 1_000_000) {
        const v = price / 1_000_000
        return 'Rp ' + (Number.isInteger(v) ? v : v.toFixed(1)) + ' jt'
    }
    if (price >= 1_000) {
        return 'Rp ' + (price / 1_000).toFixed(0) + ' rb'
    }
    return 'Rp ' + Number(price).toLocaleString('id-ID')
}

function productImage(product) {
    return product.image_url
        ? product.image_url
        : `https://placehold.co/400x400/1e293b/94a3b8?text=${encodeURIComponent((product.name || '').substring(0, 10))}`
}

function statusLabel(s) {
    return s === 'active' ? 'Aktif' : s === 'sold' ? 'Terjual' : 'Nonaktif'
}

function conditionLabel(c) {
    return c === 'new' ? 'BARU' : 'BEKAS'
}

function toggleStatus(product) {
    router.patch(`/seller/products/${product.id}/status`, {}, { preserveScroll: true })
}

const deletingId = ref(null)
function deleteProduct(product) {
    if (!confirm(`Hapus "${product.name}" dari inventaris toko?\nFoto yang di-upload juga akan dihapus permanen.`)) return
    deletingId.value = product.id
    router.delete(`/seller/products/${product.id}`, {
        preserveScroll: true,
        onFinish: () => { deletingId.value = null },
    })
}
</script>

<template>
<div class="min-h-screen bg-slate-900 text-white antialiased flex flex-col">

    <!-- ═══ HEADER ═══════════════════════════════════════════════════════════ -->
    <header class="sticky top-0 z-40 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 shadow-md">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <!-- Kiri: back + judul -->
            <div class="flex items-center gap-3 min-w-0">
                <Link href="/"
                    class="shrink-0 p-2 -ml-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors flex items-center gap-1.5"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                    <span class="text-xs sm:text-sm font-semibold hidden sm:inline">Katalog</span>
                </Link>

                <div class="h-5 w-px bg-slate-700 hidden sm:block shrink-0"></div>

                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-black text-white truncate leading-tight">
                        Lapak Saya
                    </h1>
                    <p class="text-[11px] text-indigo-400 font-semibold hidden sm:block">
                        Seller Dashboard · COD Marketplace
                    </p>
                </div>
            </div>

            <!-- Kanan: pesan & tombol tambah -->
            <div class="flex items-center gap-2 shrink-0">
                <Link href="/chat"
                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs sm:text-sm font-semibold rounded-xl border border-slate-700 transition-colors"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                    <span class="hidden sm:inline">Pesan / Chat</span>
                </Link>
                <Link href="/seller/products/create"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition-all"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Jual Sparepart</span>
                </Link>
            </div>
        </div>
    </header>

    <!-- ═══ MAIN ══════════════════════════════════════════════════════════════ -->
    <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6 space-y-6">

        <!-- Flash -->
        <Transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
            <div v-if="page.props.flash?.success"
                 class="flex items-center gap-3 p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-sm font-medium">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                <span>{{ page.props.flash.success }}</span>
            </div>
        </Transition>

        <!-- Statistik Ringkas ───────────────────────────────────────────────── -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
            <div class="p-4 sm:p-5 bg-slate-800 rounded-2xl border border-slate-700/60 shadow space-y-1">
                <span class="text-xs text-slate-400 font-medium">Total Produk</span>
                <div class="text-2xl sm:text-3xl font-black text-white">{{ stats?.total ?? products.length }}</div>
            </div>
            <div class="p-4 sm:p-5 bg-slate-800 rounded-2xl border border-slate-700/60 shadow space-y-1">
                <span class="text-xs text-slate-400 font-medium">Aktif Dijual</span>
                <div class="text-2xl sm:text-3xl font-black text-emerald-400">{{ stats?.active ?? 0 }}</div>
            </div>
            <div class="p-4 sm:p-5 bg-slate-800 rounded-2xl border border-slate-700/60 shadow space-y-1">
                <span class="text-xs text-slate-400 font-medium">Terjual (COD)</span>
                <div class="text-2xl sm:text-3xl font-black text-blue-400">{{ stats?.sold ?? 0 }}</div>
            </div>
            <div class="p-4 sm:p-5 bg-slate-800 rounded-2xl border border-slate-700/60 shadow space-y-1">
                <span class="text-xs text-slate-400 font-medium">Nonaktif / Draft</span>
                <div class="text-2xl sm:text-3xl font-black text-slate-400">{{ stats?.inactive ?? 0 }}</div>
            </div>
        </div>

        <!-- Empty state ─────────────────────────────────────────────────────── -->
        <div v-if="products.length === 0"
             class="flex flex-col items-center justify-center py-24 px-4 bg-slate-800/40 rounded-2xl border border-dashed border-slate-700 text-center space-y-4">
            <div class="w-20 h-20 rounded-2xl bg-slate-800 flex items-center justify-center border border-slate-700">
                <svg class="w-10 h-10 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            </div>
            <div>
                <h3 class="text-lg font-bold text-white">Lapak Anda masih kosong</h3>
                <p class="text-sm text-slate-400 mt-1">Mulai jual suku cadang HP — COD, bebas biaya, bayar tunai di tempat.</p>
            </div>
            <Link href="/seller/products/create"
                class="inline-flex items-center gap-2 px-6 py-3 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition-all">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Produk Pertama
            </Link>
        </div>

        <!-- Daftar Produk ───────────────────────────────────────────────────── -->
        <div v-else class="space-y-3">

            <!-- Section header -->
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-300 uppercase tracking-wider">
                    Iklan Aktif ({{ products.length }})
                </h2>
                <Link href="/seller/products/create" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold hover:underline flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Tambah Baru
                </Link>
            </div>

            <!-- Kartu per produk -->
            <div
                v-for="product in products"
                :key="product.id"
                class="group relative bg-slate-800 rounded-2xl border border-slate-700/60 shadow-md hover:border-slate-600 hover:shadow-lg transition-all duration-200 overflow-hidden"
            >
                <div class="flex flex-col sm:flex-row gap-4 p-4">

                    <!-- Foto produk -->
                    <div class="shrink-0 self-start">
                        <div class="relative w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden border border-slate-700 bg-slate-900">
                            <img
                                :src="productImage(product)"
                                :alt="product.name"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                            />
                            <!-- Badge kondisi di foto -->
                            <span :class="[
                                'absolute top-1 left-1 text-[9px] font-extrabold px-1.5 py-0.5 rounded uppercase tracking-wider',
                                product.condition === 'new' ? 'bg-emerald-500 text-white' : 'bg-white text-slate-900'
                            ]">{{ conditionLabel(product.condition) }}</span>
                        </div>
                    </div>

                    <!-- Info produk -->
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <!-- Tags -->
                        <div class="flex flex-wrap gap-1.5 items-center">
                            <!-- Status badge -->
                            <span :class="[
                                'inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full border uppercase tracking-wider',
                                product.status === 'active'   ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' :
                                product.status === 'sold'     ? 'bg-blue-500/15 text-blue-300 border-blue-500/30' :
                                                                'bg-slate-700/50 text-slate-400 border-slate-600'
                            ]">
                                <span :class="[
                                    'w-1.5 h-1.5 rounded-full',
                                    product.status === 'active' ? 'bg-emerald-400 animate-pulse' :
                                    product.status === 'sold'   ? 'bg-blue-400' : 'bg-slate-500'
                                ]"></span>
                                {{ statusLabel(product.status) }}
                            </span>

                            <span v-if="product.brand"
                                class="text-[10px] bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 px-2 py-0.5 rounded font-semibold">
                                {{ product.brand.name }}
                            </span>
                            <span v-if="product.category"
                                class="text-[10px] bg-slate-700/60 text-slate-400 px-2 py-0.5 rounded font-medium">
                                {{ product.category.icon }} {{ product.category.name }}
                            </span>
                        </div>

                        <!-- Nama -->
                        <h3 class="text-sm sm:text-base font-bold text-white truncate pr-2" :title="product.name">
                            {{ product.name }}
                        </h3>

                        <!-- Harga -->
                        <div class="text-base sm:text-lg font-black text-indigo-400 tracking-tight">
                            {{ formatRupiah(product.price) }}
                        </div>

                        <!-- Lokasi -->
                        <div class="text-xs text-slate-400 flex items-center gap-1 truncate">
                            <svg class="w-3 h-3 text-slate-500 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span class="truncate">{{ product.location_area || 'Lokasi belum diatur' }}</span>
                        </div>
                    </div>

                    <!-- Tombol aksi (di kanan, vertikal) -->
                    <div class="flex flex-row sm:flex-col items-center sm:items-end justify-end sm:justify-center gap-2 border-t sm:border-t-0 pt-3 sm:pt-0 border-slate-700/50 shrink-0">

                        <!-- Toggle status -->
                        <button
                            type="button"
                            @click="toggleStatus(product)"
                            :class="[
                                'text-xs font-semibold px-3 py-1.5 rounded-lg border transition-colors whitespace-nowrap',
                                product.status === 'active'
                                    ? 'bg-blue-500/10 hover:bg-blue-500/20 text-blue-300 border-blue-500/30'
                                    : 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-300 border-emerald-500/30'
                            ]"
                        >
                            {{ product.status === 'active' ? '📦 Tandai Terjual' : '🟢 Aktifkan Lagi' }}
                        </button>

                        <div class="flex items-center gap-1.5">
                            <!-- Edit -->
                            <Link :href="`/seller/products/${product.id}/edit`"
                                class="p-2 bg-slate-700 hover:bg-slate-600 text-slate-200 hover:text-white rounded-lg border border-slate-600 transition-colors"
                                title="Edit Produk"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            </Link>

                            <!-- Lihat publik -->
                            <Link :href="`/product/${product.id}`"
                                class="p-2 bg-slate-700 hover:bg-slate-600 text-slate-200 hover:text-white rounded-lg border border-slate-600 transition-colors"
                                title="Lihat di Katalog Publik"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </Link>

                            <!-- Hapus -->
                            <button
                                type="button"
                                @click="deleteProduct(product)"
                                :disabled="deletingId === product.id"
                                class="p-2 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 rounded-lg border border-rose-500/30 transition-colors disabled:opacity-50"
                                title="Hapus Produk"
                            >
                                <svg v-if="deletingId === product.id" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                                <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </main>

    <!-- ═══ FOOTER ════════════════════════════════════════════════════════════ -->
    <footer class="border-t border-slate-800 py-6 text-center text-xs text-slate-500 mt-auto">
        Marketplace Suku Cadang HP &copy; 2026 · Seller Dashboard COD
    </footer>

</div>
</template>
