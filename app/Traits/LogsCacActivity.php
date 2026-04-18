<?php

namespace App\Traits;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

trait LogsCacActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        $options = LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('cac');

        // Exclusion des champs sensibles si définis sur le modèle
        if (property_exists($this, 'logExcept') && is_array($this->logExcept)) {
            $options->logExcept($this->logExcept);
        } else {
            $options->logExcept(['updated_at', 'created_at', 'deleted_at']);
        }

        return $options;
    }

    /**
     * Description lisible de l'événement.
     */
    public function getDescriptionForEvent(string $eventName): string
    {
        $model = class_basename($this);
        $id    = $this->getKey();

        return match ($eventName) {
            'created' => "{$model} #{$id} créé",
            'updated' => "{$model} #{$id} modifié",
            'deleted' => "{$model} #{$id} supprimé",
            default   => "{$model} #{$id} : {$eventName}",
        };
    }
}