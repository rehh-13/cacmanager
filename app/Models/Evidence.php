<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\LogsCacActivity;

class Evidence extends Model
{
    use HasFactory, SoftDeletes , LogsCacActivity;

    protected $table = 'evidences';
    protected $primaryKey = 'id_evidence';

    protected $logExcept = ['chemin_stockage', 'uploaded_at', 'created_at' ];

    protected $fillable = [
        'id_besoin',
        'titre',
        'commentaire',
        'nom_original',
        'chemin_stockage',
        'mime_type',
        'taille_octets',
        'checksum_sha256',
        'version',
        'is_active',
        'statut_evidence',
        'uploaded_by',
        'uploaded_at',
    ];

    protected $casts = [
        'is_active'     => 'boolean',
        'taille_octets' => 'integer',
        'version'       => 'integer',
        'uploaded_at'   => 'datetime',
    ];

    // ─── Relations ─────────────────────────────────────
    public function besoin(): BelongsTo
    {
        return $this->belongsTo(Besoin::class, 'id_besoin', 'id_besoin');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function validations(): HasMany
{
    return $this->hasMany(Validation::class, 'id_evidence', 'id_evidence');
}

public function derniereValidation(): ?Validation
{
    return $this->validations()->latest('validated_at')->first();
}

    // ─── Helpers stockage ──────────────────────────────
    public function disk()
    {
        return Storage::disk(config('cac.evidences.disk'));
    }

    public function exists(): bool
    {
        return $this->disk()->exists($this->chemin_stockage);
    }

    public function streamDownload()
    {
        return $this->disk()->download($this->chemin_stockage, $this->nom_original);
    }

    public function tailleHumaine(): string
    {
        $bytes = $this->taille_octets;
        $units = ['o', 'Ko', 'Mo', 'Go'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    // ─── Helpers métier ────────────────────────────────
    public function isReadOnly(): bool
    {
        return in_array($this->statut_evidence, ['validee', 'rejetee']);
    }

    public function soumettre(): void
    {
        $this->update(['statut_evidence' => 'soumise']);
    }

    public function valider(): void
    {
        $this->update(['statut_evidence' => 'validee']);
    }

    public function rejeter(): void
    {
        $this->update(['statut_evidence' => 'rejetee']);
    }

    // ─── Scopes ────────────────────────────────────────
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeValidees($query)
    {
        return $query->where('statut_evidence', 'validee');
    }

    public function scopePourBesoin($query, int $idBesoin)
    {
        return $query->where('id_besoin', $idBesoin);
    }

    /**
     * Crée une nouvelle évidence à partir d'un fichier uploadé.
     * Gère automatiquement le versioning : l'ancienne version est désactivée.
     */
    public static function uploadPourBesoin(
        Besoin $besoin,
        UploadedFile $file,
        int $uploaderId,
        ?string $titre = null,
        ?string $commentaire = null
    ): self {
        $disk = Storage::disk(config('cac.evidences.disk'));

        // Désactiver l'ancienne version active (sans la supprimer)
        $besoin->evidences()->where('is_active', true)->update(['is_active' => false]);

        // Calculer la version suivante
        $nextVersion = ($besoin->evidences()->max('version') ?? 0) + 1;

        // Stocker physiquement le fichier
        $path = $file->store(
            'besoin_' . $besoin->id_besoin,
            config('cac.evidences.disk')
        );

        // Calculer le checksum à partir du fichier déjà stocké
        $checksum = hash_file('sha256', $disk->path($path));

        return self::create([
            'id_besoin'        => $besoin->id_besoin,
            'titre'            => $titre ?? $file->getClientOriginalName(),
            'commentaire'      => $commentaire,
            'nom_original'     => $file->getClientOriginalName(),
            'chemin_stockage'  => $path,
            'mime_type'        => $file->getMimeType() ?? 'application/octet-stream',
            'taille_octets'    => $file->getSize(),
            'checksum_sha256'  => $checksum,
            'version'          => $nextVersion,
            'is_active'        => true,
            'statut_evidence'  => 'brouillon',
            'uploaded_by'      => $uploaderId,
            'uploaded_at'      => now(),
        ]);
    }
}