<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\StoreAuditRequest;
use App\Http\Requests\Audit\UpdateAuditRequest;
use App\Http\Resources\AuditResource;
use App\Models\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    /**
     * GET /api/audits
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Audit::class);

        $user = $request->user();

        $query = Audit::query()
            ->with(['periode', 'filiale', 'equipeCac', 'createur'])
            ->withCount(['besoins', 'observations']);

        if ($user->hasRole('it_filiale')) {
            $query->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale'));
        } elseif ($user->hasRole('cac')) {
            $equipeIds = $user->equipesCac()->pluck('equipes_cac.id_equipe_cac');
            $query->whereIn('id_equipe_cac', $equipeIds)
                  ->whereIn('statut_audit', ['publie_cac', 'approuve', 'non_conforme']);
        }

        if ($statut = $request->query('statut')) {
            $query->where('statut_audit', $statut);
        }

        if ($idPeriode = $request->query('periode')) {
            $query->where('id_periode', $idPeriode);
        }

        $audits = $query->latest('created_at')
            ->paginate($request->integer('per_page', 15));

        return AuditResource::collection($audits);
    }

    public function show(Audit $audit): AuditResource
    {
        $this->authorize('view', $audit);

        $audit->load(['periode', 'filiale', 'equipeCac', 'createur'])
              ->loadCount(['besoins', 'observations']);

        return new AuditResource($audit);
    }

    public function store(StoreAuditRequest $request): AuditResource
    {
        $audit = Audit::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $audit->load(['periode', 'filiale', 'equipeCac']);

        return new AuditResource($audit);
    }

    public function update(UpdateAuditRequest $request, Audit $audit): AuditResource
    {
        $audit->update($request->validated());

        return new AuditResource($audit->fresh(['periode', 'filiale', 'equipeCac']));
    }

    public function publier(Audit $audit): AuditResource
    {
        $this->authorize('publier', $audit);

        $audit->publier();

        return new AuditResource($audit->fresh(['periode', 'filiale', 'equipeCac']));
    }

    public function cloturer(Audit $audit): AuditResource
    {
        $this->authorize('cloturer', $audit);

        $audit->cloturer();

        return new AuditResource($audit->fresh(['periode', 'filiale', 'equipeCac']));
    }

    public function destroy(Audit $audit): JsonResponse
    {
        $this->authorize('delete', $audit);

        $audit->delete();

        return response()->json(['message' => 'Audit supprimé.'], 200);
    }
}