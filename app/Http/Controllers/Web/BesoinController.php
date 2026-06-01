<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\AutoValidationInterditeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Besoin\StoreBesoinRequest;
use App\Http\Requests\Besoin\UpdateBesoinRequest;
use App\Models\Audit;
use App\Models\Besoin;
use App\Models\Evidence;
use App\Models\User;
use App\Services\ValidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BesoinController extends Controller
{
    // ════════════════════════════════════════════════════
    // ═══ Création d'un besoin (nouveau) =================
    // ════════════════════════════════════════════════════

    /**
     * Affiche le formulaire de création d'un besoin pour un audit.
     */
    public function create(Audit $audit): Response
    {
        $this->authorize('view', $audit);
        $this->authorize('create', Besoin::class);

        $audit->load(['filiale', 'equipeCac', 'periode']);

        return Inertia::render('Besoins/Create', [
            'audit' => [
                'id'         => $audit->id_audit,
                'reference'  => $audit->reference_audit,
                'description'=> $audit->description,
                'filiale'    => $audit->filiale->nom_filiale,
                'equipe_cac' => $audit->equipeCac->libelle,
                'date_fin'   => $audit->periode->date_fin?->format('Y-m-d'),
            ],
        ]);
    }

    // ════════════════════════════════════════════════════
    // ═══ CRUD des besoins (existant) ════════════════════
    // ════════════════════════════════════════════════════

    /**
     * Création d'un besoin depuis la page détail d'un audit (via modale).
     */
    public function store(StoreBesoinRequest $request): RedirectResponse
    {
        $audit = Audit::findOrFail($request->validated('id_audit'));
        $this->authorize('view', $audit);

        if ($audit->isReadOnly()) {
            return back()->with('error', 'Cet audit est clôturé, aucun besoin ne peut être ajouté.');
        }

        try {
            $data = $request->validated();
            $data['statut_besoin'] = 'publie';
            $data['verrouille']    = false;
            $data['created_by']    = $request->user()->id;

            if (empty($data['reference_besoin'])) {
                $data['reference_besoin'] = Besoin::generateReference($audit->id_audit);
            }

            if (empty($data['responsable_it_id'])) {
                $responsableIt = User::where('type_compte', 'interne')
                    ->whereHas('filiales', function($q) use ($audit) {
                        $q->where('filiales.id_filiale', $audit->id_filiale);
                    })
                    ->first();
                if ($responsableIt) {
                    $data['responsable_it_id'] = $responsableIt->id;
                }
            }

            Besoin::create($data);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return back()->with('error', 'Cette référence de besoin existe déjà.');
        } catch (\Exception $e) {
            \Log::error('Erreur création besoin', ['msg' => $e->getMessage()]);
            return back()->with('error', 'Erreur : ' . $e->getMessage());
        }

        return back()->with('success', 'Besoin créé avec succès.');
    }

    /**
     * Mise à jour d'un besoin.
     */
    public function update(UpdateBesoinRequest $request, Besoin $besoin): RedirectResponse
    {
        $this->authorize('view', $besoin->audit);

        if ($besoin->verrouille) {
            return back()->with('error', 'Ce besoin est verrouillé.');
        }

        if ($besoin->audit->isReadOnly()) {
            return back()->with('error', 'Cet audit est clôturé.');
        }

        $besoin->update($request->validated());

        return back()->with('success', 'Besoin mis à jour.');
    }

    /**
     * Suppression d'un besoin.
     */
    public function destroy(Besoin $besoin): RedirectResponse
    {
        $this->authorize('view', $besoin->audit);

        if ($besoin->verrouille) {
            return back()->with('error', 'Ce besoin est verrouillé.');
        }

        if ($besoin->evidences()->exists()) {
            return back()->with('error', 'Ce besoin a des évidences, suppression impossible.');
        }

        $besoin->delete();

        return back()->with('success', 'Besoin supprimé.');
    }

    public function downloadEvidence(Evidence $evidence): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $audit = $evidence->besoin->audit;
        $user = request()->user();

        $this->authorize('view', $audit);

        if ($user->hasRole('cac') && ! $audit->isPublieCac()) {
            abort(403, 'Les évidences ne sont accessibles qu\'après publication.');
        }

        $disk = \Illuminate\Support\Facades\Storage::disk('evidences');
        if (! $disk->exists($evidence->chemin_stockage)) {
            abort(404, 'Fichier introuvable.');
        }

        return $disk->download($evidence->chemin_stockage, $evidence->nom_original);
    }

    // ════════════════════════════════════════════════════
    // ═══ Page détail du besoin (existant) ═══════════════
    // ════════════════════════════════════════════════════

    public function show(Besoin $besoin): Response
    {
        $this->authorize('view', $besoin);

        $besoin->load([
            'audit.filiale',
            'createur',
            'responsableIt',
            'evidences.uploader',
            'evidences.validations.validateur',
        ]);

        $user = request()->user();

        return Inertia::render('Besoins/Show', [
            'besoin' => [
                'id'              => $besoin->id_besoin,
                'reference'       => $besoin->reference_besoin,
                'intitule'        => $besoin->intitule,
                'description'     => $besoin->description,
                'statut'          => $besoin->statut_besoin,
                'verrouille'      => $besoin->verrouille,
                'is_modifiable'   => $besoin->isModifiable(),
                'date_echeance'   => $besoin->date_echeance?->format('d/m/Y'),
                'createur'        => $besoin->createur->full_name,
                'responsable_it'  => $besoin->responsableIt?->full_name,
                'audit' => [
                    'id'        => $besoin->audit->id_audit,
                    'reference' => $besoin->audit->reference_audit,
                    'filiale'   => $besoin->audit->filiale->nom_filiale,
                ],
                'evidences' => $besoin->evidences->sortByDesc('version')->values()->map(fn($e) => [
                    'id'           => $e->id_evidence,
                    'nom_original' => $e->nom_original,
                    'titre'        => $e->titre,
                    'commentaire'  => $e->commentaire,
                    'taille'       => $e->tailleHumaine(),
                    'mime_type'    => $e->mime_type,
                    'version'      => $e->version,
                    'is_active'    => $e->is_active,
                    'statut'       => $e->statut_evidence,
                    'uploader'     => $e->uploader->full_name,
                    'uploaded_at'  => $e->uploaded_at->format('d/m/Y H:i'),
                    'derniere_validation' => ($lastValidation = $e->validations->sortByDesc('validated_at')->first())
                        ? [
                            'decision'     => $lastValidation->decision,
                            'commentaire'  => $lastValidation->commentaire,
                            'validateur'   => $lastValidation->validateur?->full_name,
                            'validated_at' => $lastValidation->validated_at->format('d/m/Y H:i'),
                          ]
                        : null,
                    'can' => [
                        'valider' => $user->can('valider', $e),
                        'rejeter' => $user->can('rejeter', $e),
                    ],
                ]),
            ],
            'can' => [
                'upload' => $user->can('evidences.upload'),
            ],
        ]);
    }

    // ════════════════════════════════════════════════════
    // ═══ Workflow évidences (existant) ══════════════════
    // ════════════════════════════════════════════════════

    public function uploadEvidence(Request $request, Besoin $besoin): RedirectResponse
    {
        $this->authorize('view', $besoin);

        if (! $request->user()->can('evidences.upload')) {
            abort(403);
        }

        $maxKb     = config('cac.evidences.max_size_mb') * 1024;
        $mimeTypes = implode(',', config('cac.evidences.allowed_mimes'));

        $request->validate([
            'titre'       => ['nullable', 'string', 'max:255'],
            'commentaire' => ['nullable', 'string', 'max:1000'],
            'fichier'     => ['required', 'file', "max:{$maxKb}", "mimetypes:{$mimeTypes}"],
        ], [
            'fichier.mimetypes' => 'Format de fichier non autorisé. Types acceptés : PDF, Word, Excel, images (PNG/JPG), ZIP, CSV.',
        ]);

        Evidence::uploadPourBesoin(
            besoin: $besoin,
            file: $request->file('fichier'),
            uploaderId: $request->user()->id,
            titre: $request->input('titre'),
            commentaire: $request->input('commentaire'),
        );

        if (in_array($besoin->statut_besoin, ['publie', 'non_satisfait'])) {
    $besoin->update(['statut_besoin' => 'en_cours']);
}

        return back()->with('success', 'Évidence uploadée avec succès.');
    }

    public function soumettreEvidence(Evidence $evidence): RedirectResponse
    {
        $this->authorize('update', $evidence);

        if ($evidence->statut_evidence !== 'brouillon') {
            return back()->with('error', 'Seules les évidences en brouillon peuvent être soumises.');
        }

        $evidence->soumettre();

        // ── Transition automatique : en_preparation → en_validation ──
        $audit = $evidence->besoin->audit;
        $audit->passerEnValidationSiPossible();

        $auditeurs = \App\Models\User::role('auditeur_it')
            ->where('statut_compte', 'actif')
            ->get();

        \Illuminate\Support\Facades\Notification::send(
            $auditeurs,
            new \App\Notifications\EvidenceSoumise($evidence)
        );

        return back()->with('success', 'Évidence soumise pour validation. Les auditeurs ont été notifiés.');
    }

    public function validerEvidence(Request $request, Evidence $evidence, ValidationService $service): RedirectResponse
    {
        $request->validate([
            'commentaire' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $validation = $service->valider($evidence, $request->user(), $request->input('commentaire'));
        } catch (AutoValidationInterditeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($evidence->uploader && $evidence->uploader->statut_compte === 'actif') {
            $evidence->uploader->notify(new \App\Notifications\EvidenceValidee($validation));
        }

        // Transition automatique du besoin → satisfait
        $evidence->besoin->update(['statut_besoin' => 'satisfait']);

        // ── Transition automatique : en_validation → publie_cac ──
        $audit = $evidence->besoin->audit;
        $audit->refresh();

        if ($audit->publierSiToutValide()) {
            $audit->load('equipeCac.membres');
            $membresActifs = $audit->equipeCac->membres->filter(fn($m) => $m->statut_compte === 'actif');

            \Illuminate\Support\Facades\Notification::send(
                $membresActifs,
                new \App\Notifications\AuditPublie($audit)
            );

            return back()->with('success', 'Évidence validée. Toutes les évidences sont validées : l\'audit a été automatiquement publié pour le CAC !');
        }

        return back()->with('success', 'Évidence validée. L\'uploader a été notifié.');
    }

    public function rejeterEvidence(Request $request, Evidence $evidence, ValidationService $service): RedirectResponse
    {
        $request->validate([
            'commentaire' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'commentaire.required' => 'Un commentaire est obligatoire en cas de rejet.',
            'commentaire.min'      => 'Le commentaire doit faire au moins 5 caractères.',
        ]);

        try {
            $validation = $service->rejeter($evidence, $request->user(), $request->input('commentaire'));
        } catch (AutoValidationInterditeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($evidence->uploader && $evidence->uploader->statut_compte === 'actif') {
            $evidence->uploader->notify(new \App\Notifications\EvidenceRejetee($validation));
        }

        // Transition automatique du besoin → non_satisfait
        $evidence->besoin->update(['statut_besoin' => 'non_satisfait']);

        return back()->with('success', 'Évidence rejetée. L\'uploader a été notifié.');
    }
}