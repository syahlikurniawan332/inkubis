<script setup>
import { computed } from 'vue';

const props = defineProps({
    labels: { type: Array, default: () => [] },
    series: { type: Array, default: () => [] },
    valueFormat: { type: String, default: 'number' },
    suffix: { type: String, default: '' },
});

const width = 760;
const height = 280;
const plot = { left: 76, right: 24, top: 24, bottom: 58 };
const plotWidth = width - plot.left - plot.right;
const plotHeight = height - plot.top - plot.bottom;

const numericValues = computed(() => props.series
    .flatMap(dataset => dataset.values ?? [])
    .filter(value => value !== null && value !== undefined && Number.isFinite(Number(value)))
    .map(Number));

const maxValue = computed(() => {
    const maximum = Math.max(0, ...numericValues.value);
    if (maximum === 0) return 1;
    const magnitude = 10 ** Math.floor(Math.log10(maximum));
    return Math.ceil(maximum / magnitude) * magnitude;
});

const ticks = computed(() => Array.from({ length: 5 }, (_, index) => ({
    value: (maxValue.value / 4) * (4 - index),
    y: plot.top + (plotHeight / 4) * index,
})));

const xPosition = index => props.labels.length <= 1
    ? plot.left + (plotWidth / 2)
    : plot.left + (plotWidth * index / (props.labels.length - 1));
const yPosition = value => plot.top + plotHeight - ((Number(value) / maxValue.value) * plotHeight);
const validValue = value => value !== null && value !== undefined && Number.isFinite(Number(value));

const chartSeries = computed(() => props.series.map(dataset => {
    const points = (dataset.values ?? []).map((value, index) => validValue(value)
        ? { x: xPosition(index), y: yPosition(value), value: Number(value), index }
        : null);
    const segments = [];
    let current = [];

    points.forEach(point => {
        if (point) current.push(point);
        else if (current.length) {
            segments.push(current);
            current = [];
        }
    });
    if (current.length) segments.push(current);

    return {
        ...dataset,
        points: points.filter(Boolean),
        paths: segments.map(segment => segment.map((point, index) => `${index ? 'L' : 'M'} ${point.x} ${point.y}`).join(' ')),
    };
}));

const labelStep = computed(() => Math.max(1, Math.ceil(props.labels.length / 6)));
const showLabel = index => index === 0 || index === props.labels.length - 1 || index % labelStep.value === 0;
const shortLabel = label => String(label ?? '').length > 18 ? `${String(label).slice(0, 16)}…` : String(label ?? '');

function formatValue(value, compact = false) {
    const number = Number(value ?? 0);
    if (props.valueFormat === 'currency') {
        if (compact && Math.abs(number) >= 1_000_000_000) return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(number / 1_000_000_000)} M`;
        if (compact && Math.abs(number) >= 1_000_000) return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(number / 1_000_000)} jt`;
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(number);
    }

    const formatted = new Intl.NumberFormat('id-ID', {
        notation: compact && Math.abs(number) >= 1000 ? 'compact' : 'standard',
        maximumFractionDigits: 1,
    }).format(number);
    return props.suffix ? `${formatted} ${props.suffix}` : formatted;
}
</script>

<template>
    <div>
        <div class="mb-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-bold text-slate-600">
            <div v-for="dataset in series" :key="dataset.label" class="flex items-center gap-2">
                <span class="h-2.5 w-7 rounded-full" :style="{ backgroundColor: dataset.color }" />
                <span>{{ dataset.label }}</span>
            </div>
        </div>

        <div class="w-full overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 sm:p-4">
            <svg class="block h-auto w-full" :viewBox="`0 0 ${width} ${height}`" role="img" aria-label="Grafik garis perkembangan laporan">
                <g v-for="tick in ticks" :key="tick.y">
                    <line :x1="plot.left" :x2="width - plot.right" :y1="tick.y" :y2="tick.y" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4 5" />
                    <text :x="plot.left - 10" :y="tick.y + 4" text-anchor="end" class="fill-slate-400 text-[11px]">{{ formatValue(tick.value, true) }}</text>
                </g>

                <line :x1="plot.left" :x2="width - plot.right" :y1="plot.top + plotHeight" :y2="plot.top + plotHeight" stroke="#cbd5e1" stroke-width="1.5" />

                <g v-for="(label, index) in labels" :key="`${label}-${index}`">
                    <line :x1="xPosition(index)" :x2="xPosition(index)" :y1="plot.top + plotHeight" :y2="plot.top + plotHeight + 5" stroke="#94a3b8" />
                    <text v-if="showLabel(index)" :x="xPosition(index)" :y="height - 22" text-anchor="middle" class="fill-slate-500 text-[11px]">{{ shortLabel(label) }}</text>
                </g>

                <g v-for="dataset in chartSeries" :key="dataset.label">
                    <path v-for="(path, index) in dataset.paths" :key="index" :d="path" fill="none" :stroke="dataset.color" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
                    <circle v-for="point in dataset.points" :key="point.index" :cx="point.x" :cy="point.y" r="5" fill="white" :stroke="dataset.color" stroke-width="3">
                        <title>{{ labels[point.index] }} · {{ dataset.label }}: {{ formatValue(point.value) }}</title>
                    </circle>
                </g>
            </svg>
        </div>
    </div>
</template>
