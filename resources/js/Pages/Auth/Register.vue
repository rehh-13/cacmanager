<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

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
                    placeholder="prenom.nom@nsia.com"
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

        <!-- Lien vers connexion -->
        <div class="mt-6 pt-6 border-t border-nsia-gray-200 text-center text-sm">
            <span class="text-nsia-gray">Déjà inscrit ? </span>
            <Link :href="route('login')" class="text-nsia-blue font-semibold hover:text-nsia-gold transition">
                Se connecter
            </Link>
        </div>
    </GuestLayout>
</template>