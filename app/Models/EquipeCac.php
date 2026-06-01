<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsCacActivity;

class EquipeCac extends Model
{
    use HasFactory, SoftDeletes, LogsCacActivity;

    protected $table = 'equipes_cac';
    protected $primaryKey = 'id_equipe_cac';

    protected $fillable = [
        'id_periode',
        'id_filiale',
        'id_entreprise_cac',
        'libelle',
        'statut',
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

    public function entrepriseCac(): BelongsTo
    {
        return $this->belongsTo(EntrepriseCac::class, 'id_entreprise_cac', 'id_entreprise_cac');
    }

    public function membres(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'equipe_cac_membre',
            'id_equipe_cac',
            'user_id'
        )
        ->withPivot(['role_equipe', 'date_debut', 'date_fin', 'is_lead'])
        ->withTimestamps();
    }

    // ─── Helpers ───────────────────────────────────────
    public function lead(): ?User
    {
        return $this->membres()->wherePivot('is_lead', true)->first();
    }

    public function getRouteKeyName(): string
{
    return 'id_equipe_cac';
}
}