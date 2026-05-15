<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import { Link, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    periode: Object,
    options: Object,
});

// ─── Modal nouvelle équipe ──────────────────────────
const showEquipeModal = ref(false);
const equipeForm = useForm({
    id_filiale: '',
    id_entreprise_cac: '',
    libelle: '',
});

function genererLibelle() {
    const filiale = props.options.filiales.find(f => f.value == equipeForm.id_filiale);
    const cabinet = props.options.cabinets.find(c => c.value == equipeForm.id_entreprise_cac);
    if (filiale && cabinet) {
        const annee = new Date().getFullYear();
        equipeForm.libelle = `Équipe ${cabinet.label} - ${filiale.label} - ${annee}`;
    }
}

// Quand la filiale change : auto-sélectionner le cabinet s'il n'y en a qu'un
watch(() => equipeForm.id_filiale, () => {
    equipeForm.id_entreprise_cac = '';
    if (props.options.cabinets.length === 1) {
        equipeForm.id_entreprise_cac = props.options.cabinets[0].value;
        genererLibelle();
    }
});

// Quand le cabinet change : regénérer le libellé
watch(() => equipeForm.id_entreprise_cac, () => {
    genererLibelle();
});

const user = computed(() => usePage().props.auth.user);
const roles = computed(() => user.value?.roles || []);
const canManageEquipes = computed(() => roles.value.includes('admin_it') || roles.value.includes('gestionnaire_audit'));

function submitEquipe() {
    equipeForm.post(route('periodes.equipes.store', props.periode.id), {
        onSuccess: () => {
            showEquipeModal.value = false;
            equipeForm.reset();
        },
    });
}

function deleteEquipe(equipe) {
    if (confirm(`Supprimer l'équipe "${equipe.libelle}" ?`)) {
        router.delete(route('equipes.destroy', equipe.id));
    }
}

// ─── Modal ajout membre ─────────────────────────────
const showMembreModal = ref(false);
const targetEquipe = ref(null);
const membreForm = useForm({
    user_id: '',
    role_equipe: 'junior',
    is_lead: false,
});

const membresDuCabinet = computed(() => {
    if (!targetEquipe.value) return [];
    return props.options.cac_users.filter(
        u => u.id_entreprise_cac == targetEquipe.value.id_entreprise_cac
    );
});

function openMembreModal(equipe) {
    targetEquipe.value = equipe;
    membreForm.reset();
    membreForm.role_equipe = 'junior';
    showMembreModal.value = true;
}

function submitMembre() {
    membreForm.post(route('equipes.membres.add', targetEquipe.value.id), {
        onSuccess: () => {
            showMembreModal.value = false;
            membreForm.reset();
        },
    });
}

function removeMembre(equipe, membre) {
    if (confirm(`Retirer ${membre.full_name} de l'équipe ?`)) {
        router.delete(route('equipes.membres.remove', [equipe.id, membre.id]));
    }
}

const roleLabels = {
    associe: 'Associé',
    manager: 'Manager',
    senior:  'Senior',
    junior:  'Junior',
};
</script>

<template>
    <AppLayout>
        <template #header>
            <Link :href="route('periodes.index')" class="text-nsia-gray hover:text-nsia-blue">Périodes</Link>
            <span class="text-nsia-gray mx-2">›</span>
            <span>{{ periode.libelle }}</span>
        </template>

        <div class="space-y-6">
            <!-- En-tête de période -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="flex items-center space-x-3 mb-2">
                            <h2 class="text-2xl font-bold text-nsia-blue">📅 {{ periode.libelle }}</h2>
                            <StatusBadge :status="periode.statut" />
                        </div>
                        <div class="text-sm text-nsia-gray">
                            {{ periode.pays }} · {{ periode.date_debut }} → {{ periode.date_fin }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Équipes CAC -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">👔 Équipes CAC ({{ periode.equipes.length }})</h3>
                    <button v-if="canManageEquipes && !periode.is_read_only" @click="showEquipeModal = true" class="bg-nsia-blue text-white px-4 py-2 rounded text-sm font-medium hover:bg-nsia-blue-600 transition">
                        + Nouvelle équipe
                    </button>
                </div>

                <div class="divide-y divide-nsia-gray-100">
                    <div v-for="equipe in periode.equipes" :key="equipe.id" class="p-6">
                        <div class="flex items-start justify-between mb-3">
                            <div>
                                <h4 class="font-bold text-nsia-blue">{{ equipe.libelle }}</h4>
                                <div class="text-sm text-nsia-gray mt-1">
                                    🏢 {{ equipe.filiale }} · 🏛️ {{ equipe.cabinet }}
                                </div>
                            </div>
                            <div class="space-x-2">
                                <button v-if="canManageEquipes && !periode.is_read_only" @click="openMembreModal(equipe)" class="text-xs bg-nsia-gold text-nsia-blue px-3 py-1 rounded font-semibold hover:bg-nsia-gold-600">
                                    + Membre
                                </button>
                                <button v-if="canManageEquipes && !periode.is_read_only" @click="deleteEquipe(equipe)" class="text-xs text-red-600 hover:text-red-800">
                                    Supprimer
                                </button>
                            </div>
                        </div>

                        <div v-if="equipe.membres.length > 0" class="mt-3 flex flex-wrap gap-2">
                            <div
                                v-for="m in equipe.membres"
                                :key="m.id"
                                class="bg-nsia-blue/5 border border-nsia-blue/10 rounded px-3 py-1.5 text-sm flex items-center space-x-2"
                            >
                                <span class="font-medium text-nsia-blue">{{ m.full_name }}</span>
                                <span class="text-xs text-nsia-gray">{{ roleLabels[m.role] }}</span>
                                <span v-if="m.is_lead" class="text-nsia-gold">★</span>
                                <button v-if="!periode.is_read_only" @click="removeMembre(equipe, m)" class="text-red-600 hover:text-red-800 text-xs ml-1">×</button>
                            </div>
                        </div>
                        <div v-else class="text-sm text-nsia-gray italic mt-2">Aucun membre affecté.</div>
                    </div>

                    <div v-if="periode.equipes.length === 0" class="px-6 py-12 text-center text-nsia-gray">
                        Aucune équipe CAC pour cette période. Cliquez sur « Nouvelle équipe » pour commencer.
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal nouvelle équipe -->
        <Modal :show="showEquipeModal" @close="showEquipeModal = false">
            <form @submit.prevent="submitEquipe" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">➕ Nouvelle équipe CAC</h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Filiale *</label>
                        <select v-model="equipeForm.id_filiale" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">— Sélectionner —</option>
                            <option v-for="opt in options.filiales" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                        <div v-if="equipeForm.errors.id_filiale" class="text-red-600 text-xs mt-1">{{ equipeForm.errors.id_filiale }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Cabinet CAC *</label>
                        <select v-model="equipeForm.id_entreprise_cac" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">— Sélectionner —</option>
                            <option v-for="opt in options.cabinets" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                        <div v-if="equipeForm.errors.id_entreprise_cac" class="text-red-600 text-xs mt-1">{{ equipeForm.errors.id_entreprise_cac }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Libellé *</label>
                        <input v-model="equipeForm.libelle" type="text" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" placeholder="Ex: Équipe Deloitte - NSIA CI - 2026" />
                        <div v-if="equipeForm.errors.libelle" class="text-red-600 text-xs mt-1">{{ equipeForm.errors.libelle }}</div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showEquipeModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">Annuler</button>
                    <button type="submit" :disabled="equipeForm.processing" class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        Créer l'équipe
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal ajout membre -->
        <Modal :show="showMembreModal" @close="showMembreModal = false">
            <form @submit.prevent="submitMembre" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-1">➕ Ajouter un membre</h3>
                <p class="text-sm text-nsia-gray mb-4">Équipe : <span class="font-semibold text-nsia-blue">{{ targetEquipe?.libelle }}</span></p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Utilisateur CAC *</label>
                        <select v-model="membreForm.user_id" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">{{ membresDuCabinet.length ? '— Sélectionner —' : '— Aucun membre disponible —' }}</option>
                            <option v-for="opt in membresDuCabinet" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                        <div v-if="membreForm.errors.user_id" class="text-red-600 text-xs mt-1">{{ membreForm.errors.user_id }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Rôle dans l'équipe *</label>
                        <select v-model="membreForm.role_equipe" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="associe">Associé</option>
                            <option value="manager">Manager</option>
                            <option value="senior">Senior</option>
                            <option value="junior">Junior</option>
                        </select>
                    </div>

                    <div class="flex items-center space-x-2">
                        <input v-model="membreForm.is_lead" type="checkbox" id="is_lead" class="rounded border-nsia-gray-300" />
                        <label for="is_lead" class="text-sm text-nsia-gray-700">⭐ Désigner comme chef de mission (lead)</label>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showMembreModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">Annuler</button>
                    <button type="submit" :disabled="membreForm.processing" class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        Ajouter
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>