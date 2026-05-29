<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineProps({
    canResetPassword: { type: Boolean },
    status:           { type: String },
    microsoftRedirectUrl: { type: String },
});

const form = useForm({ email: '', password: '', remember: false });

const submit = () => form.post(route('login'), { onFinish: () => form.reset('password') });
</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.login.title')" />

        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-nsia-blue">{{ t('auth.login.heading') }}</h2>
            <p class="text-sm text-nsia-gray mt-1">{{ t('auth.login.subtitle') }}</p>
        </div>

        <div v-if="status" class="mb-4 text-sm font-medium text-green-700 bg-green-50 border border-green-200 rounded p-3">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label for="email" class="block text-sm font-medium text-nsia-gray-700 mb-1">
                    {{ t('auth.login.email') }}
                </label>
                <input id="email" type="email" v-model="form.email" required autofocus autocomplete="username"
                    class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                    :placeholder="t('auth.login.email_placeholder')" />
                <div v-if="form.errors.email" class="text-red-600 text-xs mt-1">{{ form.errors.email }}</div>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-nsia-gray-700 mb-1">
                    {{ t('auth.login.password') }}
                </label>
                <input id="password" type="password" v-model="form.password" required autocomplete="current-password"
                    class="w-full border border-nsia-gray-300 rounded px-3 py-2 text-sm focus:border-nsia-blue focus:ring-1 focus:ring-nsia-blue"
                    :placeholder="t('auth.login.password_placeholder')" />
                <div v-if="form.errors.password" class="text-red-600 text-xs mt-1">{{ form.errors.password }}</div>
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center text-sm text-nsia-gray-700">
                    <input type="checkbox" v-model="form.remember" class="rounded border-nsia-gray-300 text-nsia-blue focus:ring-nsia-blue" />
                    <span class="ml-2">{{ t('auth.login.remember') }}</span>
                </label>
                <Link v-if="canResetPassword" :href="route('password.request')" class="text-sm text-nsia-blue hover:text-nsia-gold transition">
                    {{ t('auth.login.forgot') }}
                </Link>
            </div>

            <button type="submit" :disabled="form.processing"
                class="w-full bg-nsia-blue text-white font-semibold py-2.5 rounded hover:bg-nsia-blue-600 transition disabled:opacity-50 flex items-center justify-center">
                <span v-if="form.processing">{{ t('auth.login.submitting') }}</span>
                <span v-else>{{ t('auth.login.submit') }}</span>
            </button>
        </form>

        <div class="relative my-5">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-nsia-gray-200"></div></div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-white px-3 text-nsia-gray">{{ t('auth.login.or') }}</span>
            </div>
        </div>

        <a :href="microsoftRedirectUrl"
            class="w-full flex items-center justify-center gap-3 border border-nsia-gray-300 rounded py-2.5 text-sm font-medium text-nsia-gray-700 hover:bg-gray-50 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 21 21" width="20" height="20">
                <rect x="1" y="1" width="9" height="9" fill="#F25022"/>
                <rect x="11" y="1" width="9" height="9" fill="#7FBA00"/>
                <rect x="1" y="11" width="9" height="9" fill="#00A4EF"/>
                <rect x="11" y="11" width="9" height="9" fill="#FFB900"/>
            </svg>
            {{ t('auth.login.microsoft') }}
        </a>

        <p class="text-xs text-center text-nsia-gray mt-3">{{ t('auth.login.nsia_tip') }}</p>

        <div class="mt-6 pt-6 border-t border-nsia-gray-200 text-center text-sm">
            <span class="text-nsia-gray">{{ t('auth.login.no_account') }} </span>
            <Link :href="route('register')" class="text-nsia-blue font-semibold hover:text-nsia-gold transition">
                {{ t('auth.login.create_account') }}
            </Link>
        </div>
    </GuestLayout>
</template>
