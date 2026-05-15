<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsCacActivity;

class Audit extends Model
{
    use HasFactory, SoftDeletes , LogsCacActivity;

    protected $table = 'audits';
    protected $primaryKey = 'id_audit';

    protected $fillable = [
        'id_periode',
        'id_filiale',
        'id_equipe_cac',
        'id_audit_origine',
        'reference_audit',
        'type_audit',
        'description',
        'statut_audit',
        'created_by',
        'publie_at',
        'cloture_at',
    ];

    protected $casts = [
        'publie_at'  => 'datetime',
        'cloture_at' => 'datetime',
    ];

    // ─── Relations ─────────────────────────────────────
    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAudit::class, 'id_periode', 'id_periode');
    }

    public function filiale(): BelongsTo
    {
        return $this->belongsTo(Filiale::class, 'id_filiale', 'id_filiale');
    }

    public function equipeCac(): BelongsTo
    {
        return $this->belongsTo(EquipeCac::class, 'id_equipe_cac', 'id_equipe_cac');
    }

    public static function generateReference(int $idPeriode, int $idFiliale): string
    {
        $periode = PeriodeAudit::findOrFail($idPeriode);
        $filiale = Filiale::findOrFail($idFiliale);

        $annee = $periode->date_debut?->format('Y') ?? now()->format('Y');
        $codeFiliale = strtoupper($filiale->code_filiale);
        $suffix = str_contains($codeFiliale, '-')
            ? (string) last(explode('-', $codeFiliale))
            : substr($codeFiliale, -2);

        $prefix = "AUD-{$annee}-{$suffix}-";
        $existing = self::where('reference_audit', 'like', "{$prefix}%")
            ->pluck('reference_audit');

        $max = 0;
        foreach ($existing as $reference) {
            $number = intval(substr($reference, strrpos($reference, '-') + 1));
            $max = max($max, $number);
        }

        return sprintf('%s%03d', $prefix, $max + 1);
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function besoins(): HasMany
    {
        return $this->hasMany(Besoin::class, 'id_audit', 'id_audit');
    }

    public function observations(): HasMany
{
    return $this->hasMany(Observation::class, 'id_audit', 'id_audit');
}

public function rapports(): HasMany
{
    return $this->hasMany(RapportAudit::class, 'id_audit', 'id_audit');
}

public function rapportFinal(): ?RapportAudit
{
    return $this->rapports()->where('type_rapport', 'final')->latest('generated_at')->first();
}

public function auditOrigine(): BelongsTo
{
    return $this->belongsTo(Audit::class, 'id_audit_origine', 'id_audit');
}

public function reaudits(): HasMany
{
    return $this->hasMany(Audit::class, 'id_audit_origine', 'id_audit');
}

    // ─── Helpers métier ────────────────────────────────
    public function isPublieCac(): bool
    {
        return in_array($this->statut_audit, ['publie_cac', 'approuve', 'non_conforme']);
    }

    public function isReadOnly(): bool
    {
        return in_array($this->statut_audit, ['cloture', 'approuve', 'non_conforme']);
    }

    public function publier(): void
    {
        $this->update([
            'statut_audit' => 'publie_cac',
            'publie_at'    => now(),
        ]);
        $this->syncPeriodeStatut();
    }

    /**
     * Bascule automatiquement en "en_validation" quand la première évidence est soumise.
     */
    public function passerEnValidationSiPossible(): bool
    {
        if ($this->statut_audit !== 'en_preparation') {
            return false;
        }

        $aAuMoinsUneSoumise = \App\Models\Evidence::query()
            ->whereIn('id_besoin', $this->besoins()->pluck('id_besoin'))
            ->where('statut_evidence', 'soumise')
            ->where('is_active', true)
            ->exists();

        if ($aAuMoinsUneSoumise) {
            $this->update(['statut_audit' => 'en_validation']);
            $this->syncPeriodeStatut();
            return true;
        }

        return false;
    }

    /**
     * Bascule automatiquement en "publie_cac" quand toutes les évidences sont validées.
     * Requiert au moins 1 besoin avec 1 évidence validée.
     */
    public function publierSiToutValide(): bool
    {
        if ($this->statut_audit !== 'en_validation') {
            return false;
        }

        $besoinIds = $this->besoins()->pluck('id_besoin');

        if ($besoinIds->isEmpty()) {
            return false;
        }

        $evidencesActives = \App\Models\Evidence::query()
            ->whereIn('id_besoin', $besoinIds)
            ->where('is_active', true)
            ->get();

        if ($evidencesActives->count() < $besoinIds->count()) {
            return false;
        }

        $toutesValidees = $evidencesActives->every(fn($e) => $e->statut_evidence === 'validee');

        if ($toutesValidees) {
            $this->publier();
            $this->syncPeriodeStatut();
            return true;
        }

        return false;
    }

    public function cloturer(): void
    {
        $this->update([
            'statut_audit' => 'cloture',
            'cloture_at'   => now(),
        ]);
        $this->syncPeriodeStatut();
    }

    // ─── Scopes ────────────────────────────────────────
    public function scopePublies($query)
    {
        return $query->whereIn('statut_audit', ['publie_cac', 'approuve', 'non_conforme']);
    }

    public function scopeEnCours($query)
    {
        return $query->whereNotIn('statut_audit', ['cloture']);
    }


   

public function syncPeriodeStatut(): void
{
    $periode = $this->periode;
    $audits = $periode->audits ?? $periode->load('audits')->audits;

    if ($audits->isEmpty()) return;

    $statuts = $audits->pluck('statut_audit');

    if ($statuts->every(fn($s) => $s === 'cloture')) {
        $periode->update(['statut_periode' => 'cloturee']);
        return;
    }

    if ($statuts->every(fn($s) => in_array($s, ['publie_cac', 'approuve', 'non_conforme', 'cloture']))) {
        $periode->update(['statut_periode' => 'disponible_cac']);
        return;
    }

    if ($statuts->contains(fn($s) => in_array($s, ['en_validation', 'publie_cac', 'approuve', 'non_conforme', 'cloture']))) {
        if ($periode->statut_periode === 'preparation') {
            $periode->update(['statut_periode' => 'validation_interne']);
        }
    }
}
}