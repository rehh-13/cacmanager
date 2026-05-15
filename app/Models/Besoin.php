<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Audit;
use App\Traits\LogsCacActivity;

class Besoin extends Model
{
    use HasFactory, SoftDeletes , LogsCacActivity;

    protected $table = 'besoins';
    protected $primaryKey = 'id_besoin';

    protected $fillable = [
        'id_audit',
        'reference_besoin',
        'intitule',
        'description',
        'statut_besoin',
        'verrouille',
        'created_by',
        'responsable_it_id',
        'date_echeance',
    ];

    protected $casts = [
        'verrouille'    => 'boolean',
        'date_echeance' => 'date',
    ];

    // ─── Relations ─────────────────────────────────────
    public function audit(): BelongsTo
    {
        return $this->belongsTo(Audit::class, 'id_audit', 'id_audit');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responsableIt(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_it_id');
    }

    public function evidences(): HasMany
{
    return $this->hasMany(Evidence::class, 'id_besoin', 'id_besoin');
}

public function evidenceActive(): ?Evidence
{
    return $this->evidences()->where('is_active', true)->first();
}

    public static function generateReference(int $idAudit): string
    {
        $existing = self::where('id_audit', $idAudit)
            ->pluck('reference_besoin')
            ->filter()
            ->values();

        $max = 0;
        foreach ($existing as $reference) {
            if (preg_match('/B-(\d+)$/', $reference, $matches)) {
                $max = max($max, intval($matches[1]));
            }
        }

        return sprintf('B-%03d', $max + 1);
    }

    // Les évidences viendront à l'étape 6
    // public function evidences(): HasMany { ... }

    // ─── Helpers métier ────────────────────────────────
    public function isModifiable(): bool
    {
        return ! $this->verrouille && $this->statut_besoin === 'brouillon';
    }

    public function verrouiller(): void
    {
        $this->update(['verrouille' => true]);
    }

    // ─── Scopes ────────────────────────────────────────
    public function scopePublies($query)
    {
        return $query->whereIn('statut_besoin', ['publie', 'en_cours', 'satisfait', 'non_satisfait']);
    }
}