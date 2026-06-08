<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileLocationUpdateRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Services\GeoService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'location' => [
                'phone_number' => $user->phone_number,
                'latitude' => $user->latitude,
                'longitude' => $user->longitude,
                'address' => $user->address,
                'alert_radius_km' => $user->alert_radius_km,
            ],
            'alertRadiusLimits' => [
                'min' => config('seismo.alert_radius_min_km', 50),
                'max' => config('seismo.alert_radius_max_km', 500),
                'default' => config('seismo.alert_radius_default_km', 100),
            ],
        ]);
    }

    public function updateLocation(ProfileLocationUpdateRequest $request, GeoService $geoService): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (empty($data['address'])) {
            $data['address'] = $geoService->reverseGeocode(
                (float) $data['latitude'],
                (float) $data['longitude'],
            );
        }

        $user->fill($data);
        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Location and alert settings updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
