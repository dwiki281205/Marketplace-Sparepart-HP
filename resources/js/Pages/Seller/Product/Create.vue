<script setup>
import { ref, computed } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    categories: Array,
    brands:     Array,
})

// ── Form ──────────────────────────────────────────────────────────────────────
const form = useForm({
    name:          '',
    brand_id:      '',
    category_id:   '',
    price:         '',
    condition:     'used',          // default: bekas
    location_area: '',
    description:   '',
    image:         null,
})

// ── Preview gambar ─────────────────────────────────────────────────────────
const previewUrl = ref(null)

function onFileChange(e) {
    const file = e.target.files?.[0]
    if (!file) return
    form.image = file
    previewUrl.value = URL.createObjectURL(file)
}

function clearImage() {
    form.image = null
    previewUrl.value = null
}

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
    form.post('/seller/products', { forceFormData: true, preserveScroll: true })
}
</script>

<template>
<div class="min-h-screen bg-slate-900 text-white antialiased flex flex-col">

    <!-- ─── HEADER ────────────────────────────────────────────────────────── -->
    <header class="sticky top-0 z-40 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 shadow-md">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center gap-4">
            <Link href="/seller/products"
                class="shrink-0 p-2 -ml-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors flex items-center gap-1.5"
            >
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                <span class="text-sm font-semibold hidden sm:inline">Lapak Saya</span>
            </Link>
            <div class="h-5 w-px bg-slate-700 hidden sm:block"></div>
            <div>
                <h1 class="text-base sm:text-lg font-black text-white leading-tight">Pasang Iklan Baru</h1>
                <p class="text-[11px] text-indigo-400 font-semibold hidden sm:block">Jual Sparepart HP via COD</p>
            </div>
        </div>
    </header>

    <!-- ─── FORM ──────────────────────────────────────────────────────────── -->
    <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <div class="max-w-2xl mx-auto space-y-6">

            <form @submit.prevent="submit" enctype="multipart/form-data" class="space-y-6">

                <!-- ══ KARTU 1: Foto Produk ═══════════════════════════════════ -->
                <div class="bg-slate-800 rounded-2xl border border-slate-700/70 p-5 sm:p-6 shadow-lg space-y-4">
                    <h2 class="text-sm font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                        Foto Produk
                    </h2>

                    <!-- Upload area / preview -->
                    <div class="flex flex-col sm:flex-row gap-5 items-start">

                        <!-- Preview box -->
                        <div class="relative w-32 h-32 sm:w-36 sm:h-36 rounded-2xl bg-slate-900 border-2 border-dashed border-slate-700 overflow-hidden shrink-0 flex items-center justify-center group">
                            <img v-if="previewUrl" :src="previewUrl" class="w-full h-full object-cover" alt="Preview" />
                            <div v-else class="text-center text-slate-600 p-3">
                                <svg class="w-10 h-10 mx-auto mb-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                                <span class="text-xs">Belum ada foto</span>
                            </div>
                            <!-- Hapus preview -->
                            <button v-if="previewUrl" type="button" @click="clearImage"
                                class="absolute top-1.5 right-1.5 w-6 h-6 bg-rose-600 hover:bg-rose-500 text-white rounded-full flex items-center justify-center text-xs shadow transition-colors"
                                title="Hapus foto"
                            >✕</button>
                        </div>

                        <!-- Instruksi + tombol pilih -->
                        <div class="flex-1 space-y-3">
                            <div>
                                <p class="text-sm font-semibold text-white">Upload Foto Sparepart</p>
                                <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                    Foto asli fisik komponen dari jarak dekat. Pembeli bisa melihat kondisi soket & fleksibel sebelum memutuskan COD.
                                    <br>Format: JPG, PNG, WebP · Maks. 2 MB
                                </p>
                            </div>

                            <label class="inline-flex items-center gap-2 px-4 py-2 bg-slate-700 hover:bg-slate-600 border border-slate-600 text-white text-xs font-semibold rounded-xl cursor-pointer transition-colors">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Pilih Foto dari Perangkat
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
                        <label class="block text-xs font-semibold text-slate-300">
                            Nama Suku Cadang <span class="text-rose-400">*</span>
                        </label>
                        <input v-model="form.name" type="text"
                            placeholder="Contoh: LCD iPhone 13 Original OLED, Baterai Samsung S24 Ultra..."
                            class="w-full bg-slate-900/80 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors"
                        />
                        <p v-if="form.errors.name" class="text-xs text-rose-400">{{ form.errors.name }}</p>
                    </div>

                    <!-- Brand + Kategori (2 kolom) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Brand -->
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

                        <!-- Kategori -->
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
                        <label class="block text-xs font-semibold text-slate-300">
                            Kondisi Fisik <span class="text-rose-400">*</span>
                        </label>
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
                                <span>BARU (OEM / Ori Baru)</span>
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
                                <span>BEKAS (Cabutan / Copotan)</span>
                            </button>
                        </div>
                        <p v-if="form.errors.condition" class="text-xs text-rose-400">{{ form.errors.condition }}</p>
                    </div>

                    <!-- Harga + Lokasi (2 kolom) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Harga -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-300">
                                Harga Tunai COD <span class="text-rose-400">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-bold pointer-events-none">Rp</span>
                                <input v-model="form.price" type="number" min="0" step="1000"
                                    placeholder="150000"
                                    class="w-full bg-slate-900/80 border border-slate-700 rounded-xl pl-9 pr-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-colors"
                                />
                            </div>
                            <p v-if="priceDisplay" class="text-xs text-indigo-400 font-semibold">≈ {{ priceDisplay }}</p>
                            <p v-if="form.errors.price" class="text-xs text-rose-400">{{ form.errors.price }}</p>
                        </div>

                        <!-- Lokasi COD -->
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
                            placeholder="Jelaskan kondisi fisik secara jujur, misal: soket utuh, fleksibel mulus, sudah dites. Pembeli wajib cek langsung saat COD..."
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
                        <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        {{ form.processing ? 'Menyimpan...' : 'Tayangkan Iklan' }}
                    </button>
                </div>

            </form>
        </div>
    </main>

</div>
</template>
