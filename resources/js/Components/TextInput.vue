<script setup>
import { inject, onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const isDark = inject('isDarkTheme', false);
const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        :class="
            isDark
                ? 'rounded-xl border border-slate-700 bg-slate-900 text-slate-100 placeholder-slate-500 shadow-sm focus:border-indigo-500 focus:ring-indigo-500'
                : 'rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500'
        "
        v-model="model"
        ref="input"
    />
</template>
