<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * A notice inside the app: a title and one or two sentences (BR-31).
 */
class Pemberitahuan extends Notification
{
    public function __construct(private string $judul, private string $isi) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{judul: string, isi: string}
     */
    public function toArray(object $notifiable): array
    {
        return ['judul' => $this->judul, 'isi' => $this->isi];
    }
}
