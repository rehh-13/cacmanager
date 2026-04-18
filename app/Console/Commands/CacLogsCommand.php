<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Activitylog\Models\Activity;

class CacLogsCommand extends Command
{
    protected $signature = 'cac:logs
                            {--limit=20 : Nombre de logs à afficher}
                            {--subject= : Type de sujet (Audit, Evidence, etc.)}
                            {--causer= : ID de l\'utilisateur auteur}';

    protected $description = 'Consulter les logs d\'activité de l\'application CAC';

    public function handle(): int
    {
        $query = Activity::query()
            ->where('log_name', 'cac')
            ->latest()
            ->limit((int) $this->option('limit'));

        if ($subject = $this->option('subject')) {
            $query->where('subject_type', 'like', "%{$subject}");
        }

        if ($causerId = $this->option('causer')) {
            $query->where('causer_id', (int) $causerId);
        }

        $logs = $query->with(['causer', 'subject'])->get();

        if ($logs->isEmpty()) {
            $this->warn('Aucun log trouvé.');
            return self::SUCCESS;
        }

        $rows = $logs->map(function (Activity $log) {
            $causer = $log->causer
                ? ($log->causer->prenom ?? '') . ' ' . ($log->causer->nom ?? '')
                : 'Système';

            return [
                'id'       => $log->id,
                'date'     => $log->created_at->format('Y-m-d H:i:s'),
                'auteur'   => trim($causer) ?: '—',
                'action'   => $log->event ?? '—',
                'sujet'    => class_basename($log->subject_type) . ' #' . $log->subject_id,
                'desc'     => $log->description,
            ];
        });

        $this->table(
            ['ID', 'Date', 'Auteur', 'Action', 'Sujet', 'Description'],
            $rows->toArray()
        );

        $this->info("Total : {$logs->count()} log(s)");

        return self::SUCCESS;
    }
}