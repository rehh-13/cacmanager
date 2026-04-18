<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    links: { type: Array, required: true },
});

// Nettoyer le HTML des labels (&laquo;, &raquo;)
const cleanLinks = computed(() => {
    return props.links.map(link => ({
        ...link,
        label: link.label.replace(/&laquo;/g, '‹').replace(/&raquo;/g, '›'),
    }));
});
</script>

<template>
    <div v-if="cleanLinks.length > 3" class="flex items-center justify-center space-x-1 mt-6">
        <template v-for="(link, idx) in cleanLinks" :key="idx">
            <Link
                v-if="link.url"
                :href="link.url"
                class="px-3 py-1.5 text-sm rounded border transition"
                :class="link.active
                    ? 'bg-nsia-blue text-white border-nsia-blue'
                    : 'bg-white text-nsia-gray border-nsia-gray-300 hover:bg-nsia-gray-50'"
                v-html="link.label"
            />
            <span
                v-else
                class="px-3 py-1.5 text-sm rounded border border-nsia-gray-200 text-nsia-gray-400 cursor-not-allowed"
                v-html="link.label"
            />
        </template>
    </div>
</template>