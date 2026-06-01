<?php
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\AuditController;
use App\Http\Controllers\Web\BesoinController;
use App\Http\Controllers\Web\EvidenceController;
use App\Http\Controllers\Web\LogController;
use App\Http\Controllers\Web\ObservationController;
use App\Http\Controllers\Web\PeriodeController;
use App\Http\Controllers\Web\RapportAuditController;
use App\Http\Controllers\Web\ReferentielController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;




// Microsoft OAuth
Route::get('/auth/microsoft/redirect', [SocialAuthController::class, 'redirect'])->name('auth.microsoft.redirect');
Route::get('/auth/microsoft/callback', [SocialAuthController::class, 'callback'])->name('auth.microsoft.callback');

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'account.active'])
    ->name('dashboard');

Route::middleware(['auth', 'account.active'])->group(function () {
    // ─── Profil utilisateur (Breeze) ───────────────────
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ─── Audits ────────────────────────────────────────
    Route::get('/audits', [AuditController::class, 'index'])->name('audits.index');
    Route::get('/audits/next-reference', [AuditController::class, 'nextReference'])->name('audits.next-reference');
    Route::get('/audits/{audit}', [AuditController::class, 'show'])->name('audits.show');
    Route::post('/audits/{audit}/publier', [AuditController::class, 'publier'])->name('audits.publier');
    Route::post('/audits/{audit}/cloturer', [AuditController::class, 'cloturer'])->name('audits.cloturer');
    Route::post('/audits/{audit}/reaudit', [AuditController::class, 'reaudit'])->name('audits.reaudit');
    Route::post('/audits', [AuditController::class, 'store'])->name('audits.store');

    // ─── Besoins + actions sur évidences ──────────────
    Route::get('/besoins/{besoin}', [BesoinController::class, 'show'])->name('besoins.show');
    Route::get('/audits/{audit}/besoins/create', [BesoinController::class, 'create'])->name('besoins.create');
    Route::post('/besoins', [BesoinController::class, 'store'])->name('besoins.store');
    Route::patch('/besoins/{besoin}', [BesoinController::class, 'update'])->name('besoins.update');
    Route::delete('/besoins/{besoin}', [BesoinController::class, 'destroy'])->name('besoins.destroy');
    Route::post('/besoins/{besoin}/evidences', [BesoinController::class, 'uploadEvidence'])->name('besoins.upload');
    Route::post('/evidences/{evidence}/soumettre', [BesoinController::class, 'soumettreEvidence'])->name('evidences.soumettre');
    Route::post('/evidences/{evidence}/valider', [BesoinController::class, 'validerEvidence'])->name('evidences.valider');
    Route::post('/evidences/{evidence}/rejeter', [BesoinController::class, 'rejeterEvidence'])->name('evidences.rejeter');
    Route::get('/evidences/{evidence}/download', [BesoinController::class, 'downloadEvidence'])->name('evidences.download');

    // ─── Évidences (liste) ─────────────────────────────
    Route::get('/evidences', [EvidenceController::class, 'index'])->name('evidences.index');

    // ─── Observations ──────────────────────────────────
    Route::get('/observations', [ObservationController::class, 'index'])->name('observations.index');
    Route::post('/observations', [ObservationController::class, 'store'])->name('observations.store');
    Route::patch('/observations/{observation}/suivi', [ObservationController::class, 'updateSuivi'])->name('observations.suivi');
    Route::delete('/observations/{observation}', [ObservationController::class, 'destroy'])->name('observations.destroy');

    // ─── Rapports ──────────────────────────────────────
    Route::get('/rapports', [RapportAuditController::class, 'index'])->name('rapports.index');
    Route::post('/rapports', [RapportAuditController::class, 'store'])->name('rapports.store');

    // ─── Administration ────────────────────────────────
    // ─── Utilisateurs (CRUD admin) ─────────────────────
    Route::get('/admin/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/admin/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/admin/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/admin/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/admin/users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');

   // ─── Périodes (CRUD admin) ─────────────────────────
    Route::get('/admin/periodes', [PeriodeController::class, 'index'])->name('periodes.index');
    Route::get('/admin/periodes/{periode}', [PeriodeController::class, 'show'])->name('periodes.show');
    Route::post('/admin/periodes', [PeriodeController::class, 'store'])->name('periodes.store');
    Route::patch('/admin/periodes/{periode}', [PeriodeController::class, 'update'])->name('periodes.update');
    Route::delete('/admin/periodes/{periode}', [PeriodeController::class, 'destroy'])->name('periodes.destroy');

    // Équipes CAC liées à une période
    Route::post('/admin/periodes/{periode}/equipes', [PeriodeController::class, 'storeEquipe'])->name('periodes.equipes.store');
    Route::delete('/admin/equipes/{equipe}', [PeriodeController::class, 'destroyEquipe'])->name('equipes.destroy');
    Route::post('/admin/equipes/{equipe}/membres', [PeriodeController::class, 'addMembre'])->name('equipes.membres.add');
    Route::delete('/admin/equipes/{equipe}/membres/{user}', [PeriodeController::class, 'removeMembre'])->name('equipes.membres.remove');

    // ─── Référentiels (CRUD admin) ─────────────────────
    Route::get('/admin/referentiels', [ReferentielController::class, 'index'])->name('referentiels.index');

    // Pays
    Route::post('/admin/referentiels/pays', [ReferentielController::class, 'storePays'])->name('referentiels.pays.store');
    Route::patch('/admin/referentiels/pays/{pay}', [ReferentielController::class, 'updatePays'])->name('referentiels.pays.update');
    Route::delete('/admin/referentiels/pays/{pay}', [ReferentielController::class, 'destroyPays'])->name('referentiels.pays.destroy');

    // Filiales
    Route::post('/admin/referentiels/filiales', [ReferentielController::class, 'storeFiliale'])->name('referentiels.filiales.store');
    Route::patch('/admin/referentiels/filiales/{filiale}', [ReferentielController::class, 'updateFiliale'])->name('referentiels.filiales.update');
    Route::delete('/admin/referentiels/filiales/{filiale}', [ReferentielController::class, 'destroyFiliale'])->name('referentiels.filiales.destroy');

    // Entreprises CAC
    Route::post('/admin/referentiels/cabinets', [ReferentielController::class, 'storeEntrepriseCac'])->name('referentiels.cabinets.store');
    Route::patch('/admin/referentiels/cabinets/{entreprise_cac}', [ReferentielController::class, 'updateEntrepriseCac'])->name('referentiels.cabinets.update');
    Route::delete('/admin/referentiels/cabinets/{entreprise_cac}', [ReferentielController::class, 'destroyEntrepriseCac'])->name('referentiels.cabinets.destroy');
    Route::get('/admin/logs', [LogController::class, 'index'])->name('logs.index');
});

require __DIR__.'/auth.php';