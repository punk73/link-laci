<script setup>
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import ToastHost from '../Components/ToastHost.vue';
import { toast } from '../composables/useToast';
import { clearDeviceToken, saveDeviceToken } from '../lib/device';

const page = usePage();

// Flash data from the server: toasts and the one-time device-token handoff.
watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;
        if (flash.toast) toast(flash.toast);
        if (flash.device_token) saveDeviceToken(flash.device_token);
        if (flash.clear_device_token) clearDeviceToken();
    },
    { immediate: true },
);
</script>

<template>
    <div class="mx-auto flex min-h-dvh max-w-[480px] flex-col bg-page">
        <slot />
    </div>
    <ToastHost />
</template>
