<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';
import { Link, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({ periodes: Object, pays_options: Array });

const showModal      = ref(false);
const editingPeriode = ref(null);

const form = useForm({ id_pays: '', libelle_periode: '', date_debut: '', date_fin: '', statut_periode: '' });

const user  = computed(() => usePage().props.auth.user);
const roles = computed(() => user.value?.roles || []);
const canManagePeriodes = computed(() => roles.value.includes('admin_it') || roles.value.includes('gestionnaire_audit'));

function openModal(periode = null) {
    editingPeriode.value = periode;
    if (periode) {
        form.id_pays         = periode.id_pays;
        form.libelle_periode = periode.libelle;
        form.date_debut      = periode.date_debut;
        form.date_fin        = periode.date_fin;
        form.statut_periode  = periode.statut;
    } else { form.reset(); }
    showModal.value = true;
}

function submit() {
    const onSuccess = () => { showModal.value = false; form.reset(); };
    if (editingPeriode.value) {
        form.patch(route('periodes.update', editingPeriode.value.id), { onSuccess });
    } else { form.post(route('periodes.store'), { onSuccess }); }
}

function deletePeriode(periode) {
    if (confirm(t('periodes.confirm_delete', { name: periode.libelle }))) {
        router.delete(route('periodes.destroy', periode.id));
    }
}

const statusLabels = computed(() => ({
    preparation:        t('periodes.status_labels.preparation'),
    validation_interne: t('periodes.status_labels.validation_interne'),
    disponible_cac:     t('periodes.status_labels.disponible_cac'),
    cloturee:           t('periodes.status_labels.cloturee'),
}));
</script>

<template>
    <AppLayout>
        <template #header>{{ t('periodes.header') }}</template>

        <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-nsia-blue">{{ t('periodes.title') }}</h2>
                    <p class="text-sm text-nsia-gray mt-1">{{ t('periodes.count', { n: periodes.total }) }}</p>
                </div>
                <button v-if="canManagePeriodes" @click="openModal()"
                    class="bg-nsia-blue text-white px-4 py-2 rounded text-sm font-medium hover:bg-nsia-blue-600 transition">
                    {{ t('periodes.new') }}
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-nsia-gray-50 border-b border-nsia-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">{{ t('periodes.label') }}</th>
                            <th class="px-6 py-3 text-left text-xs uppercase font-semibold text-nsia-gray">{{ t('periodes.country') }}</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">{{ t('periodes.period') }}</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">{{ t('periodes.teams') }}</th>
                            <th class="px-6 py-3 text-center text-xs uppercase font-semibold text-nsia-gray">{{ t('periodes.status') }}</th>
                            <th class="px-6 py-3 text-right text-xs uppercase font-semibold text-nsia-gray">{{ t('periodes.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-nsia-gray-100">
                        <tr v-for="p in periodes.data" :key="p.id" class="hover:bg-nsia-gray-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-2">
                                    <span>📅</span>
                                    <Link :href="route('periodes.show', p.id)" class="font-semibold text-nsia-blue hover:text-nsia-gold">
                                        {{ p.libelle }}
                                    </Link>
                                    <span v-if="p.is_read_only" class="text-xs text-nsia-gray">{{ t('periodes.closed') }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-nsia-gray-700">{{ p.pays }}</td>
                            <td class="px-6 py-4 text-center text-xs text-nsia-gray-700">
                                {{ p.date_debut_fr }} <span class="text-nsia-gray">→</span> {{ p.date_fin_fr }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-block bg-nsia-blue/10 text-nsia-blue font-semibold px-2.5 py-0.5 rounded-full text-xs">
                                    {{ p.equipes_count }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center"><StatusBadge :status="p.statut" /></td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <Link :href="route('periodes.show', p.id)" class="text-nsia-gold hover:text-nsia-gold-600 text-sm font-medium">
                                    {{ t('periodes.view') }}
                                </Link>
                                <button v-if="canManagePeriodes && !p.is_read_only" @click="openModal(p)" class="text-nsia-blue hover:text-nsia-gold text-sm font-medium">
                                    {{ t('periodes.edit') }}
                                </button>
                                <button v-if="canManagePeriodes && p.equipes_count === 0" @click="deletePeriode(p)" class="text-red-600 hover:text-red-800 text-sm font-medium">
                                    {{ t('periodes.delete') }}
                                </button>
                            </td>
                        </tr>
                        <tr v-if="periodes.data.length === 0">
                            <td colspan="6" class="px-6 py-12 text-center text-nsia-gray">{{ t('periodes.no_data') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Pagination :links="periodes.links" />

        <Modal :show="showModal" @close="showModal = false">
            <form @submit.prevent="submit" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">
                    {{ editingPeriode ? t('periodes.modal_edit') : t('periodes.modal_new') }}
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('periodes.country_field') }} *</label>
                        <select v-model="form.id_pays" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">{{ t('periodes.select_country') }}</option>
                            <option v-for="opt in pays_options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                        <div v-if="form.errors.id_pays" class="text-red-600 text-xs mt-1">{{ form.errors.id_pays }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('periodes.label_field') }} *</label>
                        <input v-model="form.libelle_periode" type="text" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            :placeholder="t('periodes.label_placeholder')" />
                        <div v-if="form.errors.libelle_periode" class="text-red-600 text-xs mt-1">{{ form.errors.libelle_periode }}</div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('periodes.date_start') }} *</label>
                            <input v-model="form.date_debut" type="date" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                            <div v-if="form.errors.date_debut" class="text-red-600 text-xs mt-1">{{ form.errors.date_debut }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('periodes.date_fin') }} *</label>
                            <input v-model="form.date_fin" type="date" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm" />
                            <div v-if="form.errors.date_fin" class="text-red-600 text-xs mt-1">{{ form.errors.date_fin }}</div>
                        </div>
                    </div>
                    <div v-if="editingPeriode">
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Statut</label>
                        <div class="text-sm text-nsia-blue font-medium bg-nsia-gray-50 rounded px-3 py-2">
                            {{ statusLabels[form.statut_periode] || form.statut_periode }}
                        </div>
                        <p class="text-xs text-nsia-gray mt-1">{{ t('periodes.status_note') }}</p>
                    </div>
                </div>
                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">
                        {{ t('periodes.cancel') }}
                    </button>
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        {{ editingPeriode ? t('periodes.save') : t('periodes.create') }}
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
