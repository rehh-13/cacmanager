<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
defineProps({ rapports: Object });
</script>

<template>
    <AppLayout>
        <template #header>{{ t('rapports.header') }}</template>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div v-for="r in rapports.data" :key="r.id"
                class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-5 hover:shadow-md transition">
                <div class="flex items-start justify-between mb-3">
                    <div class="flex items-center space-x-2">
                        <span class="text-2xl">📄</span>
                        <div>
                            <div class="text-xs text-nsia-gray uppercase font-semibold">{{ r.type }}</div>
                            <div class="text-xs text-nsia-gray">{{ r.audit_ref }}</div>
                        </div>
                    </div>
                    <StatusBadge v-if="r.conclusion" :status="r.conclusion" />
                </div>
                <h3 class="font-bold text-nsia-blue text-base mb-2">{{ r.titre }}</h3>
                <p v-if="r.synthese" class="text-sm text-nsia-gray-700 line-clamp-3">{{ r.synthese }}</p>
                <div class="mt-4 pt-4 border-t border-nsia-gray-100 flex items-center justify-between text-xs text-nsia-gray">
                    <div>
                        <div class="font-medium">{{ r.filiale }}</div>
                        <div>{{ t('rapports.by') }} {{ r.auteur }}</div>
                    </div>
                    <div class="text-right">{{ r.generated_at }}</div>
                </div>
            </div>

            <div v-if="rapports.data.length === 0" class="md:col-span-2 bg-white rounded-lg border border-nsia-gray-200 px-6 py-12 text-center text-nsia-gray">
                {{ t('rapports.no_data') }}
            </div>
        </div>
        <Pagination :links="rapports.links" />
    </AppLayout>
</template>
