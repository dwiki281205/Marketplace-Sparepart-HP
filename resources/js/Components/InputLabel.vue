<script setup>
import { inject } from 'vue';

defineProps({
    value: {
        type: String,
    },
});

const isDark = inject('isDarkTheme', false);
</script>

<template>
    <label
        :class="
            isDark
                ? 'block text-sm font-semibold text-slate-100'
                : 'block text-sm font-medium text-gray-700'
        "
    >
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>
