<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Filiale extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'filiales';
    protected $primaryKey = 'id_filiale';

    protected $fillable = [
        'id_pays',
        'type_filiale',
        'code_filiale',
        'nom_filiale',
        'statut',
    ];

    // Relations
    public function pays(): BelongsTo
    {
        return $this->belongsTo(Pays::class, 'id_pays', 'id_pays');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('statut', 'active');
    }

    public function getRouteKeyName(): string
{
    return 'id_filiale';
}
}