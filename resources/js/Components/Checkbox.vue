<script setup>
import { computed, inject } from 'vue';

const emit = defineEmits(['update:checked']);

const props = defineProps({
    checked: {
        type: [Array, Boolean],
        required: true,
    },
    value: {
        default: null,
    },
});

const isDark = inject('isDarkTheme', false);

const proxyChecked = computed({
    get() {
        return props.checked;
    },

    set(val) {
        emit('update:checked', val);
    },
});
</script>

<template>
    <input
        type="checkbox"
        :value="value"
        v-model="proxyChecked"
        :class="
            isDark
                ? 'rounded border-slate-600 bg-slate-900 text-indigo-600 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-800'
                : 'rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500'
        "
    />
</template>
