<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';
import { useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    users:   Object,
    options: Object,
    filters: Object,
});

const showModal    = ref(false);
const editingUser  = ref(null);
const searchQuery  = ref(props.filters?.search || '');
let   searchTimer  = null;

watch(searchQuery, (val) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(route('users.index'), { search: val }, {
            preserveState:  true,
            preserveScroll: true,
            replace:        true,
        });
    }, 350);
});

const form = useForm({
    nom:               '',
    prenom:            '',
    email:             '',
    password:          '',
    telephone:         '',
    type_compte:       'interne',
    id_entreprise_cac: '',
    statut_compte:     'actif',
    roles:             [],
    permissions:       [],
    filiale_ids:       [],
});

const isCacRoleSelected   = computed(() => form.roles.includes('cac'));
const isItFilialeSelected = computed(() => form.roles.includes('it_filiale'));

watch(isCacRoleSelected, (selected) => {
    if (selected) {
        form.type_compte = 'externe';
    } else if (!editingUser.value) {
        form.type_compte = 'interne';
    }
});

const permissionsFromRoles = computed(() => {
    const set = new Set();
    form.roles.forEach(roleName => {
        const role = props.options.roles.find(r => r.value === roleName);
        role?.permissions?.forEach(p => set.add(p));
    });
    return set;
});

const permissionGroups = computed(() => {
    const groups = {};
    (props.options.permissions || []).forEach(p => {
        const key = p.prefix;
        if (!groups[key]) groups[key] = { label: t('admin.users.perm_groups.' + key) || key, items: [] };
        groups[key].items.push(p.value);
    });
    return groups;
});

function openModal(user = null) {
    editingUser.value = user;
    if (user) {
        form.nom               = user.nom;
        form.prenom            = user.prenom;
        form.email             = user.email;
        form.password          = '';
        form.telephone         = user.telephone || '';
        form.type_compte       = user.type_compte;
        form.id_entreprise_cac = user.id_entreprise_cac || '';
        form.statut_compte     = user.statut;
        form.roles             = [...user.roles];
        form.permissions       = [...(user.permissions || [])];
        form.filiale_ids       = [...user.filiale_ids];
    } else {
        form.reset();
        form.type_compte   = 'interne';
        form.statut_compte = 'actif';
        form.roles         = [];
        form.permissions   = [];
        form.filiale_ids   = [];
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
    if (confirm(t('admin.users.confirm_delete', { name: user.full_name }))) {
        router.delete(route('users.destroy', user.id));
    }
}

function suspendUser(user) {
    const msg = user.statut === 'actif'
        ? t('admin.users.confirm_suspend')
        : t('admin.users.confirm_reactive');
    if (confirm(msg)) {
        router.post(route('users.suspend', user.id));
    }
}

function roleColor(role) {
    return {
        'admin_it':           'bg-red-100 text-red-800',
        'gestionnaire_audit': 'bg-purple-100 text-purple-800',
        'auditeur_it':        'bg-blue-100 text-blue-800',
        'it_filiale':         'bg-nsia-blue/10 text-nsia-blue',
        'cac':                'bg-nsia-gold/20 text-nsia-gold-700',
    }[role] || 'bg-nsia-gray-100 text-nsia-gray-700';
}

function permLabel(name) {
    const action = name.split('.')[1];
    return t('admin.users.perm_actions.' + action) || action;
}
</script>

<template>
    <AppLayout>
        <template #header>{{ t('admin.users.header') }}</template>

        <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
            <!-- En-tête avec titre, recherche et bouton -->
            <div class="px-6 py-4 border-b border-nsia-gray-200">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-nsia-blue">{{ t('admin.users.title') }}</h2>
                        <p class="text-sm text-nsia-gray mt-1">
                            {{ t('admin.users.count', { n: users.total }) }}
                        </p>
                    </div>

                    <!-- Barre de recherche -->
                    <div class="flex-1 max-w-sm">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-nsia-gray pointer-events-none">
                                🔎
                            </span>
                            <input
                                v-model="searchQuery"
                                type="search"
                                :placeholder="t('admin.users.search_placeholder')"
                                class="w-full pl-9 pr-4 py-2 text-sm border border-nsia-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-nsia-blue/30 focus:border-nsia-blue transition"
                            />
                        </div>
                    </div>

                    <button
                        @click="openModal()"
                        class="shrink-0 bg-nsia-blue text-white px-4 py-2 rounded text-sm font-medium hover:bg-nsia-blue-600 transition"
                    >
                        {{ t('admin.users.new_user') }}
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-nsia-gray-50 border-b border-nsia-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">{{ t('admin.users.cols.user') }}</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">{{ t('admin.users.cols.email') }}</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">{{ t('admin.users.cols.type') }}</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">{{ t('admin.users.cols.roles') }}</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">{{ t('admin.users.cols.cabinet') }}</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">{{ t('admin.users.cols.status') }}</th>
                            <th class="px-6 py-3 text-right text-xs uppercase font-semibold text-nsia-gray">{{ t('admin.users.cols.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-nsia-gray-100">
                        <tr v-if="users.data.length === 0">
                            <td colspan="7" class="px-6 py-10 text-center text-nsia-gray text-sm">
                                {{ t('admin.users.no_results') }}
                            </td>
                        </tr>
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-nsia-gray-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 bg-nsia-blue text-white rounded-full flex items-center justify-center text-xs font-semibold">
                                        {{ u.full_name.split(' ').map(p => p[0]).join('').slice(0, 2) }}
                                    </div>
                                    <div>
                                        <div class="font-semibold text-nsia-blue">{{ u.full_name }}</div>
                                        <div v-if="u.permissions?.length" class="text-xs text-nsia-gold mt-0.5">
                                            {{ t('admin.users.direct_perms', { n: u.permissions.length }) }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-nsia-gray-700">{{ u.email }}</td>
                            <td class="px-6 py-4 text-center">
                                <span class="text-xs px-2 py-0.5 rounded font-medium"
                                    :class="u.type_compte === 'externe' ? 'bg-nsia-gold/20 text-nsia-gold-700' : 'bg-nsia-blue/10 text-nsia-blue'">
                                    {{ u.type_compte === 'externe' ? t('admin.users.type_externe') : t('admin.users.type_interne') }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="role in u.roles" :key="role" :class="roleColor(role)" class="text-xs px-2 py-0.5 rounded font-medium">
                                        {{ t('admin.users.role_labels.' + role) || role }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-nsia-gray-700 text-xs">{{ u.entreprise_cac || '—' }}</td>
                            <td class="px-6 py-4 text-center"><StatusBadge :status="u.statut" /></td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <button @click="openModal(u)" class="text-nsia-blue hover:text-nsia-gold text-xs font-medium">
                                    {{ t('admin.users.edit') }}
                                </button>
                                <button @click="suspendUser(u)" class="text-orange-600 hover:text-orange-800 text-xs font-medium">
                                    {{ u.statut === 'actif' ? t('admin.users.suspend') : t('admin.users.reactivate') }}
                                </button>
                                <button @click="deleteUser(u)" class="text-red-600 hover:text-red-800 text-xs font-medium">
                                    {{ t('admin.users.delete') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Pagination :links="users.links" />

        <!-- Modal CRUD utilisateur -->
        <Modal :show="showModal" max-width="2xl" @close="showModal = false">
            <form @submit.prevent="submit" class="p-6 max-h-[85vh] overflow-y-auto">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ editingUser ? t('admin.users.modal.title_edit') : t('admin.users.modal.title_new') }}
                </h3>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('admin.users.modal.firstname') }} *</label>
                        <input v-model="form.prenom" type="text" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                        <div v-if="form.errors.prenom" class="text-red-600 text-xs mt-1">{{ form.errors.prenom }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('admin.users.modal.lastname') }} *</label>
                        <input v-model="form.nom" type="text" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                        <div v-if="form.errors.nom" class="text-red-600 text-xs mt-1">{{ form.errors.nom }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('admin.users.modal.email') }} *</label>
                        <input v-model="form.email" type="email" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                        <div v-if="form.errors.email" class="text-red-600 text-xs mt-1">{{ form.errors.email }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('admin.users.modal.phone') }}</label>
                        <input v-model="form.telephone" type="text" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">
                            {{ t('admin.users.modal.password') }}
                            {{ editingUser ? t('admin.users.modal.password_hint') : '*' }}
                        </label>
                        <input v-model="form.password" type="password" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                        <div v-if="form.errors.password" class="text-red-600 text-xs mt-1">{{ form.errors.password }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('admin.users.modal.type') }}</label>
                        <select v-model="form.type_compte" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="interne">{{ t('admin.users.modal.type_interne') }}</option>
                            <option value="externe">{{ t('admin.users.modal.type_externe') }}</option>
                        </select>
                    </div>
                </div>

                <div v-if="form.type_compte === 'externe' || isCacRoleSelected" class="mt-4">
                    <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('admin.users.modal.cabinet') }}</label>
                    <select v-model="form.id_entreprise_cac" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                        <option value="">{{ t('admin.users.modal.no_cabinet') }}</option>
                        <option v-for="opt in options.cabinets" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                    </select>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-nsia-gray-700 mb-2">{{ t('admin.users.modal.roles') }} *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label v-for="opt in options.roles" :key="opt.value" class="flex items-center space-x-2 text-sm">
                            <input type="checkbox" :value="opt.value" v-model="form.roles" class="rounded border-nsia-gray-300" />
                            <span>{{ t('admin.users.role_labels.' + opt.value) || opt.value }}</span>
                        </label>
                    </div>
                    <div v-if="form.errors.roles" class="text-red-600 text-xs mt-1">{{ form.errors.roles }}</div>
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium text-nsia-gray-700">{{ t('admin.users.modal.direct_perms') }}</label>
                        <span class="text-xs text-nsia-gray bg-nsia-gray-100 px-2 py-0.5 rounded">
                            {{ t('admin.users.modal.perms_count', { n: form.permissions.length }) }}
                        </span>
                    </div>
                    <p class="text-xs text-nsia-gray mb-3">{{ t('admin.users.modal.perms_hint') }}</p>

                    <div class="border border-nsia-gray-200 rounded-lg overflow-hidden">
                        <div v-for="(group, key) in permissionGroups" :key="key"
                             class="border-b border-nsia-gray-100 last:border-b-0">
                            <div class="px-3 py-2 bg-nsia-gray-50 text-xs font-semibold text-nsia-gray uppercase tracking-wide">
                                {{ group.label }}
                            </div>
                            <div class="px-3 py-2 flex flex-wrap gap-2">
                                <label
                                    v-for="perm in group.items"
                                    :key="perm"
                                    :title="perm"
                                    class="flex items-center space-x-1.5 text-xs rounded px-2 py-1 border cursor-pointer select-none"
                                    :class="permissionsFromRoles.has(perm)
                                        ? 'border-nsia-gray-200 bg-nsia-gray-50 text-nsia-gray cursor-default'
                                        : 'border-nsia-gray-300 bg-white text-nsia-gray-700 hover:border-nsia-blue'"
                                >
                                    <input
                                        type="checkbox"
                                        :value="perm"
                                        v-model="form.permissions"
                                        :disabled="permissionsFromRoles.has(perm)"
                                        class="rounded border-nsia-gray-300"
                                    />
                                    <span>{{ permLabel(perm) }}</span>
                                    <span v-if="permissionsFromRoles.has(perm)"
                                          class="text-nsia-gray text-xs italic">
                                        {{ t('admin.users.modal.perms_from_role') }}
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div v-if="form.errors.permissions" class="text-red-600 text-xs mt-1">{{ form.errors.permissions }}</div>
                </div>

                <div v-if="isItFilialeSelected" class="mt-4">
                    <label class="block text-sm font-medium text-nsia-gray-700 mb-2">{{ t('admin.users.modal.filiales_scope') }}</label>
                    <div class="max-h-40 overflow-y-auto border border-nsia-gray-200 rounded p-3 space-y-2">
                        <label v-for="opt in options.filiales" :key="opt.value" class="flex items-center space-x-2 text-sm">
                            <input type="checkbox" :value="opt.value" v-model="form.filiale_ids" class="rounded border-nsia-gray-300" />
                            <span>{{ opt.label }}</span>
                        </label>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('admin.users.modal.status') }}</label>
                    <select v-model="form.statut_compte" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                        <option value="actif">{{ t('admin.users.modal.status_actif') }}</option>
                        <option value="suspendu">{{ t('admin.users.modal.status_suspendu') }}</option>
                    </select>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showModal = false"
                        class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">
                        {{ t('admin.users.modal.cancel') }}
                    </button>
                    <button type="submit" :disabled="form.processing"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        {{ editingUser ? t('admin.users.modal.save') : t('admin.users.modal.create') }}
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
