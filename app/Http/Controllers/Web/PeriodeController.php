<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddMembreEquipeRequest;
use App\Http\Requests\Admin\StoreEquipeCacRequest;
use App\Http\Requests\Admin\StorePeriodeRequest;
use App\Http\Requests\Admin\UpdatePeriodeRequest;
use App\Models\EntrepriseCac;
use App\Models\EquipeCac;
use App\Models\Filiale;
use App\Models\Pays;
use App\Models\PeriodeAudit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PeriodeController extends Controller
{
    public function index(): Response
    {
        abort_unless(auth()->user()->hasAnyRole(['admin_it', 'gestionnaire_audit']), 403);

        return Inertia::render('Admin/Periodes/Index', [
            'periodes' => PeriodeAudit::with(['pays', 'createur'])
                ->withCount('equipesCac')
                ->latest('date_debut')
                ->paginate(20)
                ->through(fn($p) => [
                    'id'              => $p->id_periode,
                    'id_pays'         => $p->id_pays,
                    'libelle'         => $p->libelle_periode,
                    'pays'            => $p->pays->libelle,
                    'date_debut'      => $p->date_debut->format('Y-m-d'),
                    'date_fin'        => $p->date_fin->format('Y-m-d'),
                    'date_debut_fr'   => $p->date_debut->format('d/m/Y'),
                    'date_fin_fr'     => $p->date_fin->format('d/m/Y'),
                    'statut'          => $p->statut_periode,
                    'equipes_count'   => $p->equipes_cac_count,
                    'is_read_only'    => $p->isReadOnly(),
                ]),
            'pays_options' => Pays::actif()->orderBy('libelle')->get(['id_pays', 'libelle'])
                ->map(fn($p) => ['value' => $p->id_pays, 'label' => $p->libelle]),
        ]);
    }

    public function show(PeriodeAudit $periode): Response
    {
        abort_unless(auth()->user()->hasAnyRole(['admin_it', 'gestionnaire_audit']), 403);

        $periode->load([
            'pays',
            'createur',
            'equipesCac.filiale',
            'equipesCac.entrepriseCac',
            'equipesCac.membres',
        ]);

        return Inertia::render('Admin/Periodes/Show', [
            'periode' => [
                'id'             => $periode->id_periode,
                'libelle'        => $periode->libelle_periode,
                'pays'           => $periode->pays?->libelle ?? 'N/A',
                'date_debut'     => $periode->date_debut?->format('d/m/Y') ?? 'N/A',
                'date_fin'       => $periode->date_fin?->format('d/m/Y') ?? 'N/A',
                'statut'         => $periode->statut_periode,
                'is_read_only'   => $periode->isReadOnly(),
                'createur'       => $periode->createur?->full_name,
                'equipes' => $periode->equipesCac->map(fn($e) => [
                    'id'                => $e->id_equipe_cac,
                    'libelle'           => $e->libelle,
                    'filiale'           => $e->filiale?->nom_filiale ?? 'N/A',
                    'cabinet'           => $e->entrepriseCac?->raison_sociale ?? 'N/A',
                    'id_entreprise_cac' => $e->id_entreprise_cac,
                    'statut'            => $e->statut,
                    'membres' => $e->membres->map(fn($m) => [
                        'id'        => $m->id,
                        'full_name' => $m->full_name,
                        'role'      => $m->pivot->role_equipe,
                        'is_lead'   => (bool) $m->pivot->is_lead,
                    ]),
                ]),
            ],
            'options' => [
                'filiales' => Filiale::where('id_pays', $periode->id_pays)
                    ->orderBy('nom_filiale')->get()
                    ->map(fn($f) => ['value' => $f->id_filiale, 'label' => $f->nom_filiale]),
                'cabinets' => EntrepriseCac::active()
                    ->where('pays_siege', $periode->id_pays)
                    ->orderBy('raison_sociale')->get()
                    ->map(fn($e) => ['value' => $e->id_entreprise_cac, 'label' => $e->raison_sociale]),
                'cac_users' => User::role('cac')->orderBy('nom')->get()
                    ->map(fn($u) => [
                        'value'             => $u->id,
                        'label'             => $u->full_name,
                        'id_entreprise_cac' => $u->id_entreprise_cac,
                    ]),
            ],
        ]);
    }

    public function store(StorePeriodeRequest $request): RedirectResponse
{
    $data = $request->validated();
    $data['statut_periode'] = 'preparation'; // Toujours forcer
    $data['created_by'] = $request->user()->id;

    PeriodeAudit::create($data);

    return back()->with('success', 'Période d\'audit créée.');
}

    public function update(UpdatePeriodeRequest $request, PeriodeAudit $periode): RedirectResponse
    {
        if ($periode->isReadOnly()) {
            return back()->with('error', 'Une période clôturée ne peut pas être modifiée.');
        }

        $periode->update($request->validated());
        return back()->with('success', 'Période mise à jour.');
    }

    public function destroy(PeriodeAudit $periode): RedirectResponse
    {
        if ($periode->equipesCac()->exists()) {
            return back()->with('error', 'Impossible de supprimer une période qui a des équipes CAC.');
        }

        $periode->delete();
        return back()->with('success', 'Période supprimée.');
    }

    // ─── ÉQUIPES CAC ──────────────────────────────────
   public function storeEquipe(StoreEquipeCacRequest $request, PeriodeAudit $periode): RedirectResponse
{
    try {
        EquipeCac::create([
            'id_periode'        => $periode->id_periode,
            'id_filiale'        => $request->validated('id_filiale'),
            'id_entreprise_cac' => $request->validated('id_entreprise_cac'),
            'libelle'           => $request->validated('libelle'),
            'statut'            => 'active',
            'created_by'        => $request->user()->id,
        ]);
    } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
        return back()->with('error', 'Cette filiale a déjà une équipe CAC sur cette période.');
    } catch (\Exception $e) {
        \Log::error('Erreur création équipe CAC', [
            'message' => $e->getMessage(),
            'periode_id' => $periode->id_periode,
            'user_id' => $request->user()->id,
        ]);
        return back()->with('error', 'Erreur : ' . $e->getMessage());
    }

    return back()->with('success', 'Équipe CAC créée.');
}

    public function destroyEquipe(EquipeCac $equipe): RedirectResponse
    {
        // Bloquer si l'équipe a des audits liés
        if ($equipe->where('id_equipe_cac', $equipe->id_equipe_cac)->whereHas('membres')->exists()) {
            // On peut quand même autoriser la suppression — détacher les membres d'abord
        }

        $equipe->membres()->detach();
        $equipe->delete();

        return back()->with('success', 'Équipe CAC supprimée.');
    }

    public function addMembre(AddMembreEquipeRequest $request, EquipeCac $equipe): RedirectResponse
    {
        $data = $request->validated();

        // Si is_lead = true, retirer le lead actuel des autres membres
        if (! empty($data['is_lead'])) {
            $equipe->membres()->updateExistingPivot(
                $equipe->membres->pluck('id')->all(),
                ['is_lead' => false]
            );
        }

        try {
            $equipe->membres()->attach($data['user_id'], [
                'role_equipe' => $data['role_equipe'],
                'is_lead'     => $data['is_lead'] ?? false,
                'date_debut'  => now(),
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return back()->with('error', 'Ce CAC est déjà membre de cette équipe.');
        }

        return back()->with('success', 'Membre ajouté à l\'équipe.');
    }

    public function removeMembre(EquipeCac $equipe, User $user): RedirectResponse
    {
        $equipe->membres()->detach($user->id);
        return back()->with('success', 'Membre retiré de l\'équipe.');
    }
}