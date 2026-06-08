<?php

namespace App\Http\Requests\Settings;

use App\Rules\PhilippinePhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class ProfileLocationUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phone_number' => ['nullable', 'string', new PhilippinePhoneNumber],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:500'],
            'alert_radius_km' => [
                'required',
                'integer',
                'min:'.config('seismo.alert_radius_min_km', 50),
                'max:'.config('seismo.alert_radius_max_km', 500),
            ],
        ];
    }
}
