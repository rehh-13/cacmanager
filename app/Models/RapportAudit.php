<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsCacActivity;

class RapportAudit extends Model
{
    use HasFactory, SoftDeletes , LogsCacActivity;

    protected $table = 'rapports_audit';
    protected $primaryKey = 'id_rapport';
    protected $logExcept = ['contenu', 'updated_at', 'created_at'];

    protected $fillable = [
        'id_audit',
        'type_rapport',
        'conclusion',
        'titre',
        'contenu',
        'synthese',
        'generated_by',
        'generated_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
    ];

    // ─── Relations ─────────────────────────────────────
    public function audit(): BelongsTo
    {
        return $this->belongsTo(Audit::class, 'id_audit', 'id_audit');
    }

    public function generePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function recommandations(): HasMany
    {
        return $this->hasMany(Recommandation::class, 'id_rapport', 'id_rapport');
    }

    // ─── Helpers ───────────────────────────────────────
    public function isFinal(): bool
    {
        return $this->type_rapport === 'final';
    }

    public function isConforme(): bool
    {
        return $this->conclusion === 'conforme';
    }
}