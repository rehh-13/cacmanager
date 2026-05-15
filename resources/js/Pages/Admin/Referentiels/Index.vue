<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import { useForm, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    pays: Array,
    filiales: Array,
    entreprises_cac: Array,
    pays_options: Array,
});

const activeTab = ref('pays');

// ─── PAYS ──────────────────────────────────────────
const showPaysModal = ref(false);
const editingPays = ref(null);
const paysForm = useForm({
    code_iso: '',
    libelle: '',
    statut: 'actif',
});

// Auto-génère le code ISO (3 lettres) depuis le libellé, uniquement en création
watch(() => paysForm.libelle, (val) => {
    if (!editingPays.value) {
        paysForm.code_iso = val
            .normalize('NFD').replace(/\p{Diacritic}/gu, '')
            .replace(/[^a-zA-Z]/g, '')
            .toUpperCase()
            .slice(0, 3);
    }
});

function openPaysModal(pays = null) {
    editingPays.value = pays;
    if (pays) {
        paysForm.code_iso = pays.code_iso;
        paysForm.libelle = pays.libelle;
        paysForm.statut = pays.statut;
    } else {
        paysForm.reset();
        paysForm.statut = 'actif';
    }
    showPaysModal.value = true;
}

function submitPays() {
    const onSuccess = () => {
        showPaysModal.value = false;
        paysForm.reset();
    };

    if (editingPays.value) {
        paysForm.patch(route('referentiels.pays.update', editingPays.value.id), { onSuccess });
    } else {
        paysForm.post(route('referentiels.pays.store'), { onSuccess });
    }
}

function deletePays(pays) {
    if (confirm(`Supprimer le pays "${pays.libelle}" ?`)) {
        router.delete(route('referentiels.pays.destroy', pays.id));
    }
}

// ─── FILIALES ──────────────────────────────────────
const showFilialeModal = ref(false);
const editingFiliale = ref(null);
const filialeForm = useForm({
    id_pays: '',
    type_filiale: 'assurances',
    code_filiale: '',
    nom_filiale: '',
    statut: 'active',
});

function autoFillFiliale() {
    if (editingFiliale.value || !filialeForm.id_pays) return;
    const pays = props.pays_options.find(p => p.value == filialeForm.id_pays);
    if (!pays) return;
    const suffixe = pays.label.normalize('NFD').replace(/\p{Diacritic}/gu, '').replace(/[^a-zA-Z]/g, '').toUpperCase().slice(0, 3);
    if (filialeForm.type_filiale === 'vie') {
        filialeForm.nom_filiale  = `NSIA Vie Assurances ${pays.label}`;
        filialeForm.code_filiale = `NSIA-VIE-${suffixe}`;
    } else {
        filialeForm.nom_filiale  = `NSIA Assurances ${pays.label}`;
        filialeForm.code_filiale = `NSIA-${suffixe}`;
    }
}

watch(() => filialeForm.id_pays,      autoFillFiliale);
watch(() => filialeForm.type_filiale, autoFillFiliale);

function openFilialeModal(filiale = null) {
    editingFiliale.value = filiale;
    if (filiale) {
        filialeForm.id_pays      = filiale.id_pays;
        filialeForm.type_filiale = filiale.type_filiale || 'assurances';
        filialeForm.code_filiale = filiale.code;
        filialeForm.nom_filiale  = filiale.nom;
        filialeForm.statut       = filiale.statut;
    } else {
        filialeForm.reset();
        filialeForm.type_filiale = 'assurances';
        filialeForm.statut       = 'active';
    }
    showFilialeModal.value = true;
}

function submitFiliale() {
    const onSuccess = () => {
        showFilialeModal.value = false;
        filialeForm.reset();
    };

    if (editingFiliale.value) {
        filialeForm.patch(route('referentiels.filiales.update', editingFiliale.value.id), { onSuccess });
    } else {
        filialeForm.post(route('referentiels.filiales.store'), { onSuccess });
    }
}

function deleteFiliale(filiale) {
    if (confirm(`Supprimer la filiale "${filiale.nom}" ?`)) {
        router.delete(route('referentiels.filiales.destroy', filiale.id));
    }
}

// ─── CABINETS CAC ──────────────────────────────────
const showCabinetModal = ref(false);
const editingCabinet = ref(null);
const cabinetForm = useForm({
    raison_sociale: '',
    pays_siege: '',
    statut: 'active',
});

function openCabinetModal(cabinet = null) {
    editingCabinet.value = cabinet;
    if (cabinet) {
        cabinetForm.raison_sociale = cabinet.raison_sociale;
        cabinetForm.pays_siege = cabinet.pays_siege_id || '';
        cabinetForm.statut = cabinet.statut;
    } else {
        cabinetForm.reset();
        cabinetForm.statut = 'active';
    }
    showCabinetModal.value = true;
}

function submitCabinet() {
    const onSuccess = () => {
        showCabinetModal.value = false;
        cabinetForm.reset();
    };

    if (editingCabinet.value) {
        cabinetForm.patch(route('referentiels.cabinets.update', editingCabinet.value.id), { onSuccess });
    } else {
        cabinetForm.post(route('referentiels.cabinets.store'), { onSuccess });
    }
}

function deleteCabinet(cabinet) {
    if (confirm(`Supprimer le cabinet "${cabinet.raison_sociale}" ?`)) {
        router.delete(route('referentiels.cabinets.destroy', cabinet.id));
    }
}
</script>

<template>
    <AppLayout>
        <template #header>Administration · Référentiels</template>

        <!-- Tuiles synthèse / onglets -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div
                @click="activeTab = 'pays'"
                class="bg-white rounded-lg shadow-sm border p-5 cursor-pointer transition hover:shadow-md"
                :class="activeTab === 'pays' ? 'border-nsia-gold border-2' : 'border-nsia-gray-200'"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">Pays</div>
                        <div class="text-3xl font-bold text-nsia-blue mt-1">{{ pays.length }}</div>
                    </div>
                    <span class="text-3xl">🌍</span>
                </div>
            </div>

            <div
                @click="activeTab = 'filiales'"
                class="bg-white rounded-lg shadow-sm border p-5 cursor-pointer transition hover:shadow-md"
                :class="activeTab === 'filiales' ? 'border-nsia-gold border-2' : 'border-nsia-gray-200'"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">Filiales</div>
                        <div class="text-3xl font-bold text-nsia-blue mt-1">{{ filiales.length }}</div>
                    </div>
                    <span class="text-3xl">🏢</span>
                </div>
            </div>

            <div
                @click="activeTab = 'cabinets'"
                class="bg-white rounded-lg shadow-sm border p-5 cursor-pointer transition hover:shadow-md"
                :class="activeTab === 'cabinets' ? 'border-nsia-gold border-2' : 'border-nsia-gray-200'"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs text-nsia-gray uppercase font-semibold">Cabinets CAC</div>
                        <div class="text-3xl font-bold text-nsia-blue mt-1">{{ entreprises_cac.length }}</div>
                    </div>
                    <span class="text-3xl">🏛️</span>
                </div>
            </div>
        </div>

        <!-- Tableau actif -->
        <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">

            <!-- ═══════ PAYS ═══════ -->
            <div v-if="activeTab === 'pays'">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">🌍 Pays</h3>
                    <button @click="openPaysModal()" class="bg-nsia-blue text-white px-4 py-2 rounded text-sm font-medium hover:bg-nsia-blue-600 transition">
                        + Nouveau pays
                    </button>
                </div>
                <table class="w-full text-sm">
                    <thead class="bg-nsia-gray-50 border-b border-nsia-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Code ISO</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Libellé</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">Filiales</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">Statut</th>
                            <th class="px-6 py-3 text-right text-xs uppercase font-semibold text-nsia-gray">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-nsia-gray-100">
                        <tr v-for="p in pays" :key="p.id" class="hover:bg-nsia-gray-50">
                            <td class="px-6 py-3 font-mono font-semibold text-nsia-blue">{{ p.code_iso }}</td>
                            <td class="px-6 py-3">{{ p.libelle }}</td>
                            <td class="px-6 py-3 text-center font-semibold text-nsia-blue">{{ p.filiales_count }}</td>
                            <td class="px-6 py-3 text-center"><StatusBadge :status="p.statut" /></td>
                            <td class="px-6 py-3 text-right space-x-2">
                                <button @click="openPaysModal(p)" class="text-nsia-blue hover:text-nsia-gold text-sm font-medium">Modifier</button>
                                <button @click="deletePays(p)" class="text-red-600 hover:text-red-800 text-sm font-medium">Supprimer</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- ═══════ FILIALES ═══════ -->
            <div v-if="activeTab === 'filiales'">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">🏢 Filiales</h3>
                    <button @click="openFilialeModal()" class="bg-nsia-blue text-white px-4 py-2 rounded text-sm font-medium hover:bg-nsia-blue-600 transition">
                        + Nouvelle filiale
                    </button>
                </div>
                <table class="w-full text-sm">
                    <thead class="bg-nsia-gray-50 border-b border-nsia-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Code</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Nom</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Type</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Pays</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">Statut</th>
                            <th class="px-6 py-3 text-right text-xs uppercase font-semibold text-nsia-gray">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-nsia-gray-100">
                        <tr v-for="f in filiales" :key="f.id" class="hover:bg-nsia-gray-50">
                            <td class="px-6 py-3 font-mono font-semibold text-nsia-blue">{{ f.code }}</td>
                            <td class="px-6 py-3">{{ f.nom }}</td>
                            <td class="px-6 py-3">
                                <span
                                    class="text-xs font-semibold px-2 py-0.5 rounded-full"
                                    :class="f.type_filiale === 'vie'
                                        ? 'bg-purple-100 text-purple-700'
                                        : 'bg-blue-100 text-blue-700'"
                                >
                                    {{ f.type_filiale === 'vie' ? 'Vie' : 'Assurances' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-nsia-gray-700">{{ f.pays }}</td>
                            <td class="px-6 py-3 text-center"><StatusBadge :status="f.statut" /></td>
                            <td class="px-6 py-3 text-right space-x-2">
                                <button @click="openFilialeModal(f)" class="text-nsia-blue hover:text-nsia-gold text-sm font-medium">Modifier</button>
                                <button @click="deleteFiliale(f)" class="text-red-600 hover:text-red-800 text-sm font-medium">Supprimer</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- ═══════ CABINETS CAC ═══════ -->
            <div v-if="activeTab === 'cabinets'">
                <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-nsia-blue">🏛️ Cabinets CAC</h3>
                    <button @click="openCabinetModal()" class="bg-nsia-blue text-white px-4 py-2 rounded text-sm font-medium hover:bg-nsia-blue-600 transition">
                        + Nouveau cabinet
                    </button>
                </div>
                <table class="w-full text-sm">
                    <thead class="bg-nsia-gray-50 border-b border-nsia-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Raison sociale</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Pays siège</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">Statut</th>
                            <th class="px-6 py-3 text-right text-xs uppercase font-semibold text-nsia-gray">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-nsia-gray-100">
                        <tr v-for="e in entreprises_cac" :key="e.id" class="hover:bg-nsia-gray-50">
                            <td class="px-6 py-3 font-semibold text-nsia-blue">{{ e.raison_sociale }}</td>
                            <td class="px-6 py-3 text-nsia-gray-700">{{ e.pays_siege || '—' }}</td>
                            <td class="px-6 py-3 text-center"><StatusBadge :status="e.statut" /></td>
                            <td class="px-6 py-3 text-right space-x-2">
                                <button @click="openCabinetModal(e)" class="text-nsia-blue hover:text-nsia-gold text-sm font-medium">Modifier</button>
                                <button @click="deleteCabinet(e)" class="text-red-600 hover:text-red-800 text-sm font-medium">Supprimer</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ═══════ MODAL PAYS ═══════ -->
        <Modal :show="showPaysModal" @close="showPaysModal = false">
            <form @submit.prevent="submitPays" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ editingPays ? '✏️ Modifier le pays' : '➕ Nouveau pays' }}
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Pays *</label>
                        <input v-model="paysForm.libelle" type="text" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue" placeholder="Ex: Ghana" />
                        <div v-if="paysForm.errors.libelle" class="text-red-600 text-xs mt-1">{{ paysForm.errors.libelle }}</div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-medium text-nsia-gray-700">Code ISO *</label>
                            <span v-if="!editingPays" class="text-xs text-nsia-gray bg-nsia-gray-100 px-2 py-0.5 rounded">auto</span>
                        </div>
                        <input v-model="paysForm.code_iso" type="text" maxlength="3" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue font-mono uppercase" placeholder="Ex: GHA" />
                        <div v-if="paysForm.errors.code_iso" class="text-red-600 text-xs mt-1">{{ paysForm.errors.code_iso }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Statut</label>
                        <select v-model="paysForm.statut" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </select>
                    </div>
                </div>
                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showPaysModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">Annuler</button>
                    <button type="submit" :disabled="paysForm.processing" class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        {{ editingPays ? 'Enregistrer' : 'Créer' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- ═══════ MODAL FILIALE ═══════ -->
        <Modal :show="showFilialeModal" @close="showFilialeModal = false">
            <form @submit.prevent="submitFiliale" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ editingFiliale ? '✏️ Modifier la filiale' : '➕ Nouvelle filiale' }}
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Pays *</label>
                        <select v-model="filialeForm.id_pays" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">— Sélectionner un pays —</option>
                            <option v-for="opt in pays_options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                        <div v-if="filialeForm.errors.id_pays" class="text-red-600 text-xs mt-1">{{ filialeForm.errors.id_pays }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Type *</label>
                        <div class="flex gap-3">
                            <label class="flex-1 flex items-center gap-2 border rounded px-3 py-2 cursor-pointer transition"
                                :class="filialeForm.type_filiale === 'assurances' ? 'border-nsia-blue bg-nsia-blue/5' : 'border-nsia-gray-300'">
                                <input type="radio" v-model="filialeForm.type_filiale" value="assurances" class="accent-nsia-blue" />
                                <span class="text-sm font-medium">NSIA Assurances</span>
                            </label>
                            <label class="flex-1 flex items-center gap-2 border rounded px-3 py-2 cursor-pointer transition"
                                :class="filialeForm.type_filiale === 'vie' ? 'border-purple-500 bg-purple-50' : 'border-nsia-gray-300'">
                                <input type="radio" v-model="filialeForm.type_filiale" value="vie" class="accent-purple-600" />
                                <span class="text-sm font-medium">NSIA Vie Assurances</span>
                            </label>
                        </div>
                        <div v-if="filialeForm.errors.type_filiale" class="text-red-600 text-xs mt-1">{{ filialeForm.errors.type_filiale }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Nom *</label>
                        <input v-model="filialeForm.nom_filiale" type="text" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" placeholder="Ex: NSIA Assurances Ghana" />
                        <div v-if="filialeForm.errors.nom_filiale" class="text-red-600 text-xs mt-1">{{ filialeForm.errors.nom_filiale }}</div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-medium text-nsia-gray-700">Code filiale *</label>
                            <span v-if="!editingFiliale" class="text-xs text-nsia-gray bg-nsia-gray-100 px-2 py-0.5 rounded">auto</span>
                        </div>
                        <input v-model="filialeForm.code_filiale" type="text" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm font-mono uppercase" placeholder="Ex: NSIA-GH" />
                        <div v-if="filialeForm.errors.code_filiale" class="text-red-600 text-xs mt-1">{{ filialeForm.errors.code_filiale }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Statut</label>
                        <select v-model="filialeForm.statut" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showFilialeModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">Annuler</button>
                    <button type="submit" :disabled="filialeForm.processing" class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        {{ editingFiliale ? 'Enregistrer' : 'Créer' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- ═══════ MODAL CABINET ═══════ -->
        <Modal :show="showCabinetModal" @close="showCabinetModal = false">
            <form @submit.prevent="submitCabinet" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ editingCabinet ? '✏️ Modifier le cabinet' : '➕ Nouveau cabinet' }}
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Raison sociale *</label>
                        <input v-model="cabinetForm.raison_sociale" type="text" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" placeholder="Ex: MAZARS" />
                        <div v-if="cabinetForm.errors.raison_sociale" class="text-red-600 text-xs mt-1">{{ cabinetForm.errors.raison_sociale }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Pays siège</label>
                        <select v-model="cabinetForm.pays_siege" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">— Aucun —</option>
                            <option v-for="opt in pays_options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Statut</label>
                        <select v-model="cabinetForm.statut" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showCabinetModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">Annuler</button>
                    <button type="submit" :disabled="cabinetForm.processing" class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        {{ editingCabinet ? 'Enregistrer' : 'Créer' }}
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>