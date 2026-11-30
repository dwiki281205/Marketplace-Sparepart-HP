<script setup>
import { computed } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'

// ─── Props dari Inertia ─────────────────────────────────────────────────────
const props = defineProps({
    product: Object,
})

const page     = usePage()
const authUser = computed(() => page.props.auth?.user)

const isSeller = computed(() =>
    authUser.value && (authUser.value.id === props.product.user_id || authUser.value.id === props.product.seller?.id)
)

// ─── Helpers ────────────────────────────────────────────────────────────────
function formatRupiah(price) {
    if (!price && price !== 0) return 'Rp0'
    return 'Rp' + Number(price).toLocaleString('id-ID')
}

function formatDate(dateString) {
    if (!dateString) return 'Baru saja'
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: 'numeric', month: 'short', year: 'numeric',
    })
}

function productImage(p) {
    return p.image_url
        ? p.image_url
        : `https://placehold.co/600x600/1e293b/94a3b8?text=${encodeURIComponent(p.name.substring(0, 15))}`
}

const conditionLabel = computed(() => props.product.condition === 'new' ? 'BARU' : 'BEKAS')
const sellerInitial  = computed(() => props.product.seller?.name?.charAt(0).toUpperCase() ?? 'P')

// ─── Form kirim pesan ke penjual (ala Facebook Marketplace) ─────────────────
const chatForm = useForm({
    product_id: props.product.id,
    message:    'Halo, apakah ini masih ada?',
})

function sendFirstMessage() {
    if (!authUser.value) {
        router.visit('/login')
        return
    }
    chatForm.post('/chat/start', { preserveScroll: true })
}

function copyLink() {
    navigator.clipboard.writeText(window.location.href)
    alert('Tautan produk berhasil disalin!')
}
</script>

<template>
<div class="min-h-screen bg-slate-900 text-white flex flex-col antialiased">

    <!-- ═══ HEADER ═══════════════════════════════════════════════════════════ -->
    <header class="sticky top-0 z-40 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 shadow-md">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">

            <!-- Kiri: Back + Breadcrumb -->
            <div class="flex items-center gap-3 min-w-0">
                <Link href="/" class="p-2 -ml-2 rounded-xl text-slate-300 hover:text-white hover:bg-slate-800 transition-colors flex items-center gap-1.5 shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                    <span class="text-xs sm:text-sm font-semibold">Katalog</span>
                </Link>
                <div class="h-4 w-px bg-slate-700 hidden sm:block shrink-0"></div>
                <nav class="hidden sm:flex items-center gap-1.5 text-xs text-slate-400 min-w-0">
                    <Link href="/" class="hover:text-indigo-400 shrink-0">Beranda</Link>
                    <span class="text-slate-600 shrink-0">›</span>
                    <span v-if="product.category" class="shrink-0">{{ product.category?.name }}</span>
                    <span v-if="product.category" class="text-slate-600 shrink-0">›</span>
                    <span class="text-slate-200 font-medium truncate">{{ product.name }}</span>
                </nav>
            </div>

            <!-- Kanan: actions -->
            <div class="flex items-center gap-2 shrink-0">
                <button @click="copyLink" class="w-9 h-9 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center border border-slate-700 transition-colors" title="Salin Tautan">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                </button>
                <Link href="/chat" class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                    <span class="hidden sm:inline">Pesan / Chat</span>
                </Link>
            </div>
        </div>
    </header>

    <!-- ═══ KONTEN UTAMA ══════════════════════════════════════════════════════ -->
    <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <div class="max-w-5xl mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 lg:gap-8 items-start">

                <!-- ── Kolom Kiri: Foto & Kotak Pesan Desktop ───────────── -->
                <div class="lg:col-span-2 space-y-4">
                    <!-- Gambar -->
                    <div class="relative bg-slate-800/60 rounded-2xl overflow-hidden border border-slate-700/70 shadow-lg aspect-square">
                        <img :src="productImage(product)" :alt="product.name" class="w-full h-full object-cover" loading="eager"/>
                        <div class="absolute top-3 left-3 flex flex-wrap gap-2">
                            <span :class="product.condition === 'new' ? 'bg-emerald-600' : 'bg-amber-600'" class="px-2.5 py-1 text-xs font-black rounded-lg text-white shadow-md tracking-wider">
                                {{ conditionLabel }}
                            </span>
                            <span v-if="product.brand" class="px-2.5 py-1 text-xs font-bold rounded-lg bg-slate-900/80 text-slate-200 shadow-md">{{ product.brand?.name }}</span>
                            <span v-if="product.status === 'sold'" class="px-2.5 py-1 text-xs font-black rounded-lg bg-red-600 text-white shadow-md tracking-wider">
                                TERJUAL
                            </span>
                        </div>
                    </div>

                    <!-- Card Penjual + Kotak Kirim Pesan (Desktop) -->
                    <div class="hidden lg:block bg-slate-800/80 rounded-2xl border border-slate-700/70 shadow-lg overflow-hidden">
                        <!-- Info penjual -->
                        <div class="p-5 space-y-3">
                            <h2 class="text-sm font-bold text-white flex items-center gap-2 border-b border-slate-700/60 pb-3">
                                <svg class="w-4 h-4 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Informasi Penjual
                            </h2>
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-indigo-600 to-blue-500 flex items-center justify-center text-white font-black text-xl shadow-lg shrink-0">
                                    {{ sellerInitial }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-white text-sm truncate">{{ product.seller?.name ?? 'Penjual' }}</p>
                                    <p v-if="product.seller?.location" class="text-xs text-slate-400 flex items-center gap-1 mt-0.5">
                                        <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                        {{ product.seller.location }}
                                    </p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div class="p-2.5 bg-slate-900/60 rounded-xl border border-slate-700/50 text-center">
                                    <span class="text-[11px] text-slate-400 block">Rating</span>
                                    <span class="text-sm font-extrabold text-white">⭐ {{ product.seller?.rating ? Number(product.seller.rating).toFixed(1) : '5.0' }}</span>
                                </div>
                                <div class="p-2.5 bg-slate-900/60 rounded-xl border border-slate-700/50 text-center">
                                    <span class="text-[11px] text-slate-400 block">Terjual</span>
                                    <span class="text-sm font-extrabold text-white">{{ product.seller?.total_sales ?? 0 }} pcs</span>
                                </div>
                            </div>
                        </div>

                        <!-- Kotak Kirim Pesan ke Penjual (FB Marketplace style) -->
                        <div v-if="!isSeller" class="border-t border-slate-700/60 p-4 space-y-3 bg-slate-900/40">
                            <p class="text-xs font-bold text-white flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                                Kirim pesan ke penjual
                            </p>
                            <form @submit.prevent="sendFirstMessage" class="space-y-2.5">
                                <input
                                    v-model="chatForm.message"
                                    type="text"
                                    class="w-full bg-slate-800 text-white placeholder-slate-500 text-sm rounded-xl px-3.5 py-2.5 border border-slate-700 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-all"
                                    placeholder="Halo, apakah ini masih ada?"
                                />
                                <p v-if="chatForm.errors.message" class="text-xs text-red-400">{{ chatForm.errors.message }}</p>
                                <button
                                    type="submit"
                                    :disabled="chatForm.processing"
                                    class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 active:bg-blue-700 disabled:opacity-60 text-white text-sm font-bold rounded-xl shadow-md shadow-blue-600/25 flex items-center justify-center gap-2 transition-all"
                                >
                                    <svg v-if="chatForm.processing" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                    <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                                    <span>{{ chatForm.processing ? 'Mengirim...' : (authUser ? 'Kirim' : 'Login untuk Kirim') }}</span>
                                </button>
                            </form>
                        </div>
                        <div v-else class="border-t border-slate-700/60 p-4 bg-slate-900/30 flex items-center justify-between gap-2">
                            <p class="text-xs text-slate-400">Ini produk Anda sendiri.</p>
                            <Link :href="`/seller/products/${product.id}/edit`" class="text-xs font-bold text-indigo-400 hover:text-indigo-300">
                                Edit Iklan →
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- ── Kolom Kanan: Detail Produk ────────────────────────── -->
                <div class="lg:col-span-3 space-y-5">

                    <!-- Harga & Info Utama -->
                    <div class="bg-slate-800/80 rounded-2xl p-5 sm:p-6 border border-slate-700/70 shadow-lg">
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <h1 class="text-xl sm:text-2xl font-black text-white leading-tight">{{ product.name }}</h1>
                            <span v-if="product.status === 'sold'" class="shrink-0 px-2.5 py-1 rounded-lg bg-red-500/20 text-red-300 border border-red-500/40 text-xs font-bold">
                                Terjual
                            </span>
                        </div>
                        <div class="flex items-baseline gap-2 mb-4">
                            <span class="text-3xl sm:text-4xl font-black text-white">{{ formatRupiah(product.price) }}</span>
                            <span class="text-xs text-slate-400 font-semibold">/ COD Tunai</span>
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs mb-4">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-700/60 text-slate-300 font-semibold border border-slate-600/50">📦 {{ conditionLabel }}</span>
                            <span v-if="product.brand" class="px-2.5 py-1 rounded-lg bg-slate-700/60 text-slate-300 font-semibold border border-slate-600/50">📱 {{ product.brand?.name }}</span>
                            <span v-if="product.category" class="px-2.5 py-1 rounded-lg bg-indigo-500/20 text-indigo-300 font-semibold border border-indigo-500/30">🏷️ {{ product.category?.name }}</span>
                            <span v-if="product.location_area" class="px-2.5 py-1 rounded-lg bg-slate-700/60 text-slate-300 font-semibold border border-slate-600/50">📍 {{ product.location_area }}</span>
                        </div>
                        <div class="text-xs text-slate-500">Diposting: {{ formatDate(product.created_at) }}</div>
                    </div>

                    <!-- Info Penjual Mobile -->
                    <div class="lg:hidden bg-slate-800/80 rounded-2xl p-4 border border-slate-700/70 shadow-lg">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-indigo-600 to-blue-500 flex items-center justify-center text-white font-black text-lg shrink-0">{{ sellerInitial }}</div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-white text-sm truncate">{{ product.seller?.name ?? 'Penjual' }}</p>
                                <span class="text-xs text-amber-400">⭐ {{ product.seller?.rating ? Number(product.seller.rating).toFixed(1) : '5.0' }}</span>
                                <span class="text-xs text-slate-400 ml-2">{{ product.seller?.total_sales ?? 0 }} terjual</span>
                            </div>
                        </div>
                    </div>

                    <!-- Deskripsi -->
                    <div class="bg-slate-800/80 rounded-2xl p-5 sm:p-6 border border-slate-700/70 shadow-lg space-y-4">
                        <h2 class="text-base font-bold text-white border-b border-slate-700/60 pb-3 flex items-center gap-2">
                            <svg class="w-4 h-4 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            Deskripsi & Spesifikasi
                        </h2>
                        <div class="text-sm text-slate-300 leading-relaxed whitespace-pre-line">
                            {{ product.description || 'Tidak ada deskripsi. Silakan tanya penjual secara langsung via chat.' }}
                        </div>
                        <div class="p-3.5 bg-blue-900/20 border border-blue-500/30 rounded-xl text-xs text-blue-200 space-y-1">
                            <p class="font-bold">ℹ️ Cara Bertransaksi COD:</p>
                            <p>1. Kirim pesan ke penjual untuk tanya stok &amp; kesepakatan lokasi COD</p>
                            <p>2. Ketemuan tatap muka di lokasi yang aman &amp; periksa barang</p>
                            <p>3. Bayar tunai di tempat, lalu penjual menandai barang Terjual &amp; Anda bisa memberi rating</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </main>

    <!-- ═══ FOOTER ════════════════════════════════════════════════════════════ -->
    <footer class="border-t border-slate-800 bg-slate-900/80 pt-6 pb-36 lg:pb-6 mt-12 text-xs text-slate-400">
        <div class="w-full px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <span>Marketplace Suku Cadang HP &copy; 2026 • COD Aman</span>
            <Link href="/" class="text-indigo-400 hover:text-indigo-300 font-semibold">&larr; Kembali ke Katalog</Link>
        </div>
    </footer>

    <!-- ═══ STICKY BOTTOM KOTAK KIRIM PESAN (Mobile < lg) ═════════════════════ -->
    <div v-if="!isSeller" class="lg:hidden fixed bottom-0 left-0 right-0 z-50 bg-slate-900/95 backdrop-blur-md border-t border-slate-800 p-3 shadow-2xl">
        <form @submit.prevent="sendFirstMessage" class="max-w-lg mx-auto space-y-2">
            <p class="text-[11px] font-bold text-slate-300 flex items-center gap-1.5">
                <span>💬</span>
                <span>Kirim pesan ke penjual</span>
            </p>
            <div class="flex items-center gap-2">
                <input
                    v-model="chatForm.message"
                    type="text"
                    class="flex-1 bg-slate-800 text-white placeholder-slate-500 text-sm rounded-xl px-3.5 py-2.5 border border-slate-700 focus:border-blue-500 outline-none transition-all"
                    placeholder="Halo, apakah ini masih ada?"
                />
                <button
                    type="submit"
                    :disabled="chatForm.processing"
                    class="shrink-0 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 active:bg-blue-700 disabled:opacity-60 text-white font-bold text-sm rounded-xl flex items-center justify-center gap-1.5 transition-all"
                >
                    <svg v-if="chatForm.processing" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                    <span>{{ chatForm.processing ? '...' : 'Kirim' }}</span>
                </button>
            </div>
        </form>
    </div>

</div>
</template>
