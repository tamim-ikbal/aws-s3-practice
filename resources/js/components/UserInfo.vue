<script setup lang="ts">
import { computed } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';

type Props = {
    user: User;
    showEmail?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
});

const { getInitials } = useInitials();

const showAvatar = computed(
    () => props.user.avatar && props.user.avatar !== '',
);
</script>

<template>
    <Avatar class="size-7 shrink-0 overflow-hidden rounded-lg">
        <AvatarImage v-if="showAvatar" :src="user.avatar!" :alt="user.name" />
        <AvatarFallback class="rounded-lg">
            {{ getInitials(user.name) }}
        </AvatarFallback>
    </Avatar>

    <div class="nav-label grid flex-1 text-left leading-tight">
        <span class="truncate text-[13px] font-medium text-ink">{{
            user.name
        }}</span>
        <span v-if="showEmail" class="truncate text-xs text-ink-2">{{
            user.email
        }}</span>
    </div>
</template>
