<script setup>
defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
});
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label :for="id" class="text-xs font-semibold text-[#444]">{{ label }}</label>
        <slot />
        <span v-if="error" :id="`${id}-error`" class="text-xs font-medium text-err-ink">{{ error }}</span>
        <span v-else-if="hint" class="text-[11px] text-muted">{{ hint }}</span>
    </div>
</template>
