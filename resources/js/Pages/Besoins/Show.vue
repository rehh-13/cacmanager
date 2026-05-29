<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    besoin: Object,
    can: Object,
});

// Modal upload
const showUploadModal = ref(false);
const uploadForm = useForm({
    titre: '',
    commentaire: '',
    fichier: null,
});

function submitUpload() {
    uploadForm.post(route('besoins.upload', props.besoin.id), {
        forceFormData: true,
        onSuccess: () => {
            showUploadModal.value = false;
            uploadForm.reset();
        },
    });
}

// Modal validation/rejet
const showValidationModal = ref(false);
const validationAction = ref(null);
const validationEvidence = ref(null);
const validationForm = useForm({ commentaire: '' });

function openValidation(evidence, action) {
    validationEvidence.value = evidence;
    validationAction.value = action;
    validationForm.reset();
    showValidationModal.value = true;
}

function submitValidation() {
    const routeName = validationAction.value === 'valider'
        ? 'evidences.valider'
        : 'evidences.rejeter';

    validationForm.post(route(routeName, validationEvidence.value.id), {
        onSuccess: () => {
            showValidationModal.value = false;
        },
    });
}

function soumettre(evidenceId) {
    router.post(route('evidences.soumettre', evidenceId));
}
</script>

<template>
    <AppLayout>
        <template #header>
            <Link :href="route('audits.show', besoin.audit.id)" class="text-nsia-gray hover:text-nsia-blue">
                {{ besoin.audit.reference }}
            </Link>
            <span class="text-nsia-gray mx-2">›</span>
            <span>{{ t('besoins_show.header_prefix') }} {{ besoin.reference }}</span>
        </template>

        <div class="space-y-6">
            <!-- Détail du besoin -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                <div class="flex items-center space-x-2 mb-2">
                    <span class="text-xs font-semibold text-nsia-gold">{{ besoin.reference }}</span>
                    <StatusBadge :status="besoin.statut" />
                    <span v-if="besoin.verrouille" class="text-xs text-nsia-gray">{{ t('besoins_show.locked') }}</span>
                </div>
                <h2 class="text-2xl font-bold text-nsia-blue mb-3">{{ besoin.intitule }}</h2>
                <p class="text-nsia-gray-700 whitespace-pre-line">{{ besoin.description }}</p>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 pt-6 border-t border-nsia-gray-100 text-sm">
                    <div>
                        <div class="text-xs text-nsia-gray uppercase">{{ t('besoins_show.filiale') }}</div>
                        <div class="font-medium text-nsia-blue">{{ besoin.audit.filiale }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-nsia-gray uppercase">{{ t('besoins_show.created_by') }}</div>
                        <div class="font-medium text-nsia-blue">{{ besoin.createur }}</div>
                    </div>
                    <div v-if="besoin.responsable_it">
                        <div class="text-xs text-nsia-gray uppercase">{{ t('besoins_show.responsible_it') }}</div>
                        <div class="font-medium text-nsia-blue">{{ besoin.responsable_it }}</div>
                    </div>
                    <div v-if="besoin.date_echeance">
                        <div class="text-xs text-nsia-gray uppercase">{{ t('besoins_show.deadline') }}</div>
                        <div class="font-medium text-nsia-blue">📅 {{ besoin.date_echeance }}</div>
                    </div>
                </div>
            </div>

            <!-- Évidences -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">{{ t('besoins_show.evidences_section') }} ({{ besoin.evidences.length }})</h3>
                    <button
                        v-if="can.upload"
                        @click="showUploadModal = true"
                        class="bg-nsia-gold text-nsia-blue px-4 py-2 rounded text-sm font-semibold hover:bg-nsia-gold-600 transition"
                    >
                        {{ t('besoins_show.upload_btn') }}
                    </button>
                </div>

                <div class="divide-y divide-nsia-gray-100">
                    <div v-for="e in besoin.evidences" :key="e.id" class="px-6 py-4">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2 mb-1">
                                    <span class="text-xl">📎</span>
                                    <span class="font-semibold text-nsia-blue">{{ e.nom_original }}</span>
                                    <span class="text-xs bg-nsia-blue/10 text-nsia-blue px-2 py-0.5 rounded font-semibold">v{{ e.version }}</span>
                                    <span v-if="e.is_active" class="text-xs text-green-600">{{ t('besoins_show.active_badge') }}</span>
                                    <StatusBadge :status="e.statut" />
                                </div>
                                <div class="text-xs text-nsia-gray mt-1">
                                    {{ e.taille }} · uploadé par {{ e.uploader }} le {{ e.uploaded_at }}
                                </div>
                                <div v-if="e.commentaire" class="text-sm text-nsia-gray-700 mt-2 italic">{{ e.commentaire }}</div>

                                <!-- Dernière validation -->
                                <div v-if="e.derniere_validation" class="mt-3 p-3 rounded text-xs"
                                    :class="e.derniere_validation.decision === 'valide'
                                        ? 'bg-green-50 border border-green-200'
                                        : 'bg-red-50 border border-red-200'"
                                >
                                    <div class="font-semibold mb-1">
                                        {{ e.derniere_validation.decision === 'valide' ? t('besoins_show.validated_badge') : t('besoins_show.rejected_badge') }}
                                        par {{ e.derniere_validation.validateur }} le {{ e.derniere_validation.validated_at }}
                                    </div>
                                    <div v-if="e.derniere_validation.commentaire" class="text-nsia-gray-700">
                                        {{ e.derniere_validation.commentaire }}
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="ml-4 flex flex-col space-y-2 items-end">
                                <button
                                    v-if="e.statut === 'brouillon'"
                                    @click="soumettre(e.id)"
                                    class="text-xs bg-nsia-blue text-white px-3 py-1 rounded hover:bg-nsia-blue-600"
                                >
                                    {{ t('besoins_show.submit_btn') }}
                                </button>
                                <button
                                    v-if="e.can.valider"
                                    @click="openValidation(e, 'valider')"
                                    class="text-xs bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700"
                                >
                                    {{ t('besoins_show.validate_btn') }}
                                </button>
                                <button
                                    v-if="e.can.rejeter"
                                    @click="openValidation(e, 'rejeter')"
                                    class="text-xs bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700"
                                >
                                    {{ t('besoins_show.reject_btn') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div v-if="besoin.evidences.length === 0" class="px-6 py-12 text-center text-nsia-gray">
                        {{ t('besoins_show.no_evidence') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal upload -->
        <Modal :show="showUploadModal" @close="showUploadModal = false">
            <form @submit.prevent="submitUpload" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">{{ t('besoins_show.modal_upload_title') }}</h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('besoins_show.titre_field') }}</label>
                        <input
                            v-model="uploadForm.titre"
                            type="text"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                            :placeholder="t('besoins_show.titre_placeholder')"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('besoins_show.comment_field') }}</label>
                        <textarea
                            v-model="uploadForm.commentaire"
                            rows="3"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                            :placeholder="t('besoins_show.comment_placeholder')"
                        ></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('besoins_show.file_field') }} *</label>
                        <input
                            type="file"
                            @change="uploadForm.fichier = $event.target.files[0]"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                        />
                        <div v-if="uploadForm.errors.fichier" class="text-red-600 text-xs mt-1">{{ uploadForm.errors.fichier }}</div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showUploadModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">
                        {{ t('besoins_show.cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="uploadForm.processing || !uploadForm.fichier"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50"
                    >
                        {{ uploadForm.processing ? t('besoins_show.uploading') : t('besoins_show.upload') }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal validation/rejet -->
        <Modal :show="showValidationModal" @close="showValidationModal = false">
            <form @submit.prevent="submitValidation" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ validationAction === 'valider' ? t('besoins_show.modal_validate_title') : t('besoins_show.modal_reject_title') }}
                </h3>

                <div class="text-sm text-nsia-gray mb-4">
                    {{ t('besoins_show.file_label') }} <span class="font-semibold text-nsia-blue">{{ validationEvidence?.nom_original }}</span>
                </div>

                <div>
                    <label class="block text-sm font-medium text-nsia-gray-700 mb-1">
                        {{ validationAction === 'rejeter' ? t('besoins_show.comment_required') + ' *' : t('besoins_show.comment_optional') }}
                    </label>
                    <textarea
                        v-model="validationForm.commentaire"
                        rows="4"
                        class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                        :placeholder="validationAction === 'rejeter' ? t('besoins_show.reject_placeholder') : t('besoins_show.validate_placeholder')"
                    ></textarea>
                    <div v-if="validationForm.errors.commentaire" class="text-red-600 text-xs mt-1">
                        {{ validationForm.errors.commentaire }}
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showValidationModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">
                        {{ t('besoins_show.cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="validationForm.processing"
                        class="px-4 py-2 text-sm text-white rounded disabled:opacity-50"
                        :class="validationAction === 'valider' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700'"
                    >
                        {{ validationForm.processing ? '...' : (validationAction === 'valider' ? t('besoins_show.validate_confirm') : t('besoins_show.reject_confirm')) }}
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
