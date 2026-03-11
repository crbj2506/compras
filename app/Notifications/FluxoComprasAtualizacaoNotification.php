<?php

namespace App\Notifications;

use App\Models\Requisicao;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class FluxoComprasAtualizacaoNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Requisicao $requisicao,
        private readonly string $title,
        private readonly string $message,
        private readonly string $tag,
        private readonly string $priority = 'normal',
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, object $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->icon('/icons/pwa-192x192.png')
            ->tag($this->tag.'-'.$this->requisicao->id)
            ->body($this->message)
            ->data([
                'url' => route('dashboard'),
                'requisicao_id' => $this->requisicao->id,
                'item_solicitado' => $this->requisicao->item_solicitado,
                'priority' => $this->priority,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'requisicao_id' => $this->requisicao->id,
            'item_solicitado' => $this->requisicao->item_solicitado,
            'url' => route('dashboard'),
            'priority' => $this->priority,
        ];
    }
}
