<script setup>
defineProps({
    requirements: { type: Array, default: () => [] },
    compact: { type: Boolean, default: false },
})
</script>

<template>
    <section class="rounded-2xl border border-blue-200 bg-blue-50/70" :class="compact ? 'p-4' : 'p-5 sm:p-6'">
        <p class="text-xs font-black uppercase tracking-[0.16em] text-blue-700">Panduan berkas</p>
        <h3 class="mt-1 text-lg font-black text-slate-900">Berkas yang perlu disiapkan</h3>
        <p class="mt-2 text-sm leading-6 text-slate-600">Gabungkan dokumen yang tersedia menjadi satu paket berkas. PDF lebih disarankan agar mudah diperiksa.</p>

        <ol class="mt-4 space-y-3">
            <li v-for="(item, index) in requirements" :key="item.title" class="flex gap-3 rounded-xl border border-blue-100 bg-white p-3.5">
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-black text-blue-800">{{ index + 1 }}</span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <strong class="text-sm font-black text-slate-900">{{ item.title }}</strong>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-black uppercase tracking-wide" :class="item.required ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-600'">{{ item.required ? 'Wajib' : 'Jika tersedia' }}</span>
                    </div>
                    <p class="mt-1 text-xs leading-5 text-slate-600">{{ item.description }}</p>
                </div>
            </li>
        </ol>

        <p class="mt-4 rounded-xl bg-amber-50 px-3.5 py-3 text-xs leading-5 text-amber-900 ring-1 ring-amber-200"><strong>Jaga privasi:</strong> jangan menyertakan KTP, kartu keluarga, rekening pribadi, atau dokumen pribadi lain kecuali diminta secara resmi oleh Super Admin.</p>
    </section>
</template>
