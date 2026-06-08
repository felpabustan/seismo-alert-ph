<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlertLog;
use App\Models\EarthquakeEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $users = User::query()
            ->withCount('familyMembers')
            ->with(['alertLogs' => fn ($query) => $query->latest('sent_at')->limit(1)])
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'address' => $user->address,
                'alert_radius_km' => $user->alert_radius_km,
                'latitude' => $user->latitude,
                'longitude' => $user->longitude,
                'family_members_count' => $user->family_members_count,
                'last_alert_at' => $user->alertLogs->first()?->sent_at?->toIso8601String(),
                'created_at' => $user->created_at->toIso8601String(),
            ]);

        $earthquakeEvents = EarthquakeEvent::query()
            ->withCount('alertLogs')
            ->orderByDesc('occurred_at')
            ->limit(50)
            ->get()
            ->map(fn (EarthquakeEvent $event) => [
                'id' => $event->id,
                'magnitude' => $event->magnitude,
                'place' => $event->place,
                'depth_km' => $event->depth_km,
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
                'occurred_at' => $event->occurred_at->toIso8601String(),
                'alerts_count' => $event->alert_logs_count,
            ]);

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'total_users' => User::query()->count(),
                'total_earthquake_events' => EarthquakeEvent::query()->count(),
                'alerts_sent_today' => AlertLog::query()
                    ->whereDate('sent_at', today())
                    ->count(),
            ],
            'users' => $users,
            'earthquakeEvents' => $earthquakeEvents,
            'userLocations' => $users
                ->filter(fn (array $user) => $user['latitude'] !== null && $user['longitude'] !== null)
                ->values(),
        ]);
    }
}
