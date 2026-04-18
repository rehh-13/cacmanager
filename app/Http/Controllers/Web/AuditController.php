<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Audit;
use App\Models\Besoin;
use App\Models\EquipeCac;
use App\Models\PeriodeAudit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Audit::class);

        $user = $request->user();

        $query = Audit::query()
            ->with(['periode', 'filiale', 'equipeCac', 'createur'])
            ->withCount(['besoins', 'observations']);

        if ($user->hasRole('it_filiale')) {
            $query->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale'));
        } elseif ($user->hasRole('cac')) {
            $query->whereIn('id_equipe_cac', $user->equipesCac()->pluck('equipes_cac.id_equipe_cac'));
        }

        return Inertia::render('Audits/Index', [
            'audits' => $query->latest()->paginate(15)->through(fn($audit) => [
                'id'                 => $audit->id_audit,
                'reference'          => $audit->reference_audit,
                'description'        => $audit->description,
                'statut'             => $audit->statut_audit,
                'is_read_only'       => $audit->isReadOnly(),
                'filiale'            => $audit->filiale->nom_filiale,
                'periode'            => $audit->periode->libelle_periode,
                'equipe_cac'         => $audit->equipeCac->libelle,
                'besoins_count'      => $audit->besoins_count,
                'observations_count' => $audit->observations_count,
                'created_at'         => $audit->created_at->format('d/m/Y'),
            ]),
            'options' => [
                'periodes' => PeriodeAudit::whereNotIn('statut_periode', ['cloturee'])
                    ->orderBy('date_debut', 'desc')
                    ->get()
                    ->map(fn($p) => [
                        'value'   => $p->id_periode,
                        'label'   => $p->libelle_periode,
                        'id_pays' => $p->id_pays,
                    ]),
                'equipes' => EquipeCac::with(['filiale', 'periode'])
                    ->where('statut', 'active')
                    ->get()
                    ->map(fn($e) => [
                        'value'      => $e->id_equipe_cac,
                        'label'      => $e->libelle,
                        'id_periode' => $e->id_periode,
                        'id_filiale' => $e->id_filiale,
                        'filiale'    => $e->filiale->nom_filiale,
                    ]),
            ],
            'can' => [
                'create' => $user->can('create', Audit::class),
            ],
        ]);
    }

    public function show(Audit $audit): Response
    {
        $this->authorize('view', $audit);

        $audit->load([
            'periode',
            'filiale',
            'equipeCac.entrepriseCac',
            'equipeCac.membres',
            'createur',
            'besoins.evidences.uploader',
            'besoins.responsableIt',
            'observations.createur',
            'rapports.generePar',
        ]);

        $user = request()->user();

        // Le CAC ne voit les évidences qu'après publication
        $cacPeutVoirEvidences = ! $user->hasRole('cac') || $audit->isPublieCac();

        return Inertia::render('Audits/Show', [
            'audit' => [
                'id'              => $audit->id_audit,
                'reference'       => $audit->reference_audit,
                'description'     => $audit->description,
                'type'            => $audit->type_audit,
                'statut'          => $audit->statut_audit,
                'is_read_only'    => $audit->isReadOnly(),
                'is_publie_cac'   => $audit->isPublieCac(),
                'publie_at'       => $audit->publie_at?->format('d/m/Y H:i'),
                'cloture_at'      => $audit->cloture_at?->format('d/m/Y H:i'),
                'filiale'         => $audit->filiale->nom_filiale,
                'periode'         => $audit->periode->libelle_periode,
                'equipe_cac'      => [
                    'libelle' => $audit->equipeCac->libelle,
                    'cabinet' => $audit->equipeCac->entrepriseCac->raison_sociale,
                    'membres' => $audit->equipeCac->membres->map(fn($m) => [
                        'full_name' => $m->full_name,
                        'role'      => $m->pivot->role_equipe,
                        'is_lead'   => (bool) $m->pivot->is_lead,
                    ]),
                ],
                'besoins' => $audit->besoins->map(fn($b) => [
                    'id'                => $b->id_besoin,
                    'reference'         => $b->reference_besoin,
                    'intitule'          => $b->intitule,
                    'description'       => $b->description,
                    'statut'            => $b->statut_besoin,
                    'date_echeance'     => $b->date_echeance?->format('d/m/Y'),
                    'date_echeance_raw' => $b->date_echeance?->format('Y-m-d'),
                    'responsable_it'    => $b->responsableIt?->full_name,
                    'responsable_it_id' => $b->responsable_it_id,
                    'verrouille'        => (bool) $b->verrouille,
                    'evidences_hidden'  => ! $cacPeutVoirEvidences,
                    'evidences_count'   => $cacPeutVoirEvidences ? $b->evidences->count() : null,
                    'evidence_active'   => $cacPeutVoirEvidences && $b->evidences->firstWhere('is_active', true)
                        ? [
                            'nom_original' => $b->evidences->firstWhere('is_active', true)->nom_original,
                            'statut'       => $b->evidences->firstWhere('is_active', true)->statut_evidence,
                            'version'      => $b->evidences->firstWhere('is_active', true)->version,
                          ]
                        : null,
                ]),
                'observations' => $audit->observations->map(fn($o) => [
                    'id'            => $o->id_observation,
                    'type'          => $o->type_observation,
                    'niveau_risque' => $o->niveau_risque,
                    'titre'         => $o->titre,
                    'description'   => $o->description,
                    'createur'      => $o->createur->full_name,
                    'created_at'    => $o->created_at->format('d/m/Y'),
                ]),
                'rapports' => $audit->rapports->map(fn($r) => [
                    'id'           => $r->id_rapport,
                    'type'         => $r->type_rapport,
                    'titre'        => $r->titre,
                    'conclusion'   => $r->conclusion,
                    'auteur'       => $r->generePar->full_name,
                    'generated_at' => $r->generated_at->format('d/m/Y H:i'),
                ]),
            ],
            'options' => [
                'it_filiales' => User::role('it_filiale')
                    ->where('statut_compte', 'actif')
                    ->whereHas('filiales', fn($q) => $q->where('filiales.id_filiale', $audit->id_filiale))
                    ->orderBy('nom')
                    ->get()
                    ->map(fn($u) => ['value' => $u->id, 'label' => $u->full_name]),
            ],
            'can' => [
                'publier'   => $user->can('publier', $audit),
                'cloturer'  => $user->can('cloturer', $audit),
                'addBesoin' => $user->hasAnyRole(['admin_it', 'gestionnaire_audit', 'cac']) && ! $audit->isReadOnly(),
                'genererRapport' => $user->hasRole('cac') && $audit->equipeCac->membres()->where('users.id', $user->id)->exists() && $audit->isPublieCac(),
            ],
        ]);
    }

    public function publier(Audit $audit): RedirectResponse
    {
        $this->authorize('publier', $audit);

        $audit->publier();

        $audit->load('equipeCac.membres');
        $membresActifs = $audit->equipeCac->membres
            ->filter(fn($m) => $m->statut_compte === 'actif');

        \Illuminate\Support\Facades\Notification::send(
            $membresActifs,
            new \App\Notifications\AuditPublie($audit)
        );

        return back()->with('success', 'Audit publié pour les CAC. ' . $membresActifs->count() . ' membre(s) notifié(s).');
    }

    public function cloturer(Audit $audit): RedirectResponse
    {
        $this->authorize('cloturer', $audit);

        $audit->cloturer();

        return back()->with('success', 'Audit clôturé avec succès.');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Audit::class);

        $validated = $request->validate([
            'id_periode'      => ['required', 'integer', 'exists:periodes_audit,id_periode'],
            'id_filiale'      => ['required', 'integer', 'exists:filiales,id_filiale'],
            'id_equipe_cac'   => ['required', 'integer', 'exists:equipes_cac,id_equipe_cac'],
            'reference_audit' => ['required', 'string', 'max:50', 'unique:audits,reference_audit'],
            'description'     => ['nullable', 'string', 'max:5000'],
        ], [
            'reference_audit.unique' => 'Cette référence d\'audit existe déjà.',
        ]);

        try {
            Audit::create([
                ...$validated,
                'type_audit'   => 'IT',
                'statut_audit' => 'en_preparation',
                'created_by'   => $request->user()->id,
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return back()->with('error', 'Un audit existe déjà pour cette filiale sur cette période.');
        }

        return back()->with('success', 'Audit créé avec succès.');
    }
}