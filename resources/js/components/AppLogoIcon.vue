<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 104" :class="className" v-bind="$attrs"><path d="M48 5 84 19v27c0 25-14.7 42.1-36 53C26.7 88.1 12 71 12 46V19L48 5Z" fill="#08122A" stroke="#D4A843" stroke-width="4" stroke-linejoin="round"/><path d="M33 72V31h17.5c10.5 0 16.5 5.1 16.5 13.7S61 58.5 50.5 58.5H33" fill="none" stroke="#D4A843" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/></svg>
</template>
