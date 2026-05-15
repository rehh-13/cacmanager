<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\RapportAudit;
use App\Models\User;
use App\Notifications\AuditNonConforme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class RapportAuditController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', RapportAudit::class);

        $user = $request->user();
        $query = RapportAudit::query()->with(['audit.filiale', 'generePar']);

        if ($user->hasRole('cac')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_equipe_cac', $user->equipesCac()->pluck('equipes_cac.id_equipe_cac')));
        } elseif ($user->hasRole('it_filiale')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale')));
        }

        return Inertia::render('Rapports/Index', [
            'rapports' => $query->latest('generated_at')->paginate(15)->through(fn($r) => [
                'id'           => $r->id_rapport,
                'type'         => $r->type_rapport,
                'conclusion'   => $r->conclusion,
                'titre'        => $r->titre,
                'synthese'     => $r->synthese,
                'audit_ref'    => $r->audit->reference_audit,
                'filiale'      => $r->audit->filiale->nom_filiale,
                'auteur'       => $r->generePar->full_name,
                'generated_at' => $r->generated_at->format('d/m/Y H:i'),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_audit'      => ['required', 'integer', 'exists:audits,id_audit'],
            'type_rapport'  => ['required', 'in:Mi-Parcours,final'],
            'titre'         => ['required', 'string', 'max:255'],
            'synthese'      => ['required', 'string', 'max:5000'],
            'conclusion'    => ['nullable', 'required_if:type_rapport,final', 'in:conforme,non_conforme'],
        ]);

        $audit = \App\Models\Audit::find($validated['id_audit']);
        $this->authorize('view', $audit);

        // Seul le CAC peut créer des rapports
        if (!$request->user()->hasRole('cac')) {
            return back()->with('error', 'Seul le CAC peut générer des rapports.');
        }

        // Vérifier que l'utilisateur est membre de l'équipe de l'audit
        $isMemberOfTeam = $audit->equipeCac->membres()->where('users.id', $request->user()->id)->exists();
        if (!$isMemberOfTeam) {
            return back()->with('error', 'Vous devez être membre de l\'équipe CAC de cet audit.');
        }

        // Audit doit être publié pour le CAC
        if (!$audit->isPublieCac()) {
            return back()->with('error', 'L\'audit doit être publié pour générer un rapport.');
        }

        // Pas de rapport final si un rapport final existe déjà
        if ($validated['type_rapport'] === 'final' && $audit->rapports()->where('type_rapport', 'final')->exists()) {
            return back()->with('error', 'Un rapport final existe déjà pour cet audit.');
        }

        $rapport = \App\Models\RapportAudit::create([
            ...$validated,
            'generated_by' => $request->user()->id,
            'generated_at' => now(),
        ]);

        // Si rapport final, clôturer l'audit
        if ($validated['type_rapport'] === 'final') {
            $nouveauStatut = $validated['conclusion'] === 'conforme' ? 'approuve' : 'non_conforme';
            $audit->update([
                'statut_audit' => $nouveauStatut,
                'cloture_at'   => now(),
            ]);
            $audit->syncPeriodeStatut();

            if ($nouveauStatut === 'non_conforme') {
                $audit->load(['filiale', 'periode']);
                $destinataires = User::role('gestionnaire_audit')->where('statut_compte', 'actif')->get()
                    ->merge(
                        User::role('it_filiale')->where('statut_compte', 'actif')
                            ->whereHas('filiales', fn($q) => $q->where('filiales.id_filiale', $audit->id_filiale))
                            ->get()
                    )
                    ->unique('id');

                Notification::send($destinataires, new AuditNonConforme($audit));
            }
        }

        return back()->with('success', 'Rapport créé avec succès.');
    }
}