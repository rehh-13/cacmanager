<script setup>
import { computed, watch, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const visible = ref(false);
const currentMessage = ref(null);
const currentType = ref('info');

const flash = computed(() => page.props.flash);

watch(flash, (newFlash) => {
    if (newFlash?.success) {
        currentMessage.value = newFlash.success;
        currentType.value = 'success';
        visible.value = true;
        setTimeout(() => visible.value = false, 4000);
    } else if (newFlash?.error) {
        currentMessage.value = newFlash.error;
        currentType.value = 'error';
        visible.value = true;
        setTimeout(() => visible.value = false, 6000);
    } else if (newFlash?.info) {
        currentMessage.value = newFlash.info;
        currentType.value = 'info';
        visible.value = true;
        setTimeout(() => visible.value = false, 4000);
    }
}, { deep: true, immediate: true });

const colorClasses = computed(() => ({
    success: 'bg-green-50 border-green-200 text-green-800',
    error:   'bg-red-50 border-red-200 text-red-800',
    info:    'bg-blue-50 border-blue-200 text-blue-800',
}[currentType.value]));
</script>

<template>
    <Transition
        enter-active-class="transition duration-300"
        enter-from-class="opacity-0 -translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="visible"
            :class="colorClasses"
            class="mx-6 mt-4 px-4 py-3 border rounded-lg flex items-center justify-between"
        >
            <span>{{ currentMessage }}</span>
            <button @click="visible = false" class="ml-4 text-xl leading-none">&times;</button>
        </div>
    </Transition>
</template>