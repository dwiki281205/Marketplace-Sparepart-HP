<script setup>
import { inject } from 'vue';

defineProps({
    message: {
        type: String,
    },
});

const isDark = inject('isDarkTheme', false);
</script>

<template>
    <div v-show="message">
        <p :class="isDark ? 'text-sm font-medium text-rose-400' : 'text-sm text-red-600'">
            {{ message }}
        </p>
    </div>
</template>
