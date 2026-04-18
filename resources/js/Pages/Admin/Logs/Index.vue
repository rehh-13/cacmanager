<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    logs: Object,
    filters: Object,
});

const subjectFilter = ref(props.filters?.subject || '');

function applyFilter() {
    router.get(route('logs.index'), { subject: subjectFilter.value || undefined }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function clearFilter() {
    subjectFilter.value = '';
    applyFilter();
}

const subjectOptions = [
    { value: '', label: 'Toutes les entités' },
    { value: 'User', label: '👥 Utilisateurs' },
    { value: 'Audit', label: '📋 Audits' },
    { value: 'PeriodeAudit', label: '📅 Périodes' },
    { value: 'EquipeCac', label: '👔 Équipes CAC' },
    { value: 'Besoin', label: '📝 Besoins' },
    { value: 'Evidence', label: '📎 Évidences' },
    { value: 'Validation', label: '✅ Validations' },
    { value: 'Observation', label: '🔍 Observations' },
    { value: 'RapportAudit', label: '📄 Rapports' },
];

function eventColor(event) {
    return {
        created: 'bg-green-100 text-green-800',
        updated: 'bg-blue-100 text-blue-800',
        deleted: 'bg-red-100 text-red-800',
    }[event] || 'bg-nsia-gray-100 text-nsia-gray-700';
}

function eventLabel(event) {
    return {
        created: 'Créé',
        updated: 'Modifié',
        deleted: 'Supprimé',
    }[event] || event;
}
</script>

<template>
    <AppLayout>
        <template #header>Administration · Journal d'audit</template>

        <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
            <!-- En-tête + filtre -->
            <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between flex-wrap gap-4">
                <div>
                    <h2 class="text-lg font-bold text-nsia-blue">Journal d'activité</h2>
                    <p class="text-sm text-nsia-gray mt-1">{{ logs.total }} entrée(s) · Logs immuables</p>
                </div>
                <div class="flex items-center space-x-2">
                    <select
                        v-model="subjectFilter"
                        @change="applyFilter"
                        class="border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                    >
                        <option v-for="opt in subjectOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                    <button
                        v-if="subjectFilter"
                        @click="clearFilter"
                        class="text-sm text-nsia-gray hover:text-nsia-blue px-2"
                    >
                        ✕
                    </button>
                </div>
            </div>

            <!-- Liste des logs -->
            <div class="divide-y divide-nsia-gray-100">
                <div v-for="log in logs.data" :key="log.id" class="px-6 py-3 hover:bg-nsia-gray-50 transition">
                    <div class="flex items-start space-x-4">
                        <!-- Badge action -->
                        <span
                            :class="eventColor(log.event)"
                            class="text-xs font-semibold px-2 py-0.5 rounded mt-0.5 uppercase whitespace-nowrap"
                        >
                            {{ eventLabel(log.event) }}
                        </span>

                        <!-- Détail -->
                        <div class="flex-1 min-w-0">
                            <div class="text-sm">
                                <span class="font-semibold text-nsia-blue">{{ log.subject_type }}</span>
                                <span class="text-nsia-gray ml-1">#{{ log.subject_id }}</span>
                                <span class="text-nsia-gray-700 ml-2">{{ log.description }}</span>
                            </div>
                            <div class="text-xs text-nsia-gray mt-1">
                                par <span class="font-medium">{{ log.causer }}</span> · {{ log.created_at }}
                            </div>

                            <!-- Properties (changements) -->
                            <details v-if="log.properties && Object.keys(log.properties).length > 0" class="mt-2">
                                <summary class="text-xs text-nsia-gray hover:text-nsia-blue cursor-pointer">
                                    Voir les détails
                                </summary>
                                <pre class="mt-2 p-3 bg-nsia-gray-50 border border-nsia-gray-200 rounded text-xs overflow-x-auto text-nsia-gray-700">{{ JSON.stringify(log.properties, null, 2) }}</pre>
                            </details>
                        </div>
                    </div>
                </div>

                <div v-if="logs.data.length === 0" class="px-6 py-12 text-center text-nsia-gray">
                    Aucun log à afficher pour ce filtre.
                </div>
            </div>
        </div>

        <Pagination :links="logs.links" />
    </AppLayout>
</template>