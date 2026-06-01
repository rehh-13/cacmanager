<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import WestAfricaMap from '@/Components/WestAfricaMap.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    stats: Object,
    audits_by_status: Array,
    recent_audits: Array,
    audits_by_country: { type: Array, default: () => [] },
});

const selectedCountry = ref(null);

function openCountryModal(country) {
    if (country.total > 0) selectedCountry.value = country;
}
function closeModal() {
    selectedCountry.value = null;
}

const statusLabels = {
    en_preparation: 'En préparation',
    en_validation:  'En validation',
    publie_cac:     'Publié CAC',
    approuve:       'Approuvé',
    non_conforme:   'Non conforme',
    cloture:        'Clôturé',
};
const statusColors = {
    en_preparation: 'bg-gray-100 text-gray-700',
    en_validation:  'bg-blue-100 text-blue-700',
    publie_cac:     'bg-yellow-100 text-yellow-700',
    approuve:       'bg-green-100 text-green-700',
    non_conforme:   'bg-red-100 text-red-700',
    cloture:        'bg-gray-200 text-gray-600',
};

const user  = computed(() => usePage().props.auth.user);
const roles = computed(() => user.value?.roles || []);

const welcomeMessage = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return t('dashboard.morning');
    if (hour < 18) return t('dashboard.afternoon');
    return t('dashboard.evening');
});

const maxAuditsByStatus = computed(() => Math.max(...props.audits_by_status.map(s => s.count), 1));

function statusBarColor(statut) {
    return {
        'en_preparation':'bg-nsia-gray-400', 'en_validation':'bg-blue-500',
        'publie_cac':'bg-nsia-gold', 'approuve':'bg-green-500',
        'non_conforme':'bg-red-500', 'cloture':'bg-nsia-gray-600',
    }[statut] || 'bg-nsia-gray-400';
}

</script>

<template>
    <AppLayout>
        <template #header>{{ t('dashboard.header') }}</template>

        <div class="space-y-6">
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6 overflow-hidden relative">
                <div class="absolute top-0 right-0 w-40 h-40 bg-nsia-gold/10 rounded-full -mr-20 -mt-20"></div>
                <div class="absolute bottom-0 right-0 w-32 h-32 bg-nsia-blue/5 rounded-full -mr-10 -mb-10"></div>
                <div class="relative">
                    <h2 class="text-2xl font-bold text-nsia-blue mb-2">{{ welcomeMessage }}, {{ user?.prenom }} 👋</h2>
                    <p class="text-nsia-gray">
                        {{ t('dashboard.connected_as') }}
                        <span class="font-semibold text-nsia-blue">
                            {{ roles.map(r => t('dashboard.roles.' + r) || r).join(', ') }}
                        </span>
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-5 hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs text-nsia-gray uppercase font-semibold">{{ t('dashboard.audits_title') }}</div>
                            <div class="text-3xl font-bold text-nsia-blue mt-2">{{ stats.audits.total }}</div>
                            <div class="text-xs text-nsia-gray mt-1">
                                {{ t('dashboard.in_progress', { n: stats.audits.en_cours }) }}
                            </div>
                        </div>
                        <div class="w-12 h-12 bg-nsia-blue/10 rounded-lg flex items-center justify-center text-2xl">📋</div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-5 hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs text-nsia-gray uppercase font-semibold">{{ t('dashboard.evidences_title') }}</div>
                            <div class="text-3xl font-bold text-nsia-blue mt-2">{{ stats.evidences_en_attente }}</div>
                            <div class="text-xs text-nsia-gray mt-1">
                                <span v-if="stats.evidences_en_attente === 0">{{ t('dashboard.none_pending') }}</span>
                                <span v-else>{{ t('dashboard.waiting_validation') }}</span>
                            </div>
                        </div>
                        <div class="w-12 h-12 bg-nsia-gold/10 rounded-lg flex items-center justify-center text-2xl">📎</div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-5 hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs text-nsia-gray uppercase font-semibold">{{ t('dashboard.obs_title') }}</div>
                            <div class="text-3xl font-bold mt-2" :class="stats.observations_critiques > 0 ? 'text-red-600' : 'text-nsia-blue'">
                                {{ stats.observations_critiques }}
                            </div>
                            <div class="text-xs text-nsia-gray mt-1">{{ t('dashboard.obs_subtitle') }}</div>
                        </div>
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center text-2xl"
                            :class="stats.observations_critiques > 0 ? 'bg-red-50' : 'bg-nsia-gray-100'">🔍</div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-5 hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs text-nsia-gray uppercase font-semibold">{{ t('dashboard.recos_title') }}</div>
                            <div class="text-3xl font-bold mt-2" :class="stats.recommandations_en_retard > 0 ? 'text-orange-600' : 'text-nsia-blue'">
                                {{ stats.recommandations_en_retard }}
                            </div>
                            <div class="text-xs text-nsia-gray mt-1">{{ t('dashboard.recos_subtitle') }}</div>
                        </div>
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center text-2xl"
                            :class="stats.recommandations_en_retard > 0 ? 'bg-orange-50' : 'bg-nsia-gray-100'">⏰</div>
                    </div>
                </div>
            </div>

            <!-- Carte Afrique de l'Ouest -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">Couverture géographique</h3>
                <WestAfricaMap
                    :audits-by-country="audits_by_country"
                    @select-country="openCountryModal"
                />
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6 lg:col-span-2">
                    <h3 class="text-lg font-bold text-nsia-blue mb-4">{{ t('dashboard.by_status') }}</h3>
                    <div class="space-y-3">
                        <div v-for="row in audits_by_status" :key="row.statut">
                            <div class="flex items-center justify-between text-sm mb-1">
                                <span class="text-nsia-gray-700">{{ row.label }}</span>
                                <span class="font-semibold text-nsia-blue">{{ row.count }}</span>
                            </div>
                            <div class="h-2 bg-nsia-gray-100 rounded overflow-hidden">
                                <div class="h-full transition-all duration-500" :class="statusBarColor(row.statut)"
                                    :style="{ width: (row.count / maxAuditsByStatus * 100) + '%' }"></div>
                            </div>
                        </div>
                        <div v-if="audits_by_status.every(s => s.count === 0)" class="text-center text-sm text-nsia-gray py-4">
                            {{ t('dashboard.no_audit') }}
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                    <h3 class="text-lg font-bold text-nsia-blue mb-4">{{ t('dashboard.recent_audits') }}</h3>
                    <div class="space-y-2">
                        <Link v-for="audit in recent_audits" :key="audit.id" :href="route('audits.show', audit.id)"
                            class="block px-3 py-2 rounded hover:bg-nsia-gray-50 transition border border-transparent hover:border-nsia-gray-200">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-nsia-gold">{{ audit.reference }}</span>
                                <StatusBadge :status="audit.statut" />
                            </div>
                            <div class="text-sm font-medium text-nsia-blue mt-1 truncate">{{ audit.filiale }}</div>
                            <div class="text-xs text-nsia-gray">{{ audit.created_at }}</div>
                        </Link>
                        <div v-if="recent_audits.length === 0" class="text-center text-sm text-nsia-gray py-4">
                            {{ t('dashboard.no_recent') }}
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Modal détail pays -->
        <Transition name="fade">
            <div v-if="selectedCountry" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <!-- Backdrop -->
                <div class="absolute inset-0 bg-black/50" @click="closeModal" />

                <!-- Contenu -->
                <div class="relative bg-white rounded-xl shadow-xl w-full max-w-md p-6 z-10">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h3 class="text-xl font-bold text-nsia-blue">{{ selectedCountry.libelle }}</h3>
                            <p class="text-sm text-gray-500 mt-0.5">{{ selectedCountry.total }} audit(s) au total</p>
                        </div>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                    </div>

                    <!-- Répartition par statut -->
                    <div class="space-y-2">
                        <div
                            v-for="(count, statut) in selectedCountry.statuts"
                            :key="statut"
                            class="flex items-center justify-between px-3 py-2 rounded-lg"
                            :class="statusColors[statut] || 'bg-gray-100 text-gray-700'"
                        >
                            <span class="text-sm font-medium">{{ statusLabels[statut] || statut }}</span>
                            <span class="font-bold">{{ count }}</span>
                        </div>
                        <div v-if="!Object.keys(selectedCountry.statuts).length"
                            class="text-center text-sm text-gray-400 py-4">
                            Aucun audit enregistré
                        </div>
                    </div>

                    <Link
                        :href="route('audits.index')"
                        class="mt-4 block text-center text-sm font-semibold text-nsia-blue hover:underline"
                    >
                        Voir tous les audits →
                    </Link>
                </div>
            </div>
        </Transition>
    </AppLayout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
