<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;
use App\Traits\LogsCacActivity;

class Validation extends Model
{
    use HasFactory , LogsCacActivity;

    protected $table = 'validations';
    protected $primaryKey = 'id_validation';

    protected $fillable = [
        'id_evidence',
        'validated_by',
        'niveau_validation',
        'decision',
        'commentaire',
        'validated_at',
    ];

    protected $casts = [
        'validated_at' => 'datetime',
    ];

    // ─── Relations ─────────────────────────────────────
    public function evidence(): BelongsTo
    {
        return $this->belongsTo(Evidence::class, 'id_evidence', 'id_evidence');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    // ─── Helpers ───────────────────────────────────────
    public function isValidation(): bool
    {
        return $this->decision === 'valide';
    }

    public function isRejet(): bool
    {
        return $this->decision === 'refuse';
    }

    // ─── Immuabilité (audit trail) ─────────────────────
    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException(
                "Une validation est immuable et ne peut pas être modifiée."
            );
        });

        static::deleting(function () {
            throw new RuntimeException(
                "Une validation est immuable et ne peut pas être supprimée."
            );
        });
    }
}