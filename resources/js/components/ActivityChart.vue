<script setup lang="ts">
import { computed, ref } from 'vue';

type Day = { date: string; count: number };

const props = defineProps<{ days: Day[] }>();

const width = 600;
const height = 160;
const padTop = 14;
const hovered = ref<number | null>(null);

const peak = computed(() => Math.max(1, ...props.days.map((day) => day.count)));

const points = computed(() =>
    props.days.map((day, index) => ({
        x: (index / Math.max(1, props.days.length - 1)) * width,
        y: height - (day.count / peak.value) * (height - padTop),
    })),
);

/** A smooth curve through every point (Catmull-Rom turned into cubic Béziers). */
const linePath = computed(() => {
    const list = points.value;

    if (list.length === 0) {
        return '';
    }

    let path = `M ${list[0].x} ${list[0].y}`;

    for (let index = 0; index < list.length - 1; index++) {
        const previous = list[index - 1] ?? list[index];
        const current = list[index];
        const next = list[index + 1];
        const after = list[index + 2] ?? next;
        const c1x = current.x + (next.x - previous.x) / 6;
        const c1y = Math.min(height, current.y + (next.y - previous.y) / 6);
        const c2x = next.x - (after.x - current.x) / 6;
        const c2y = Math.min(height, next.y - (after.y - current.y) / 6);
        path += ` C ${c1x} ${c1y}, ${c2x} ${c2y}, ${next.x} ${next.y}`;
    }

    return path;
});

const areaPath = computed(
    () => `${linePath.value} L ${width} ${height} L 0 ${height} Z`,
);

const total = computed(() =>
    props.days.reduce((sum, day) => sum + day.count, 0),
);

const bestDay = computed(() =>
    props.days.reduce<Day | null>(
        (best, day) =>
            day.count > 0 && (!best || day.count >= best.count) ? day : best,
        null,
    ),
);

function dayLabel(date: string, style: 'short' | 'long' = 'short'): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        weekday: style === 'long' ? 'long' : undefined,
        month: 'short',
        day: 'numeric',
    });
}

function onPointerMove(event: PointerEvent): void {
    const bounds = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const ratio = (event.clientX - bounds.left) / bounds.width;
    hovered.value = Math.round(
        Math.min(1, Math.max(0, ratio)) * (props.days.length - 1),
    );
}

const hoveredPoint = computed(() =>
    hovered.value === null
        ? null
        : {
              ...points.value[hovered.value],
              day: props.days[hovered.value],
          },
);
</script>

<template>
    <div class="activity">
        <div class="activity-summary">
            <div>
                <div class="figure num">{{ total.toLocaleString() }}</div>
                <div class="stat-fact">
                    downloads in the last {{ days.length }} days
                </div>
            </div>
            <div v-if="bestDay" class="text-right">
                <div class="text-[13px] font-medium text-ink">
                    {{ dayLabel(bestDay.date, 'long') }}
                </div>
                <div class="stat-fact">
                    Best day · {{ bestDay.count.toLocaleString() }}
                    {{ bestDay.count === 1 ? 'download' : 'downloads' }}
                </div>
            </div>
        </div>

        <div
            class="activity-plot"
            @pointermove="onPointerMove"
            @pointerleave="hovered = null"
        >
            <svg
                :viewBox="`0 0 ${width} ${height}`"
                preserveAspectRatio="none"
                class="h-full w-full overflow-visible"
                role="img"
                :aria-label="`${total} downloads in the last ${days.length} days`"
            >
                <defs>
                    <linearGradient
                        id="activity-fill"
                        x1="0"
                        y1="0"
                        x2="0"
                        y2="1"
                    >
                        <stop
                            offset="0%"
                            stop-color="var(--p)"
                            stop-opacity="0.28"
                        />
                        <stop
                            offset="100%"
                            stop-color="var(--p)"
                            stop-opacity="0"
                        />
                    </linearGradient>
                </defs>
                <line
                    v-for="row in 3"
                    :key="row"
                    x1="0"
                    :x2="width"
                    :y1="padTop + ((height - padTop) / 3) * (row - 1)"
                    :y2="padTop + ((height - padTop) / 3) * (row - 1)"
                    class="stroke-line"
                    stroke-dasharray="3 5"
                    vector-effect="non-scaling-stroke"
                />
                <path
                    :d="areaPath"
                    fill="url(#activity-fill)"
                    class="activity-area"
                />
                <path
                    :d="linePath"
                    fill="none"
                    stroke="var(--p)"
                    stroke-width="2.25"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    vector-effect="non-scaling-stroke"
                    pathLength="1"
                    class="activity-line"
                />
                <line
                    v-if="hoveredPoint"
                    :x1="hoveredPoint.x"
                    :x2="hoveredPoint.x"
                    :y1="0"
                    :y2="height"
                    class="stroke-chip-edge"
                    vector-effect="non-scaling-stroke"
                />
            </svg>

            <template v-if="hoveredPoint">
                <span
                    class="activity-dot"
                    :style="{
                        left: `${(hoveredPoint.x / width) * 100}%`,
                        top: `${(hoveredPoint.y / height) * 100}%`,
                    }"
                />
                <div
                    class="activity-tip"
                    :style="{
                        left: `clamp(4.5rem, ${(hoveredPoint.x / width) * 100}%, calc(100% - 4.5rem))`,
                    }"
                >
                    <b class="num">{{
                        hoveredPoint.day.count.toLocaleString()
                    }}</b>
                    {{
                        hoveredPoint.day.count === 1 ? 'download' : 'downloads'
                    }}
                    <span>{{ dayLabel(hoveredPoint.day.date) }}</span>
                </div>
            </template>
        </div>

        <div class="activity-axis">
            <span>{{ dayLabel(days[0].date) }}</span>
            <span>Today</span>
        </div>
    </div>
</template>
