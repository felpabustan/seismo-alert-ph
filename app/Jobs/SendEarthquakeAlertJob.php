<?php

namespace App\Jobs;

use App\Models\AlertLog;
use App\Models\EarthquakeEvent;
use App\Models\User;
use App\Notifications\EarthquakeAlertNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\Twilio\TwilioChannel;

class SendEarthquakeAlertJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public User $user,
        public EarthquakeEvent $earthquake,
        public float $distanceKm,
    ) {}

    public function handle(): void
    {
        if (AlertLog::query()
            ->where('user_id', $this->user->id)
            ->where('earthquake_event_id', $this->earthquake->id)
            ->exists()) {
            return;
        }

        $rateLimitKey = "sms_rate_limit:user:{$this->user->id}";
        $smsCount = (int) Cache::get($rateLimitKey, 0);
        $maxPerHour = config('seismo.sms_rate_limit_per_hour', 3);

        $phoneNumbers = collect([$this->user->phone_number])
            ->merge($this->user->familyMembers()->pluck('phone_number'))
            ->filter()
            ->unique()
            ->values();

        if ($phoneNumbers->isEmpty()) {
            return;
        }

        $notifiedNumbers = [];
        $status = 'sent';

        foreach ($phoneNumbers as $phoneNumber) {
            if ($smsCount >= $maxPerHour) {
                $status = 'rate_limited';
                break;
            }

            try {
                Notification::route(TwilioChannel::class, $phoneNumber)
                    ->notify(new EarthquakeAlertNotification($this->earthquake, $this->distanceKm));

                $notifiedNumbers[] = $phoneNumber;
                $smsCount++;
                Cache::put($rateLimitKey, $smsCount, now()->addHour());
            } catch (\Throwable) {
                $status = 'failed';
            }
        }

        if ($notifiedNumbers !== []) {
            AlertLog::query()->create([
                'user_id' => $this->user->id,
                'earthquake_event_id' => $this->earthquake->id,
                'notified_numbers' => $notifiedNumbers,
                'sent_at' => now(),
                'status' => $status,
            ]);
        }
    }
}
