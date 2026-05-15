<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEntrepriseCacRequest;
use App\Http\Requests\Admin\StoreFilialeRequest;
use App\Http\Requests\Admin\StorePaysRequest;
use App\Http\Requests\Admin\UpdateEntrepriseCacRequest;
use App\Http\Requests\Admin\UpdateFilialeRequest;
use App\Http\Requests\Admin\UpdatePaysRequest;
use App\Models\EntrepriseCac;
use App\Models\Filiale;
use App\Models\Pays;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReferentielController extends Controller
{
    public function index(): Response
    {
        abort_unless(auth()->user()->hasRole('admin_it'), 403);

        return Inertia::render('Admin/Referentiels/Index', [
            'pays' => Pays::withCount('filiales')->orderBy('libelle')->get()->map(fn($p) => [
                'id'             => $p->id_pays,
                'code_iso'       => $p->code_iso,
                'libelle'        => $p->libelle,
                'statut'         => $p->statut,
                'filiales_count' => $p->filiales_count,
            ]),
            'filiales' => Filiale::with('pays')->orderBy('nom_filiale')->get()->map(fn($f) => [
                'id'           => $f->id_filiale,
                'id_pays'      => $f->id_pays,
                'type_filiale' => $f->type_filiale,
                'code'         => $f->code_filiale,
                'nom'          => $f->nom_filiale,
                'pays'         => $f->pays->libelle,
                'statut'       => $f->statut,
            ]),
            'entreprises_cac' => EntrepriseCac::with('paysSiege')->orderBy('raison_sociale')->get()->map(fn($e) => [
                'id'              => $e->id_entreprise_cac,
                'raison_sociale'  => $e->raison_sociale,
                'pays_siege_id'   => $e->pays_siege,
                'pays_siege'      => $e->paysSiege?->libelle,
                'statut'          => $e->statut,
            ]),
            // Liste des pays pour les selects
            'pays_options' => Pays::actif()->orderBy('libelle')->get(['id_pays', 'libelle', 'code_iso'])->map(fn($p) => [
                'value'    => $p->id_pays,
                'label'    => $p->libelle,
                'code_iso' => $p->code_iso,
            ]),
        ]);
    }

    // ─── PAYS ─────────────────────────────────────────
    public function storePays(StorePaysRequest $request): RedirectResponse
    {
        Pays::create($request->validated());
        return back()->with('success', 'Pays créé avec succès.');
    }

    public function updatePays(UpdatePaysRequest $request, Pays $pay): RedirectResponse
    {
        $pay->update($request->validated());
        return back()->with('success', 'Pays mis à jour.');
    }

    public function destroyPays(Pays $pay): RedirectResponse
    {
        if ($pay->filiales()->exists()) {
            return back()->with('error', 'Impossible de supprimer un pays qui a des filiales.');
        }

        $pay->delete();
        return back()->with('success', 'Pays supprimé.');
    }

    // ─── FILIALES ─────────────────────────────────────
    public function storeFiliale(StoreFilialeRequest $request): RedirectResponse
    {
        Filiale::create($request->validated());
        return back()->with('success', 'Filiale créée avec succès.');
    }

    public function updateFiliale(UpdateFilialeRequest $request, Filiale $filiale): RedirectResponse
    {
        $filiale->update($request->validated());
        return back()->with('success', 'Filiale mise à jour.');
    }

    public function destroyFiliale(Filiale $filiale): RedirectResponse
    {
        $filiale->delete();
        return back()->with('success', 'Filiale supprimée.');
    }

    // ─── ENTREPRISES CAC ──────────────────────────────
    public function storeEntrepriseCac(StoreEntrepriseCacRequest $request): RedirectResponse
    {
        EntrepriseCac::create($request->validated());
        return back()->with('success', 'Cabinet CAC créé.');
    }

    public function updateEntrepriseCac(UpdateEntrepriseCacRequest $request, EntrepriseCac $entrepriseCac): RedirectResponse
    {
        $entrepriseCac->update($request->validated());
        return back()->with('success', 'Cabinet CAC mis à jour.');
    }

    public function destroyEntrepriseCac(EntrepriseCac $entrepriseCac): RedirectResponse
    {
        $entrepriseCac->delete();
        return back()->with('success', 'Cabinet CAC supprimé.');
    }
}