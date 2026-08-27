<?php

namespace App\Http\Controllers;

use App\Http\Requests\DistressSignalRequest;
use App\Jobs\SendDistressLocationJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class DistressSignalController extends Controller
{
    public function store(DistressSignalRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->familyMembers()->count() === 0) {
            return back()->withErrors([
                'distress' => 'Add at least one family member before sending a distress signal.',
            ]);
        }

        $rateLimitKey = "distress_rate_limit:user:{$user->id}";
        $smsCount = (int) Cache::get($rateLimitKey, 0);
        $maxPerHour = config('seismo.distress_rate_limit_per_hour', 3);

        if ($smsCount >= $maxPerHour) {
            return back()->withErrors([
                'distress' => "Distress signal limit reached. You can send up to {$maxPerHour} signals per hour.",
            ]);
        }

        $validated = $request->validated();

        SendDistressLocationJob::dispatch(
            $user,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $validated['address'] ?? null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Distress signal sent to your family members.',
        ]);

        return back();
    }
}
