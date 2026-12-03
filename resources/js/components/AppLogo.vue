<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CloudUpload } from '@lucide/vue';

const name = usePage().props.name;
</script>

<template>
    <span class="logo-mark" aria-hidden="true">
        <CloudUpload class="size-3.5" />
    </span>
    <span class="nav-label text-[15px] font-medium text-ink">{{ name }}</span>
</template>
