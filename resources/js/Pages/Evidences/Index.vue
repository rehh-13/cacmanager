<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
defineProps({ evidences: Object });
</script>

<template>
    <AppLayout>
        <template #header>{{ t('evidences.header') }}</template>

        <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-nsia-gray-200">
                <h2 class="text-lg font-bold text-nsia-blue">{{ t('evidences.title') }}</h2>
                <p class="text-sm text-nsia-gray mt-1">{{ t('evidences.count', { n: evidences.total }) }}</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-nsia-gray-50 border-b border-nsia-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-nsia-gray uppercase text-xs">{{ t('evidences.file') }}</th>
                            <th class="px-6 py-3 text-left font-semibold text-nsia-gray uppercase text-xs">{{ t('evidences.audit') }}</th>
                            <th class="px-6 py-3 text-left font-semibold text-nsia-gray uppercase text-xs">{{ t('evidences.need') }}</th>
                            <th class="px-6 py-3 text-center font-semibold text-nsia-gray uppercase text-xs">{{ t('evidences.version') }}</th>
                            <th class="px-6 py-3 text-center font-semibold text-nsia-gray uppercase text-xs">{{ t('evidences.size') }}</th>
                            <th class="px-6 py-3 text-center font-semibold text-nsia-gray uppercase text-xs">{{ t('evidences.status') }}</th>
                            <th class="px-6 py-3 text-left font-semibold text-nsia-gray uppercase text-xs">{{ t('evidences.uploader') }}</th>
                            <th class="px-6 py-3 text-left font-semibold text-nsia-gray uppercase text-xs">{{ t('evidences.date') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-nsia-gray-100">
                        <tr v-for="e in evidences.data" :key="e.id" class="hover:bg-nsia-gray-50 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-2">
                                    <span class="text-xl">📎</span>
                                    <span class="font-medium text-nsia-blue">{{ e.nom_original }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-xs text-nsia-gray-700">{{ e.audit_ref }}</td>
                            <td class="px-6 py-4 text-nsia-gray-700 max-w-xs truncate">{{ e.besoin }}</td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-block bg-nsia-blue/10 text-nsia-blue text-xs font-semibold px-2 py-0.5 rounded">v{{ e.version }}</span>
                                <span v-if="e.is_active" class="ml-1 text-green-600 text-xs">●</span>
                            </td>
                            <td class="px-6 py-4 text-center text-nsia-gray">{{ e.taille }}</td>
                            <td class="px-6 py-4 text-center"><StatusBadge :status="e.statut" /></td>
                            <td class="px-6 py-4 text-nsia-gray-700">{{ e.uploader }}</td>
                            <td class="px-6 py-4 text-nsia-gray text-xs">{{ e.uploaded_at }}</td>
                        </tr>
                        <tr v-if="evidences.data.length === 0">
                            <td colspan="8" class="px-6 py-12 text-center text-nsia-gray">{{ t('evidences.no_data') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <Pagination :links="evidences.links" />
    </AppLayout>
</template>
