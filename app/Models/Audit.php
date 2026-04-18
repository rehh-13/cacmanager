<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Audit extends Model
{
    use HasFactory, SoftDeletes;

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