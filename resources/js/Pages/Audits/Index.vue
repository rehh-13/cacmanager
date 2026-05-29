<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    audits:  Object,
    options: { type: Object, default: () => ({ periodes: [], equipes: [] }) },
    can:     { type: Object, default: () => ({ create: false }) },
});

const user = computed(() => usePage().props.auth.user);
const canCreate = computed(() => {
    if (props.can?.create !== undefined) return props.can.create;
    const roles = user.value?.roles || [];
    return roles.includes('admin_it') || roles.includes('gestionnaire_audit');
});

const showModal = ref(false);
const form = useForm({ id_periode: '', id_filiale: '', id_equipe_cac: '', description: '' });

const equipesFiltrees = computed(() => {
    if (!form.id_periode) return [];
    return (props.options?.equipes || []).filter(e => e.id_periode == form.id_periode);
});

const referenceApercue = ref('');

async function fetchReference() {
    if (!form.id_periode || !form.id_filiale) { referenceApercue.value = ''; return; }
    try {
        const res  = await fetch(`/audits/next-reference?id_periode=${form.id_periode}&id_filiale=${form.id_filiale}`);
        const data = await res.json();
        referenceApercue.value = data.reference ?? '';
    } catch { referenceApercue.value = ''; }
}

function onEquipeChange() {
    const equipe = (props.options?.equipes || []).find(e => e.value == form.id_equipe_cac);
    if (equipe) { form.id_filiale = equipe.id_filiale; fetchReference(); }
}

function onPeriodeChange() { form.id_equipe_cac = ''; form.id_filiale = ''; referenceApercue.value = ''; }

function openModal() { form.reset(); showModal.value = true; }

function submit() {
    form.post(route('audits.store'), { onSuccess: () => { showModal.value = false; form.reset(); } });
}
</script>

<template>
    <AppLayout>
        <template #header>{{ t('audits.header') }}</template>

        <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-nsia-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-nsia-blue">{{ t('audits.title') }}</h2>
                    <p class="text-sm text-nsia-gray mt-1">{{ t('audits.count', { n: audits.total }) }}</p>
                </div>
                <button v-if="canCreate" @click="openModal"
                    class="bg-nsia-blue text-white px-4 py-2 rounded text-sm font-medium hover:bg-nsia-blue-600 transition">
                    {{ t('audits.new') }}
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-nsia-gray-50 border-b border-nsia-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-nsia-gray uppercase text-xs">{{ t('audits.ref') }}</th>
                            <th class="px-6 py-3 text-left font-semibold text-nsia-gray uppercase text-xs">{{ t('audits.filiale') }}</th>
                            <th class="px-6 py-3 text-left font-semibold text-nsia-gray uppercase text-xs">{{ t('audits.period') }}</th>
                            <th class="px-6 py-3 text-left font-semibold text-nsia-gray uppercase text-xs">{{ t('audits.team') }}</th>
                            <th class="px-6 py-3 text-center font-semibold text-nsia-gray uppercase text-xs">{{ t('audits.status') }}</th>
                            <th class="px-6 py-3 text-center font-semibold text-nsia-gray uppercase text-xs">{{ t('audits.needs') }}</th>
                            <th class="px-6 py-3 text-center font-semibold text-nsia-gray uppercase text-xs">{{ t('audits.observations') }}</th>
                            <th class="px-6 py-3 text-right font-semibold text-nsia-gray uppercase text-xs">{{ t('audits.action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-nsia-gray-100">
                        <tr v-for="audit in audits.data" :key="audit.id" class="hover:bg-nsia-gray-50 transition">
                            <td class="px-6 py-4">
                                <Link :href="route('audits.show', audit.id)" class="font-semibold text-nsia-blue hover:text-nsia-gold">
                                    {{ audit.reference }}
                                </Link>
                            </td>
                            <td class="px-6 py-4 text-nsia-gray-700">{{ audit.filiale }}</td>
                            <td class="px-6 py-4 text-nsia-gray-700">{{ audit.periode }}</td>
                            <td class="px-6 py-4 text-nsia-gray-700 text-xs">{{ audit.equipe_cac }}</td>
                            <td class="px-6 py-4 text-center"><StatusBadge :status="audit.statut" /></td>
                            <td class="px-6 py-4 text-center font-semibold text-nsia-blue">{{ audit.besoins_count }}</td>
                            <td class="px-6 py-4 text-center font-semibold text-nsia-blue">{{ audit.observations_count }}</td>
                            <td class="px-6 py-4 text-right">
                                <Link :href="route('audits.show', audit.id)" class="text-nsia-gold hover:text-nsia-gold-600 font-medium">
                                    {{ t('audits.view') }}
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="audits.data.length === 0">
                            <td colspan="8" class="px-6 py-12 text-center text-nsia-gray">{{ t('audits.no_data') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Pagination :links="audits.links" />

        <Modal :show="showModal" max-width="lg" @close="showModal = false">
            <form @submit.prevent="submit" class="p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">{{ t('audits.modal_title') }}</h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits.period_field') }} *</label>
                        <select v-model="form.id_periode" @change="onPeriodeChange" required class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm">
                            <option value="">{{ t('audits.period_placeholder') }}</option>
                            <option v-for="p in (options?.periodes || [])" :key="p.value" :value="p.value">{{ p.label }}</option>
                        </select>
                        <div v-if="form.errors.id_periode" class="text-red-600 text-xs mt-1">{{ form.errors.id_periode }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits.team_field') }} *</label>
                        <select v-model="form.id_equipe_cac" @change="onEquipeChange" :disabled="!form.id_periode" required
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm disabled:bg-nsia-gray-50">
                            <option value="">{{ form.id_periode ? t('audits.team_placeholder') : t('audits.team_first') }}</option>
                            <option v-for="e in equipesFiltrees" :key="e.value" :value="e.value">{{ e.label }} (filiale : {{ e.filiale }})</option>
                        </select>
                        <div v-if="form.errors.id_equipe_cac" class="text-red-600 text-xs mt-1">{{ form.errors.id_equipe_cac }}</div>
                        <p v-if="form.id_periode && equipesFiltrees.length === 0" class="text-xs text-orange-600 mt-1">
                            {{ t('audits.no_team_warning') }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits.ref_field') }}</label>
                        <input type="text" disabled
                            :value="referenceApercue || (form.id_equipe_cac ? t('audits.loading') : t('audits.select_team'))"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm bg-nsia-gray-100 text-nsia-gray-500 cursor-not-allowed font-mono" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('audits.description') }}</label>
                        <textarea v-model="form.description" rows="3" class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm"
                            :placeholder="t('audits.description_placeholder')"></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50">
                        {{ t('audits.cancel') }}
                    </button>
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50">
                        {{ form.processing ? t('audits.creating') : t('audits.create') }}
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
