<?php

namespace App\Console\Commands;

use App\Models\Besoin;
use App\Notifications\RappelEcheanceBesoin;
use Illuminate\Console\Command;

class RappelsEcheanceCommand extends Command
{
    protected $signature = 'cac:rappels-echeance
                            {--dry-run : Simulation sans envoyer d\'email}';

    protected $description = 'Envoie les rappels d\'échéance aux IT filiales pour les besoins à venir ou dépassés';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('🧪 Mode DRY-RUN — aucun email ne sera envoyé.');
        }

        // Jours pour lesquels on envoie un rappel
        // 7 jours avant, 1 jour avant, et 0/négatif = retard
        $today = now()->startOfDay();
        $jours = [7, 1, 0];

        $totalEnvois = 0;

        foreach ($jours as $j) {
            $dateCible = $today->copy()->addDays($j);

            $besoins = Besoin::query()
                ->whereDate('date_echeance', $dateCible)
                ->whereNotNull('responsable_it_id')
                ->whereHas('audit', fn($q) => $q->whereNotIn('statut_audit', ['cloture', 'approuve']))
                ->whereDoesntHave('evidences', fn($q) => $q->where('statut_evidence', 'validee'))
                ->with(['audit.filiale', 'responsableIt', 'evidences'])
                ->get();

            $this->info("📅 J" . ($j > 0 ? '-' . $j : ($j === 0 ? '0 (retard)' : '+' . abs($j))) .
                       " : " . $besoins->count() . " besoin(s) à notifier");

            foreach ($besoins as $besoin) {
                if (! $besoin->responsableIt || $besoin->responsableIt->statut_compte !== 'actif') {
                    continue;
                }

                $this->line("  → " . $besoin->responsableIt->email . " : " . $besoin->intitule);

                if (! $dryRun) {
                    $besoin->responsableIt->notify(new RappelEcheanceBesoin($besoin, $j));
                }

                $totalEnvois++;
            }
        }

        // Aussi traiter les retards (échéance passée depuis plus d'1 jour)
        $besoinsEnRetard = Besoin::query()
            ->whereDate('date_echeance', '<', $today)
            ->whereNotNull('responsable_it_id')
            ->whereHas('audit', fn($q) => $q->whereNotIn('statut_audit', ['cloture', 'approuve']))
            ->whereDoesntHave('evidences', fn($q) => $q->where('statut_evidence', 'validee'))
            ->with(['audit.filiale', 'responsableIt', 'evidences'])
            ->get();

        if ($besoinsEnRetard->isNotEmpty()) {
            $this->warn("🔴 " . $besoinsEnRetard->count() . " besoin(s) en retard");

            foreach ($besoinsEnRetard as $besoin) {
                if (! $besoin->responsableIt || $besoin->responsableIt->statut_compte !== 'actif') {
                    continue;
                }

                $joursRetard = -1 * $today->diffInDays($besoin->date_echeance, false);

                $this->line("  → " . $besoin->responsableIt->email . " : " . $besoin->intitule .
                           " (retard de " . abs($joursRetard) . " j)");

                if (! $dryRun) {
                    $besoin->responsableIt->notify(new RappelEcheanceBesoin($besoin, $joursRetard));
                }

                $totalEnvois++;
            }
        }

        $this->newLine();
        $this->info("✅ Total : {$totalEnvois} rappel(s) " . ($dryRun ? "qui seraient envoyés" : "envoyé(s)"));

        return self::SUCCESS;
    }
}