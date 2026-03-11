<?php

namespace App\Notifications;

use App\Models\Requisicao;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NovaRequisicaoUrgenteNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Requisicao $requisicao)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, object $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('Nova requisição urgente')
            ->icon('/icons/pwa-192x192.png')
            ->tag('requisicao-urgente-'.$this->requisicao->id)
            ->body("A requisição #{$this->requisicao->id} exige atendimento imediato.")
            ->data([
                'url' => route('dashboard'),
                'requisicao_id' => $this->requisicao->id,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Nova requisição urgente',
            'message' => "A requisição #{$this->requisicao->id} exige atendimento imediato.",
            'requisicao_id' => $this->requisicao->id,
            'url' => route('dashboard'),
        ];
    }
}
