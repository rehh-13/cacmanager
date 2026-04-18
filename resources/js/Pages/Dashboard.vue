<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    stats: Object,
    audits_by_status: Array,
    recent_audits: Array,
    recent_activity: Array,
});

const user = computed(() => usePage().props.auth.user);
const roles = computed(() => user.value?.roles || []);

const welcomeMessage = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Bonjour';
    if (hour < 18) return 'Bon après-midi';
    return 'Bonsoir';
});

const roleLabels = {
    'admin_it': 'Administrateur IT',
    'gestionnaire_audit': 'Gestionnaire Audit',
    'auditeur_it': 'Auditeur IT',
    'it_filiale': 'IT Filiale',
    'cac': 'Commissaire aux Comptes',
};

// Calcul de pourcentages pour barres
const maxAuditsByStatus = computed(() =>
    Math.max(...props.audits_by_status.map(s => s.count), 1)
);

function statusBarColor(statut) {
    return {
        'en_preparation': 'bg-nsia-gray-400',
        'en_validation':  'bg-blue-500',
        'publie_cac':     'bg-nsia-gold',
        'approuve':       'bg-green-500',
        'non_conforme':   'bg-red-500',
        'cloture':        'bg-nsia-gray-600',
    }[statut] || 'bg-nsia-gray-400';
}

function eventEmoji(event) {
    return { created: '✨', updated: '✏️', deleted: '🗑️' }[event] || '·';
}
</script>

<template>
    <AppLayout>
        <template #header>Tableau de bord</template>

        <div class="space-y-6">
            <!-- En-tête de bienvenue -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6 overflow-hidden relative">
                <div class="absolute top-0 right-0 w-40 h-40 bg-nsia-gold/10 rounded-full -mr-20 -mt-20"></div>
                <div class="absolute bottom-0 right-0 w-32 h-32 bg-nsia-blue/5 rounded-full -mr-10 -mb-10"></div>
                <div class="relative">
                    <h2 class="text-2xl font-bold text-nsia-blue mb-2">
                        {{ welcomeMessage }}, {{ user?.prenom }} 👋
                    </h2>
                    <p class="text-nsia-gray">
                        Connecté en tant que
                        <span class="font-semibold text-nsia-blue">
                            {{ roles.map(r => roleLabels[r] || r).join(', ') }}
                        </span>
                    </p>
                </div>
            </div>

            <!-- Cartes statistiques -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Audits totaux -->
                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-5 hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs text-nsia-gray uppercase font-semibold">Audits accessibles</div>
                            <div class="text-3xl font-bold text-nsia-blue mt-2">{{ stats.audits.total }}</div>
                            <div class="text-xs text-nsia-gray mt-1">
                                dont <span class="font-semibold text-nsia-blue">{{ stats.audits.en_cours }}</span> en cours
                            </div>
                        </div>
                        <div class="w-12 h-12 bg-nsia-blue/10 rounded-lg flex items-center justify-center text-2xl">
                            📋
                        </div>
                    </div>
                </div>

                <!-- Évidences en attente -->
                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-5 hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs text-nsia-gray uppercase font-semibold">Évidences à valider</div>
                            <div class="text-3xl font-bold text-nsia-blue mt-2">{{ stats.evidences_en_attente }}</div>
                            <div class="text-xs text-nsia-gray mt-1">
                                <span v-if="stats.evidences_en_attente === 0">Aucune en attente ✅</span>
                                <span v-else>en attente de validation</span>
                            </div>
                        </div>
                        <div class="w-12 h-12 bg-nsia-gold/10 rounded-lg flex items-center justify-center text-2xl">
                            📎
                        </div>
                    </div>
                </div>

                <!-- Observations critiques -->
                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-5 hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs text-nsia-gray uppercase font-semibold">Obs. critiques</div>
                            <div class="text-3xl font-bold mt-2"
                                :class="stats.observations_critiques > 0 ? 'text-red-600' : 'text-nsia-blue'">
                                {{ stats.observations_critiques }}
                            </div>
                            <div class="text-xs text-nsia-gray mt-1">niveau élevé ou critique</div>
                        </div>
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center text-2xl"
                            :class="stats.observations_critiques > 0 ? 'bg-red-50' : 'bg-nsia-gray-100'">
                            🔍
                        </div>
                    </div>
                </div>

                <!-- Recommandations en retard -->
                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-5 hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-xs text-nsia-gray uppercase font-semibold">Recos en retard</div>
                            <div class="text-3xl font-bold mt-2"
                                :class="stats.recommandations_en_retard > 0 ? 'text-orange-600' : 'text-nsia-blue'">
                                {{ stats.recommandations_en_retard }}
                            </div>
                            <div class="text-xs text-nsia-gray mt-1">échéances dépassées</div>
                        </div>
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center text-2xl"
                            :class="stats.recommandations_en_retard > 0 ? 'bg-orange-50' : 'bg-nsia-gray-100'">
                            ⏰
                        </div>
                    </div>
                </div>
            </div>

            <!-- Répartition par statut + Audits récents -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Répartition par statut -->
                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6 lg:col-span-2">
                    <h3 class="text-lg font-bold text-nsia-blue mb-4">📊 Répartition des audits par statut</h3>
                    <div class="space-y-3">
                        <div v-for="row in audits_by_status" :key="row.statut">
                            <div class="flex items-center justify-between text-sm mb-1">
                                <span class="text-nsia-gray-700">{{ row.label }}</span>
                                <span class="font-semibold text-nsia-blue">{{ row.count }}</span>
                            </div>
                            <div class="h-2 bg-nsia-gray-100 rounded overflow-hidden">
                                <div
                                    class="h-full transition-all duration-500"
                                    :class="statusBarColor(row.statut)"
                                    :style="{ width: (row.count / maxAuditsByStatus * 100) + '%' }"
                                ></div>
                            </div>
                        </div>
                        <div v-if="audits_by_status.every(s => s.count === 0)" class="text-center text-sm text-nsia-gray py-4">
                            Aucun audit dans votre périmètre.
                        </div>
                    </div>
                </div>

                <!-- Audits récents -->
                <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                    <h3 class="text-lg font-bold text-nsia-blue mb-4">📋 Audits récents</h3>
                    <div class="space-y-2">
                        <Link
                            v-for="audit in recent_audits"
                            :key="audit.id"
                            :href="route('audits.show', audit.id)"
                            class="block px-3 py-2 rounded hover:bg-nsia-gray-50 transition border border-transparent hover:border-nsia-gray-200"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-nsia-gold">{{ audit.reference }}</span>
                                <StatusBadge :status="audit.statut" />
                            </div>
                            <div class="text-sm font-medium text-nsia-blue mt-1 truncate">{{ audit.filiale }}</div>
                            <div class="text-xs text-nsia-gray">{{ audit.created_at }}</div>
                        </Link>
                        <div v-if="recent_audits.length === 0" class="text-center text-sm text-nsia-gray py-4">
                            Aucun audit récent.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activité récente -->
            <div class="bg-white rounded-lg shadow-sm border border-nsia-gray-200 p-6">
                <h3 class="text-lg font-bold text-nsia-blue mb-4">⚡ Activité récente</h3>
                <div class="space-y-2">
                    <div
                        v-for="log in recent_activity"
                        :key="log.id"
                        class="flex items-start space-x-3 px-3 py-2 rounded hover:bg-nsia-gray-50 transition"
                    >
                        <span class="text-lg leading-none mt-0.5">{{ eventEmoji(log.event) }}</span>
                        <div class="flex-1 text-sm">
                            <div class="text-nsia-gray-700">
                                <span class="font-semibold text-nsia-blue">{{ log.causer }}</span>
                                · {{ log.description }}
                            </div>
                            <div class="text-xs text-nsia-gray">{{ log.created_at }}</div>
                        </div>
                    </div>
                    <div v-if="recent_activity.length === 0" class="text-center text-sm text-nsia-gray py-4">
                        Aucune activité récente.
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>