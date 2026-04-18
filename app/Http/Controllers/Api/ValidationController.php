<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AutoValidationInterditeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Validation\RejeterEvidenceRequest;
use App\Http\Requests\Validation\ValiderEvidenceRequest;
use App\Http\Resources\ValidationResource;
use App\Models\Evidence;
use App\Services\ValidationService;
use Illuminate\Http\JsonResponse;

class ValidationController extends Controller
{
    public function __construct(protected ValidationService $service) {}

    /**
     * POST /api/evidences/{evidence}/valider
     */
    public function valider(ValiderEvidenceRequest $request, Evidence $evidence): ValidationResource | JsonResponse
    {
        try {
            $validation = $this->service->valider(
                $evidence,
                $request->user(),
                $request->validated('commentaire')
            );
        } catch (AutoValidationInterditeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return new ValidationResource($validation->load(['validateur', 'evidence']));
    }

    /**
     * POST /api/evidences/{evidence}/rejeter
     */
    public function rejeter(RejeterEvidenceRequest $request, Evidence $evidence): ValidationResource | JsonResponse
    {
        try {
            $validation = $this->service->rejeter(
                $evidence,
                $request->user(),
                $request->validated('commentaire')
            );
        } catch (AutoValidationInterditeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return new ValidationResource($validation->load(['validateur', 'evidence']));
    }
}