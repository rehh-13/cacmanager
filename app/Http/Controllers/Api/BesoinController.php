<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Besoin\StoreBesoinRequest;
use App\Http\Requests\Besoin\UpdateBesoinRequest;
use App\Http\Resources\BesoinResource;
use App\Models\Audit;
use App\Models\Besoin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BesoinController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Besoin::class);

        $user = $request->user();

        $query = Besoin::query()
            ->with(['audit', 'createur', 'responsableIt'])
            ->withCount('evidences');

        // Filtre par audit (très courant)
        if ($idAudit = $request->query('audit')) {
            $query->where('id_audit', $idAudit);
        }

        // Périmètre : restreindre aux audits visibles
        if ($user->hasRole('it_filiale')) {
            $query->whereHas('audit', function ($q) use ($user) {
                $q->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale'));
            });
        } elseif ($user->hasRole('cac')) {
            $query->whereHas('audit', function ($q) use ($user) {
                $q->whereIn('id_equipe_cac', $user->equipesCac()->pluck('equipes_cac.id_equipe_cac'))
                  ->whereIn('statut_audit', ['publie_cac', 'approuve', 'non_conforme']);
            });
        }

        return BesoinResource::collection(
            $query->latest()->paginate($request->integer('per_page', 15))
        );
    }

    public function show(Besoin $besoin): BesoinResource
    {
        $this->authorize('view', $besoin);

        return new BesoinResource(
            $besoin->load(['audit', 'createur', 'responsableIt', 'evidences'])
        );
    }

    public function store(StoreBesoinRequest $request): BesoinResource
    {
        // Vérifier que l'utilisateur a accès à l'audit cible
        $audit = Audit::findOrFail($request->validated('id_audit'));
        $this->authorize('view', $audit);

        $besoin = Besoin::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return new BesoinResource($besoin->load(['audit', 'createur']));
    }

    public function update(UpdateBesoinRequest $request, Besoin $besoin): BesoinResource
    {
        $besoin->update($request->validated());

        return new BesoinResource($besoin->fresh(['audit', 'createur', 'responsableIt']));
    }

    public function destroy(Besoin $besoin): JsonResponse
    {
        $this->authorize('delete', $besoin);

        $besoin->delete();

        return response()->json(['message' => 'Besoin supprimé.'], 200);
    }
}