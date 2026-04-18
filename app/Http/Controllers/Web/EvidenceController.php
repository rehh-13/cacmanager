<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Evidence;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EvidenceController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Evidence::class);

        $user = $request->user();
        $query = Evidence::query()->with(['besoin.audit', 'uploader']);

        if ($user->hasRole('cac')) {
            $query->where('statut_evidence', 'validee')
                  ->whereHas('besoin.audit', fn($q) => $q->whereIn('id_equipe_cac', $user->equipesCac()->pluck('equipes_cac.id_equipe_cac')));
        } elseif ($user->hasRole('it_filiale')) {
            $query->whereHas('besoin.audit', fn($q) => $q->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale')));
        }

        return Inertia::render('Evidences/Index', [
            'evidences' => $query->latest('uploaded_at')->paginate(15)->through(fn($e) => [
                'id'           => $e->id_evidence,
                'nom_original' => $e->nom_original,
                'version'      => $e->version,
                'is_active'    => $e->is_active,
                'statut'       => $e->statut_evidence,
                'taille'       => $e->tailleHumaine(),
                'audit_ref'    => $e->besoin->audit->reference_audit,
                'besoin'       => $e->besoin->intitule,
                'uploader'     => $e->uploader->full_name,
                'uploaded_at'  => $e->uploaded_at->format('d/m/Y H:i'),
            ]),
        ]);
    }
}