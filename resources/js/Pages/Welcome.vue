<script setup>
import { Head, Link } from '@inertiajs/vue3';
import bgImage from '@/../img/background/b1.jpg';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});

const features = [
    {
        icon: '📋',
        title: 'Gestion centralisée des audits',
        description: 'Pilotez tous les audits IT de vos filiales depuis une plateforme unique, sécurisée et traçable.',
    },
    {
        icon: '📎',
        title: 'Évidences versionnées',
        description: 'Chargez, validez et historisez toutes les preuves d\'audit avec contrôle d\'intégrité (checksum SHA-256).',
    },
    {
        icon: '🔐',
        title: 'Sécurité multi-niveaux',
        description: 'RBAC fin, périmètres par filiale et journal d\'audit immuable pour répondre aux exigences réglementaires.',
    },
    {
        icon: '🔍',
        title: 'Espace CAC dédié',
        description: 'Vos commissaires aux comptes accèdent à un espace sécurisé pour consulter, observer et rapporter.',
    },
    {
        icon: '📊',
        title: 'Tableaux de bord',
        description: 'Suivez en temps réel l\'avancement des audits, les non-conformités et les recommandations à appliquer.',
    },
    {
        icon: '⚡',
        title: 'Workflow automatisé',
        description: 'De la définition des besoins à la clôture du rapport final, le processus complet est industrialisé.',
    },
];
</script>

<template>
    <Head title="Bienvenue" />

    <div
    class="min-h-screen bg-cover bg-center bg-fixed"
    :style="{ backgroundImage: `url(${bgImage})` }"
>
        <!-- HEADER -->
        <header class="bg-nsia-blue text-white">
            <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-nsia-gold rounded flex items-center justify-center font-bold text-nsia-blue text-xl">
                        N
                    </div>
                    <div>
                        <div class="font-bold text-lg leading-tight">NSIA</div>
                        <div class="text-xs text-white/70 uppercase tracking-wider">CAC Manager</div>
                    </div>
                </div>

                <nav class="flex items-center space-x-3">
                    <Link
                        v-if="canLogin"
                        :href="route('login')"
                        class="px-4 py-2 text-sm font-medium text-white hover:text-nsia-gold transition"
                    >
                        Se connecter
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="px-4 py-2 text-sm font-semibold bg-nsia-gold text-nsia-blue rounded hover:bg-nsia-gold-600 transition"
                    >
                        S'inscrire
                    </Link>
                </nav>
            </div>
        </header>

        <!-- HERO -->
      
     <section id="features" class="py-20 bg-nsia-blue/85">

            <div class="relative max-w-7xl mx-auto px-6 py-20 grid md:grid-cols-2 gap-12 items-center">
                <div>
                    <div class="inline-block bg-nsia-gold/20 text-nsia-gold px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider mb-4">
                        Application interne · NSIA Holding
                    </div>
                    <h1 class="text-4xl md:text-5xl font-bold leading-tight mb-6 text-white drop-shadow-lg">
                        Gestion des audits<br>
                        <span class="text-nsia-gold">Commissaires aux Comptes</span>
                    </h1>
                    <p class="text-lg text-white/90 mb-8 leading-relaxed drop-shadow">
                        Industrialisez, sécurisez et tracez l'ensemble du cycle de vie
                        des audits IT réalisés par les CAC sur les filiales du groupe NSIA.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <Link
                            v-if="canLogin"
                            :href="route('login')"
                            class="inline-flex items-center px-6 py-3 bg-nsia-gold text-nsia-blue rounded-lg font-semibold hover:bg-nsia-gold-600 transition shadow-lg"
                        >
                            Accéder à l'application →
                        </Link>
                        <a
                            href="/downloads/guide-utilisateur-cac-manager.docx"
                            download="Guide-Utilisateur-CAC-Manager.docx"
                            class="inline-flex items-center gap-2 px-6 py-3 text-white border border-white/50 rounded-lg font-semibold hover:bg-white/10 transition"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M12 12v6m0 0l-3-3m3 3l3-3M12 4v8" />
                            </svg>
                            En savoir plus
                        </a>
                    </div>
                </div>

                <!-- Visuel -->
                <div class="hidden md:block relative">
                    <div class="absolute inset-0 bg-nsia-gold/10 rounded-2xl rotate-3"></div>
                    <div class="relative bg-nsia-blue/90 border border-nsia-blue/70 rounded-2xl p-8 shadow-lg">
                        <div class="space-y-3">
                            <div class="flex items-center space-x-3 bg-nsia-blue/80 rounded p-3">
                                <span class="text-2xl">📋</span>
                                <div class="flex-1">
                                    <div class="text-sm font-semibold">Audit annuel 2026 · NSIA CI</div>
                                    <div class="text-xs text-white/70">Équipe Deloitte · 12 besoins</div>
                                </div>
                                <span class="bg-nsia-gold text-nsia-blue text-xs font-bold px-2 py-1 rounded">EN COURS</span>
                            </div>
                            <div class="flex items-center space-x-3 bg-nsia-blue/80 rounded p-3">
                                <span class="text-2xl">📎</span>
                                <div class="flex-1">
                                    <div class="text-sm font-semibold">PSSI v2 - Validée</div>
                                    <div class="text-xs text-white/70">Auditeur IT · il y a 2 heures</div>
                                </div>
                                <span class="text-green-300">✓</span>
                            </div>
                            <div class="flex items-center space-x-3 bg-nsia-blue/80 rounded p-3">
                                <span class="text-2xl">🔍</span>
                                <div class="flex-1">
                                    <div class="text-sm font-semibold">3 observations critiques</div>
                                    <div class="text-xs text-white/70">à traiter avant clôture</div>
                                </div>
                                <span class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded">!</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FEATURES -->
        <section id="features" class="py-20 bg-nsia-gray-50/95">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center mb-12">
                    <h2 class="text-3xl font-bold text-nsia-blue mb-3">
                        Une plateforme complète pour vos audits
                    </h2>
                    <p class="text-nsia-gray max-w-2xl mx-auto">
                        De la planification à la clôture, tous les outils nécessaires
                        pour des audits conformes et efficaces.
                    </p>
                </div>

                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div
                        v-for="(f, idx) in features"
                        :key="idx"
                        class="bg-white p-6 rounded-lg shadow-sm border border-nsia-gray-200 hover:shadow-md hover:border-nsia-gold transition"
                    >
                        <div class="text-4xl mb-3">{{ f.icon }}</div>
                        <h3 class="text-lg font-bold text-nsia-blue mb-2">{{ f.title }}</h3>
                        <p class="text-sm text-nsia-gray-700 leading-relaxed">{{ f.description }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- WORKFLOW -->
        <section class="py-20 bg-white/90">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center mb-12">
                    <h2 class="text-3xl font-bold text-nsia-blue mb-3">
                        Le workflow en 5 étapes
                    </h2>
                    <p class="text-nsia-gray">
                        Un processus structuré et automatisé pour chaque audit
                    </p>
                </div>

                <div class="grid md:grid-cols-5 gap-4 relative">
                    <div
                        v-for="(step, idx) in [
                            { num: 1, title: 'Configuration', desc: 'Périodes, équipes, besoins' },
                            { num: 2, title: 'Chargement', desc: 'Évidences par les IT filiales' },
                            { num: 3, title: 'Validation', desc: 'Contrôle par les auditeurs IT' },
                            { num: 4, title: 'Audit CAC', desc: 'Observations et recommandations' },
                            { num: 5, title: 'Clôture', desc: 'Rapport final et suivi' },
                        ]"
                        :key="idx"
                        class="text-center"
                    >
                        <div class="w-16 h-16 mx-auto bg-nsia-blue text-white rounded-full flex items-center justify-center text-2xl font-bold mb-3 border-4 border-nsia-gold">
                            {{ step.num }}
                        </div>
                        <h4 class="font-bold text-nsia-blue mb-1">{{ step.title }}</h4>
                        <p class="text-xs text-nsia-gray">{{ step.desc }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA FINAL -->
        <section class="py-20 bg-nsia-blue/90 text-white">
            <div class="max-w-4xl mx-auto px-6 text-center">
                <h2 class="text-3xl font-bold mb-4">Prêt à démarrer ?</h2>
                <p class="text-white/80 mb-8 text-lg">
                    Connectez-vous avec votre compte NSIA pour accéder à l'application.
                </p>
                <Link
                    v-if="canLogin"
                    :href="route('login')"
                    class="inline-flex items-center px-8 py-4 bg-nsia-gold text-nsia-blue rounded-lg font-semibold hover:bg-nsia-gold-600 transition shadow-lg text-lg"
                >
                    Se connecter →
                </Link>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="bg-nsia-blue-800/95 text-white/60 py-8">
            <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row items-center justify-between text-sm">
                <div class="flex items-center space-x-3 mb-4 md:mb-0">
                    <div class="w-8 h-8 bg-nsia-gold rounded flex items-center justify-center font-bold text-nsia-blue">N</div>
                    <span>© {{ new Date().getFullYear() }} NSIA Holding · Tous droits réservés</span>
                </div>
                <div class="text-xs">
                    CAC Manager v1.0.0
                </div>
            </div>
        </footer>
    </div>
</template>