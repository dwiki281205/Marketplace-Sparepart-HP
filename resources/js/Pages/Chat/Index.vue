<script setup>
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

// ─── Props dari Inertia ─────────────────────────────────────────────────────
const props = defineProps({
    conversations: Array,
    activeConvId:  Number,
    activeConv:    Object,
    messages:      Array,
})

const page     = usePage()
const authUser = computed(() => page.props.auth?.user)

// ─── Local Reactive State (agar polling & send update instan tanpa reload) ─
const localConversations = ref([...(props.conversations ?? [])])
const localMessages      = ref([...(props.messages ?? [])])
const localStatus        = ref(props.activeConv?.status ?? 'open')
const localRating        = ref(props.activeConv?.rating ?? null)

const searchQuery  = ref('')
const roleFilter   = ref('all') // 'all' | 'buying' | 'selling'
const messageBody  = ref('')
const sending      = ref(false)
const markingSold  = ref(false)
const ratingSaving = ref(false)
const selectedStar = ref(0)
const hoverStar    = ref(0)
const toastMessage = ref('')

const messagesContainer = ref(null)

// Sync ketika Inertia berpindah percakapan (/chat -> /chat/{id})
watch(
    () => [props.activeConvId, props.messages, props.activeConv, props.conversations],
    () => {
        localConversations.value = [...(props.conversations ?? [])]
        localMessages.value      = [...(props.messages ?? [])]
        localStatus.value        = props.activeConv?.status ?? 'open'
        localRating.value        = props.activeConv?.rating ?? null
        selectedStar.value       = 0
        hoverStar.value          = 0
        scrollToBottom()
    },
    { deep: true }
)

// ─── Filtered Conversations Sidebar ────────────────────────────────────────
const filteredConversations = computed(() => {
    return localConversations.value.filter((c) => {
        if (roleFilter.value === 'buying'  && !c.is_buyer) return false
        if (roleFilter.value === 'selling' &&  c.is_buyer) return false

        if (searchQuery.value.trim()) {
            const q = searchQuery.value.toLowerCase()
            const matchProd = (c.product?.name ?? '').toLowerCase().includes(q)
            const matchUser = (c.counterpart?.name ?? '').toLowerCase().includes(q)
            const matchMsg  = (c.latest_message?.body ?? '').toLowerCase().includes(q)
            return matchProd || matchUser || matchMsg
        }
        return true
    })
})

// ─── Helpers ────────────────────────────────────────────────────────────────
function formatRupiah(price) {
    if (!price && price !== 0) return 'Rp0'
    return 'Rp' + Number(price).toLocaleString('id-ID')
}

function productImage(p) {
    return p?.image_url
        ? p.image_url
        : `https://placehold.co/120x120/1e293b/94a3b8?text=${encodeURIComponent((p?.name ?? 'P').substring(0, 6))}`
}

function formatTime(iso) {
    if (!iso) return ''
    const d = new Date(iso)
    const now = new Date()
    const sameDay = d.toDateString() === now.toDateString()
    if (sameDay) {
        return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
    }
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })
}

function scrollToBottom() {
    nextTick(() => {
        if (messagesContainer.value) {
            messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
        }
    })
}

function showToast(msg) {
    toastMessage.value = msg
    setTimeout(() => {
        if (toastMessage.value === msg) toastMessage.value = ''
    }, 3500)
}

function syncSidebarConversation(updates) {
    const idx = localConversations.value.findIndex((c) => c.id === props.activeConvId)
    if (idx !== -1) {
        localConversations.value[idx] = {
            ...localConversations.value[idx],
            ...updates,
        }
    }
}

// ─── Kirim Pesan ────────────────────────────────────────────────────────────
const quickReplies = [
    'Halo, apakah barang ini masih ada?',
    'Bisa COD dimana?',
    'Apakah harga masih bisa nego?',
    'Oke deal, ketemuan jam berapa?',
]

async function sendMessage(textOverride = null) {
    const text = (typeof textOverride === 'string' ? textOverride : messageBody.value).trim()
    if (!text || !props.activeConvId || sending.value) return

    sending.value = true
    if (typeof textOverride !== 'string') {
        messageBody.value = ''
    }

    try {
        const { data } = await window.axios.post(`/chat/${props.activeConvId}/messages`, {
            body: text,
        })

        if (!localMessages.value.some((m) => m.id === data.id)) {
            localMessages.value.push(data)
        }

        syncSidebarConversation({
            latest_message: {
                body: data.body,
                sender_id: data.sender_id,
                created_at: data.created_at,
            },
        })
        scrollToBottom()
    } catch (err) {
        if (typeof textOverride !== 'string') {
            messageBody.value = text
        }
        showToast('Gagal mengirim pesan. Coba lagi.')
    } finally {
        sending.value = false
    }
}

function handleKeydown(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault()
        sendMessage()
    }
}

// ─── Polling Pesan Baru Tiap 4 Detik ─────────────────────────────────────────
let pollTimer  = null
let isPolling  = false

async function pollMessages() {
    if (!props.activeConvId || isPolling) return
    isPolling = true

    try {
        const lastId = localMessages.value.length
            ? localMessages.value[localMessages.value.length - 1].id
            : 0

        const { data } = await window.axios.get(`/chat/${props.activeConvId}/poll`, {
            params: { last_id: lastId },
        })

        if (Array.isArray(data.messages) && data.messages.length > 0) {
            let added = false
            for (const msg of data.messages) {
                if (!localMessages.value.some((m) => m.id === msg.id)) {
                    localMessages.value.push(msg)
                    added = true
                }
            }
            if (added) {
                const latest = data.messages[data.messages.length - 1]
                syncSidebarConversation({
                    latest_message: {
                        body: latest.body,
                        sender_id: latest.sender_id,
                        created_at: latest.created_at,
                    },
                })
                scrollToBottom()
            }
        }

        if (data.status && data.status !== localStatus.value) {
            localStatus.value = data.status
            syncSidebarConversation({ status: data.status })
        }
        if (data.rating !== undefined && data.rating !== localRating.value) {
            localRating.value = data.rating
            syncSidebarConversation({ rating: data.rating })
        }
    } catch {
        // Silent fail on transient network issues during polling
    } finally {
        isPolling = false
    }
}

function startPolling() {
    stopPolling()
    if (props.activeConvId) {
        pollTimer = setInterval(pollMessages, 4000)
    }
}

function stopPolling() {
    if (pollTimer) {
        clearInterval(pollTimer)
        pollTimer = null
    }
}

watch(
    () => props.activeConvId,
    () => startPolling(),
    { immediate: true }
)

onMounted(() => {
    scrollToBottom()
})

onUnmounted(() => {
    stopPolling()
})

// ─── Tandai Terjual (Khusus Seller) ─────────────────────────────────────────
async function markAsSold() {
    if (!props.activeConvId || markingSold.value) return
    if (!confirm('Tandai produk ini sebagai Terjual ke pembeli ini?')) return

    markingSold.value = true
    try {
        const { data } = await window.axios.patch(`/chat/${props.activeConvId}/sold`)
        localStatus.value = data.status
        syncSidebarConversation({ status: 'sold' })
        showToast('✅ Barang ditandai Terjual! Pembeli sekarang dapat memberi rating.')
    } catch (err) {
        showToast(err.response?.data?.message ?? 'Gagal menandai terjual.')
    } finally {
        markingSold.value = false
    }
}

// ─── Beri Rating Penjual (Khusus Buyer saat Sold) ───────────────────────────
async function submitRating() {
    if (!props.activeConvId || !selectedStar.value || ratingSaving.value) return

    ratingSaving.value = true
    try {
        const { data } = await window.axios.post(`/chat/${props.activeConvId}/rate`, {
            rating: selectedStar.value,
        })
        localRating.value = data.rating
        syncSidebarConversation({ rating: data.rating })
        showToast(`⭐ Rating ${data.rating}/5 berhasil dikirim!`)
    } catch (err) {
        showToast(err.response?.data?.message ?? 'Gagal menyimpan rating.')
    } finally {
        ratingSaving.value = false
    }
}
</script>

<template>
<div class="h-screen bg-slate-900 text-white flex flex-col antialiased overflow-hidden">

    <!-- ═══ TOP GLOBAL HEADER ════════════════════════════════════════════════ -->
    <header class="shrink-0 z-40 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 shadow-md">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <Link href="/" class="p-2 -ml-2 rounded-xl text-slate-300 hover:text-white hover:bg-slate-800 transition-colors flex items-center gap-1.5 shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                    <span class="text-xs sm:text-sm font-semibold">Katalog</span>
                </Link>
                <div class="h-5 w-px bg-slate-700 hidden sm:block shrink-0"></div>
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-indigo-600/20 border border-indigo-500/40 flex items-center justify-center text-indigo-400 shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-base font-black text-white truncate leading-tight">Pesan Marketplace</h1>
                        <p class="text-[11px] text-slate-400 hidden sm:block">Negosiasi &amp; kesepakatan COD langsung dengan penjual/pembeli</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <Link href="/seller/products" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold border border-slate-700 transition-colors flex items-center gap-1.5">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    <span class="hidden sm:inline">Lapak Saya</span>
                </Link>
                <Link href="/seller/products/create" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-md shadow-indigo-600/25 transition-colors flex items-center gap-1">
                    <span>+</span>
                    <span class="hidden sm:inline">Jual Barang</span>
                </Link>
            </div>
        </div>
    </header>

    <!-- Toast Notification -->
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 -translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div v-if="toastMessage" class="fixed top-20 right-4 z-[60] px-4 py-2.5 rounded-xl bg-slate-800 border border-indigo-500/40 text-sm text-white font-semibold shadow-2xl">
            {{ toastMessage }}
        </div>
    </Transition>

    <!-- ═══ SPLIT 2-COLUMN MESSENGER LAYOUT ══════════════════════════════════ -->
    <div class="flex-1 flex min-h-0 overflow-hidden">

        <!-- ── KOLOM KIRI: DAFTAR PERCAKAPAN ─────────────────────────────── -->
        <aside
            :class="[
                'w-full lg:w-80 xl:w-96 shrink-0 border-r border-slate-800 bg-slate-900 flex-col min-h-0',
                activeConv ? 'hidden lg:flex' : 'flex',
            ]"
        >
            <!-- Search & Role Filter -->
            <div class="p-3.5 border-b border-slate-800 space-y-2.5 shrink-0">
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                    </svg>
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari obrolan atau sparepart..."
                        class="w-full bg-slate-800 text-white placeholder-slate-400 text-xs sm:text-sm rounded-xl pl-9 pr-8 py-2 border border-slate-700 focus:border-indigo-500 outline-none transition-all"
                    />
                    <button v-if="searchQuery" @click="searchQuery = ''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white text-xs">✕</button>
                </div>

                <!-- Tab filter: Semua / Membeli / Menjual -->
                <div class="grid grid-cols-3 gap-1 p-1 bg-slate-800/80 rounded-xl border border-slate-700/60">
                    <button
                        @click="roleFilter = 'all'"
                        :class="roleFilter === 'all' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-400 hover:text-white'"
                        class="py-1 text-xs font-bold rounded-lg transition-colors"
                    >
                        Semua
                    </button>
                    <button
                        @click="roleFilter = 'buying'"
                        :class="roleFilter === 'buying' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-400 hover:text-white'"
                        class="py-1 text-xs font-bold rounded-lg transition-colors"
                    >
                        Membeli
                    </button>
                    <button
                        @click="roleFilter = 'selling'"
                        :class="roleFilter === 'selling' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-400 hover:text-white'"
                        class="py-1 text-xs font-bold rounded-lg transition-colors"
                    >
                        Menjual
                    </button>
                </div>
            </div>

            <!-- List Percakapan -->
            <div class="flex-1 overflow-y-auto divide-y divide-slate-800/70">
                <div v-if="!filteredConversations.length" class="p-8 text-center space-y-3">
                    <div class="text-4xl">💬</div>
                    <p class="text-sm font-bold text-slate-300">Belum ada percakapan</p>
                    <p class="text-xs text-slate-500">Pilih suku cadang di katalog dan kirim pesan ke penjual untuk mulai negosiasi COD.</p>
                    <Link href="/" class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl transition-colors">
                        Jelajahi Katalog
                    </Link>
                </div>

                <Link
                    v-for="conv in filteredConversations"
                    :key="conv.id"
                    :href="`/chat/${conv.id}`"
                    :class="[
                        'flex items-start gap-3 p-3.5 transition-colors hover:bg-slate-800/60',
                        conv.id === activeConvId ? 'bg-indigo-600/15 border-l-4 border-l-indigo-500' : 'border-l-4 border-l-transparent',
                    ]"
                >
                    <!-- Mini Thumbnail Produk -->
                    <div class="relative w-12 h-12 rounded-xl overflow-hidden bg-slate-800 border border-slate-700 shrink-0">
                        <img :src="productImage(conv.product)" :alt="conv.product?.name" class="w-full h-full object-cover"/>
                    </div>

                    <!-- Detail -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-bold text-white truncate">
                                {{ conv.counterpart?.name ?? 'Pengguna' }}
                            </p>
                            <span class="text-[10px] text-slate-400 shrink-0">
                                {{ formatTime(conv.latest_message?.created_at ?? conv.updated_at) }}
                            </span>
                        </div>

                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="text-[10px] px-1.5 py-0.5 rounded font-bold shrink-0"
                                :class="conv.is_buyer ? 'bg-blue-500/20 text-blue-300' : 'bg-purple-500/20 text-purple-300'">
                                {{ conv.is_buyer ? 'Beli' : 'Jual' }}
                            </span>
                            <p class="text-xs text-slate-300 font-semibold truncate">{{ conv.product?.name }}</p>
                        </div>

                        <div class="flex items-center justify-between gap-2 mt-1">
                            <p class="text-xs text-slate-400 truncate">
                                {{ conv.latest_message?.body ?? 'Mulai percakapan...' }}
                            </p>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span v-if="conv.status === 'sold'" class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    Terjual
                                </span>
                                <span v-if="conv.unread_count > 0 && conv.id !== activeConvId" class="min-w-[18px] h-[18px] px-1 rounded-full bg-blue-600 text-white text-[10px] font-black flex items-center justify-center">
                                    {{ conv.unread_count }}
                                </span>
                            </div>
                        </div>
                    </div>
                </Link>
            </div>
        </aside>

        <!-- ── KOLOM KANAN: RUANG OBROLAN AKTIF ───────────────────────────── -->
        <section
            :class="[
                'flex-1 flex-col min-w-0 min-h-0 bg-slate-950/30',
                activeConv ? 'flex' : 'hidden lg:flex',
            ]"
        >
            <!-- Empty state desktop saat belum pilih chat -->
            <div v-if="!activeConv" class="flex-1 flex flex-col items-center justify-center p-8 text-center">
                <div class="w-20 h-20 rounded-full bg-slate-800/80 border border-slate-700 flex items-center justify-center text-4xl mb-4 shadow-lg">
                    💬
                </div>
                <h2 class="text-lg font-black text-white mb-1">Pilih Percakapan</h2>
                <p class="text-sm text-slate-400 max-w-sm mb-6">
                    Pilih salah satu obrolan di daftar sebelah kiri untuk negosiasi harga, tentukan lokasi COD, atau tandai barang terjual.
                </p>
                <Link href="/" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold transition-colors">
                    Lihat Katalog Sparepart
                </Link>
            </div>

            <!-- Active Chat Room -->
            <template v-else>

                <!-- ─── HEADER CHAT ROOM ─────────────────────────────────── -->
                <div class="shrink-0 bg-slate-900/95 border-b border-slate-800 px-3 sm:px-5 py-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <!-- Back to list (Mobile) -->
                        <Link href="/chat" class="lg:hidden p-1.5 -ml-1 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                        </Link>

                        <!-- Mini Thumbnail Produk -->
                        <Link :href="`/product/${activeConv.product?.id}`" class="w-11 h-11 rounded-xl overflow-hidden bg-slate-800 border border-slate-700 shrink-0 hover:opacity-90 transition-opacity">
                            <img :src="productImage(activeConv.product)" :alt="activeConv.product?.name" class="w-full h-full object-cover"/>
                        </Link>

                        <!-- Nama Barang, Harga & Lawan Bicara -->
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <Link :href="`/product/${activeConv.product?.id}`" class="text-sm sm:text-base font-black text-white hover:text-indigo-300 truncate transition-colors">
                                    {{ activeConv.product?.name }}
                                </Link>
                                <span v-if="localStatus === 'sold'" class="shrink-0 px-2 py-0.5 text-[10px] font-black rounded-md bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 uppercase tracking-wider">
                                    Terjual
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs mt-0.5">
                                <span class="font-extrabold text-blue-400">{{ formatRupiah(activeConv.product?.price) }}</span>
                                <span class="text-slate-600">•</span>
                                <span class="text-slate-300 truncate">
                                    {{ activeConv.is_buyer ? 'Penjual' : 'Pembeli' }}:
                                    <strong class="text-white">{{ activeConv.counterpart?.name }}</strong>
                                </span>
                                <span v-if="activeConv.counterpart?.location" class="hidden sm:inline text-slate-400">
                                    ({{ activeConv.counterpart.location }})
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi Header: Tandai Terjual (khusus Seller saat open) -->
                    <div class="shrink-0 flex items-center gap-2">
                        <button
                            v-if="!activeConv.is_buyer && localStatus === 'open'"
                            @click="markAsSold"
                            :disabled="markingSold"
                            class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 disabled:opacity-60 text-white text-xs sm:text-sm font-bold shadow-md shadow-emerald-600/25 flex items-center gap-1.5 transition-all"
                        >
                            <svg v-if="markingSold" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 12 5 5L20 7"/></svg>
                            <span>{{ markingSold ? 'Menyimpan...' : 'Tandai Terjual' }}</span>
                        </button>

                        <span
                            v-else-if="localStatus === 'sold'"
                            class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 text-xs font-bold"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 12 5 5L20 7"/></svg>
                            Terjual
                        </span>
                    </div>
                </div>

                <!-- ─── BANNER STATUS TERJUAL & RATING PENJUAL ────────────── -->
                <div v-if="localStatus === 'sold'" class="shrink-0 border-b border-slate-800 bg-slate-800/70 px-4 py-3">
                    <!-- Buyer belum beri rating -->
                    <div v-if="activeConv.is_buyer && !localRating" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 max-w-3xl mx-auto">
                        <div>
                            <p class="text-xs sm:text-sm font-bold text-amber-300">⭐ Beri Rating Penjual</p>
                            <p class="text-[11px] text-slate-300">Transaksi selesai! Bagaimana pengalaman COD Anda dengan {{ activeConv.counterpart?.name }}?</p>
                        </div>

                        <div class="flex items-center gap-3">
                            <!-- 5 Bintang Interaktif -->
                            <div class="flex items-center gap-1">
                                <button
                                    v-for="star in 5"
                                    :key="star"
                                    type="button"
                                    @click="selectedStar = star"
                                    @mouseenter="hoverStar = star"
                                    @mouseleave="hoverStar = 0"
                                    class="p-0.5 transition-transform hover:scale-110"
                                    :title="`${star} Bintang`"
                                >
                                    <svg class="w-6 h-6 transition-colors" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"
                                        :class="star <= (hoverStar || selectedStar) ? 'fill-amber-400 text-amber-400' : 'fill-slate-700 text-slate-500'"
                                    >
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                    </svg>
                                </button>
                            </div>

                            <button
                                type="button"
                                @click="submitRating"
                                :disabled="!selectedStar || ratingSaving"
                                class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-50 disabled:cursor-not-allowed text-slate-950 text-xs font-black transition-all"
                            >
                                {{ ratingSaving ? 'Mengirim...' : 'Kirim Rating' }}
                            </button>
                        </div>
                    </div>

                    <!-- Sudah diberi rating -->
                    <div v-else-if="localRating" class="flex items-center justify-center sm:justify-between gap-2 text-xs max-w-3xl mx-auto">
                        <span class="text-emerald-300 font-semibold">✅ Transaksi COD selesai.</span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-300 border border-amber-500/30 font-bold">
                            ⭐ Rating {{ localRating }}/5 {{ activeConv.is_buyer ? 'telah Anda berikan' : 'diberikan oleh pembeli' }}
                        </span>
                    </div>

                    <!-- Seller menunggu rating -->
                    <div v-else class="flex items-center justify-center gap-2 text-xs text-slate-300">
                        <span class="text-emerald-400 font-bold">✅ Produk telah ditandai Terjual.</span>
                        <span class="text-slate-400">Menunggu penilaian bintang dari pembeli.</span>
                    </div>
                </div>

                <!-- ─── AREA CHAT MESSAGES ───────────────────────────────── -->
                <div ref="messagesContainer" class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-3">
                    <!-- Snapshot Produk Info di Awal Chat -->
                    <div class="max-w-md mx-auto mb-4 p-3 rounded-2xl bg-slate-800/60 border border-slate-700/60 text-center space-y-1">
                        <p class="text-[11px] text-slate-400">Obrolan tentang suku cadang</p>
                        <p class="text-xs font-bold text-white">{{ activeConv.product?.name }} • {{ formatRupiah(activeConv.product?.price) }}</p>
                        <p class="text-[10px] text-slate-500">Utamakan COD di tempat umum yang aman dan cek fisik barang sebelum membayar.</p>
                    </div>

                    <!-- Daftar Pesan -->
                    <div
                        v-for="msg in localMessages"
                        :key="msg.id"
                        :class="[
                            'flex flex-col max-w-[82%] sm:max-w-[70%]',
                            msg.sender_id === authUser?.id ? 'ml-auto items-end' : 'mr-auto items-start',
                        ]"
                    >
                        <span v-if="msg.sender_id !== authUser?.id" class="text-[10px] text-slate-400 mb-1 px-1 font-semibold">
                            {{ msg.sender_name }}
                        </span>
                        <div
                            :class="[
                                'px-4 py-2.5 rounded-2xl text-sm leading-relaxed whitespace-pre-wrap break-words shadow-sm',
                                msg.sender_id === authUser?.id
                                    ? 'bg-indigo-600 text-white rounded-br-sm'
                                    : 'bg-slate-800 text-slate-100 border border-slate-700/80 rounded-bl-sm',
                            ]"
                        >
                            {{ msg.body }}
                        </div>
                        <span class="text-[10px] text-slate-500 mt-1 px-1">
                            {{ formatTime(msg.created_at) }}
                        </span>
                    </div>
                </div>

                <!-- ─── INPUT BAR BAWAH ──────────────────────────────────── -->
                <div class="shrink-0 bg-slate-900 border-t border-slate-800 p-3 sm:p-4 space-y-2.5">
                    <!-- Quick Replies (saat status masih open) -->
                    <div v-if="localStatus === 'open'" class="flex items-center gap-1.5 overflow-x-auto pb-0.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        <button
                            v-for="qr in quickReplies"
                            :key="qr"
                            type="button"
                            @click="sendMessage(qr)"
                            :disabled="sending"
                            class="shrink-0 px-3 py-1 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-[11px] font-medium border border-slate-700 transition-colors"
                        >
                            {{ qr }}
                        </button>
                    </div>

                    <!-- Form Input Pesan -->
                    <form @submit.prevent="sendMessage()" class="flex items-end gap-2">
                        <textarea
                            v-model="messageBody"
                            @keydown="handleKeydown"
                            rows="1"
                            placeholder="Tulis pesan untuk kesepakatan COD..."
                            class="flex-1 bg-slate-800 text-white placeholder-slate-400 text-sm rounded-2xl px-4 py-2.5 border border-slate-700 focus:border-indigo-500 outline-none resize-none max-h-28 transition-all"
                        ></textarea>
                        <button
                            type="submit"
                            :disabled="!messageBody.trim() || sending"
                            class="shrink-0 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 active:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-bold rounded-2xl flex items-center gap-1.5 transition-all"
                        >
                            <svg v-if="sending" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                            <span class="hidden sm:inline">Kirim</span>
                        </button>
                    </form>
                </div>

            </template>
        </section>

    </div>

</div>
</template>
