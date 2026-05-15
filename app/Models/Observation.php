<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsCacActivity;

class Observation extends Model
{
    use HasFactory, SoftDeletes , LogsCacActivity;

    protected $table = 'observations';
    protected $primaryKey = 'id_observation';

    protected $fillable = [
        'id_audit',
        'id_besoin',
        'id_evidence',
        'type_observation',
        'niveau_risque',
        'titre',
        'description',
        'statut_suivi',
        'action_corrective',
        'date_echeance',
        'responsable_id',
        'date_resolution',
        'created_by',
    ];

    protected $casts = [
        'date_echeance'   => 'date',
        'date_resolution' => 'datetime',
    ];

    // ─── Relations ─────────────────────────────────────
    public function audit(): BelongsTo
    {
        return $this->belongsTo(Audit::class, 'id_audit', 'id_audit');
    }

    public function besoin(): BelongsTo
    {
        return $this->belongsTo(Besoin::class, 'id_besoin', 'id_besoin');
    }

    public function evidence(): BelongsTo
    {
        return $this->belongsTo(Evidence::class, 'id_evidence', 'id_evidence');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    // ─── Helpers ───────────────────────────────────────
    public function isNonConformite(): bool
    {
        return $this->type_observation === 'non_conformite';
    }

    public function isCritique(): bool
    {
        return in_array($this->niveau_risque, ['eleve', 'critique']);
    }

    // ─── Scopes ────────────────────────────────────────
    public function scopeNonConformites($query)
    {
        return $query->where('type_observation', 'non_conformite');
    }

    public function scopeCritiques($query)
    {
        return $query->whereIn('niveau_risque', ['eleve', 'critique']);
    }

    public function getRouteKeyName(): string
{
    return 'id_observation';
}
}