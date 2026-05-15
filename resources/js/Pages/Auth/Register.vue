<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    microsoftRedirectUrl: {
        type: String,
    },
});

const form = useForm({
    prenom: '',
    nom: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Inscription" />

        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-nsia-blue">Créer un compte</h2>
            <p class="text-sm text-nsia-gray mt-1">Rejoignez la plateforme CAC Manager</p>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Prénom + Nom (sur 2 colonnes) -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="prenom" class="block text-sm font-medium text-nsia-gray-700 mb-1">
                        Prénom
                    </label>
                    <input
                        id="prenom"
                        type="text"
                        v-model="form.prenom"
                        required
                        autofocus
                        autocomplete="given-name"
                        class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                        placeholder="Marie"
                    />
                    <div v-if="form.errors.prenom" class="text-red-600 text-xs mt-1">{{ form.errors.prenom }}</div>
                </div>

                <div>
                    <label for="nom" class="block text-sm font-medium text-nsia-gray-700 mb-1">
                        Nom
                    </label>
                    <input
                        id="nom"
                        type="text"
                        v-model="form.nom"
                        required
                        autocomplete="family-name"
                        class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                        placeholder="KOUAME"
                    />
                    <div v-if="form.errors.nom" class="text-red-600 text-xs mt-1">{{ form.errors.nom }}</div>
                </div>
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-medium text-nsia-gray-700 mb-1">
                    Adresse email professionnelle
                </label>
                <input
                    id="email"
                    type="email"
                    v-model="form.email"
                    required
                    autocomplete="username"
                    class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                    placeholder="votreadresse@domaine.com"
                />
                <div v-if="form.errors.email" class="text-red-600 text-xs mt-1">{{ form.errors.email }}</div>
            </div>

            <!-- Mot de passe -->
            <div>
                <label for="password" class="block text-sm font-medium text-nsia-gray-700 mb-1">
                    Mot de passe
                </label>
                <input
                    id="password"
                    type="password"
                    v-model="form.password"
                    required
                    autocomplete="new-password"
                    class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                    placeholder="Au moins 8 caractères"
                />
                <div v-if="form.errors.password" class="text-red-600 text-xs mt-1">{{ form.errors.password }}</div>
            </div>

            <!-- Confirmation mot de passe -->
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-nsia-gray-700 mb-1">
                    Confirmer le mot de passe
                </label>
                <input
                    id="password_confirmation"
                    type="password"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                    class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                    placeholder="Retapez le mot de passe"
                />
                <div v-if="form.errors.password_confirmation" class="text-red-600 text-xs mt-1">{{ form.errors.password_confirmation }}</div>
            </div>

            <!-- Note d'information -->
            <div class="bg-nsia-gold/10 border border-nsia-gold/30 rounded p-3 text-xs text-nsia-gray-700">
                ℹ️ Votre compte sera créé avec un accès limité. Un administrateur vous attribuera ensuite vos rôles et périmètres.
            </div>

            <!-- Bouton -->
            <button
                type="submit"
                :disabled="form.processing"
                class="w-full bg-nsia-blue text-white font-semibold py-2.5 rounded hover:bg-nsia-blue-600 transition disabled:opacity-50 flex items-center justify-center"
            >
                <span v-if="form.processing">Création en cours...</span>
                <span v-else>Créer mon compte →</span>
            </button>
        </form>

        <!-- Séparateur -->
        <div class="relative my-5">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-nsia-gray-200"></div>
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-white px-3 text-nsia-gray">ou</span>
            </div>
        </div>

        <!-- Bouton Microsoft -->
        <a
            :href="microsoftRedirectUrl"
            class="w-full flex items-center justify-center gap-3 border border-nsia-gray-300 rounded py-2.5 text-sm font-medium text-nsia-gray-700 hover:bg-gray-50 transition"
        >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 21 21" width="20" height="20">
                <rect x="1" y="1" width="9" height="9" fill="#F25022"/>
                <rect x="11" y="1" width="9" height="9" fill="#7FBA00"/>
                <rect x="1" y="11" width="9" height="9" fill="#00A4EF"/>
                <rect x="11" y="11" width="9" height="9" fill="#FFB900"/>
            </svg>
            S'inscrire avec Microsoft
        </a>

        <!-- Note personnel interne -->
        <p class="text-xs text-center text-nsia-gray mt-3">
            👋 Personnel NSIA ? Ignorez le formulaire et utilisez directement le bouton <span class="font-semibold text-nsia-blue">Microsoft</span> ci-dessus.
        </p>

        <!-- Lien vers connexion -->
        <div class="mt-6 pt-6 border-t border-nsia-gray-200 text-center text-sm">
            <span class="text-nsia-gray">Déjà inscrit ? </span>
            <Link :href="route('login')" class="text-nsia-blue font-semibold hover:text-nsia-gold transition">
                Se connecter
            </Link>
        </div>
    </GuestLayout>
</template>