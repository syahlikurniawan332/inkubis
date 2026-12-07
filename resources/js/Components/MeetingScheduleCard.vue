<script setup>
import { computed } from 'vue'

const props = defineProps({
  scheduledAt: { type: String, default: '' },
  location: { type: String, default: '' },
  notes: { type: String, default: '' },
  timeLabel: { type: String, default: 'Waktu pertemuan' },
  locationLabel: { type: String, default: 'Lokasi pertemuan' },
  linkLabel: { type: String, default: 'Buka tautan pertemuan' },
  compact: { type: Boolean, default: false },
  minimal: { type: Boolean, default: false },
})

const normalizedDate = computed(() => String(props.scheduledAt || '').replace(/\.(\d{3})\d*Z$/, '.$1Z'))
const formattedSchedule = computed(() => {
  if (!normalizedDate.value) return 'Waktu belum ditentukan'

  const date = new Date(normalizedDate.value)
  if (Number.isNaN(date.getTime())) return props.scheduledAt

  const dateText = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(date)
  const timeText = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  }).format(date)

  return `${dateText} • ${timeText} WIB`
})

const locationHref = computed(() => {
  const value = String(props.location || '').trim()
  if (!value) return ''

  const candidate = /^www\./i.test(value) ? `https://${value}` : value
  try {
    const url = new URL(candidate)
    return ['http:', 'https:'].includes(url.protocol) ? url.href : ''
  } catch {
    return ''
  }
})

const locationHost = computed(() => {
  if (!locationHref.value) return ''
  return new URL(locationHref.value).hostname.replace(/^www\./, '')
})
</script>

<template>
  <div v-if="minimal" class="divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="grid gap-1 px-4 py-3 sm:grid-cols-[150px_minmax(0,1fr)] sm:items-center">
      <p class="text-xs font-black uppercase tracking-wider text-slate-500">{{ timeLabel }}</p>
      <p class="text-sm font-black leading-6 text-slate-900">{{ formattedSchedule }}</p>
    </div>
    <div class="grid gap-2 px-4 py-3 sm:grid-cols-[150px_minmax(0,1fr)] sm:items-center">
      <p class="text-xs font-black uppercase tracking-wider text-slate-500">{{ locationLabel }}</p>
      <div class="min-w-0">
        <a v-if="locationHref" :href="locationHref" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-sm font-black text-sky-700 underline decoration-sky-300 underline-offset-4 transition hover:text-sky-900" :aria-label="`${linkLabel} di ${locationHost}`"><svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5h5v5m0-5-9 9m7 0v5H5V7h5" /></svg>{{ linkLabel }}</a>
        <p v-else class="break-words text-sm font-bold leading-6 text-slate-900">{{ location || 'Lokasi belum ditentukan' }}</p>
      </div>
    </div>
    <div v-if="notes" class="grid gap-1 px-4 py-3 sm:grid-cols-[150px_minmax(0,1fr)]">
      <p class="text-xs font-black uppercase tracking-wider text-slate-500">Catatan</p>
      <p class="whitespace-pre-wrap text-sm font-semibold leading-6 text-slate-700">{{ notes }}</p>
    </div>
  </div>

  <div v-else class="grid gap-3 sm:grid-cols-2">
    <section class="rounded-2xl border border-sky-100 bg-sky-50" :class="compact ? 'p-4' : 'p-5'">
      <div class="flex items-start gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-sky-700 shadow-sm">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
        </span>
        <div class="min-w-0">
          <p class="text-xs font-black uppercase tracking-wider text-sky-700">{{ timeLabel }}</p>
          <p class="mt-1.5 text-sm font-black leading-6 text-sky-950 sm:text-base">{{ formattedSchedule }}</p>
        </div>
      </div>
    </section>

    <section class="rounded-2xl border border-sky-100 bg-sky-50" :class="compact ? 'p-4' : 'p-5'">
      <div class="flex items-start gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-sky-700 shadow-sm">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Zm-8 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" /></svg>
        </span>
        <div class="min-w-0 flex-1">
          <p class="text-xs font-black uppercase tracking-wider text-sky-700">{{ locationLabel }}</p>
          <a
            v-if="locationHref"
            :href="locationHref"
            target="_blank"
            rel="noopener noreferrer"
            class="mt-2 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-center text-sm font-black text-white shadow-sm transition hover:bg-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:ring-offset-2"
            :aria-label="`${linkLabel} di ${locationHost}`"
          >
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5h5v5m0-5-9 9m7 0v5H5V7h5" /></svg>
            {{ linkLabel }}
          </a>
          <p v-if="locationHref" class="mt-2 truncate text-xs font-semibold text-sky-700">{{ locationHost }}</p>
          <p v-else class="mt-1.5 break-words text-sm font-black leading-6 text-sky-950 sm:text-base">{{ location || 'Lokasi belum ditentukan' }}</p>
        </div>
      </div>
    </section>

    <section v-if="notes" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2">
      <p class="text-xs font-black uppercase tracking-wider text-slate-500">Catatan dari Super Admin</p>
      <p class="mt-2 whitespace-pre-wrap text-sm font-semibold leading-6 text-slate-700">{{ notes }}</p>
    </section>
  </div>
</template>
