<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Observation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ObservationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Observation::class);

        $user = $request->user();
        $query = Observation::query()->with(['audit.filiale', 'besoin', 'createur']);

        if ($user->hasRole('it_filiale')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale')));
        } elseif ($user->hasRole('cac')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_equipe_cac', $user->equipesCac()->pluck('equipes_cac.id_equipe_cac')));
        }

        return Inertia::render('Observations/Index', [
            'observations' => $query->latest()->paginate(15)->through(fn($o) => [
                'id'            => $o->id_observation,
                'type'          => $o->type_observation,
                'niveau_risque' => $o->niveau_risque,
                'titre'         => $o->titre,
                'description'   => $o->description,
                'audit_ref'     => $o->audit->reference_audit,
                'filiale'       => $o->audit->filiale->nom_filiale,
                'createur'      => $o->createur->full_name,
                'created_at'    => $o->created_at->format('d/m/Y'),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_audit'            => ['required', 'integer', 'exists:audits,id_audit'],
            'type_observation'    => ['required', 'in:remarque,recommandation,non_conformite'],
            'niveau_risque'       => ['required', 'in:faible,modere,eleve,critique'],
            'titre'               => ['required', 'string', 'max:255'],
            'description'         => ['required', 'string', 'max:5000'],
        ]);

        $audit = \App\Models\Audit::find($validated['id_audit']);
        $this->authorize('view', $audit);

        // Autoriser la création d'observations uniquement sur audit publié et par CAC
        if (!$audit->isPublieCac()) {
            return back()->with('error', 'Impossible de créer une observation sur un audit non publié.');
        }

        if (!$request->user()->hasRole('cac')) {
            return back()->with('error', 'Seuls les CAC peuvent créer des observations.');
        }

        Observation::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Observation créée avec succès.');
    }

    public function destroy(Observation $observation)
    {
        $this->authorize('delete', $observation);

        if ($observation->audit->rapports()->where('type_rapport', 'final')->exists()) {
            return back()->with('error', 'Impossible de supprimer une observation liée à un rapport final.');
        }

        $observation->delete();

        return back()->with('success', 'Observation supprimée avec succès.');
    }
}