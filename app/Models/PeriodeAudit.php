<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsCacActivity;

class PeriodeAudit extends Model
{
    use HasFactory, SoftDeletes , LogsCacActivity;

    protected $table = 'periodes_audit';
    protected $primaryKey = 'id_periode';

    protected $fillable = [
        'id_pays',
        'libelle_periode',
        'date_debut',
        'date_fin',
        'statut_periode',
        'created_by',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin'   => 'date',
    ];

    // ─── Relations ─────────────────────────────────────
    public function pays(): BelongsTo
    {
        return $this->belongsTo(Pays::class, 'id_pays', 'id_pays');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function equipesCac(): HasMany
    {
        return $this->hasMany(EquipeCac::class, 'id_periode', 'id_periode');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(Audit::class, 'id_periode', 'id_periode');
    }

    // ─── Helpers métier ────────────────────────────────
    public function isReadOnly(): bool
    {
        return $this->statut_periode === 'cloturee';
    }

    public function isOuverteAuxCac(): bool
    {
        return $this->statut_periode === 'disponible_cac';
    }

    // ─── Scopes ────────────────────────────────────────
    public function scopeNonCloturee($query)
    {
        return $query->where('statut_periode', '!=', 'cloturee');
    }

    public function scopeDisponibleCac($query)
    {
        return $query->where('statut_periode', 'disponible_cac');
    }

    public function getRouteKeyName(): string
{
    return 'id_periode';
}
}
