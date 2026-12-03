<script setup lang="ts">
import type { DurationOption } from '@/types';

defineProps<{
    options: DurationOption[];
    name?: string;
    id?: string;
}>();

const model = defineModel<string>();
</script>

<template>
    <select
        :id="id"
        v-model="model"
        :name="name ?? 'duration'"
        class="control w-auto cursor-pointer pr-8"
    >
        <option
            v-for="option in options"
            :key="option.value"
            :value="option.value"
        >
            {{ option.label }}
        </option>
    </select>
</template>
