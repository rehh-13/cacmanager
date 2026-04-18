<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntrepriseCac extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'entreprises_cac';
    protected $primaryKey = 'id_entreprise_cac';

    protected $fillable = [
        'raison_sociale',
        'pays_siege',
        'statut',
    ];

    // Relations
    public function paysSiege(): BelongsTo
    {
        return $this->belongsTo(Pays::class, 'pays_siege', 'id_pays');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('statut', 'active');
    }

    public function getRouteKeyName(): string
{
    return 'id_entreprise_cac';
}
}