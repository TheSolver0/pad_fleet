<?php

namespace App\Services;

use App\Models\User;
use App\Models\VehicleCarteGrise;
use App\Models\VehicleDocument;
use App\Notifications\FleetActivityNotification;

class FleetNotificationService
{
    public function notify(string $eventKey, string $title, string $url, string $level = 'info'): void
    {
        $recipients = User::query()->where('is_active', true)->get()->filter(function (User $user): bool {
            return $user->id === auth()->id()
                || $user->can('planning-missions')
                || $user->can('enregistrement-interventions')
                || $user->can('gestion-stock');
        });

        foreach ($recipients as $recipient) {
            if ($recipient->notifications()->where('type', FleetActivityNotification::class)->where('data', 'like', '%"event_key":"'.$eventKey.'"%')->exists()) {
                continue;
            }
            $recipient->notify(new FleetActivityNotification([
                'event_key' => $eventKey,
                'title' => $title,
                'url' => $url,
                'level' => $level,
            ]));
        }
    }

    public function notifyExpiringDocuments(int $days = 30): int
    {
        $count = 0;
        VehicleDocument::with('vehicle:id,registration')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now()->startOfDay(), now()->addDays($days)->endOfDay()])
            ->orderBy('expires_at')
            ->each(function (VehicleDocument $document) use (&$count): void {
                $this->notify(
                    'document-expiry-'.$document->id.'-'.$document->expires_at->toDateString(),
                    ($document->type === VehicleDocument::TYPE_ASSURANCE ? 'Assurance' : $document->type_label).' à échéance : '.($document->vehicle?->registration ?? 'véhicule').' le '.$document->expires_at->format('d/m/Y'),
                    route('vehicles.index'),
                    $document->expires_at->isToday() ? 'danger' : 'warning'
                );
                $count++;
            });

        VehicleCarteGrise::with('vehicle:id,registration')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now()->startOfDay(), now()->addDays($days)->endOfDay()])
            ->orderBy('expires_at')
            ->each(function (VehicleCarteGrise $carteGrise) use (&$count): void {
                $this->notify(
                    'carte-grise-expiry-'.$carteGrise->id.'-'.$carteGrise->expires_at->toDateString(),
                    'Carte grise à échéance : '.($carteGrise->vehicle?->registration ?? 'véhicule').' le '.$carteGrise->expires_at->format('d/m/Y'),
                    route('carte-grises.index'),
                    $carteGrise->expires_at->isToday() ? 'danger' : 'warning'
                );
                $count++;
            });

        return $count;
    }
}
