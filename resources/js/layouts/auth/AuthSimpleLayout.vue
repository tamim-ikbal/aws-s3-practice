<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CloudUpload } from '@lucide/vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="canvas flex min-h-svh flex-col items-center justify-center gap-6 border-0 p-4 md:p-10"
    >
        <div class="stagger w-full max-w-sm">
            <Link
                :href="home()"
                class="press mx-auto mb-5 flex w-fit items-center gap-2"
            >
                <span class="logo-mark" aria-hidden="true">
                    <CloudUpload class="size-3.5" />
                </span>
                <span class="text-[15px] font-medium text-ink">{{
                    $page.props.name
                }}</span>
            </Link>

            <div class="raised">
                <div class="px-3 pt-2 pb-3 text-center">
                    <h1 class="section-title">{{ title }}</h1>
                    <p v-if="description" class="mt-1 text-[13px] text-ink-2">
                        {{ description }}
                    </p>
                </div>
                <div class="well p-5">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
