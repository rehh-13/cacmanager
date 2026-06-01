<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use App\Traits\LogsCacActivity;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasRoles , LogsCacActivity;

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'telephone',
        'password',
        'statut_compte',
        'type_compte',
        'id_entreprise_cac',
        'microsoft_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'microsoft_id',
        'microsoft_id_hash',
    ];

    // Champs sensibles à ne jamais logger
    protected $logExcept = ['password', 'remember_token', 'updated_at', 'created_at'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'telephone'         => 'encrypted',
            'microsoft_id'      => 'encrypted',
        ];
    }

    // ─── Hooks ─────────────────────────────────────────
    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->isDirty('microsoft_id') && $user->microsoft_id) {
                $user->microsoft_id_hash = hash('sha256', $user->microsoft_id);
            }
        });
    }

    // ─── Accesseurs ────────────────────────────────────
    public function getFullNameAttribute(): string
    {
        return trim($this->prenom . ' ' . $this->nom);
    }

    // ─── Relations ─────────────────────────────────────
    public function entrepriseCac(): BelongsTo
    {
        return $this->belongsTo(EntrepriseCac::class, 'id_entreprise_cac', 'id_entreprise_cac');
    }

    public function filiales(): BelongsToMany
    {
        return $this->belongsToMany(
            Filiale::class,
            'utilisateur_filiale',
            'user_id',
            'id_filiale'
        )
        ->withPivot(['date_affectation', 'statut'])
        ->withTimestamps();
    }

    public function equipesCac(): BelongsToMany
{
    return $this->belongsToMany(
        EquipeCac::class,
        'equipe_cac_membre',
        'user_id',
        'id_equipe_cac'
    )
    ->withPivot(['role_equipe', 'date_debut', 'date_fin', 'is_lead'])
    ->withTimestamps();
}

    // ─── Helpers métier ────────────────────────────────
    public function isCac(): bool
    {
        return $this->type_compte === 'externe' && $this->hasRole('cac');
    }

    public function isActif(): bool
    {
        return $this->statut_compte === 'actif';
    }
}