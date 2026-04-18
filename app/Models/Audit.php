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
}