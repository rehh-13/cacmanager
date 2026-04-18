<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';
import { useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    users: Object,
    options: Object,
});

const showModal = ref(false);
const editingUser = ref(null);

const form = useForm({
    nom: '',
    prenom: '',
    email: '',
    password: '',
    telephone: '',
    type_compte: 'interne',
    id_entreprise_cac: '',
    statut_compte: 'actif',
    roles: [],
    filiale_ids: [],
});

const isCacRoleSelected = computed(() => form.roles.includes('cac'));
const isItFilialeSelected = computed(() => form.roles.includes('it_filiale'));

function openModal(user = null) {
    editingUser.value = user;
    if (user) {
        form.nom = user.nom;
        form.prenom = user.prenom;
        form.email = user.email;
        form.password = '';
        form.telephone = user.telephone || '';
        form.type_compte = user.type_compte;
        form.id_entreprise_cac = user.id_entreprise_cac || '';
        form.statut_compte = user.statut;
        form.roles = [...user.roles];
        form.filiale_ids = [...user.filiale_ids];
    } else {
        form.reset();
        form.type_compte = 'interne';
        form.statut_compte = 'actif';
        form.roles = [];
        form.filiale_ids = [];
    }
    showModal.value = true;
}

function submit() {
    const onSuccess = () => {
        showModal.value = false;
        form.reset();
    };

    if (editingUser.value) {
        form.patch(route('users.update', editingUser.value.id), { onSuccess });
    } else {
        form.post(route('users.store'), { onSuccess });
    }
}

function deleteUser(user) {
    if (confirm(`Supprimer l'utilisateur "${user.full_name}" ?`)) {
        router.delete(route('users.destroy', user.id));
    }
}

function suspendUser(user) {
    const action = user.statut === 'actif' ? 'suspendre' : 'réactiver';
    if (confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} ce compte ?`)) {
        router.post(route('users.suspend', user.id));
    }
}

const roleLabels = {
    'admin_it': 'Admin IT',
    'gestionnaire_audit': 'Gestionnaire Audit',
    'auditeur_it': 'Auditeur IT',
    'it_filiale': 'IT Filiale',
    'cac': 'CAC',
};

function roleColor(role) {
    return {
        'admin_it':           'bg-red-100 text-red-800',
        'gestionnaire_audit': 'bg-purple-100 text-purple-800',
        'auditeur_it':        'bg-blue-100 text-blue-800',
        'it_filiale':         'bg-nsia-blue/10 text-nsia-blue',
        'cac':                'bg-nsia-gold/20 text-nsia-gold-700',
    }[role] || 'bg-nsia-gray-100 text-nsia-gray-700';
}
</script>

<template>
    <AppLayout>
        <template #header>Administration · Utilisateurs</template>

        <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-nsia-blue">Utilisateurs</h2>
                    <p class="text-sm text-nsia-gray mt-1">{{ users.total }} compte(s)</p>
                </div>
                <button @click="openModal()" class="bg-nsia-blue text-white px-4 py-2 rounded text-sm font-medium hover:bg-nsia-blue-600 transition">
                    + Nouvel utilisateur
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-nsia-gray-50 border-b border-nsia-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Utilisateur</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Email</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">Type</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Rôles</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">Cabinet</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">Statut</th>
                            <th class="px-6 py-3 text-right text-xs uppercase font-semibold text-nsia-gray">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-nsia-gray-100">
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-nsia-gray-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 bg-nsia-blue text-white rounded-full flex items-center justify-center text-xs font-semibold">
                                        {{ u.full_name.split(' ').map(p => p[0]).join('').slice(0, 2) }}
                                    </div>
                                    <div class="font-semibold text-nsia-blue">{{ u.full_name }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-nsia-gray-700">{{ u.email }}</td>
                            <td class="px-6 py-4 text-center">
                                <span class="text-xs px-2 py-0.5 rounded font-medium"
                                    :class="u.type_compte === 'externe' ? 'bg-nsia-gold/20 text-nsia-gold-700' : 'bg-nsia-blue/10 text-nsia-blue'">
                                    {{ u.type_compte === 'externe' ? '🌐 Externe' : '🏢 Interne' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="role in u.roles" :key="role" :class="roleColor(role)" class="text-xs px-2 py-0.5 rounded font-medium">
                                        {{ roleLabels[role] || role }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-nsia-gray-700 text-xs">{{ u.entreprise_cac || '—' }}</td>
                            <td class="px-6 py-4 text-center"><StatusBadge :status="u.statut" /></td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <button @click="openModal(u)" class="text-nsia-blue hover:text-nsia-gold text-xs font-medium">Modifier</button>
                                <button @click="suspendUser(u)" class="text-orange-600 hover:text-orange-800 text-xs font-medium">
                                    {{ u.statut === 'actif' ? 'Suspendre' : 'Réactiver' }}
                                </button>
                                <button @click="deleteUser(u)" class="text-red-600 hover:text-red-800 text-xs font-medium">Supprimer</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Pagination :links="users.links" />

        <!-- Modal CRUD utilisateur -->
        <Modal :show="showModal" max-width="2xl" @close="showModal = false">
            <form @submit.prevent="submit" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ editingUser ? '✏️ Modifier l\'utilisateur' : '➕ Nouvel utilisateur' }}
                </h3>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Prénom *</label>
                        <input v-model="form.prenom" type="text" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                        <div v-if="form.errors.prenom" class="text-red-600 text-xs mt-1">{{ form.errors.prenom }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Nom *</label>
                        <input v-model="form.nom" type="text" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                        <div v-if="form.errors.nom" class="text-red-600 text-xs mt-1">{{ form.errors.nom }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Email *</label>
                        <input v-model="form.email" type="email" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                        <div v-if="form.errors.email" class="text-red-600 text-xs mt-1">{{ form.errors.email }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Téléphone</label>
                        <input v-model="form.telephone" type="text" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">
                            Mot de passe {{ editingUser ? '(laisser vide pour ne pas changer)' : '*' }}
                        </label>
                        <input v-model="form.password" type="password" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                        <div v-if="form.errors.password" class="text-red-600 text-xs mt-1">{{ form.errors.password }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Type de compte</label>
                        <select v-model="form.type_compte" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="interne">🏢 Interne (NSIA)</option>
                            <option value="externe">🌐 Externe (CAC)</option>
                        </select>
                    </div>
                </div>

                <!-- Cabinet CAC (si externe) -->
                <div v-if="form.type_compte === 'externe' || isCacRoleSelected" class="mt-4">
                    <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Cabinet CAC</label>
                    <select v-model="form.id_entreprise_cac" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                        <option value="">— Aucun —</option>
                        <option v-for="opt in options.cabinets" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                    </select>
                </div>

                <!-- Rôles -->
                <div class="mt-4">
                    <label class="block text-sm font-medium text-nsia-gray-700 mb-2">Rôles *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label v-for="opt in options.roles" :key="opt.value" class="flex items-center space-x-2 text-sm">
                            <input type="checkbox" :value="opt.value" v-model="form.roles" class="rounded border-nsia-gray-300" />
                            <span>{{ roleLabels[opt.value] || opt.value }}</span>
                        </label>
                    </div>
                    <div v-if="form.errors.roles" class="text-red-600 text-xs mt-1">{{ form.errors.roles }}</div>
                </div>

                <!-- Périmètre filiales (si IT filiale) -->
                <div v-if="isItFilialeSelected" class="mt-4">
                    <label class="block text-sm font-medium text-nsia-gray-700 mb-2">Périmètre filiales (pour IT filiale)</label>
                    <div class="max-h-40 overflow-y-auto border border-nsia-gray-200 rounded p-3 space-y-2">
                        <label v-for="opt in options.filiales" :key="opt.value" class="flex items-center space-x-2 text-sm">
                            <input type="checkbox" :value="opt.value" v-model="form.filiale_ids" class="rounded border-nsia-gray-300" />
                            <span>{{ opt.label }}</span>
                        </label>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Statut du compte</label>
                    <select v-model="form.statut_compte" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                        <option value="actif">Actif</option>
                        <option value="suspendu">Suspendu</option>
                    </select>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">Annuler</button>
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        {{ editingUser ? 'Enregistrer' : 'Créer' }}
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>