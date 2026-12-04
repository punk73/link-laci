<script setup>
import { ref, watch } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({
    src: { type: String, default: null },
    size: { type: Number, default: 64 },
    seed: { type: Number, default: 0 },
});

// Soft tints for products without a photo (from the mockup palette).
const tints = [
    ['#E3F1EC', '#0E7C66'],
    ['#F4ECE2', '#8A5A2B'],
    ['#E6EEF8', '#2F5BD3'],
    ['#F3E8F6', '#7A3FC4'],
    ['#FCEBDF', '#C2410C'],
];
const broken = ref(false);
watch(() => props.src, () => (broken.value = false));
</script>

<template>
    <div
        class="flex flex-none items-center justify-center overflow-hidden rounded-xl"
        :style="{
            width: size + 'px',
            height: size + 'px',
            background: src && !broken ? '#fff' : tints[seed % tints.length][0],
            color: tints[seed % tints.length][1],
        }"
    >
        <img
            v-if="src && !broken"
            :src="src"
            alt=""
            loading="lazy"
            referrerpolicy="no-referrer"
            class="h-full w-full object-cover"
            @error="broken = true"
        />
        <Icon v-else name="bag" :size="Math.round(size * 0.4)" :stroke="1.8" />
    </div>
</template>
