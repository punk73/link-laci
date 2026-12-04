<script setup>
import { useToastState } from '../composables/useToast';
import Icon from './Icon.vue';

const toast = useToastState();
</script>

<template>
    <div
        class="pointer-events-none fixed inset-x-0 bottom-28 z-50 mx-auto flex max-w-[480px] justify-center px-5"
        role="status"
        aria-live="polite"
    >
        <Transition
            enter-from-class="opacity-0 translate-y-2"
            leave-to-class="opacity-0"
            enter-active-class="transition duration-150"
            leave-active-class="transition duration-150"
        >
            <div
                v-if="toast.text"
                :key="toast.id"
                class="flex w-full items-center gap-2.5 rounded-xl bg-ink px-3.5 py-3 text-[13px] text-white shadow-lg"
            >
                <Icon
                    :name="toast.kind === 'error' ? 'close' : 'check'"
                    :size="18"
                    :stroke="2.5"
                    :class="toast.kind === 'error' ? 'text-[#FFB4A8]' : 'text-[#7FE0C6]'"
                />
                <span>{{ toast.text }}</span>
            </div>
        </Transition>
    </div>
</template>
