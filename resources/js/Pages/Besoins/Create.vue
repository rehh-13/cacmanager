<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    audit: Object,
});

const form = useForm({
    reference_besoin: '',
    intitule: '',
    description: '',
    responsable_it_id: '',
    date_echeance: '',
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
            <span>Nouveau besoin</span>
        </template>

        <div class="max-w-2xl">
            <!-- En-tête -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6 mb-6">
                <h2 class="text-2xl font-bold text-nsia-blue mb-2">📝 Nouveau besoin</h2>
                <p class="text-nsia-gray">Définissez un nouveau besoin pour l'audit <strong>{{ audit.reference }}</strong></p>
                <div class="mt-4 text-sm text-nsia-gray">
                    <div>🏢 Filiale : {{ audit.filiale }}</div>
                    <div>👥 Équipe CAC : {{ audit.equipe_cac }}</div>
                </div>
            </div>

            <!-- Formulaire -->
            <form @submit.prevent="submit" class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Référence (optionnel)</label>
                        <input
                            v-model="form.reference_besoin"
                            type="text"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                            placeholder="ex: B-001"
                        />
                        <div v-if="form.errors.reference_besoin" class="text-red-600 text-xs mt-1">{{ form.errors.reference_besoin }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Intitulé *</label>
                        <input
                            v-model="form.intitule"
                            type="text"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                            placeholder="Titre du besoin"
                            required
                        />
                        <div v-if="form.errors.intitule" class="text-red-600 text-xs mt-1">{{ form.errors.intitule }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Description *</label>
                        <textarea
                            v-model="form.description"
                            rows="4"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                            placeholder="Description détaillée du besoin..."
                            required
                        ></textarea>
                        <div v-if="form.errors.description" class="text-red-600 text-xs mt-1">{{ form.errors.description }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Responsable IT (optionnel)</label>
                        <select
                            v-model="form.responsable_it_id"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                        >
                            <option value="">— Sélectionner un responsable —</option>
                            <!-- TODO: Charger la liste des IT filiales -->
                        </select>
                        <div v-if="form.errors.responsable_it_id" class="text-red-600 text-xs mt-1">{{ form.errors.responsable_it_id }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-nsia-gray-700 mb-1">Date d'échéance (optionnel)</label>
                        <input
                            v-model="form.date_echeance"
                            type="date"
                            class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                        />
                        <div v-if="form.errors.date_echeance" class="text-red-600 text-xs mt-1">{{ form.errors.date_echeance }}</div>
                    </div>
                </div>

                <div class="mt-8 flex justify-end space-x-3">
                    <Link
                        :href="route('audits.show', audit.id)"
                        class="px-4 py-2 text-sm border border-nsia-gray-300 rounded hover:bg-nsia-gray-50 transition"
                    >
                        Annuler
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-4 py-2 text-sm bg-nsia-blue text-white rounded hover:bg-nsia-blue-600 disabled:opacity-50 transition"
                    >
                        {{ form.processing ? 'Création...' : 'Créer le besoin' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>