<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapport\StoreRapportFinalRequest;
use App\Http\Requests\Rapport\StoreRapportIntermediaireRequest;
use App\Http\Resources\RapportAuditResource;
use App\Models\Audit;
use App\Models\RapportAudit;
use App\Services\RapportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RapportAuditController extends Controller
{
    public function __construct(protected RapportService $service) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', RapportAudit::class);

        $user = $request->user();
        $query = RapportAudit::query()->with(['audit', 'generePar']);

        if ($idAudit = $request->query('audit')) {
            $query->where('id_audit', $idAudit);
        }

        // Périmètre
        if ($user->hasRole('cac')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_equipe_cac', $user->equipesCac()->pluck('equipes_cac.id_equipe_cac')));
        } elseif ($user->hasRole('it_filiale')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale')));
        }

        return RapportAuditResource::collection(
            $query->latest('generated_at')->paginate($request->integer('per_page', 15))
        );
    }

    public function show(RapportAudit $rapport): RapportAuditResource
    {
        $this->authorize('view', $rapport);

        return new RapportAuditResource($rapport->load(['audit', 'generePar']));
    }

    /**
     * POST /api/audits/{audit}/rapports/intermediaire
     */
    public function storeIntermediaire(StoreRapportIntermediaireRequest $request, Audit $audit): RapportAuditResource
    {
        $rapport = $this->service->genererIntermediaire(
            $audit,
            $request->user(),
            $request->validated('titre'),
            $request->validated('contenu'),
            $request->validated('synthese'),
        );

        return new RapportAuditResource($rapport->load(['audit', 'generePar']));
    }

    /**
     * POST /api/audits/{audit}/rapports/final
     */
    public function storeFinal(StoreRapportFinalRequest $request, Audit $audit): RapportAuditResource | JsonResponse
    {
        try {
            $rapport = $this->service->genererFinal(
                $audit,
                $request->user(),
                $request->validated('titre'),
                $request->validated('contenu'),
                $request->validated('conclusion'),
                $request->validated('synthese'),
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 409); // Conflict
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return new RapportAuditResource($rapport->load(['audit', 'generePar']));
    }

    public function destroy(RapportAudit $rapport): JsonResponse
    {
        $this->authorize('delete', $rapport);

        $rapport->delete();

        return response()->json(['message' => 'Rapport supprimé.'], 200);
    }
}