<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Download, FileUp, Files, HardDrive, Link2 } from '@lucide/vue';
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
}>();

const cards = [
    {
        title: 'Files',
        icon: Files,
        value: props.stats.files.toLocaleString(),
        fact: 'Uploaded and ready to share',
    },
    {
        title: 'Storage used',
        icon: HardDrive,
        value: formatBytes(props.stats.storageBytes),
        fact: 'Across all of your files',
    },
    {
        title: 'Active share links',
        icon: Link2,
        value: props.stats.activeLinks.toLocaleString(),
        fact: 'Links that have not expired',
    },
    {
        title: 'Downloads',
        icon: Download,
        value: props.stats.downloads.toLocaleString(),
        fact: 'Through all share links',
    },
];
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
                    <div class="figure">{{ card.value }}</div>
                    <div class="stat-fact">{{ card.fact }}</div>
                </div>
            </div>
        </div>
    </div>
</template>
