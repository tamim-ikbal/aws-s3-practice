<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header v-if="variant === 'small'" class="space-y-0.5">
        <h2 class="section-title">{{ title }}</h2>
        <p v-if="description" class="text-[13px] text-ink-2">
            {{ description }}
        </p>
    </header>
    <header v-else>
        <h1 class="page-title">{{ title }}</h1>
        <p v-if="description" class="page-desc">{{ description }}</p>
    </header>
</template>
