<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evidence\UploadEvidenceRequest;
use App\Http\Resources\EvidenceResource;
use App\Models\Besoin;
use App\Models\Evidence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvidenceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Evidence::class);

        $user = $request->user();

        $query = Evidence::query()
            ->with(['besoin.audit', 'uploader']);

        if ($idBesoin = $request->query('besoin')) {
            $query->where('id_besoin', $idBesoin);
        }

        // Le CAC ne voit que les évidences validées
        if ($user->hasRole('cac')) {
            $query->where('statut_evidence', 'validee')
                  ->whereHas('besoin.audit', function ($q) use ($user) {
                      $q->whereIn('id_equipe_cac', $user->equipesCac()->pluck('equipes_cac.id_equipe_cac'));
                  });
        } elseif ($user->hasRole('it_filiale')) {
            $query->whereHas('besoin.audit', function ($q) use ($user) {
                $q->whereIn('id_filiale', $user->filiales()->pluck('filiales.id_filiale'));
            });
        }

        return EvidenceResource::collection(
            $query->latest('uploaded_at')->paginate($request->integer('per_page', 15))
        );
    }

    public function show(Evidence $evidence): EvidenceResource
    {
        $this->authorize('view', $evidence);

        return new EvidenceResource(
            $evidence->load(['besoin.audit', 'uploader', 'validations.validateur'])
        );
    }

    /**
     * POST /api/evidences
     * Upload d'un fichier (multipart/form-data).
     */
    public function store(UploadEvidenceRequest $request): EvidenceResource
    {
        $besoin = Besoin::findOrFail($request->validated('id_besoin'));

        // Vérifier que l'utilisateur a le droit sur l'audit
        $this->authorize('view', $besoin->audit);

        $evidence = Evidence::uploadPourBesoin(
            besoin: $besoin,
            file: $request->file('fichier'),
            uploaderId: $request->user()->id,
            titre: $request->validated('titre'),
            commentaire: $request->validated('commentaire')
        );

        return new EvidenceResource($evidence->load(['besoin', 'uploader']));
    }

    /**
     * POST /api/evidences/{evidence}/soumettre
     */
    public function soumettre(Evidence $evidence): EvidenceResource
    {
        $this->authorize('update', $evidence);

        if ($evidence->statut_evidence !== 'brouillon') {
            return response()->json([
                'message' => 'Seules les évidences en brouillon peuvent être soumises.'
            ], 422);
        }

        $evidence->soumettre();

        return new EvidenceResource($evidence->fresh(['besoin', 'uploader']));
    }

    /**
     * GET /api/evidences/{evidence}/download
     * Téléchargement du fichier physique.
     */
    public function download(Evidence $evidence)
    {
        $this->authorize('download', $evidence);

        if (! $evidence->exists()) {
            abort(404, 'Fichier introuvable sur le stockage.');
        }

        return $evidence->streamDownload();
    }

    public function destroy(Evidence $evidence): JsonResponse
    {
        $this->authorize('delete', $evidence);

        // Supprimer le fichier physique aussi
        if ($evidence->exists()) {
            $evidence->disk()->delete($evidence->chemin_stockage);
        }

        $evidence->delete();

        return response()->json(['message' => 'Évidence supprimée.'], 200);
    }
}