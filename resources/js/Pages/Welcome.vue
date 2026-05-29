<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import bgImage from '@/../img/background/b1.jpg';

const { t, locale } = useI18n();

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});

const langMenuOpen = ref(false);

const languages = [
    { code: 'fr', flag: '🇫🇷' },
    { code: 'en', flag: '🇬🇧' },
    { code: 'pt', flag: '🇵🇹' },
];

const currentLang = computed(() => languages.find(l => l.code === locale.value) || languages[0]);

function setLocale(code) {
    locale.value = code;
    localStorage.setItem('app_locale', code);
    langMenuOpen.value = false;
}

const features = computed(() => [
    {
        icon: '📋',
        title: t('welcome.features.audits.title'),
        description: t('welcome.features.audits.desc'),
    },
    {
        icon: '📎',
        title: t('welcome.features.evidences.title'),
        description: t('welcome.features.evidences.desc'),
    },
    {
        icon: '🔐',
        title: t('welcome.features.security.title'),
        description: t('welcome.features.security.desc'),
    },
    {
        icon: '🔍',
        title: t('welcome.features.cac.title'),
        description: t('welcome.features.cac.desc'),
    },
    {
        icon: '📊',
        title: t('welcome.features.dashboard.title'),
        description: t('welcome.features.dashboard.desc'),
    },
    {
        icon: '⚡',
        title: t('welcome.features.workflow.title'),
        description: t('welcome.features.workflow.desc'),
    },
]);
</script>

<template>
    <Head :title="t('welcome.page_title')" />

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
                    <!-- Sélecteur de langue -->
                    <div class="relative">
                        <button
                            @click="langMenuOpen = !langMenuOpen"
                            class="flex items-center space-x-1.5 text-sm border border-white/30 hover:border-nsia-gold rounded px-3 py-1.5 transition text-white hover:text-nsia-gold"
                        >
                            <span>{{ currentLang.flag }}</span>
                            <span class="uppercase font-medium tracking-wide">{{ currentLang.code }}</span>
                            <svg class="w-3 h-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div
                            v-if="langMenuOpen"
                            class="absolute right-0 mt-1 w-40 bg-white border border-nsia-gray-200 rounded shadow-lg z-50"
                        >
                            <button
                                v-for="lang in languages"
                                :key="lang.code"
                                @click="setLocale(lang.code)"
                                class="w-full flex items-center space-x-2 px-3 py-2 text-sm hover:bg-nsia-gray-50 transition"
                                :class="locale === lang.code ? 'text-nsia-blue font-semibold' : 'text-nsia-gray-700'"
                            >
                                <span>{{ lang.flag }}</span>
                                <span>{{ t('lang.' + lang.code) }}</span>
                                <span v-if="locale === lang.code" class="ml-auto text-nsia-blue">✓</span>
                            </button>
                        </div>
                    </div>

                    <Link
                        v-if="canLogin"
                        :href="route('login')"
                        class="px-4 py-2 text-sm font-medium text-white hover:text-nsia-gold transition"
                    >
                        {{ t('welcome.login') }}
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="px-4 py-2 text-sm font-semibold bg-nsia-gold text-nsia-blue rounded hover:bg-nsia-gold-600 transition"
                    >
                        {{ t('welcome.register') }}
                    </Link>
                </nav>
            </div>
        </header>

        <!-- Overlay pour fermer le menu -->
        <div v-if="langMenuOpen" class="fixed inset-0 z-40" @click="langMenuOpen = false"></div>

        <!-- HERO -->
        <section id="features" class="py-20 bg-nsia-blue/85">
            <div class="relative max-w-7xl mx-auto px-6 py-20 grid md:grid-cols-2 gap-12 items-center">
                <div>
                    <div class="inline-block bg-nsia-gold/20 text-nsia-gold px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider mb-4">
                        {{ t('welcome.badge') }}
                    </div>
                    <h1 class="text-4xl md:text-5xl font-bold leading-tight mb-6 text-white drop-shadow-lg">
                        {{ t('welcome.hero_title') }}<br>
                        <span class="text-nsia-gold">{{ t('welcome.hero_subtitle') }}</span>
                    </h1>
                    <p class="text-lg text-white/90 mb-8 leading-relaxed drop-shadow">
                        {{ t('welcome.hero_desc') }}
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <Link
                            v-if="canLogin"
                            :href="route('login')"
                            class="inline-flex items-center px-6 py-3 bg-nsia-gold text-nsia-blue rounded-lg font-semibold hover:bg-nsia-gold-600 transition shadow-lg"
                        >
                            {{ t('welcome.cta_access') }}
                        </Link>
                        <a
                            href="/downloads/guide-utilisateur-cac-manager.docx"
                            download="Guide-Utilisateur-CAC-Manager.docx"
                            class="inline-flex items-center gap-2 px-6 py-3 text-white border border-white/50 rounded-lg font-semibold hover:bg-white/10 transition"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M12 12v6m0 0l-3-3m3 3l3-3M12 4v8" />
                            </svg>
                            {{ t('welcome.cta_more') }}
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
                                <span class="bg-nsia-gold text-nsia-blue text-xs font-bold px-2 py-1 rounded">{{ t('welcome.status_ongoing') }}</span>
                            </div>
                            <div class="flex items-center space-x-3 bg-nsia-blue/80 rounded p-3">
                                <span class="text-2xl">📎</span>
                                <div class="flex-1">
                                    <div class="text-sm font-semibold">PSSI v2 - {{ t('welcome.status_validated') }}</div>
                                    <div class="text-xs text-white/70">Auditeur IT · {{ t('welcome.two_hours_ago') }}</div>
                                </div>
                                <span class="text-green-300">✓</span>
                            </div>
                            <div class="flex items-center space-x-3 bg-nsia-blue/80 rounded p-3">
                                <span class="text-2xl">🔍</span>
                                <div class="flex-1">
                                    <div class="text-sm font-semibold">3 {{ t('welcome.critical_obs') }}</div>
                                    <div class="text-xs text-white/70">{{ t('welcome.before_close') }}</div>
                                </div>
                                <span class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded">!</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FEATURES -->
        <section class="py-20 bg-nsia-gray-50/95">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center mb-12">
                    <h2 class="text-3xl font-bold text-nsia-blue mb-3">
                        {{ t('welcome.features_title') }}
                    </h2>
                    <p class="text-nsia-gray max-w-2xl mx-auto">
                        {{ t('welcome.features_subtitle') }}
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
                        {{ t('welcome.workflow_title') }}
                    </h2>
                    <p class="text-nsia-gray">
                        {{ t('welcome.workflow_subtitle') }}
                    </p>
                </div>

                <div class="grid md:grid-cols-5 gap-4 relative">
                    <div
                        v-for="(step, idx) in [
                            { num: 1, titleKey: 'step1', descKey: 'step1_desc' },
                            { num: 2, titleKey: 'step2', descKey: 'step2_desc' },
                            { num: 3, titleKey: 'step3', descKey: 'step3_desc' },
                            { num: 4, titleKey: 'step4', descKey: 'step4_desc' },
                            { num: 5, titleKey: 'step5', descKey: 'step5_desc' },
                        ]"
                        :key="idx"
                        class="text-center"
                    >
                        <div class="w-16 h-16 mx-auto bg-nsia-blue text-white rounded-full flex items-center justify-center text-2xl font-bold mb-3 border-4 border-nsia-gold">
                            {{ step.num }}
                        </div>
                        <h4 class="font-bold text-nsia-blue mb-1">{{ t('welcome.' + step.titleKey) }}</h4>
                        <p class="text-xs text-nsia-gray">{{ t('welcome.' + step.descKey) }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA FINAL -->
        <section class="py-20 bg-nsia-blue/90 text-white">
            <div class="max-w-4xl mx-auto px-6 text-center">
                <h2 class="text-3xl font-bold mb-4">{{ t('welcome.cta_title') }}</h2>
                <p class="text-white/80 mb-8 text-lg">
                    {{ t('welcome.cta_desc') }}
                </p>
                <Link
                    v-if="canLogin"
                    :href="route('login')"
                    class="inline-flex items-center px-8 py-4 bg-nsia-gold text-nsia-blue rounded-lg font-semibold hover:bg-nsia-gold-600 transition shadow-lg text-lg"
                >
                    {{ t('welcome.cta_login') }}
                </Link>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="bg-nsia-blue-800/95 text-white/60 py-8">
            <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row items-center justify-between text-sm">
                <div class="flex items-center space-x-3 mb-4 md:mb-0">
                    <div class="w-8 h-8 bg-nsia-gold rounded flex items-center justify-center font-bold text-nsia-blue">N</div>
                    <span>© {{ new Date().getFullYear() }} NSIA Holding · {{ t('welcome.rights') }}</span>
                </div>
                <div class="text-xs">
                    CAC Manager v1.0.0
                </div>
            </div>
        </footer>
    </div>
</template>
