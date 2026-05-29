<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({ logs: Object, filters: Object });

const subjectFilter = ref(props.filters?.subject || '');

function applyFilter() {
    router.get(route('logs.index'), { subject: subjectFilter.value || undefined }, { preserveState: true, preserveScroll: true });
}
function clearFilter() { subjectFilter.value = ''; applyFilter(); }

const subjectOptions = computed(() => [
    { value: '',             label: t('logs.entities.all') },
    { value: 'User',         label: t('logs.entities.users') },
    { value: 'Audit',        label: t('logs.entities.audits') },
    { value: 'PeriodeAudit', label: t('logs.entities.periods') },
    { value: 'EquipeCac',    label: t('logs.entities.teams') },
    { value: 'Besoin',       label: t('logs.entities.needs') },
    { value: 'Evidence',     label: t('logs.entities.evidences') },
    { value: 'Validation',   label: t('logs.entities.validations') },
    { value: 'Observation',  label: t('logs.entities.observations') },
    { value: 'RapportAudit', label: t('logs.entities.reports') },
]);

function eventColor(event) {
    return { created: 'bg-green-100 text-green-800', updated: 'bg-blue-100 text-blue-800', deleted: 'bg-red-100 text-red-800' }[event] || 'bg-nsia-gray-100 text-nsia-gray-700';
}

function eventLabel(event) {
    return { created: t('logs.created'), updated: t('logs.modified'), deleted: t('logs.deleted') }[event] || event;
}

const FIELD_LABELS = {
    nom:'Nom', prenom:'Prénom', email:'Email', type_compte:'Type de compte', statut_compte:'Statut du compte',
    statut_audit:'Statut', statut_besoin:'Statut', statut_evidence:'Statut', statut:'Statut',
    reference_audit:'Référence audit', reference_besoin:'Référence besoin',
    intitule:'Intitulé', description:'Description', libelle:'Libellé',
    date_echeance:"Date d'échéance", publie_at:'Publié le', cloture_at:'Clôturé le',
    created_at:'Créé le', updated_at:'Mis à jour le', uploaded_at:'Uploadé le',
    verrouille:'Verrouillé', is_active:'Actif', niveau_risque:'Niveau de risque',
    nom_original:'Nom du fichier', titre:'Titre', commentaire:'Commentaire',
    mime_type:'Type de fichier', version:'Version', taille_octets:'Taille (octets)',
    nom_filiale:'Filiale', pays:'Pays', libelle_periode:'Période', statut_periode:'Statut période',
    type_audit:"Type d'audit", validated_by:'Validé par', generated_by:'Généré par',
    created_by:'Créé par', uploaded_by:'Uploadé par', responsable_it_id:'Responsable IT',
};

const HIDDEN_FIELDS = new Set(['password','remember_token','chemin_stockage','id','id_audit','id_besoin','id_evidence','id_filiale','id_periode','id_equipe_cac','id_rapport','id_observation','id_entreprise_cac']);

function fieldLabel(key) { return FIELD_LABELS[key] ?? key.replace(/_/g, ' '); }

function formatValue(val) {
    if (val === null || val === undefined || val === '') return '—';
    if (val === true  || val === 1)  return t('logs.yes');
    if (val === false || val === 0)  return t('logs.no');
    if (typeof val === 'object') return JSON.stringify(val);
    return String(val);
}

function visibleEntries(obj) {
    if (!obj) return [];
    return Object.entries(obj).filter(([key]) => !HIDDEN_FIELDS.has(key));
}
</script>

<template>
    <AppLayout>
        <template #header>{{ t('logs.header') }}</template>

        <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between flex-wrap gap-4">
                <div>
                    <h2 class="text-lg font-bold text-nsia-blue">{{ t('logs.title') }}</h2>
                    <p class="text-sm text-nsia-gray mt-1">{{ t('logs.count', { n: logs.total }) }}</p>
                </div>
                <div class="flex items-center space-x-2">
                    <select v-model="subjectFilter" @change="applyFilter"
                        class="border border-nsia-gray-300 rounded px-3 py-2 pr-8 text-sm bg-white focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue">
                        <option v-for="opt in subjectOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                    </select>
                    <button v-if="subjectFilter" @click="clearFilter" class="text-sm text-nsia-gray hover:text-nsia-blue px-2">✕</button>
                </div>
            </div>

            <div class="divide-y divide-nsia-gray-100">
                <div v-for="log in logs.data" :key="log.id" class="px-6 py-3 hover:bg-nsia-gray-50 transition">
                    <div class="flex items-start space-x-4">
                        <span :class="eventColor(log.event)" class="text-xs font-semibold px-2 py-0.5 rounded mt-0.5 uppercase whitespace-nowrap">
                            {{ eventLabel(log.event) }}
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm">
                                <span class="font-semibold text-nsia-blue">{{ log.subject_type }}</span>
                                <span class="text-nsia-gray ml-1">#{{ log.subject_id }}</span>
                                <span class="text-nsia-gray-700 ml-2">{{ log.description }}</span>
                            </div>
                            <div class="text-xs text-nsia-gray mt-1">par <span class="font-medium">{{ log.causer }}</span> · {{ log.created_at }}</div>

                            <details v-if="log.properties && Object.keys(log.properties).length > 0" class="mt-2">
                                <summary class="text-xs text-nsia-gray hover:text-nsia-blue cursor-pointer select-none">
                                    {{ t('logs.view_details') }}
                                </summary>
                                <div class="mt-2 rounded border border-nsia-gray-200 overflow-hidden text-xs">
                                    <template v-if="log.properties.old && log.properties.attributes">
                                        <table class="w-full text-left">
                                            <thead class="bg-nsia-gray-50">
                                                <tr>
                                                    <th class="px-3 py-1.5 font-semibold text-nsia-gray uppercase w-1/3">{{ t('logs.field') }}</th>
                                                    <th class="px-3 py-1.5 font-semibold text-nsia-gray uppercase w-1/3">{{ t('logs.before') }}</th>
                                                    <th class="px-3 py-1.5 font-semibold text-nsia-gray uppercase w-1/3">{{ t('logs.after') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-nsia-gray-100">
                                                <tr v-for="[key, val] in visibleEntries(log.properties.attributes)" :key="key">
                                                    <td class="px-3 py-1.5 text-nsia-gray">{{ fieldLabel(key) }}</td>
                                                    <td class="px-3 py-1.5 text-red-600 line-through">{{ formatValue(log.properties.old[key]) }}</td>
                                                    <td class="px-3 py-1.5 text-green-700 font-medium">{{ formatValue(val) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </template>
                                    <template v-else>
                                        <table class="w-full text-left">
                                            <thead class="bg-nsia-gray-50">
                                                <tr>
                                                    <th class="px-3 py-1.5 font-semibold text-nsia-gray uppercase w-1/2">{{ t('logs.field') }}</th>
                                                    <th class="px-3 py-1.5 font-semibold text-nsia-gray uppercase w-1/2">{{ t('logs.value') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-nsia-gray-100">
                                                <tr v-for="[key, val] in visibleEntries(log.properties.attributes ?? log.properties.old ?? log.properties)" :key="key">
                                                    <td class="px-3 py-1.5 text-nsia-gray">{{ fieldLabel(key) }}</td>
                                                    <td class="px-3 py-1.5 text-nsia-gray-700">{{ formatValue(val) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </template>
                                </div>
                            </details>
                        </div>
                    </div>
                </div>
                <div v-if="logs.data.length === 0" class="px-6 py-12 text-center text-nsia-gray">
                    {{ t('logs.no_data') }}
                </div>
            </div>
        </div>
        <Pagination :links="logs.links" />
    </AppLayout>
</template>
