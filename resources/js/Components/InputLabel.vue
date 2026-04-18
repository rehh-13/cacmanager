<script setup>
defineProps({
    value: {
        type: String,
        required: false,
    },
});
</script>

<template>
    <label class="block font-semibold text-sm text-nsia-blue">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>