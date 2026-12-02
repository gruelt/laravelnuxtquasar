<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Authorization is handled by SettingPolicy in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'two_factor_required_roles' => ['present', 'array'],
            'two_factor_required_roles.*' => ['string', 'distinct', 'exists:roles,name'],
        ];
    }
}
