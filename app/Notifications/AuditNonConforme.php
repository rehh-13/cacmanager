<?php

namespace App\Notifications;

use App\Models\Audit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuditNonConforme extends Notification
{
    use Queueable;

    public function __construct(public Audit $audit) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'       => 'audit_non_conforme',
            'audit_id'   => $this->audit->id_audit,
            'reference'  => $this->audit->reference_audit,
            'filiale'    => $this->audit->filiale->nom_filiale,
            'message'    => "L'audit {$this->audit->reference_audit} ({$this->audit->filiale->nom_filiale}) a été conclu NON CONFORME.",
            'url'        => route('audits.show', $this->audit->id_audit),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('audits.show', $this->audit->id_audit);

        return (new MailMessage)
            ->subject('[CAC Manager] Audit NON CONFORME — ' . $this->audit->reference_audit)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line('Le rapport final de l\'audit ci-dessous vient d\'être émis avec la conclusion **NON CONFORME**.')
            ->line('---')
            ->line('**Référence :** ' . $this->audit->reference_audit)
            ->line('**Filiale :** ' . $this->audit->filiale->nom_filiale)
            ->line('**Période :** ' . $this->audit->periode->libelle_periode)
            ->line('**Clôturé le :** ' . $this->audit->cloture_at?->format('d/m/Y à H:i'))
            ->line('---')
            ->action('Consulter l\'audit', $url)
            ->line('Des actions correctives sont requises. Veuillez consulter les observations de non-conformité et envisager le lancement d\'un ré-audit si nécessaire.')
            ->salutation('Cordialement,
L\'équipe NSIA CAC Manager');
    }
}
