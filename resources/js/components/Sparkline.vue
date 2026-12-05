<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{ values: number[]; width?: number; height?: number }>(),
    { width: 64, height: 22 },
);

const gap = 2;
const peak = computed(() => Math.max(1, ...props.values));
const barWidth = computed(
    () => (props.width - gap * (props.values.length - 1)) / props.values.length,
);
const total = computed(() =>
    props.values.reduce((sum, value) => sum + value, 0),
);
</script>

<template>
    <svg
        :width="width"
        :height="height"
        :viewBox="`0 0 ${width} ${height}`"
        role="img"
        :aria-label="`${total} downloads in the last ${values.length} days`"
        class="sparkline"
    >
        <rect
            v-for="(value, index) in values"
            :key="index"
            :x="index * (barWidth + gap)"
            :y="height - Math.max(2, (value / peak) * height)"
            :width="barWidth"
            :height="Math.max(2, (value / peak) * height)"
            rx="1.5"
            :class="value > 0 ? 'fill-brand' : 'fill-line'"
            :style="{ animationDelay: `${index * 45}ms` }"
        />
    </svg>
</template>
