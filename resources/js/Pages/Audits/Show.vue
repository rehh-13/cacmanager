<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    audit: Object,
    options: {
        type: Object,
        default: () => ({ it_filiales: [] }),
    },
    can: {
        type: Object,
        default: () => ({}),
    },
});

function publier() {
    if (confirm('Publier cet audit pour les CAC ?')) {
        router.post(route('audits.publier', props.audit.id));
    }
}

function cloturer() {
    if (confirm('Clôturer définitivement cet audit ? Cette action est irréversible.')) {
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
        // Génération auto de la référence : B-001, B-002...
        const nextNum = String(props.audit.besoins.length + 1).padStart(3, '0');
        besoinForm.reference_besoin = `B-${nextNum}`;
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
    if (confirm(`Supprimer le besoin "${besoin.intitule}" ?`)) {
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
    if (confirm(`Supprimer l'observation "${observation.titre}" ?`)) {
        router.delete(route('observations.destroy', observation.id));
    }
}

// ─── Modale rapport ────────────────────────────────
const showRapportModal = ref(false);
const rapportType = ref('intermediaire'); // 'intermediaire' ou 'final'

const rapportForm = useForm({
    id_audit: props.audit.id,
    type_rapport: 'intermediaire',
    titre: '',
    synthese: '',
    conclusion: null,
});

function openRapportModal(type = 'intermediaire') {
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
                            ⏳ En attente de soumission d'évidences
                        </div>
                        <div v-else-if="audit.statut === 'en_validation'" class="text-xs text-nsia-gold bg-nsia-gold/10 border border-nsia-gold/30 rounded px-3 py-2">
                            🔍 Validation en cours — l'audit sera publié automatiquement
                        </div>
                        <div v-else-if="audit.statut === 'publie_cac'" class="text-xs text-green-700 bg-green-50 border border-green-200 rounded px-3 py-2">
                            ✅ Audit publié pour le CAC
                        </div>
                        <button
                            v-if="can.cloturer"
                            @click="cloturer"
                            class="bg-nsia-blue text-white px-4 py-2 rounded font-semibold text-sm hover:bg-nsia-blue-600 transition"
                        >
                            🔒 Clôturer
                        </button>
                    </div>
                </div>

                <!-- Métadonnées -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 pt-6 border-t border-nsia-gray-100">
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">Filiale</div>
                        <div class="text-sm font-medium text-nsia-blue mt-1">{{ audit.filiale }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">Période</div>
                        <div class="text-sm font-medium text-nsia-blue mt-1">{{ audit.periode }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">Cabinet CAC</div>
                        <div class="text-sm font-medium text-nsia-blue mt-1">{{ audit.equipe_cac.cabinet }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">Type</div>
                        <div class="text-sm font-medium text-nsia-blue mt-1">{{ audit.type }}</div>
                    </div>
                </div>
            </div>

            <!-- Équipe CAC -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">👥 Équipe CAC</h3>
                <div class="text-sm text-nsia-gray mb-3">{{ audit.equipe_cac.libelle }}</div>
                <div v-if="audit.equipe_cac.membres.length > 0" class="flex flex-wrap gap-2">
                    <div
                        v-for="(m, idx) in audit.equipe_cac.membres"
                        :key="idx"
                        class="bg-nsia-blue/5 border border-nsia-blue/10 rounded px-3 py-2 text-sm"
                    >
                        <span class="font-medium text-nsia-blue">{{ m.full_name }}</span>
                        <span class="text-xs text-nsia-gray ml-2">{{ m.role }}</span>
                        <span v-if="m.is_lead" class="ml-2 text-nsia-gold">★ Lead</span>
                    </div>
                </div>
                <div v-else class="text-sm text-nsia-gray italic">Aucun membre affecté.</div>
            </div>

            <!-- Besoins -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">📝 Besoins ({{ audit.besoins.length }})</h3>
                    <button
                        v-if="can.addBesoin"
                        @click="openBesoinModal()"
                        class="bg-nsia-gold text-nsia-blue px-4 py-2 rounded text-sm font-semibold hover:bg-nsia-gold-600 transition"
                    >
                        + Nouveau besoin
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
                                    <span v-if="b.verrouille" class="text-xs text-nsia-gray" title="Verrouillé">🔒</span>
                                </div>
                                <h4 class="font-semibold text-nsia-blue hover:text-nsia-gold">{{ b.intitule }}</h4>
                                <p v-if="b.description" class="text-sm text-nsia-gray-700 mt-1 line-clamp-2">{{ b.description }}</p>
                                <div class="flex items-center space-x-4 mt-2 text-xs text-nsia-gray">
                                    <span v-if="b.responsable_it">👤 {{ b.responsable_it }}</span>
                                    <span v-if="b.date_echeance">📅 {{ b.date_echeance }}</span>
                                    <span v-if="b.evidences_count !== null">📎 {{ b.evidences_count }} évidence(s)</span>
                                    <span v-else class="italic text-nsia-gray">🔒 Évidences disponibles après publication</span>
                                </div>
                            </Link>
                            <div class="ml-4 flex flex-col items-end space-y-2">
                                <div v-if="b.evidence_active" class="text-right">
                                    <StatusBadge :status="b.evidence_active.statut" />
                                    <div class="text-xs text-nsia-gray mt-1">v{{ b.evidence_active.version }}</div>
                                </div>
                                <div v-if="can.addBesoin && !b.verrouille" class="flex space-x-2 text-xs">
                                    <button
                                        @click.stop="openBesoinModal(b)"
                                        class="text-nsia-blue hover:text-nsia-gold font-medium"
                                    >
                                        Modifier
                                    </button>
                                    <button
                                        v-if="b.evidences_count === 0 || b.evidences_count === null"
                                        @click.stop="deleteBesoin(b)"
                                        class="text-red-600 hover:text-red-800 font-medium"
                                    >
                                        Supprimer
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="audit.besoins.length === 0" class="px-6 py-12 text-center text-nsia-gray">
                        Aucun besoin défini pour cet audit.
                        <div v-if="can.addBesoin" class="mt-3">
                            <button @click="openBesoinModal()" class="text-nsia-blue hover:text-nsia-gold font-semibold text-sm">
                                + Créer le premier besoin
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Observations -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">🔍 Observations ({{ audit.observations.length }})</h3>
                    <button
                        v-if="audit.is_publie_cac"
                        @click="openObservationModal()"
                        class="bg-nsia-gold text-nsia-blue px-4 py-2 rounded text-sm font-semibold hover:bg-nsia-gold-600 transition"
                    >
                        + Nouvelle observation
                    </button>
                </div>
                <div v-if="audit.observations.length > 0" class="divide-y divide-nsia-gray-100">
                    <div v-for="o in audit.observations" :key="o.id" class="px-6 py-4">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2 mb-1">
                                    <StatusBadge :status="o.type" />
                                    <StatusBadge :status="o.niveau_risque" />
                                    <span class="text-xs text-nsia-gray">par {{ o.createur }} le {{ o.created_at }}</span>
                                </div>
                                <h4 class="font-semibold text-nsia-blue">{{ o.titre }}</h4>
                                <p class="text-sm text-nsia-gray-700 mt-1">{{ o.description }}</p>
                            </div>
                            <button
                                v-if="!audit.rapports || audit.rapports.length === 0"
                                @click.stop="deleteObservation(o)"
                                class="ml-4 text-red-600 hover:text-red-800 font-medium text-xs"
                            >
                                🗑️ Supprimer
                            </button>
                        </div>
                    </div>
                </div>
                <div v-else class="px-6 py-12 text-center text-nsia-gray">
                    Aucune observation pour cet audit.
                </div>
            </div>

            <!-- Rapports -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">📄 Rapports ({{ audit.rapports.length }})</h3>
                    <div class="flex space-x-2">
                        <button
                            v-if="can.genererRapport"
                            @click="openRapportModal('intermediaire')"
                            class="bg-nsia-blue text-white px-4 py-2 rounded text-sm font-semibold hover:bg-nsia-blue-600 transition"
                        >
                            📄 Rapport Mi-Parcours
                        </button>
                        <button
                            v-if="can.genererRapport && !audit.rapports.some(r => r.type === 'final')"
                            @click="openRapportModal('final')"
                            class="bg-red-600 text-white px-4 py-2 rounded text-sm font-semibold hover:bg-red-700 transition"
                        >
                            📄 Rapport final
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
                                <div class="text-xs text-nsia-gray mt-1">par {{ r.auteur }} · {{ r.generated_at }}</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else class="px-6 py-12 text-center text-nsia-gray">
                    Aucun rapport généré.
                </div>
            </div>
        </div>

        <!-- Modal création/édition besoin -->
        <Modal :show="showBesoinModal" max-width="lg" @close="showBesoinModal = false">
            <form @submit.prevent="submitBesoin" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ editingBesoin ? '✏️ Modifier le besoin' : '➕ Nouveau besoin' }}
                </h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Référence *</label>
                        <input
                            v-model="besoinForm.reference_besoin"
                            type="text"
                            :disabled="editingBesoin"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm disabled:bg-nsia-gray-50"
                        />
                        <div v-if="besoinForm.errors.reference_besoin" class="text-red-600 text-xs mt-1">{{ besoinForm.errors.reference_besoin }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Intitulé *</label>
                        <input
                            v-model="besoinForm.intitule"
                            type="text"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            placeholder="Ex: Politique de sécurité du SI"
                        />
                        <div v-if="besoinForm.errors.intitule" class="text-red-600 text-xs mt-1">{{ besoinForm.errors.intitule }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Description</label>
                        <textarea
                            v-model="besoinForm.description"
                            rows="3"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            placeholder="Détails sur les pièces attendues..."
                        ></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Date d'échéance *</label>
                            <input
                                v-model="besoinForm.date_echeance"
                                type="date"
                                class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            />
                            <div v-if="besoinForm.errors.date_echeance" class="text-red-600 text-xs mt-1">{{ besoinForm.errors.date_echeance }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Responsable IT</label>
                            <select v-model="besoinForm.responsable_it_id" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                                <option value="">— Aucun —</option>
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
                        Annuler
                    </button>
                    <button
                        type="submit"
                        :disabled="besoinForm.processing"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50"
                    >
                        {{ editingBesoin ? 'Enregistrer' : 'Créer' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal création observation -->
        <Modal :show="showObservationModal" max-width="lg" @close="showObservationModal = false">
            <form @submit.prevent="submitObservation" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">🔍 Nouvelle observation</h3>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Type *</label>
                            <select v-model="observationForm.type_observation" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                                <option value="remarque">Remarque</option>
                                <option value="recommandation">Recommandation</option>
                                <option value="non_conformite">Non-conformité</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Niveau de risque *</label>
                            <select v-model="observationForm.niveau_risque" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                                <option value="faible">Faible</option>
                                <option value="modere">Modéré</option>
                                <option value="eleve">Élevé</option>
                                <option value="critique">Critique</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Titre *</label>
                        <input
                            v-model="observationForm.titre"
                            type="text"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            placeholder="Résumé de l'observation"
                        />
                        <div v-if="observationForm.errors.titre" class="text-red-600 text-xs mt-1">{{ observationForm.errors.titre }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Description *</label>
                        <textarea
                            v-model="observationForm.description"
                            rows="4"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            placeholder="Détails de l'observation..."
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
                        Annuler
                    </button>
                    <button
                        type="submit"
                        :disabled="observationForm.processing"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50"
                    >
                        Créer l'observation
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal création rapport -->
        <Modal :show="showRapportModal" max-width="lg" @close="showRapportModal = false">
            <form @submit.prevent="submitRapport" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    📄 {{ rapportType === 'final' ? 'Rapport final' : 'Rapport Mi-Parcours' }}
                </h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Titre *</label>
                        <input
                            v-model="rapportForm.titre"
                            type="text"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            placeholder="Titre du rapport"
                        />
                        <div v-if="rapportForm.errors.titre" class="text-red-600 text-xs mt-1">{{ rapportForm.errors.titre }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Synthèse *</label>
                        <textarea
                            v-model="rapportForm.synthese"
                            rows="5"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            placeholder="Résumé des constatations..."
                        ></textarea>
                        <div v-if="rapportForm.errors.synthese" class="text-red-600 text-xs mt-1">{{ rapportForm.errors.synthese }}</div>
                    </div>

                    <div v-if="rapportType === 'final'">
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Conclusion *</label>
                        <select v-model="rapportForm.conclusion" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">— Sélectionner une conclusion —</option>
                            <option value="approuve">✅ Conforme</option>
                            <option value="non_conforme">❌ Non conforme</option>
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
                        Annuler
                    </button>
                    <button
                        type="submit"
                        :disabled="rapportForm.processing"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50"
                    >
                        Générer le rapport
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>