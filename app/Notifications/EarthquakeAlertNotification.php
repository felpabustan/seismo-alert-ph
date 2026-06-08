<?php

namespace App\Notifications;

use App\Models\EarthquakeEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Twilio\TwilioChannel;
use NotificationChannels\Twilio\TwilioSmsMessage;

class EarthquakeAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public EarthquakeEvent $earthquake,
        public float $distanceKm,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [TwilioChannel::class];
    }

    public function toTwilio(object $notifiable): TwilioSmsMessage
    {
        $magnitude = number_format($this->earthquake->magnitude, 1);
        $distance = number_format($this->distanceKm, 0);
        $depth = number_format($this->earthquake->depth_km, 1);
        $place = $this->earthquake->place;
        $mapsUrl = sprintf(
            'https://maps.google.com/?q=%s,%s',
            $this->earthquake->latitude,
            $this->earthquake->longitude,
        );

        $content = "⚠️ SEISMOALERT PH: Magnitude {$magnitude} earthquake detected {$distance} km from your location near {$place}. Depth: {$depth} km. User location: {$mapsUrl} — Stay safe.";

        return (new TwilioSmsMessage)->content($content);
    }
}
