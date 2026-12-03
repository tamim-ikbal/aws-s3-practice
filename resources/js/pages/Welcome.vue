<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CloudUpload, Link2, ShieldCheck, Timer } from '@lucide/vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Button } from '@/components/ui/button';
import { navigationPrefetch } from '@/lib/prefetch';
import { dashboard, login, register } from '@/routes';

const features = [
    {
        icon: CloudUpload,
        title: 'Direct uploads',
        description: 'Files go straight from the browser to S3.',
    },
    {
        icon: Link2,
        title: 'Share links',
        description: 'Anyone with the link can download the file.',
    },
    {
        icon: Timer,
        title: 'Expiry you control',
        description: 'Pick 1 hour to 30 days, extend or delete any time.',
    },
    {
        icon: ShieldCheck,
        title: 'Team only',
        description: 'Only verified team email addresses can sign up.',
    },
];
</script>

<template>
    <Head title="Welcome" />

    <div class="canvas flex min-h-svh flex-col border-0">
        <header
            class="mx-auto flex h-14 w-full max-w-5xl items-center justify-between gap-3 px-4"
        >
            <div class="flex items-center gap-2">
                <span class="logo-mark" aria-hidden="true">
                    <CloudUpload class="size-3.5" />
                </span>
                <span class="text-[15px] font-medium text-ink">{{
                    $page.props.name
                }}</span>
            </div>
            <div class="flex items-center gap-2">
                <ThemeToggle />
                <Button v-if="$page.props.auth.user" as-child>
                    <Link :href="dashboard()" :prefetch="navigationPrefetch"
                        >Dashboard</Link
                    >
                </Button>
                <template v-else>
                    <Button variant="outline" as-child>
                        <Link :href="register()" :prefetch="navigationPrefetch"
                            >Register</Link
                        >
                    </Button>
                    <Button as-child>
                        <Link :href="login()" :prefetch="navigationPrefetch"
                            >Log in</Link
                        >
                    </Button>
                </template>
            </div>
        </header>

        <main
            class="stagger mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center gap-8 px-4 py-12"
        >
            <div class="max-w-xl">
                <span class="eyebrow">S3 file sharing</span>
                <h1 class="page-title mt-2">
                    Upload a file, share a link, set when it expires
                </h1>
                <p class="page-desc">
                    A small internal tool for sharing files from S3 with anyone
                    outside the team.
                </p>
            </div>

            <div class="raised">
                <div class="card-head">
                    <span class="card-title">What it does</span>
                </div>
                <div class="well grid gap-px p-2 sm:grid-cols-2">
                    <div
                        v-for="feature in features"
                        :key="feature.title"
                        class="flex gap-3 rounded-[10px] p-3"
                    >
                        <span class="tile tile-24">
                            <component :is="feature.icon" class="text-brand" />
                        </span>
                        <div>
                            <p class="card-title">{{ feature.title }}</p>
                            <p class="card-desc mt-0.5">
                                {{ feature.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
