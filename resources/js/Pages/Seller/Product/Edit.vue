<script setup>
import { ref, computed } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    product:    Object,
    categories: Array,
    brands:     Array,
})

// ── Form (pre-filled dengan data produk yang ada) ─────────────────────────
const form = useForm({
    _method:       'PUT',           // spoofing untuk PATCH/PUT via POST
    name:          props.product.name,
    brand_id:      props.product.brand_id      ?? '',
    category_id:   props.product.category_id   ?? '',
    price:         props.product.price,
    condition:     props.product.condition,
    status:        props.product.status,
    location_area: props.product.location_area ?? '',
    description:   props.product.description   ?? '',
    image:         null,            // null = tidak ganti foto
})

// ── Preview gambar ─────────────────────────────────────────────────────────
const existingImage = ref(props.product.image_url)   // URL foto lama
const previewUrl    = ref(null)                       // URL foto baru (lokal)

function onFileChange(e) {
    const file = e.target.files?.[0]
    if (!file) return
    form.image = file
    previewUrl.value = URL.createObjectURL(file)
}

function clearNewImage() {
    form.image = null
    previewUrl.value = null
}

const displayImage = computed(() => previewUrl.value || existingImage.value || null)

// ── Format harga tampilan ─────────────────────────────────────────────────
const priceDisplay = computed(() => {
    const n = Number(form.price)
    if (!n || isNaN(n)) return ''
    if (n >= 1_000_000) return 'Rp ' + (n / 1_000_000).toFixed(1).replace(/\.0$/, '') + ' jt'
    if (n >= 1_000)     return 'Rp ' + Math.floor(n / 1_000) + ' rb'
    return 'Rp ' + n.toLocaleString('id-ID')
})

// ── Submit ────────────────────────────────────────────────────────────────
function submit() {
    form.post(`/seller/products/${props.product.id}`, {
        forceFormData: true,
        preserveScroll: true,
    })
}
</script>

<template>
<div class="min-h-screen bg-slate-900 text-white antialiased flex flex-col">

    <!-- ─── HEADER ────────────────────────────────────────────────────────── -->
    <header class="sticky top-0 z-40 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 shadow-md">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <Link href="/seller/products"
                    class="shrink-0 p-2 -ml-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors flex items-center gap-1.5"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                    <span class="text-sm font-semibold hidden sm:inline">Lapak Saya</span>
                </Link>
                <div class="h-5 w-px bg-slate-700 hidden sm:block shrink-0"></div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-black text-white truncate leading-tight">
                        Edit Iklan
                    </h1>
                    <p class="text-[11px] text-indigo-400 font-semibold hidden sm:block truncate">
                        {{ product.name }}
                    </p>
                </div>
            </div>

            <!-- Lihat publik -->
            <Link :href="`/product/${product.id}`"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-xl transition-colors"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <span class="hidden sm:inline">Lihat Publik</span>
            </Link>
        </div>
    </header>

    <!-- ─── FORM ──────────────────────────────────────────────────────────── -->
    <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <div class="max-w-2xl mx-auto space-y-6">

            <form @submit.prevent="submit" enctype="multipart/form-data" class="space-y-6">

                <!-- ══ KARTU 0: Status Iklan ═══════════════════════════════════ -->
                <div class="bg-slate-800 rounded-2xl border border-slate-700/70 p-5 sm:p-6 shadow-lg space-y-4">
                    <h2 class="text-sm font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                        Status Ketersediaan
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <button type="button" @click="form.status = 'active'"
                            :class="[
                                'p-3.5 rounded-xl border text-left transition-all space-y-0.5',
                                form.status === 'active'
                                    ? 'bg-emerald-600/20 border-emerald-500 shadow-md'
                                    : 'bg-slate-900/60 border-slate-700 hover:border-slate-600'
                            ]"
                        >
                            <span class="text-sm font-bold block" :class="form.status === 'active' ? 'text-emerald-300' : 'text-white'">🟢 Aktif Dijual</span>
                            <span class="text-[11px] text-slate-400 block">Tampil di katalog publik</span>
                        </button>

                        <button type="button" @click="form.status = 'sold'"
                            :class="[
                                'p-3.5 rounded-xl border text-left transition-all space-y-0.5',
                                form.status === 'sold'
                                    ? 'bg-blue-600/20 border-blue-500 shadow-md'
                                    : 'bg-slate-900/60 border-slate-700 hover:border-slate-600'
                            ]"
                        >
                            <span class="text-sm font-bold block" :class="form.status === 'sold' ? 'text-blue-300' : 'text-white'">🔵 Terjual</span>
                            <span class="text-[11px] text-slate-400 block">Transaksi COD selesai</span>
                        </button>

                        <button type="button" @click="form.status = 'inactive'"
                            :class="[
                                'p-3.5 rounded-xl border text-left transition-all space-y-0.5',
                                form.status === 'inactive'
                                    ? 'bg-slate-700/50 border-slate-500 shadow-md'
                                    : 'bg-slate-900/60 border-slate-700 hover:border-slate-600'
                            ]"
                        >
                            <span class="text-sm font-bold block" :class="form.status === 'inactive' ? 'text-slate-300' : 'text-white'">⚪ Nonaktif</span>
                            <span class="text-[11px] text-slate-400 block">Disembunyikan dari publik</span>
                        </button>
                    </div>
                    <p v-if="form.errors.status" class="text-xs text-rose-400">{{ form.errors.status }}</p>
                </div>

                <!-- ══ KARTU 1: Foto Produk ═══════════════════════════════════ -->
                <div class="bg-slate-800 rounded-2xl border border-slate-700/70 p-5 sm:p-6 shadow-lg space-y-4">
                    <h2 class="text-sm font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                        Foto Produk
                    </h2>

                    <div class="flex flex-col sm:flex-row gap-5 items-start">
                        <!-- Preview box -->
                        <div class="relative w-32 h-32 sm:w-36 sm:h-36 rounded-2xl bg-slate-900 border-2 overflow-hidden shrink-0 flex items-center justify-center"
                             :class="displayImage ? 'border-slate-700' : 'border-dashed border-slate-700'">
                            <img v-if="displayImage" :src="displayImage" class="w-full h-full object-cover" alt="Preview" />
                            <div v-else class="text-center text-slate-600 p-3">
                                <svg class="w-10 h-10 mx-auto mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                                <span class="text-xs">Tidak ada foto</span>
                            </div>
                            <!-- Hapus foto baru (kembali ke lama) -->
                            <button v-if="previewUrl" type="button" @click="clearNewImage"
                                class="absolute top-1.5 right-1.5 w-6 h-6 bg-rose-600 hover:bg-rose-500 text-white rounded-full flex items-center justify-center text-xs shadow transition-colors"
                                title="Batalkan ganti foto"
                            >✕</button>
                            <!-- Label "baru" jika preview baru -->
                            <span v-if="previewUrl" class="absolute bottom-1.5 left-1.5 text-[9px] bg-indigo-600 text-white px-1.5 py-0.5 rounded font-bold uppercase">Foto Baru</span>
                        </div>

                        <!-- Instruksi + tombol -->
                        <div class="flex-1 space-y-3">
                            <div>
                                <p class="text-sm font-semibold text-white">
                                    {{ previewUrl ? 'Foto baru dipilih — siap diganti' : 'Foto saat ini ditampilkan' }}
                                </p>
                                <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                    Biarkan kosong untuk tidak mengganti foto.<br>
                                    Format: JPG, PNG, WebP · Maks. 2 MB
                                </p>
                            </div>

                            <label class="inline-flex items-center gap-2 px-4 py-2 bg-slate-700 hover:bg-slate-600 border border-slate-600 text-white text-xs font-semibold rounded-xl cursor-pointer transition-colors">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                {{ displayImage ? 'Ganti Foto' : 'Pilih Foto' }}
                                <input type="file" accept="image/jpeg,image/png,image/jpg,image/webp" @change="onFileChange" class="hidden" />
                            </label>

                            <p v-if="form.errors.image" class="text-xs text-rose-400">{{ form.errors.image }}</p>
                        </div>
                    </div>
                </div>

                <!-- ══ KARTU 2: Detail Sparepart ══════════════════════════════ -->
                <div class="bg-slate-800 rounded-2xl border border-slate-700/70 p-5 sm:p-6 shadow-lg space-y-5">
                    <h2 class="text-sm font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        Detail Sparepart
                    </h2>

                    <!-- Nama -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-300">Nama Suku Cadang <span class="text-rose-400">*</span></label>
                        <input v-model="form.name" type="text"
                            placeholder="Contoh: LCD iPhone 13 Original OLED..."
                            class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors"
                        />
                        <p v-if="form.errors.name" class="text-xs text-rose-400">{{ form.errors.name }}</p>
                    </div>

                    <!-- Brand + Kategori -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-300">Merek HP (Brand)</label>
                            <select v-model="form.brand_id"
                                class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors appearance-none"
                            >
                                <option value="">— Pilih Merek HP —</option>
                                <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
                            </select>
                            <p v-if="form.errors.brand_id" class="text-xs text-rose-400">{{ form.errors.brand_id }}</p>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-300">Kategori Komponen</label>
                            <select v-model="form.category_id"
                                class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors appearance-none"
                            >
                                <option value="">— Pilih Kategori —</option>
                                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.icon }} {{ c.name }}</option>
                            </select>
                            <p v-if="form.errors.category_id" class="text-xs text-rose-400">{{ form.errors.category_id }}</p>
                        </div>
                    </div>

                    <!-- Kondisi -->
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-slate-300">Kondisi Fisik <span class="text-rose-400">*</span></label>
                        <div class="grid grid-cols-2 gap-3">
                            <button type="button" @click="form.condition = 'new'"
                                :class="[
                                    'py-3 px-4 rounded-xl text-sm font-bold border transition-all flex items-center gap-2',
                                    form.condition === 'new'
                                        ? 'bg-emerald-600/20 text-emerald-300 border-emerald-500 shadow-md'
                                        : 'bg-slate-900/60 text-slate-400 border-slate-700 hover:text-white hover:border-slate-600'
                                ]"
                            >
                                <span :class="['w-3 h-3 rounded-full border-2 flex-shrink-0', form.condition === 'new' ? 'bg-emerald-400 border-emerald-400' : 'border-slate-500']"></span>
                                BARU (OEM / Ori Baru)
                            </button>
                            <button type="button" @click="form.condition = 'used'"
                                :class="[
                                    'py-3 px-4 rounded-xl text-sm font-bold border transition-all flex items-center gap-2',
                                    form.condition === 'used'
                                        ? 'bg-amber-600/20 text-amber-300 border-amber-500 shadow-md'
                                        : 'bg-slate-900/60 text-slate-400 border-slate-700 hover:text-white hover:border-slate-600'
                                ]"
                            >
                                <span :class="['w-3 h-3 rounded-full border-2 flex-shrink-0', form.condition === 'used' ? 'bg-amber-400 border-amber-400' : 'border-slate-500']"></span>
                                BEKAS (Cabutan)
                            </button>
                        </div>
                        <p v-if="form.errors.condition" class="text-xs text-rose-400">{{ form.errors.condition }}</p>
                    </div>

                    <!-- Harga + Lokasi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-300">Harga Tunai COD <span class="text-rose-400">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-bold pointer-events-none">Rp</span>
                                <input v-model="form.price" type="number" min="0" step="1000"
                                    class="w-full bg-slate-900/80 border border-slate-700 rounded-xl pl-9 pr-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors"
                                />
                            </div>
                            <p v-if="priceDisplay" class="text-xs text-indigo-400 font-semibold">≈ {{ priceDisplay }}</p>
                            <p v-if="form.errors.price" class="text-xs text-rose-400">{{ form.errors.price }}</p>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-300">Area Lokasi COD</label>
                            <div class="relative">
                                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                <input v-model="form.location_area" type="text"
                                    placeholder="ITC Roxy, Jakarta Pusat"
                                    class="w-full bg-slate-900/80 border border-slate-700 rounded-xl pl-10 pr-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors"
                                />
                            </div>
                            <p v-if="form.errors.location_area" class="text-xs text-rose-400">{{ form.errors.location_area }}</p>
                        </div>
                    </div>
                </div>

                <!-- ══ KARTU 3: Deskripsi ══════════════════════════════════════ -->
                <div class="bg-slate-800 rounded-2xl border border-slate-700/70 p-5 sm:p-6 shadow-lg space-y-4">
                    <h2 class="text-sm font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        Deskripsi & Catatan Kondisi
                    </h2>
                    <div class="space-y-1.5">
                        <textarea v-model="form.description" rows="4"
                            placeholder="Jelaskan kondisi fisik secara jujur..."
                            class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors leading-relaxed resize-none"
                        ></textarea>
                        <div class="flex justify-between items-center">
                            <p v-if="form.errors.description" class="text-xs text-rose-400">{{ form.errors.description }}</p>
                            <span class="text-xs text-slate-500 ml-auto">{{ (form.description || '').length }} / 3000</span>
                        </div>
                    </div>
                </div>

                <!-- ══ TOMBOL AKSI ════════════════════════════════════════════ -->
                <div class="flex items-center justify-end gap-3 pb-6">
                    <Link href="/seller/products"
                        class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-sm font-semibold border border-slate-700 transition-colors"
                    >Batal</Link>

                    <button type="submit" :disabled="form.processing"
                        class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 disabled:opacity-60 text-white text-sm font-bold shadow-lg shadow-indigo-600/30 transition-all"
                    >
                        <svg v-if="form.processing" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                        <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v14a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </button>
                </div>

            </form>
        </div>
    </main>

</div>
</template>
