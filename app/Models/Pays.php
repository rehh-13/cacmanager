<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pays extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pays';
    protected $primaryKey = 'id_pays';

    protected $fillable = [
        'code_iso',
        'libelle',
        'statut',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relations
    public function filiales(): HasMany
    {
        return $this->hasMany(Filiale::class, 'id_pays', 'id_pays');
    }

    public function entreprisesCac(): HasMany
    {
        return $this->hasMany(EntrepriseCac::class, 'pays_siege', 'id_pays');
    }

    // Scopes
    public function scopeActif($query)
    {
        return $query->where('statut', 'actif');
    }

    public function getRouteKeyName(): string
{
    return 'id_pays';
}
}