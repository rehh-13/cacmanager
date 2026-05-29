<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import FlashMessages from '@/Components/FlashMessages.vue';

const { t } = useI18n();

const page = usePage();
const user = computed(() => page.props.auth.user);
const roles = computed(() => user.value?.roles || []);

const sidebarOpen = ref(true);

function hasRole(role) {
    return roles.value.includes(role);
}

function hasAnyRole(...rolesToCheck) {
    return rolesToCheck.some(r => roles.value.includes(r));
}

function logout() {
    router.post(route('logout'));
}

const menuItems = computed(() => {
    const items = [
        { label: t('nav.dashboard'), route: 'dashboard', icon: '📊', show: true },
    ];

    items.push({
        label: t('nav.audits'),
        route: 'audits.index',
        icon: '📋',
        show: hasAnyRole('admin_it', 'gestionnaire_audit', 'auditeur_it', 'it_filiale', 'cac'),
    });

    items.push({
        label: t('nav.evidences'),
        route: 'evidences.index',
        icon: '📎',
        show: hasAnyRole('admin_it', 'gestionnaire_audit', 'auditeur_it', 'it_filiale'),
    });

    items.push({
        label: t('nav.observations'),
        route: 'observations.index',
        icon: '🔍',
        show: hasAnyRole('admin_it', 'gestionnaire_audit', 'cac'),
    });

    items.push({
        label: t('nav.rapports'),
        route: 'rapports.index',
        icon: '📄',
        show: hasAnyRole('admin_it', 'gestionnaire_audit', 'cac'),
    });

    if (hasAnyRole('admin_it', 'gestionnaire_audit')) {
        items.push({ label: '—', show: true, separator: true });
        items.push({ label: t('nav.periodes'), route: 'periodes.index', icon: '📅', show: true });
    }

    if (hasRole('admin_it')) {
        items.push({ label: t('nav.users'),        route: 'users.index',        icon: '👥', show: true });
        items.push({ label: t('nav.referentiels'), route: 'referentiels.index', icon: '🏢', show: true });
        items.push({ label: t('nav.logs'),         route: 'logs.index',         icon: '📝', show: true });
    }

    return items.filter(i => i.show);
});
</script>

<template>
    <div class="min-h-screen bg-nsia-gray-50 flex">
        <!-- Sidebar -->
        <aside
            :class="sidebarOpen ? 'w-64' : 'w-16'"
            class="bg-nsia-blue text-white flex flex-col transition-all duration-200 shadow-lg"
        >
            <!-- Logo / titre -->
            <div class="h-16 flex items-center justify-between px-4 border-b border-nsia-blue-700">
                <div v-if="sidebarOpen" class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-nsia-gold rounded flex items-center justify-center font-bold text-nsia-blue">
                        N
                    </div>
                    <span class="font-bold text-lg">CAC Manager</span>
                </div>
                <button
                    @click="sidebarOpen = !sidebarOpen"
                    class="text-white/70 hover:text-nsia-gold transition"
                >
                    ☰
                </button>
            </div>

            <!-- Menu -->
            <nav class="flex-1 py-4 space-y-1 px-2">
                <template v-for="(item, idx) in menuItems" :key="idx">
                    <div v-if="item.separator" class="border-t border-nsia-blue-700 my-2"></div>
                    <Link
                        v-else
                        :href="item.route ? route(item.route) : '#'"
                        class="flex items-center px-3 py-2 rounded hover:bg-nsia-blue-600 transition group"
                        :class="route().current(item.route) ? 'bg-nsia-blue-700 border-l-4 border-nsia-gold' : ''"
                    >
                        <span class="text-xl">{{ item.icon }}</span>
                        <span v-if="sidebarOpen" class="ml-3 text-sm font-medium">{{ item.label }}</span>
                    </Link>
                </template>
            </nav>

            <!-- Footer sidebar -->
            <div v-if="sidebarOpen" class="p-4 border-t border-nsia-blue-700 text-xs text-white/50">
                <div class="flex items-center justify-between">
                    <span>NSIA Holding</span>
                    <span>v1.0.0</span>
                </div>
            </div>
        </aside>

        <!-- Main area -->
        <div class="flex-1 flex flex-col">
            <!-- Header -->
            <header class="h-16 bg-white border-b border-nsia-gray-200 flex items-center justify-between px-6 shadow-sm">
                <h1 class="text-lg font-semibold text-nsia-blue">
                    <slot name="header">Application CAC</slot>
                </h1>

                <div class="flex items-center space-x-4">
                    <!-- Infos utilisateur -->
                    <div class="text-right">
                        <div class="text-sm font-semibold text-nsia-blue">{{ user?.full_name }}</div>
                        <div class="text-xs text-nsia-gray">{{ roles.join(', ') }}</div>
                    </div>
                    <div class="w-10 h-10 bg-nsia-blue text-white rounded-full flex items-center justify-center font-semibold">
                        {{ user?.prenom?.[0] }}{{ user?.nom?.[0] }}
                    </div>
                    <button
                        @click="logout"
                        class="text-sm text-nsia-gray hover:text-nsia-blue border border-nsia-gray-300 hover:border-nsia-blue rounded px-3 py-1 transition"
                    >
                        {{ t('nav.logout') }}
                    </button>
                </div>
            </header>

            <!-- Flash messages -->
            <FlashMessages />

            <!-- Contenu de la page -->
            <main class="flex-1 p-6 overflow-auto">
                <slot />
            </main>
        </div>

    </div>
</template>
