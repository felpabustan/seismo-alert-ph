<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Twilio\TwilioChannel;
use NotificationChannels\Twilio\TwilioSmsMessage;

class DistressLocationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public User $sender,
        public float $latitude,
        public float $longitude,
        public ?string $address = null,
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
        $mapsUrl = sprintf(
            'https://maps.google.com/?q=%s,%s',
            $this->latitude,
            $this->longitude,
        );

        $addressLine = $this->address ? " Near {$this->address}." : '';

        $content = "🆘 SEISMOALERT PH: {$this->sender->name} sent a distress signal and shared their location.{$addressLine} Map: {$mapsUrl} — Please check on them immediately.";

        return (new TwilioSmsMessage)->content($content);
    }
}
