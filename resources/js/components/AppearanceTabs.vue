<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: Sun, label: 'Light' },
    { value: 'dark', Icon: Moon, label: 'Dark' },
    { value: 'system', Icon: Monitor, label: 'System' },
] as const;
</script>

<template>
    <div class="seg" role="radiogroup" aria-label="Appearance">
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            type="button"
            role="radio"
            class="seg-item press"
            :aria-checked="appearance === value"
            @click="updateAppearance(value)"
        >
            <component :is="Icon" class="size-4" />
            {{ label }}
        </button>
    </div>
</template>
