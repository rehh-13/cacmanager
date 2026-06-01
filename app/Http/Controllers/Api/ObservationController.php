<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Observation\StoreObservationRequest;
use App\Http\Requests\Observation\UpdateObservationRequest;
use App\Http\Resources\ObservationResource;
use App\Models\Audit;
use App\Models\Observation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ObservationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Observation::class);

        $user = $request->user();
        $query = Observation::query()->with(['audit', 'besoin', 'createur', 'responsable']);

        if ($idAudit = $request->query('audit')) {
            $query->where('id_audit', $idAudit);
        }

        if ($type = $request->query('type')) {
            $query->where('type_observation', $type);
        }

        // Périmètre
        if ($user->hasRole('it_filiale')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale')));
        } elseif ($user->hasRole('cac')) {
            $query->whereHas('audit', fn($q) => $q->whereIn('id_equipe_cac', $user->equipesCac()->pluck('equipes_cac.id_equipe_cac')));
        }

        return ObservationResource::collection(
            $query->latest()->paginate($this->perPage($request))
        );
    }

    public function show(Observation $observation): ObservationResource
    {
        $this->authorize('view', $observation);

        return new ObservationResource(
            $observation->load(['audit', 'besoin', 'createur'])
        );
    }

    public function store(StoreObservationRequest $request): ObservationResource
    {
        $audit = Audit::findOrFail($request->validated('id_audit'));
        $this->authorize('view', $audit);

        $observation = Observation::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return new ObservationResource($observation->load(['audit', 'besoin', 'createur']));
    }

    public function update(UpdateObservationRequest $request, Observation $observation): ObservationResource
    {
        $observation->update($request->validated());

        return new ObservationResource($observation->fresh(['audit', 'besoin', 'createur']));
    }

    public function destroy(Observation $observation): JsonResponse
    {
        $this->authorize('delete', $observation);

        $observation->delete();

        return response()->json(['message' => 'Observation supprimée.'], 200);
    }
}