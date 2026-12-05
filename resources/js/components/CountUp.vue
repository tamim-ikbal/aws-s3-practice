<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        value: number;
        duration?: number;
        format?: (value: number) => string;
    }>(),
    {
        duration: 900,
        format: (value: number) => Math.round(value).toLocaleString(),
    },
);

const shown = ref(0);
let frame = 0;

/** Ease from the current number to the target, fast at first and gentle at the end. */
function animateTo(target: number): void {
    cancelAnimationFrame(frame);

    const from = shown.value;
    const startedAt = performance.now();
    const prefersReducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    if (prefersReducedMotion) {
        shown.value = target;

        return;
    }

    const step = (time: number) => {
        const progress = Math.min(1, (time - startedAt) / props.duration);
        const eased = 1 - Math.pow(1 - progress, 4);
        shown.value = from + (target - from) * eased;

        if (progress < 1) {
            frame = requestAnimationFrame(step);
        }
    };

    frame = requestAnimationFrame(step);
}

onMounted(() => animateTo(props.value));
watch(
    () => props.value,
    (value) => animateTo(value),
);
</script>

<template>
    <span class="num">{{ format(shown) }}</span>
</template>
