<?php

namespace Database\Seeders;

use App\Models\Besoin;
use App\Models\Evidence;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class EvidencesSeeder extends Seeder
{
    public function run(): void
    {
        $itFiliale = User::where('email', 'it.ci@cac-app.test')->first();
        $disk = Storage::disk(config('cac.evidences.disk'));

        // ─── B-001 : 2 versions (rejetée puis re-soumise) ──
        $besoin1 = Besoin::where('reference_besoin', 'B-001')
            ->whereHas('audit', fn($q) => $q->where('reference_audit', 'AUD-2025-CI-001'))
            ->first();

        if ($besoin1) {
            // Version 1 : rejetée
            $contenuV1 = "PSSI - Version 1\n\nDocument incomplet sans signature.";
            $disk->put('besoin_' . $besoin1->id_besoin . '/pssi_v1.pdf', $contenuV1);

            Evidence::create([
                'id_besoin'       => $besoin1->id_besoin,
                'titre'           => 'PSSI version initiale',
                'commentaire'     => 'Première version soumise',
                'nom_original'    => 'PSSI_v1.pdf',
                'chemin_stockage' => 'besoin_' . $besoin1->id_besoin . '/pssi_v1.pdf',
                'mime_type'       => 'application/pdf',
                'taille_octets'   => strlen($contenuV1),
                'checksum_sha256' => hash('sha256', $contenuV1),
                'version'         => 1,
                'is_active'       => false,
                'statut_evidence' => 'rejetee',
                'uploaded_by'     => $itFiliale->id,
                'uploaded_at'     => now()->subDays(10),
            ]);

            // Version 2 : active et validée
            $contenuV2 = "PSSI - Version 2\n\nDocument finalisé et signé par la direction.";
            $disk->put('besoin_' . $besoin1->id_besoin . '/pssi_v2.pdf', $contenuV2);

            Evidence::create([
                'id_besoin'       => $besoin1->id_besoin,
                'titre'           => 'PSSI version corrigée',
                'commentaire'     => 'Correction suite au rejet : ajout de la signature',
                'nom_original'    => 'PSSI_v2_signee.pdf',
                'chemin_stockage' => 'besoin_' . $besoin1->id_besoin . '/pssi_v2.pdf',
                'mime_type'       => 'application/pdf',
                'taille_octets'   => strlen($contenuV2),
                'checksum_sha256' => hash('sha256', $contenuV2),
                'version'         => 2,
                'is_active'       => true,
                'statut_evidence' => 'validee',
                'uploaded_by'     => $itFiliale->id,
                'uploaded_at'     => now()->subDays(2),
            ]);
        }

        // ─── B-002 : 1 version soumise (en attente) ────
        $besoin2 = Besoin::where('reference_besoin', 'B-002')
            ->whereHas('audit', fn($q) => $q->where('reference_audit', 'AUD-2025-CI-001'))
            ->first();

        if ($besoin2) {
            $contenu = "Matrice des habilitations - Export du 01/04/2025";
            $disk->put('besoin_' . $besoin2->id_besoin . '/matrice.xlsx', $contenu);

            Evidence::create([
                'id_besoin'       => $besoin2->id_besoin,
                'titre'           => 'Matrice habilitations Q1 2025',
                'nom_original'    => 'matrice_habilitations_2025Q1.xlsx',
                'chemin_stockage' => 'besoin_' . $besoin2->id_besoin . '/matrice.xlsx',
                'mime_type'       => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'taille_octets'   => strlen($contenu),
                'checksum_sha256' => hash('sha256', $contenu),
                'version'         => 1,
                'is_active'       => true,
                'statut_evidence' => 'soumise',
                'uploaded_by'     => $itFiliale->id,
                'uploaded_at'     => now()->subDay(),
            ]);
        }

        // B-003 et B-004 : aucune évidence (pour tester le workflow vide)
    }
}