<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import * as d3 from 'd3';
import * as topojson from 'topojson-client';

const props = defineProps({
    auditsByCountry: { type: Array, default: () => [] },
});

const emit = defineEmits(['select-country']);

const mapEl  = ref(null);
const tooltip = ref({ visible: false, x: 0, y: 0, name: '', total: 0, en_cours: 0, known: false });
let svgEl = null;

/* ── Mappings ─────────────────────────────────────────────────── */

/* ISO alpha-3 (DB) → numeric (world-atlas) */
const ALPHA3_TO_NUM = {
    DZA:12, AGO:24, BWA:72, BDI:108, CMR:120, CPV:132, CAF:140,
    TCD:148, COM:174, COG:178, COD:180, BEN:204, GNQ:226, ETH:231,
    ERI:232, DJI:262, GAB:266, GMB:270, GHA:288, GIN:324, CIV:384,
    KEN:404, LBR:430, LBY:434, MDG:450, MWI:454, MLI:466, MRT:478,
    MUS:480, MAR:504, MOZ:508, NAM:516, NER:562, NGA:566, GNB:624,
    RWA:646, STP:678, SEN:686, SLE:694, SOM:706, ZAF:710, ZWE:716,
    SSD:728, SDN:729, ESH:732, TGO:768, TUN:788, UGA:800, EGY:818,
    TZA:834, BFA:854, ZMB:894,
};

/* Numeric → alpha-3 */
const NUM_TO_ALPHA3 = Object.fromEntries(
    Object.entries(ALPHA3_TO_NUM).map(([a3, num]) => [num, a3])
);

const AF_CODES = new Set(Object.values(ALPHA3_TO_NUM));

/* ── Data index ───────────────────────────────────────────────── */
const dataByAlpha3 = computed(() => {
    const map = {};
    props.auditsByCountry.forEach(c => { map[c.code_iso] = c; });
    return map;
});

/* ── Colors ───────────────────────────────────────────────────── */
function fillFor(alpha3) {
    const d = dataByAlpha3.value[alpha3];
    if (!d || d.total === 0) return '#cbd5e1';
    return d.en_cours > 0 ? '#1e3a5f' : '#c8a84b';
}

/* ── D3 render ────────────────────────────────────────────────── */
function render() {
    if (!mapEl.value) return;
    mapEl.value.innerHTML = '';

    const w = mapEl.value.clientWidth || 600;
    const h = Math.min(Math.round(w * 0.55), 420);

    svgEl = d3.select(mapEl.value).append('svg')
        .attr('width', '100%')
        .attr('height', h)
        .attr('viewBox', `0 0 ${w} ${h}`);

    d3.json('https://cdn.jsdelivr.net/npm/world-atlas@2/countries-110m.json')
        .then(world => {
            const allFeats = topojson.feature(world, world.objects.countries).features;
            const afFeats  = allFeats.filter(f => AF_CODES.has(+f.id));
            const afGeo    = { type: 'FeatureCollection', features: afFeats };

            const proj = d3.geoMercator().fitSize([w, h - 4], afGeo);
            const path = d3.geoPath().projection(proj);

            svgEl.selectAll('path')
                .data(afFeats)
                .enter().append('path')
                .attr('d', path)
                .attr('fill', d => fillFor(NUM_TO_ALPHA3[+d.id]))
                .attr('stroke', '#ffffff')
                .attr('stroke-width', 0.6)
                .style('cursor', d => {
                    const a3 = NUM_TO_ALPHA3[+d.id];
                    return (a3 && dataByAlpha3.value[a3]?.total > 0) ? 'pointer' : 'default';
                })
                .on('click', (event, d) => {
                    const a3 = NUM_TO_ALPHA3[+d.id];
                    const entry = a3 && dataByAlpha3.value[a3];
                    if (entry) emit('select-country', entry);
                })
                .on('mouseover', (event, d) => {
                    const a3    = NUM_TO_ALPHA3[+d.id];
                    const entry = a3 ? dataByAlpha3.value[a3] : null;
                    d3.select(event.currentTarget).attr('fill', '#38bdf8');
                    tooltip.value = {
                        visible:  true,
                        known:    !!entry,
                        name:     entry?.libelle ?? '—',
                        total:    entry?.total    ?? 0,
                        en_cours: entry?.en_cours  ?? 0,
                    };
                })
                .on('mousemove', event => {
                    const rect = mapEl.value.getBoundingClientRect();
                    tooltip.value.x = event.clientX - rect.left + 12;
                    tooltip.value.y = event.clientY - rect.top  - 36;
                })
                .on('mouseout', (event, d) => {
                    const a3 = NUM_TO_ALPHA3[+d.id];
                    d3.select(event.currentTarget).attr('fill', fillFor(a3));
                    tooltip.value.visible = false;
                });

            /* Dots on countries with audits */
            afFeats.forEach(feat => {
                const a3 = NUM_TO_ALPHA3[+feat.id];
                if (!a3 || !dataByAlpha3.value[a3]?.total) return;
                const c = path.centroid(feat);
                if (isNaN(c[0])) return;
                svgEl.append('circle').attr('cx', c[0]).attr('cy', c[1]).attr('r', 5)
                    .attr('fill', '#fff').attr('stroke', '#1e3a5f').attr('stroke-width', 2)
                    .style('pointer-events', 'none');
                svgEl.append('circle').attr('cx', c[0]).attr('cy', c[1]).attr('r', 2.5)
                    .attr('fill', '#1e3a5f').style('pointer-events', 'none');
            });
        })
        .catch(() => {
            if (mapEl.value)
                mapEl.value.innerHTML = '<div class="flex items-center justify-center h-full text-sm text-gray-400">Carte indisponible</div>';
        });
}

onMounted(render);
watch(() => props.auditsByCountry, render, { deep: true });

onBeforeUnmount(() => {
    if (svgEl) svgEl.remove();
});
</script>

<template>
    <div class="relative select-none">
        <!-- Map container -->
        <div ref="mapEl" class="w-full" style="min-height:200px;"></div>

        <!-- Tooltip -->
        <Transition name="tip">
            <div
                v-if="tooltip.visible"
                class="absolute z-20 pointer-events-none bg-nsia-blue text-white text-xs rounded-lg px-3 py-2 shadow-lg leading-relaxed"
                :style="{ left: tooltip.x + 'px', top: tooltip.y + 'px' }"
            >
                <div class="font-semibold">{{ tooltip.name }}</div>
                <template v-if="tooltip.known">
                    <div class="text-nsia-gold">{{ tooltip.total }} audit(s)</div>
                    <div v-if="tooltip.en_cours > 0" class="text-blue-200">{{ tooltip.en_cours }} en cours</div>
                    <div v-else-if="tooltip.total === 0" class="text-slate-300">Aucun audit</div>
                </template>
                <div v-else class="text-slate-300 italic">Non configuré</div>
            </div>
        </Transition>

        <!-- Legend -->
        <div class="flex items-center gap-5 mt-3 text-xs text-gray-500 justify-center">
            <span class="flex items-center gap-1.5">
                <span class="inline-block w-3 h-3 rounded-sm" style="background:#1e3a5f;"></span>
                Audits en cours
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block w-3 h-3 rounded-sm" style="background:#c8a84b;"></span>
                Audits clôturés
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block w-3 h-3 rounded-sm bg-slate-300"></span>
                Aucun audit
            </span>
        </div>
    </div>
</template>

<style scoped>
.tip-enter-active, .tip-leave-active { transition: opacity .1s; }
.tip-enter-from, .tip-leave-to { opacity: 0; }
</style>
