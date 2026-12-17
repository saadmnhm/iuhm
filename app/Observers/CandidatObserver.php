<?php

namespace App\Observers;

use App\Models\Candidat;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class CandidatObserver
{
    public function created(Candidat $candidat): void
    {
        try {
            $name = trim(($candidat->prenom ?? '').' '.($candidat->nom ?? '')) ?: 'Nouveau candidat';
            $email = trim((string) ($candidat->email ?? ''));

            app(NotificationService::class)->notify('candidat.registered', [
                'title' => 'Nouveau candidat inscrit',
                'message' => 'Un nouveau candidat s\'est inscrit : '.$name.($email !== '' ? ' ('.$email.')' : '').'.',
                'url' => route('admin.candidats.show', $candidat->id),
                'subject' => $candidat,
                'dedupe' => 'registered',
            ]);
        } catch (\Throwable $e) {
            Log::warning('[Notifications] Impossible de notifier la nouvelle inscription.', [
                'candidat_id' => $candidat->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
