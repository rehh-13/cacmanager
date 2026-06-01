<?php

use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\BesoinController;
use App\Http\Controllers\Api\EvidenceController;
use App\Http\Controllers\Api\ObservationController;
use App\Http\Controllers\Api\RapportAuditController;
use App\Http\Controllers\Api\ValidationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'account.active'])->name('api.')->group(function () {

    Route::get('/user', fn(Request $request) => $request->user())->name('user');

    // ─── Audits ────────────────────────────────────────
    Route::apiResource('audits', AuditController::class);
    Route::post('audits/{audit}/publier', [AuditController::class, 'publier'])->name('audits.publier');
    Route::post('audits/{audit}/cloturer', [AuditController::class, 'cloturer'])->name('audits.cloturer');

    // ─── Besoins ───────────────────────────────────────
    Route::apiResource('besoins', BesoinController::class);

    // ─── Évidences ─────────────────────────────────────
    Route::apiResource('evidences', EvidenceController::class)->except(['update']);
    Route::post('evidences/{evidence}/soumettre', [EvidenceController::class, 'soumettre']);
    Route::get('evidences/{evidence}/download', [EvidenceController::class, 'download'])->name('evidences.download');

    // ─── Validations (custom) ──────────────────────────
    Route::post('evidences/{evidence}/valider', [ValidationController::class, 'valider'])->name('evidences.valider');
    Route::post('evidences/{evidence}/rejeter', [ValidationController::class, 'rejeter'])->name('evidences.rejeter');

    // ─── Observations ──────────────────────────────────
    Route::apiResource('observations', ObservationController::class);

    // ─── Rapports d'audit ──────────────────────────────
    Route::apiResource('rapports', RapportAuditController::class)->only(['index', 'show', 'destroy']);
    Route::post('audits/{audit}/rapports/intermediaire', [RapportAuditController::class, 'storeIntermediaire']);
    Route::post('audits/{audit}/rapports/final', [RapportAuditController::class, 'storeFinal']);
});