<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    audit: Object,
});

const form = useForm({
    reference_besoin: '',
    intitule: '',
    description: '',
    responsable_it_id: '',
    date_echeance: props.audit.date_fin ?? '',
});

function submit() {
    form.post(route('besoins.store', props.audit.id), {
        onSuccess: () => {
            form.reset();
        },
    });
}
</script>

<template>
    <AppLayout>
        <template #header>
            <Link :href="route('audits.show', audit.id)" class="text-nsia-gray hover:text-nsia-blue">
                {{ audit.reference }}
            </Link>
            <span class="text-nsia-gray mx-2">›</span>
            <span>{{ t('besoins_create.header') }}</span>
        </template>

        <div class="max-w-2xl">
            <!-- En-tête -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6 mb-6">
                <h2 class="text-2xl font-bold text-nsia-blue mb-2">{{ t('besoins_create.title') }}</h2>
                <p class="text-nsia-gray">{{ t('besoins_create.subtitle', { ref: audit.reference }) }}</p>
                <div class="mt-4 text-sm text-nsia-gray">
                    <div>{{ t('besoins_create.filiale_label') }} {{ audit.filiale }}</div>
                    <div>{{ t('besoins_create.cac_team_label') }} {{ audit.equipe_cac }}</div>
                </div>
            </div>

            <!-- Formulaire -->
            <form @submit.prevent="submit" class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('besoins_create.ref_field') }}</label>
                        <input
                            v-model="form.reference_besoin"
                            type="text"
                            disabled
                            :placeholder="t('besoins_create.ref_placeholder')"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm disabled:bg-nsia-gray-50"
                        />
                        <div v-if="form.errors.reference_besoin" class="text-red-600 text-xs mt-1">{{ form.errors.reference_besoin }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('besoins_create.intitule_field') }} *</label>
                        <input
                            v-model="form.intitule"
                            type="text"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                            :placeholder="t('besoins_create.intitule_placeholder')"
                            required
                        />
                        <div v-if="form.errors.intitule" class="text-red-600 text-xs mt-1">{{ form.errors.intitule }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('besoins_create.desc_field') }} *</label>
                        <textarea
                            v-model="form.description"
                            rows="4"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                            :placeholder="t('besoins_create.desc_placeholder')"
                            required
                        ></textarea>
                        <div v-if="form.errors.description" class="text-red-600 text-xs mt-1">{{ form.errors.description }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('besoins_create.it_responsible') }}</label>
                        <select
                            v-model="form.responsable_it_id"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                        >
                            <option value="">{{ t('besoins_create.it_placeholder') }}</option>
                        </select>
                        <div v-if="form.errors.responsable_it_id" class="text-red-600 text-xs mt-1">{{ form.errors.responsable_it_id }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">{{ t('besoins_create.deadline') }}</label>
                        <input
                            v-model="form.date_echeance"
                            type="date"
                            disabled
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm bg-nsia-gray-100 text-nsia-gray-500 cursor-not-allowed"
                        />
                    </div>
                </div>

                <div class="mt-8 flex justify-end space-x-3">
                    <Link
                        :href="route('audits.show', audit.id)"
                        class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50 transition"
                    >
                        {{ t('besoins_create.cancel') }}
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50 transition"
                    >
                        {{ form.processing ? t('besoins_create.creating') : t('besoins_create.create') }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
