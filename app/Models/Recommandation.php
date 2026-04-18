<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsCacActivity;

class Recommandation extends Model
{
    use HasFactory, SoftDeletes , LogsCacActivity;

    protected $table = 'recommandations';
    protected $primaryKey = 'id_recommandation';

    protected $fillable = [
        'id_rapport',
        'id_observation',
        'titre',
        'description',
        'niveau_priorite',
        'statut',
        'responsable_id',
        'date_echeance',
        'date_cloture',
        'commentaire_cloture',
    ];

    protected $casts = [
        'date_echeance' => 'date',
        'date_cloture'  => 'datetime',
    ];

    // ─── Relations ─────────────────────────────────────
    public function rapport(): BelongsTo
    {
        return $this->belongsTo(RapportAudit::class, 'id_rapport', 'id_rapport');
    }

    public function observation(): BelongsTo
    {
        return $this->belongsTo(Observation::class, 'id_observation', 'id_observation');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    // ─── Helpers métier ────────────────────────────────
    public function demarrer(): void
    {
        $this->update(['statut' => 'en_cours']);
    }

    public function cloturer(string $commentaire): void
    {
        $this->update([
            'statut'              => 'appliquee',
            'date_cloture'        => now(),
            'commentaire_cloture' => $commentaire,
        ]);
    }

    public function isOuverte(): bool
    {
        return $this->statut === 'ouverte';
    }

    public function isEnRetard(): bool
    {
        return $this->date_echeance
            && $this->date_echeance->isPast()
            && $this->statut !== 'appliquee';
    }

    // ─── Scopes ────────────────────────────────────────
    public function scopeOuvertes($query)
    {
        return $query->whereIn('statut', ['ouverte', 'en_cours']);
    }
}