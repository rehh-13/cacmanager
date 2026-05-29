<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
defineProps({ observations: Object });
</script>

<template>
    <AppLayout>
        <template #header>{{ t('observations.header') }}</template>

        <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-nsia-gray-200">
                <h2 class="text-lg font-bold text-nsia-blue">{{ t('observations.title') }}</h2>
                <p class="text-sm text-nsia-gray mt-1">{{ t('observations.count', { n: observations.total }) }}</p>
            </div>

            <div class="divide-y divide-nsia-gray-100">
                <div v-for="obs in observations.data" :key="obs.id" class="px-6 py-4 hover:bg-nsia-gray-50 transition">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center space-x-2 mb-1">
                                <StatusBadge :status="obs.type" />
                                <StatusBadge :status="obs.niveau_risque" />
                                <span class="text-xs text-nsia-gray">{{ obs.audit_ref }} · {{ obs.filiale }}</span>
                            </div>
                            <h3 class="font-semibold text-nsia-blue">{{ obs.titre }}</h3>
                            <p class="text-sm text-nsia-gray-700 mt-1 line-clamp-2">{{ obs.description }}</p>
                        </div>
                        <div class="text-right ml-4 text-xs text-nsia-gray">
                            <div>{{ obs.createur }}</div>
                            <div>{{ obs.created_at }}</div>
                        </div>
                    </div>
                </div>
                <div v-if="observations.data.length === 0" class="px-6 py-12 text-center text-nsia-gray">
                    {{ t('observations.no_data') }}
                </div>
            </div>
        </div>
        <Pagination :links="observations.links" />
    </AppLayout>
</template>
