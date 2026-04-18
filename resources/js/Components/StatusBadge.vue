<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
    type: { type: String, default: 'default' }, // default, audit, evidence, observation
});

const config = computed(() => {
    const map = {
        // Audits
        'en_preparation':     { bg: 'bg-nsia-gray-100', text: 'text-nsia-gray-700', label: 'En préparation' },
        'en_validation':      { bg: 'bg-blue-100',      text: 'text-blue-800',      label: 'En validation' },
        'publie_cac':         { bg: 'bg-nsia-gold/20',  text: 'text-nsia-gold-700', label: 'Publié CAC' },
        'approuve':           { bg: 'bg-green-100',     text: 'text-green-800',     label: 'Conforme' },
        'non_conforme':       { bg: 'bg-red-100',       text: 'text-red-800',       label: 'Non conforme' },
        'cloture':            { bg: 'bg-nsia-gray-200', text: 'text-nsia-gray-700', label: 'Clôturé' },

        // Évidences
        'brouillon':          { bg: 'bg-nsia-gray-100', text: 'text-nsia-gray-700', label: 'Brouillon' },
        'soumise':            { bg: 'bg-blue-100',      text: 'text-blue-800',      label: 'Soumise' },
        'validee':            { bg: 'bg-green-100',     text: 'text-green-800',     label: 'Validée' },
        'rejetee':            { bg: 'bg-red-100',       text: 'text-red-800',       label: 'Rejetée' },

        // Besoins
        'publie':             { bg: 'bg-nsia-blue/10',  text: 'text-nsia-blue',     label: 'Publié' },
        'en_cours':           { bg: 'bg-blue-100',      text: 'text-blue-800',      label: 'En cours' },
        'satisfait':          { bg: 'bg-green-100',     text: 'text-green-800',     label: 'Satisfait' },
        'non_satisfait':      { bg: 'bg-red-100',       text: 'text-red-800',       label: 'Non satisfait' },

        // Périodes
        'preparation':        { bg: 'bg-nsia-gray-100', text: 'text-nsia-gray-700', label: 'Préparation' },
        'validation_interne': { bg: 'bg-blue-100',      text: 'text-blue-800',      label: 'Validation interne' },
        'disponible_cac':    { bg: 'bg-nsia-gold/20',  text: 'text-nsia-gold-700', label: 'Disponible CAC' },
        'cloturee':           { bg: 'bg-nsia-gray-200', text: 'text-nsia-gray-700', label: 'Clôturée' },

        // Observations (types)
        'remarque':           { bg: 'bg-blue-100',      text: 'text-blue-800',      label: 'Remarque' },
        'recommandation':     { bg: 'bg-nsia-gold/20',  text: 'text-nsia-gold-700', label: 'Recommandation' },
        'non_conformite':     { bg: 'bg-red-100',       text: 'text-red-800',       label: 'Non-conformité' },

        // Niveaux de risque
        'faible':             { bg: 'bg-green-100',     text: 'text-green-800',     label: 'Faible' },
        'moyen':              { bg: 'bg-nsia-gold/20',  text: 'text-nsia-gold-700', label: 'Moyen' },
        'eleve':              { bg: 'bg-orange-100',    text: 'text-orange-800',    label: 'Élevé' },
        'critique':           { bg: 'bg-red-100',       text: 'text-red-800',       label: 'Critique' },

        // Comptes
        'actif':              { bg: 'bg-green-100',     text: 'text-green-800',     label: 'Actif' },
        'active':             { bg: 'bg-green-100',     text: 'text-green-800',     label: 'Active' },
        'suspendu':           { bg: 'bg-red-100',       text: 'text-red-800',       label: 'Suspendu' },
        'inactif':            { bg: 'bg-nsia-gray-200', text: 'text-nsia-gray-700', label: 'Inactif' },
        'inactive':           { bg: 'bg-nsia-gray-200', text: 'text-nsia-gray-700', label: 'Inactive' },

        // Conclusions rapport
        'conforme':           { bg: 'bg-green-100',     text: 'text-green-800',     label: 'Conforme' },
    };

    return map[props.status] || { bg: 'bg-nsia-gray-100', text: 'text-nsia-gray-700', label: props.status };
});
</script>

<template>
    <span :class="[config.bg, config.text]" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap">
        {{ config.label }}
    </span>
</template>