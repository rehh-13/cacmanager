<script setup>
import { Link } from '@inertiajs/vue3';
import bgImage from '@/../img/background/b1.jpg';
</script>

<template>
    <div
        class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-cover bg-center bg-fixed relative"
        :style="{ backgroundImage: `url(${bgImage})` }"
    >
        <!-- Voile bleu NSIA semi-transparent -->
        <div  class="absolute inset-0 bg-nsia-gray-50/80"></div>

        <!-- Logo -->
        <div class="relative text-center mb-6 z-10">
            <div class="inline-flex items-center space-x-3">
                <div class="w-14 h-14 bg-nsia-gold rounded-lg flex items-center justify-center text-nsia-blue text-3xl font-bold">
                    N
                </div>
                <div class="text-nsia-blue text-left">
                    <div class="text-2xl font-bold">NSIA</div>
                    <div class="text-sm text-nsia-blue/70 uppercase tracking-wider">CAC Manager</div>
                </div>
            </div>
        </div>

        <!-- Card login/register -->
        <div class="relative w-full sm:max-w-md mt-6 px-6 py-6 bg-white shadow-2xl overflow-hidden sm:rounded-lg border-t-4 border-nsia-gold z-10">
            <slot />
        </div>

        <!-- Footer -->
        <div class="relative mt-6 text-nsia-blue/100 text-xs z-10">
            © {{ new Date().getFullYear() }} NSIA Holding Assurances— Tous droits réservés
        </div>
    </div>
</template>