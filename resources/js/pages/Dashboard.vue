<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import {
    Activity,
    Download,
    FileUp,
    Files,
    HardDrive,
    Link2,
} from '@lucide/vue';
import { computed } from 'vue';
import ActivityChart from '@/components/ActivityChart.vue';
import CountUp from '@/components/CountUp.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { formatBytes } from '@/lib/format';
import { navigationPrefetch } from '@/lib/prefetch';
import { dashboard } from '@/routes';
import { index as filesIndex } from '@/routes/files';
import { index as shareLinksIndex } from '@/routes/share-links';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const props = defineProps<{
    stats: {
        files: number;
        storageBytes: number;
        activeLinks: number;
        downloads: number;
    };
    activity: { date: string; count: number }[];
}>();

/** Refresh the numbers every 10 seconds so new downloads show up on their own. */
usePoll(10_000, { only: ['stats', 'activity'] });

const cards = computed(() => [
    {
        title: 'Files',
        icon: Files,
        value: props.stats.files,
        format: undefined,
        fact: 'Uploaded and ready to share',
    },
    {
        title: 'Storage used',
        icon: HardDrive,
        value: props.stats.storageBytes,
        format: (bytes: number) => formatBytes(Math.round(bytes)),
        fact: 'Across all of your files',
    },
    {
        title: 'Active share links',
        icon: Link2,
        value: props.stats.activeLinks,
        format: undefined,
        fact: 'Links that have not expired',
    },
    {
        title: 'Downloads',
        icon: Download,
        value: props.stats.downloads,
        format: undefined,
        fact: 'Through all share links',
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <div class="page stagger">
        <div class="page-head">
            <Heading
                title="Dashboard"
                description="Your files and share links at a glance"
            />
            <div class="page-actions">
                <Button variant="outline" as-child>
                    <Link
                        :href="shareLinksIndex()"
                        :prefetch="navigationPrefetch"
                    >
                        <Link2 /> Share links
                    </Link>
                </Button>
                <Button as-child>
                    <Link :href="filesIndex()" :prefetch="navigationPrefetch"
                        ><FileUp /> Upload file</Link
                    >
                </Button>
            </div>
        </div>

        <div class="stats">
            <div v-for="card in cards" :key="card.title" class="raised">
                <div class="stat-head">
                    <span class="tile tile-24">
                        <component :is="card.icon" />
                    </span>
                    <span class="card-title">{{ card.title }}</span>
                </div>
                <div class="well stat-body">
                    <div class="figure">
                        <CountUp
                            :value="card.value"
                            v-bind="card.format ? { format: card.format } : {}"
                        />
                    </div>
                    <div class="stat-fact">{{ card.fact }}</div>
                </div>
            </div>
        </div>

        <div class="raised">
            <div class="card-head">
                <div class="flex items-center gap-2.5">
                    <span class="tile tile-24"><Activity /></span>
                    <span class="card-title">Download activity</span>
                </div>
                <span class="flex items-center gap-1.5 text-xs text-ink-2">
                    <span class="swatch s-ok" aria-hidden="true" />
                    Live from your share links
                </span>
            </div>
            <div class="well">
                <ActivityChart :days="activity" />
            </div>
        </div>
    </div>
</template>
