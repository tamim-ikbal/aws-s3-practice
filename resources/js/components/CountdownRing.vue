<script setup lang="ts">
import { computed, watch } from 'vue';
import { useNow } from '@/composables/useNow';
import { formatCountdown } from '@/lib/format';

const props = withDefaults(
    defineProps<{
        startsAt: string | null;
        endsAt: string;
        size?: number;
        stroke?: number;
        showLabel?: boolean;
    }>(),
    { size: 28, stroke: 3, showLabel: true },
);

const emit = defineEmits<{ expired: [] }>();

const now = useNow();

const endsAtMs = computed(() => new Date(props.endsAt).getTime());
const remainingMs = computed(() => Math.max(0, endsAtMs.value - now.value));

watch(remainingMs, (remaining, previous) => {
    if (remaining === 0 && previous > 0) {
        emit('expired');
    }
});

/** Share of the link's lifetime that is still left, from 1 down to 0. */
const fraction = computed(() => {
    const startsAtMs = props.startsAt
        ? new Date(props.startsAt).getTime()
        : endsAtMs.value - 86_400_000;
    const lifetime = Math.max(1, endsAtMs.value - startsAtMs);

    return Math.min(1, remainingMs.value / lifetime);
});

const tone = computed(() => {
    if (remainingMs.value === 0) {
        return 'var(--ink-3)';
    }

    if (fraction.value < 0.1 || remainingMs.value < 3_600_000) {
        return 'var(--bad)';
    }

    if (fraction.value < 0.33) {
        return 'var(--warn)';
    }

    return 'var(--ok)';
});

const radius = computed(() => (props.size - props.stroke) / 2);
const circumference = computed(() => 2 * Math.PI * radius.value);
const isUrgent = computed(
    () => remainingMs.value > 0 && remainingMs.value < 60_000,
);
</script>

<template>
    <span class="countdown" :class="{ 'is-urgent': isUrgent }">
        <svg
            :width="size"
            :height="size"
            :viewBox="`0 0 ${size} ${size}`"
            class="-rotate-90"
            aria-hidden="true"
        >
            <circle
                :cx="size / 2"
                :cy="size / 2"
                :r="radius"
                fill="none"
                :stroke-width="stroke"
                class="stroke-line"
            />
            <circle
                :cx="size / 2"
                :cy="size / 2"
                :r="radius"
                fill="none"
                :stroke="tone"
                :stroke-width="stroke"
                stroke-linecap="round"
                :stroke-dasharray="circumference"
                :stroke-dashoffset="circumference * (1 - fraction)"
                class="countdown-arc"
            />
        </svg>
        <span
            v-if="showLabel"
            class="num countdown-label"
            :style="{ color: tone }"
        >
            {{ remainingMs === 0 ? 'Expired' : formatCountdown(remainingMs) }}
        </span>
        <slot />
    </span>
</template>
