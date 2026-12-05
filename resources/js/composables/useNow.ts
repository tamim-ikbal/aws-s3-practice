import { onBeforeUnmount, onMounted, readonly, ref } from 'vue';
import type { Ref } from 'vue';

const now = ref(Date.now());
let subscribers = 0;
let timer: ReturnType<typeof setInterval> | undefined;

/**
 * A clock that ticks once per second. Every component shares one timer,
 * so a table of countdowns stays cheap.
 */
export function useNow(): Readonly<Ref<number>> {
    onMounted(() => {
        now.value = Date.now();
        subscribers++;

        if (timer === undefined) {
            timer = setInterval(() => (now.value = Date.now()), 1000);
        }
    });

    onBeforeUnmount(() => {
        subscribers--;

        if (subscribers === 0 && timer !== undefined) {
            clearInterval(timer);
            timer = undefined;
        }
    });

    return readonly(now);
}
