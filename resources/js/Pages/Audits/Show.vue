<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    audit: Object,
    options: {
        type: Object,
        default: () => ({ it_filiales: [], equipes: [] }),
    },
    can: {
        type: Object,
        default: () => ({}),
    },
});

function publier() {
    if (confirm(t('audits_show.confirm_publish'))) {
        router.post(route('audits.publier', props.audit.id));
    }
}

function cloturer() {
    if (confirm(t('audits_show.confirm_close'))) {
        router.post(route('audits.cloturer', props.audit.id));
    }
}

// ─── Modale besoin ─────────────────────────────────
const showBesoinModal = ref(false);
const editingBesoin = ref(null);

const besoinForm = useForm({
    id_audit: props.audit.id,
    reference_besoin: '',
    intitule: '',
    description: '',
    date_echeance: '',
    responsable_it_id: '',
});

function openBesoinModal(besoin = null) {
    editingBesoin.value = besoin;
    if (besoin) {
        besoinForm.reference_besoin = besoin.reference;
        besoinForm.intitule = besoin.intitule;
        besoinForm.description = besoin.description || '';
        besoinForm.date_echeance = besoin.date_echeance_raw || '';
        besoinForm.responsable_it_id = besoin.responsable_it_id || '';
    } else {
        besoinForm.reset();
        besoinForm.id_audit = props.audit.id;
        const nextNum = String(props.audit.besoins.length + 1).padStart(3, '0');
        besoinForm.reference_besoin = `B-${nextNum}`;
        besoinForm.date_echeance = props.audit.date_fin ?? '';
    }
    showBesoinModal.value = true;
}

function submitBesoin() {
    const onSuccess = () => {
        showBesoinModal.value = false;
        besoinForm.reset();
    };

    if (editingBesoin.value) {
        besoinForm.patch(route('besoins.update', editingBesoin.value.id), { onSuccess });
    } else {
        besoinForm.post(route('besoins.store'), { onSuccess });
    }
}

function deleteBesoin(besoin) {
    if (confirm(t('audits_show.confirm_delete_besoin', { title: besoin.intitule }))) {
        router.delete(route('besoins.destroy', besoin.id));
    }
}

// ─── Modale observation ────────────────────────────
const showObservationModal = ref(false);

const observationForm = useForm({
    id_audit: props.audit.id,
    type_observation: 'remarque',
    niveau_risque: 'faible',
    titre: '',
    description: '',
});

function openObservationModal() {
    observationForm.reset();
    observationForm.id_audit = props.audit.id;
    showObservationModal.value = true;
}

function submitObservation() {
    observationForm.post(route('observations.store'), {
        onSuccess: () => {
            showObservationModal.value = false;
            observationForm.reset();
        },
    });
}

function deleteObservation(observation) {
    if (confirm(t('audits_show.confirm_delete_obs', { title: observation.titre }))) {
        router.delete(route('observations.destroy', observation.id));
    }
}

// ─── Suivi observation ─────────────────────────────
const showSuiviModal = ref(false);
const targetObservation = ref(null);

const suiviForm = useForm({
    statut_suivi:      'ouverte',
    action_corrective: '',
    date_echeance:     '',
    responsable_id:    '',
});

function openSuiviModal(observation) {
    targetObservation.value = observation;
    suiviForm.statut_suivi      = observation.statut_suivi ?? 'ouverte';
    suiviForm.action_corrective = observation.action_corrective ?? '';
    suiviForm.date_echeance     = observation.date_echeance_raw ?? props.audit.date_fin ?? '';
    suiviForm.responsable_id    = observation.responsable_id ?? '';
    showSuiviModal.value = true;
}

function submitSuivi() {
    suiviForm.patch(route('observations.suivi', targetObservation.value.id), {
        onSuccess: () => { showSuiviModal.value = false; },
    });
}

// ─── Ré-audit ──────────────────────────────────────
const showReauditModal = ref(false);

const reauditForm = useForm({
    id_equipe_cac: '',
    description:   '',
});

function submitReaudit() {
    reauditForm.post(route('audits.reaudit', props.audit.id), {
        onSuccess: () => {
            showReauditModal.value = false;
            reauditForm.reset();
        },
    });
}

const statutSuiviColors = {
    ouverte:  'bg-red-50 text-red-700 border-red-200',
    en_cours: 'bg-yellow-50 text-yellow-700 border-yellow-200',
    resolue:  'bg-green-50 text-green-700 border-green-200',
};

// ─── Modale rapport ────────────────────────────────
const showRapportModal = ref(false);
const rapportType = ref('Mi-Parcours');

const rapportForm = useForm({
    id_audit: props.audit.id,
    type_rapport: 'Mi-Parcours',
    titre: '',
    synthese: '',
    conclusion: null,
});

function openRapportModal(type = 'Mi-Parcours') {
    rapportType.value = type;
    rapportForm.reset();
    rapportForm.id_audit = props.audit.id;
    rapportForm.type_rapport = type;
    showRapportModal.value = true;
}

function submitRapport() {
    rapportForm.post(route('rapports.store'), {
        onSuccess: () => {
            showRapportModal.value = false;
            rapportForm.reset();
        },
    });
}
</script>

<template>
    <AppLayout>
        <template #header>
            <span class="text-nsia-gray font-normal">Audit</span> · {{ audit.reference }}
        </template>

        <div class="space-y-6">
            <!-- Bannière ré-audit (lien vers l'audit d'origine) -->
            <div v-if="audit.audit_origine" class="bg-nsia-blue/5 border border-nsia-blue/20 rounded-lg px-5 py-3 flex items-center space-x-3 text-sm">
                <span class="text-nsia-blue font-bold">{{ t('audits_show.reaudit_banner') }}</span>
                <span class="text-nsia-gray">—</span>
                <span class="text-nsia-gray">{{ t('audits_show.origin_audit') }}</span>
                <Link :href="route('audits.show', audit.audit_origine.id)" class="font-semibold text-nsia-blue hover:text-nsia-gold underline">
                    {{ audit.audit_origine.reference }}
                </Link>
            </div>

            <!-- Bannière non-conforme -->
            <div v-if="audit.statut === 'non_conforme'" class="bg-red-50 border border-red-300 rounded-lg p-4 flex items-start justify-between">
                <div class="flex items-start space-x-3">
                    <span class="text-red-600 text-xl">🔴</span>
                    <div>
                        <p class="font-bold text-red-700">{{ t('audits_show.non_conforme_title') }}</p>
                        <p class="text-sm text-red-600 mt-1">{{ t('audits_show.non_conforme_desc') }}</p>
                    </div>
                </div>
                <button
                    v-if="can.reaudit"
                    @click="showReauditModal = true"
                    class="ml-4 bg-red-600 text-white px-4 py-2 rounded font-semibold text-sm hover:bg-red-700 transition whitespace-nowrap"
                >
                    {{ t('audits_show.launch_reaudit') }}
                </button>
            </div>

            <!-- En-tête de l'audit -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center space-x-3 mb-2">
                            <h2 class="text-2xl font-bold text-nsia-blue">{{ audit.reference }}</h2>
                            <StatusBadge :status="audit.statut" />
                        </div>
                        <p class="text-nsia-gray-700">{{ audit.description }}</p>
                    </div>
                    <div class="flex flex-col space-y-2 ml-4">
                        <div v-if="audit.statut === 'en_preparation'" class="text-xs text-nsia-gray bg-nsia-blue/5 border border-nsia-blue/10 rounded px-3 py-2">
                            {{ t('audits_show.waiting_submission') }}
                        </div>
                        <div v-else-if="audit.statut === 'en_validation'" class="text-xs text-nsia-gold bg-nsia-gold/10 border border-nsia-gold/30 rounded px-3 py-2">
                            {{ t('audits_show.validating') }}
                        </div>
                        <div v-else-if="audit.statut === 'publie_cac'" class="text-xs text-green-700 bg-green-50 border border-green-200 rounded px-3 py-2">
                            {{ t('audits_show.published') }}
                        </div>
                        <button
                            v-if="can.cloturer"
                            @click="cloturer"
                            class="bg-nsia-blue text-white px-4 py-2 rounded font-semibold text-sm hover:bg-nsia-blue-600 transition"
                        >
                            {{ t('audits_show.close_btn') }}
                        </button>
                    </div>
                </div>

                <!-- Métadonnées -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 pt-6 border-t border-nsia-gray-100">
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">{{ t('audits_show.filiale') }}</div>
                        <div class="text-sm font-medium text-nsia-blue mt-1">{{ audit.filiale }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">{{ t('audits_show.period') }}</div>
                        <div class="text-sm font-medium text-nsia-blue mt-1">{{ audit.periode }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">{{ t('audits_show.cabinet_cac') }}</div>
                        <div class="text-sm font-medium text-nsia-blue mt-1">{{ audit.equipe_cac.cabinet }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">{{ t('audits_show.type') }}</div>
                        <div class="text-sm font-medium text-nsia-blue mt-1">{{ audit.type }}</div>
                    </div>
                </div>
            </div>

            <!-- Équipe CAC -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">{{ t('audits_show.cac_team_section') }}</h3>
                <div class="text-sm text-nsia-gray mb-3">{{ audit.equipe_cac.libelle }}</div>
                <div v-if="audit.equipe_cac.membres.length > 0" class="flex flex-wrap gap-2">
                    <div
                        v-for="(m, idx) in audit.equipe_cac.membres"
                        :key="idx"
                        class="bg-nsia-blue/5 border border-nsia-blue/10 rounded px-3 py-2 text-sm"
                    >
                        <span class="font-medium text-nsia-blue">{{ m.full_name }}</span>
                        <span class="text-xs text-nsia-gray ml-2">{{ m.role }}</span>
                        <span v-if="m.is_lead" class="ml-2 text-nsia-gold">{{ t('audits_show.lead') }}</span>
                    </div>
                </div>
                <div v-else class="text-sm text-nsia-gray italic">{{ t('audits_show.no_member') }}</div>
            </div>

            <!-- Besoins -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">{{ t('audits_show.needs_section') }} ({{ audit.besoins.length }})</h3>
                    <button
                        v-if="can.addBesoin"
                        @click="openBesoinModal()"
                        class="bg-nsia-gold text-nsia-blue px-4 py-2 rounded text-sm font-semibold hover:bg-nsia-gold-600 transition"
                    >
                        {{ t('audits_show.new_need') }}
                    </button>
                </div>
                <div class="divide-y divide-nsia-gray-100">
                    <div
                        v-for="b in audit.besoins"
                        :key="b.id"
                        class="px-6 py-4 hover:bg-nsia-gray-50 transition"
                    >
                        <div class="flex items-start justify-between">
                            <Link :href="route('besoins.show', b.id)" class="flex-1 block">
                                <div class="flex items-center space-x-2 mb-1">
                                    <span class="text-xs font-semibold text-nsia-gold">{{ b.reference }}</span>
                                    <StatusBadge :status="b.statut" />
                                    <span v-if="b.verrouille" class="text-xs text-nsia-gray">{{ t('audits_show.locked') }}</span>
                                </div>
                                <h4 class="font-semibold text-nsia-blue hover:text-nsia-gold">{{ b.intitule }}</h4>
                                <p v-if="b.description" class="text-sm text-nsia-gray-700 mt-1 line-clamp-2">{{ b.description }}</p>
                                <div class="flex items-center space-x-4 mt-2 text-xs text-nsia-gray">
                                    <span v-if="b.responsable_it">👤 {{ b.responsable_it }}</span>
                                    <span v-if="b.date_echeance">📅 {{ b.date_echeance }}</span>
                                    <span v-if="b.evidences_count !== null">📎 {{ b.evidences_count }} évidence(s)</span>
                                    <span v-else class="italic text-nsia-gray">{{ t('audits_show.evidences_after_publish') }}</span>
                                </div>
                            </Link>
                            <div class="ml-4 flex flex-col items-end space-y-2">
                                <div v-if="b.evidence_active" class="text-right">
                                    <StatusBadge :status="b.evidence_active.statut" />
                                    <div class="text-xs text-nsia-gray mt-1">v{{ b.evidence_active.version }}</div>
                                    <a
                                        v-if="b.evidence_active.id"
                                        :href="route('evidences.download', b.evidence_active.id)"
                                        class="inline-block mt-1 text-xs text-nsia-blue hover:text-nsia-gold font-medium"
                                    >
                                        {{ t('audits_show.download') }}
                                    </a>
                                </div>
                                <div v-if="can.addBesoin && !b.verrouille" class="flex space-x-2 text-xs">
                                    <button
                                        @click.stop="openBesoinModal(b)"
                                        class="text-nsia-blue hover:text-nsia-gold font-medium"
                                    >
                                        {{ t('audits_show.edit') }}
                                    </button>
                                    <button
                                        v-if="b.evidences_count === 0 || b.evidences_count === null"
                                        @click.stop="deleteBesoin(b)"
                                        class="text-red-600 hover:text-red-800 font-medium"
                                    >
                                        {{ t('audits_show.delete') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="audit.besoins.length === 0" class="px-6 py-12 text-center text-nsia-gray">
                        {{ t('audits_show.no_need') }}
                        <div v-if="can.addBesoin" class="mt-3">
                            <button @click="openBesoinModal()" class="text-nsia-blue hover:text-nsia-gold font-semibold text-sm">
                                {{ t('audits_show.create_first_need') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Observations -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">{{ t('audits_show.observations_section') }} ({{ audit.observations.length }})</h3>
                    <button
                        v-if="audit.is_publie_cac"
                        @click="openObservationModal()"
                        class="bg-nsia-gold text-nsia-blue px-4 py-2 rounded text-sm font-semibold hover:bg-nsia-gold-600 transition"
                    >
                        {{ t('audits_show.new_observation') }}
                    </button>
                </div>
                <div v-if="audit.observations.length > 0" class="divide-y divide-nsia-gray-100">
                    <div v-for="o in audit.observations" :key="o.id" class="px-6 py-4">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center flex-wrap gap-2 mb-1">
                                    <StatusBadge :status="o.type" />
                                    <StatusBadge :status="o.niveau_risque" />
                                    <span :class="['text-xs border rounded px-2 py-0.5 font-medium', statutSuiviColors[o.statut_suivi]]">
                                        {{ t(`audits_show.suivi_labels.${o.statut_suivi}`) }}
                                    </span>
                                    <span class="text-xs text-nsia-gray">par {{ o.createur }} le {{ o.created_at }}</span>
                                </div>
                                <h4 class="font-semibold text-nsia-blue">{{ o.titre }}</h4>
                                <p class="text-sm text-nsia-gray-700 mt-1">{{ o.description }}</p>
                                <!-- Suivi -->
                                <div v-if="o.action_corrective || o.responsable || o.date_echeance" class="mt-3 bg-nsia-gray-50 rounded p-3 text-xs space-y-1">
                                    <div v-if="o.responsable"><span class="font-semibold text-nsia-gray">{{ t('audits_show.responsible') }}</span> {{ o.responsable }}</div>
                                    <div v-if="o.date_echeance"><span class="font-semibold text-nsia-gray">{{ t('audits_show.due_date') }}</span> {{ o.date_echeance }}</div>
                                    <div v-if="o.date_resolution"><span class="font-semibold text-green-700">{{ t('audits_show.resolved_on') }}</span> {{ o.date_resolution }}</div>
                                    <div v-if="o.action_corrective"><span class="font-semibold text-nsia-gray">{{ t('audits_show.corrective_action') }}</span> {{ o.action_corrective }}</div>
                                </div>
                            </div>
                            <div class="ml-4 flex flex-col items-end space-y-2">
                                <button
                                    v-if="can.updateSuivi"
                                    @click.stop="openSuiviModal(o)"
                                    class="text-xs bg-nsia-blue/10 text-nsia-blue border border-nsia-blue/20 px-3 py-1 rounded hover:bg-nsia-blue/20 font-medium"
                                >
                                    {{ t('audits_show.suivi_btn') }}
                                </button>
                                <button
                                    v-if="!audit.rapports || audit.rapports.length === 0"
                                    @click.stop="deleteObservation(o)"
                                    class="text-red-600 hover:text-red-800 font-medium text-xs"
                                >
                                    🗑️
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else class="px-6 py-12 text-center text-nsia-gray">
                    {{ t('audits_show.no_observation') }}
                </div>
            </div>

            <!-- Rapports -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">{{ t('audits_show.reports_section') }} ({{ audit.rapports.length }})</h3>
                    <div class="flex space-x-2">
                        <button
                            v-if="can.genererRapport"
                            @click="openRapportModal('Mi-Parcours')"
                            class="bg-nsia-blue text-white px-4 py-2 rounded text-sm font-semibold hover:bg-nsia-blue-600 transition"
                        >
                            {{ t('audits_show.midterm_report_btn') }}
                        </button>
                        <button
                            v-if="can.genererRapport && !audit.rapports.some(r => r.type === 'final')"
                            @click="openRapportModal('final')"
                            class="bg-red-600 text-white px-4 py-2 rounded text-sm font-semibold hover:bg-red-700 transition"
                        >
                            {{ t('audits_show.final_report_btn') }}
                        </button>
                    </div>
                </div>
                <div v-if="audit.rapports.length > 0" class="divide-y divide-nsia-gray-100">
                    <div v-for="r in audit.rapports" :key="r.id" class="px-6 py-4">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2 mb-1">
                                    <span class="text-xs font-semibold text-nsia-gray uppercase">{{ r.type }}</span>
                                    <StatusBadge v-if="r.conclusion" :status="r.conclusion" />
                                </div>
                                <h4 class="font-semibold text-nsia-blue">{{ r.titre }}</h4>
                                <p class="text-sm text-nsia-gray-700 mt-1">{{ r.synthese }}</p>
                                <div class="text-xs text-nsia-gray mt-1">{{ t('audits_show.by') }} {{ r.auteur }} · {{ r.generated_at }}</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else class="px-6 py-12 text-center text-nsia-gray">
                    {{ t('audits_show.no_report') }}
                </div>
            </div>

            <!-- Ré-audits lancés depuis cet audit -->
            <div v-if="audit.reaudits && audit.reaudits.length > 0" class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-nsia-gray-200">
                    <h3 class="text-lg font-bold text-nsia-blue">{{ t('audits_show.reaudits_section') }} ({{ audit.reaudits.length }})</h3>
                </div>
                <div class="divide-y divide-nsia-gray-100">
                    <div v-for="r in audit.reaudits" :key="r.id" class="px-6 py-4 flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <span class="font-semibold text-nsia-gold text-sm">{{ r.reference }}</span>
                            <StatusBadge :status="r.statut" />
                        </div>
                        <Link :href="route('audits.show', r.id)" class="text-sm text-nsia-blue hover:text-nsia-gold font-medium">
                            {{ t('audits_show.view') }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal création/édition besoin -->
        <Modal :show="showBesoinModal" max-width="lg" @close="showBesoinModal = false">
            <form @submit.prevent="submitBesoin" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ editingBesoin ? t('audits_show.modal_besoin_edit') : t('audits_show.modal_besoin_new') }}
                </h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.ref_field') }}</label>
                        <input
                            v-model="besoinForm.reference_besoin"
                            type="text"
                            disabled
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm disabled:bg-nsia-gray-50"
                        />
                        <div v-if="besoinForm.errors.reference_besoin" class="text-red-600 text-xs mt-1">{{ besoinForm.errors.reference_besoin }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.intitule_field') }} *</label>
                        <input
                            v-model="besoinForm.intitule"
                            type="text"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            :placeholder="t('audits_show.intitule_placeholder')"
                        />
                        <div v-if="besoinForm.errors.intitule" class="text-red-600 text-xs mt-1">{{ besoinForm.errors.intitule }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.desc_field') }} *</label>
                        <textarea
                            v-model="besoinForm.description"
                            rows="3"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            :placeholder="t('audits_show.desc_placeholder')"
                            required
                        ></textarea>
                        <div v-if="besoinForm.errors.description" class="text-red-600 text-xs mt-1">{{ besoinForm.errors.description }}</div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.deadline_field') }}</label>
                            <input
                                v-model="besoinForm.date_echeance"
                                type="date"
                                disabled
                                class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm bg-nsia-gray-100 text-nsia-gray-500 cursor-not-allowed"
                            />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.it_responsible') }}</label>
                            <select v-model="besoinForm.responsable_it_id" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                                <option value="">{{ t('audits_show.none_option') }}</option>
                                <option v-for="opt in (options?.it_filiales || [])" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button
                        type="button"
                        @click="showBesoinModal = false"
                        class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50"
                    >
                        {{ t('audits_show.cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="besoinForm.processing"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50"
                    >
                        {{ editingBesoin ? t('audits_show.save') : t('audits_show.create') }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal création observation -->
        <Modal :show="showObservationModal" max-width="lg" @close="showObservationModal = false">
            <form @submit.prevent="submitObservation" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">{{ t('audits_show.modal_obs_new') }}</h3>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.obs_type_field') }} *</label>
                            <select v-model="observationForm.type_observation" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                                <option value="">{{ t('audits_show.select_option') }}</option>
                                <option value="remarque">{{ t('audits_show.obs_type_remarque') }}</option>
                                <option value="recommandation">{{ t('audits_show.obs_type_recommandation') }}</option>
                                <option value="non_conformite">{{ t('audits_show.obs_type_non_conformite') }}</option>
                            </select>
                            <div v-if="observationForm.errors.type_observation" class="text-red-600 text-xs mt-1">{{ observationForm.errors.type_observation }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.obs_risk_field') }} *</label>
                            <select v-model="observationForm.niveau_risque" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                                <option value="">{{ t('audits_show.select_option') }}</option>
                                <option value="faible">{{ t('audits_show.obs_risk_faible') }}</option>
                                <option value="moyen">{{ t('audits_show.obs_risk_moyen') }}</option>
                                <option value="eleve">{{ t('audits_show.obs_risk_eleve') }}</option>
                                <option value="critique">{{ t('audits_show.obs_risk_critique') }}</option>
                            </select>
                            <div v-if="observationForm.errors.niveau_risque" class="text-red-600 text-xs mt-1">{{ observationForm.errors.niveau_risque }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.obs_title_field') }} *</label>
                        <input
                            v-model="observationForm.titre"
                            type="text"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            :placeholder="t('audits_show.obs_title_placeholder')"
                        />
                        <div v-if="observationForm.errors.titre" class="text-red-600 text-xs mt-1">{{ observationForm.errors.titre }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.obs_desc_field') }} *</label>
                        <textarea
                            v-model="observationForm.description"
                            rows="4"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            :placeholder="t('audits_show.obs_desc_placeholder')"
                        ></textarea>
                        <div v-if="observationForm.errors.description" class="text-red-600 text-xs mt-1">{{ observationForm.errors.description }}</div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button
                        type="button"
                        @click="showObservationModal = false"
                        class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50"
                    >
                        {{ t('audits_show.cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="observationForm.processing"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50"
                    >
                        {{ t('audits_show.create_obs') }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal création rapport -->
        <Modal :show="showRapportModal" max-width="lg" @close="showRapportModal = false">
            <form @submit.prevent="submitRapport" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ rapportType === 'final' ? t('audits_show.modal_rapport_title_final') : t('audits_show.modal_rapport_title_midterm') }}
                </h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.rapport_title_field') }} *</label>
                        <input
                            v-model="rapportForm.titre"
                            type="text"
                            required
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            :placeholder="t('audits_show.rapport_title_placeholder')"
                        />
                        <div v-if="rapportForm.errors.titre" class="text-red-600 text-xs mt-1">{{ rapportForm.errors.titre }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.rapport_synthese_field') }} *</label>
                        <textarea
                            v-model="rapportForm.synthese"
                            rows="5"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            :placeholder="t('audits_show.rapport_synthese_placeholder')"
                        ></textarea>
                        <div v-if="rapportForm.errors.synthese" class="text-red-600 text-xs mt-1">{{ rapportForm.errors.synthese }}</div>
                    </div>

                    <div v-if="rapportType === 'final'">
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.rapport_conclusion_field') }} *</label>
                        <select v-model="rapportForm.conclusion" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">{{ t('audits_show.select_conclusion') }}</option>
                            <option value="conforme">{{ t('audits_show.rapport_conforme') }}</option>
                            <option value="non_conforme">{{ t('audits_show.rapport_non_conforme') }}</option>
                        </select>
                        <div v-if="rapportForm.errors.conclusion" class="text-red-600 text-xs mt-1">{{ rapportForm.errors.conclusion }}</div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button
                        type="button"
                        @click="showRapportModal = false"
                        class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50"
                    >
                        {{ t('audits_show.cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="rapportForm.processing"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50"
                    >
                        {{ t('audits_show.generate_rapport') }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal suivi observation -->
        <Modal :show="showSuiviModal" max-width="lg" @close="showSuiviModal = false">
            <form @submit.prevent="submitSuivi" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-1">{{ t('audits_show.suivi_title') }}</h3>
                <p class="text-sm text-nsia-gray mb-4">{{ targetObservation?.titre }}</p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.suivi_status_field') }} *</label>
                        <select v-model="suiviForm.statut_suivi" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="ouverte">{{ t('audits_show.suivi_ouverte') }}</option>
                            <option value="en_cours">{{ t('audits_show.suivi_en_cours') }}</option>
                            <option value="resolue">{{ t('audits_show.suivi_resolue') }}</option>
                        </select>
                        <div v-if="suiviForm.errors.statut_suivi" class="text-red-600 text-xs mt-1">{{ suiviForm.errors.statut_suivi }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.suivi_responsible_field') }}</label>
                        <select v-model="suiviForm.responsable_id" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">{{ t('audits_show.none_option') }}</option>
                            <option v-for="u in (options?.it_filiales || [])" :key="u.value" :value="u.value">{{ u.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.suivi_deadline_field') }}</label>
                        <input v-model="suiviForm.date_echeance" type="date" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.suivi_corrective_field') }}</label>
                        <textarea v-model="suiviForm.action_corrective" rows="4" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" :placeholder="t('audits_show.suivi_corrective_placeholder')"></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showSuiviModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">{{ t('audits_show.cancel') }}</button>
                    <button type="submit" :disabled="suiviForm.processing" class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        {{ t('audits_show.save') }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal ré-audit -->
        <Modal :show="showReauditModal" max-width="lg" @close="showReauditModal = false">
            <form @submit.prevent="submitReaudit" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-1">{{ t('audits_show.reaudit_title') }}</h3>
                <p class="text-sm text-nsia-gray mb-4">
                    {{ t('audits_show.reaudit_origin_prefix') }} <span class="font-semibold text-nsia-blue">{{ audit.reference }}</span> · {{ audit.filiale }}
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.reaudit_team_field') }} *</label>
                        <select v-model="reauditForm.id_equipe_cac" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">{{ t('audits_show.reaudit_team_placeholder') }}</option>
                            <option v-for="e in (options?.equipes || [])" :key="e.value" :value="e.value">{{ e.label }}</option>
                        </select>
                        <div v-if="reauditForm.errors.id_equipe_cac" class="text-red-600 text-xs mt-1">{{ reauditForm.errors.id_equipe_cac }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits_show.reaudit_desc_field') }}</label>
                        <textarea v-model="reauditForm.description" rows="3" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" :placeholder="t('audits_show.reaudit_desc_placeholder')"></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showReauditModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">{{ t('audits_show.cancel') }}</button>
                    <button type="submit" :disabled="reauditForm.processing" class="px-4 py-2 text-sm bg-red-600 text-white rounded hover:bg-red-700 disabled:opacity-50">
                        {{ t('audits_show.reaudit_create') }}
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
