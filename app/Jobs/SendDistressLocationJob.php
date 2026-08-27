<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\DistressLocationNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\Twilio\TwilioChannel;

class SendDistressLocationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public User $user,
        public float $latitude,
        public float $longitude,
        public ?string $address = null,
    ) {}

    public function handle(): void
    {
        $rateLimitKey = "distress_rate_limit:user:{$this->user->id}";
        $smsCount = (int) Cache::get($rateLimitKey, 0);
        $maxPerHour = config('seismo.distress_rate_limit_per_hour', 3);

        $phoneNumbers = $this->user->familyMembers()
            ->pluck('phone_number')
            ->filter()
            ->unique()
            ->values();

        if ($phoneNumbers->isEmpty()) {
            return;
        }

        foreach ($phoneNumbers as $phoneNumber) {
            if ($smsCount >= $maxPerHour) {
                break;
            }

            Notification::route(TwilioChannel::class, $phoneNumber)
                ->notify(new DistressLocationNotification(
                    $this->user,
                    $this->latitude,
                    $this->longitude,
                    $this->address,
                ));

            $smsCount++;
            Cache::put($rateLimitKey, $smsCount, now()->addHour());
        }
    }
}
