<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Audit;
use App\Models\Observation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ObservationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $query = Observation::query()->with(['audit.filiale', 'createur']);

        if ($user->hasRole('cac')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_equipe_cac', $user->equipesCac()->pluck('equipes_cac.id_equipe_cac')));
        } elseif ($user->hasRole('it_filiale')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale')));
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

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_audit'          => ['required', 'integer', 'exists:audits,id_audit'],
            'type_observation'  => ['required', 'in:remarque,recommandation,non_conformite'],
            'niveau_risque'     => ['required', 'in:faible,moyen,eleve,critique'],
            'titre'             => ['required', 'string', 'max:255'],
            'description'       => ['required', 'string', 'max:5000'],
        ]);

        $audit = Audit::findOrFail($validated['id_audit']);

        if (! $request->user()->hasRole('cac')) {
            return back()->with('error', 'Seul le CAC peut créer des observations.');
        }

        if (! $audit->isPublieCac()) {
            return back()->with('error', 'L\'audit doit être publié pour créer des observations.');
        }

        if ($audit->isReadOnly()) {
            return back()->with('error', 'Cet audit est clôturé.');
        }

        try {
            Observation::create([
                ...$validated,
                'created_by' => $request->user()->id,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur création observation', ['msg' => $e->getMessage()]);
            return back()->with('error', 'Erreur : ' . $e->getMessage());
        }

        return back()->with('success', 'Observation créée avec succès.');
    }

    public function updateSuivi(Request $request, Observation $observation): RedirectResponse
    {
        if (! $request->user()->hasAnyRole(['gestionnaire_audit', 'it_filiale', 'admin_it'])) {
            return back()->with('error', 'Vous n\'avez pas les droits pour mettre à jour le suivi.');
        }

        $validated = $request->validate([
            'statut_suivi'      => ['required', 'in:ouverte,en_cours,resolue'],
            'action_corrective' => ['nullable', 'string', 'max:5000'],
            'date_echeance'     => ['nullable', 'date'],
            'responsable_id'    => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $validated['responsable_id'] = ($validated['responsable_id'] ?? null) ?: null;

        if ($validated['statut_suivi'] === 'resolue' && ! $observation->date_resolution) {
            $validated['date_resolution'] = now();
        } elseif ($validated['statut_suivi'] !== 'resolue') {
            $validated['date_resolution'] = null;
        }

        $observation->update($validated);

        return back()->with('success', 'Suivi mis à jour.');
    }

    public function destroy(Observation $observation): RedirectResponse
    {
        $audit = $observation->audit;

        if ($audit->isReadOnly()) {
            return back()->with('error', 'Cet audit est clôturé.');
        }

        // Pas de suppression si un rapport final existe
        if ($audit->rapports()->where('type_rapport', 'final')->exists()) {
            return back()->with('error', 'Impossible de supprimer une observation après le rapport final.');
        }

        $observation->delete();

        return back()->with('success', 'Observation supprimée.');
    }
}