<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    status: { type: String, required: true },
});

const config = computed(() => {
    const map = {
        'en_preparation':    { bg: 'bg-nsia-gray-100', text: 'text-nsia-gray-700', key: 'en_preparation' },
        'en_validation':     { bg: 'bg-blue-100',      text: 'text-blue-800',      key: 'en_validation' },
        'publie_cac':        { bg: 'bg-nsia-gold/20',  text: 'text-nsia-gold-700', key: 'publie_cac' },
        'approuve':          { bg: 'bg-green-100',     text: 'text-green-800',     key: 'approuve' },
        'non_conforme':      { bg: 'bg-red-100',       text: 'text-red-800',       key: 'non_conforme' },
        'cloture':           { bg: 'bg-nsia-gray-200', text: 'text-nsia-gray-700', key: 'cloture' },
        'brouillon':         { bg: 'bg-nsia-gray-100', text: 'text-nsia-gray-700', key: 'brouillon' },
        'soumise':           { bg: 'bg-blue-100',      text: 'text-blue-800',      key: 'soumise' },
        'validee':           { bg: 'bg-green-100',     text: 'text-green-800',     key: 'validee' },
        'rejetee':           { bg: 'bg-red-100',       text: 'text-red-800',       key: 'rejetee' },
        'publie':            { bg: 'bg-nsia-blue/10',  text: 'text-nsia-blue',     key: 'publie' },
        'en_cours':          { bg: 'bg-blue-100',      text: 'text-blue-800',      key: 'en_cours' },
        'satisfait':         { bg: 'bg-green-100',     text: 'text-green-800',     key: 'satisfait' },
        'non_satisfait':     { bg: 'bg-red-100',       text: 'text-red-800',       key: 'non_satisfait' },
        'preparation':       { bg: 'bg-nsia-gray-100', text: 'text-nsia-gray-700', key: 'preparation' },
        'validation_interne':{ bg: 'bg-blue-100',      text: 'text-blue-800',      key: 'validation_interne' },
        'disponible_cac':    { bg: 'bg-nsia-gold/20',  text: 'text-nsia-gold-700', key: 'disponible_cac' },
        'cloturee':          { bg: 'bg-nsia-gray-200', text: 'text-nsia-gray-700', key: 'cloturee' },
        'remarque':          { bg: 'bg-blue-100',      text: 'text-blue-800',      key: 'remarque' },
        'recommandation':    { bg: 'bg-nsia-gold/20',  text: 'text-nsia-gold-700', key: 'recommandation' },
        'non_conformite':    { bg: 'bg-red-100',       text: 'text-red-800',       key: 'non_conformite' },
        'faible':            { bg: 'bg-green-100',     text: 'text-green-800',     key: 'faible' },
        'moyen':             { bg: 'bg-nsia-gold/20',  text: 'text-nsia-gold-700', key: 'moyen' },
        'eleve':             { bg: 'bg-orange-100',    text: 'text-orange-800',    key: 'eleve' },
        'critique':          { bg: 'bg-red-100',       text: 'text-red-800',       key: 'critique' },
        'actif':             { bg: 'bg-green-100',     text: 'text-green-800',     key: 'actif' },
        'active':            { bg: 'bg-green-100',     text: 'text-green-800',     key: 'active' },
        'suspendu':          { bg: 'bg-red-100',       text: 'text-red-800',       key: 'suspendu' },
        'inactif':           { bg: 'bg-nsia-gray-200', text: 'text-nsia-gray-700', key: 'inactif' },
        'inactive':          { bg: 'bg-nsia-gray-200', text: 'text-nsia-gray-700', key: 'inactive' },
        'conforme':          { bg: 'bg-green-100',     text: 'text-green-800',     key: 'conforme' },
    };

    const entry = map[props.status];
    if (!entry) return { bg: 'bg-nsia-gray-100', text: 'text-nsia-gray-700', label: props.status };
    return { bg: entry.bg, text: entry.text, label: t('status.' + entry.key) };
});
</script>

<template>
    <span :class="[config.bg, config.text]" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap">
        {{ config.label }}
    </span>
</template>
