<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'two_factor_required_roles' => ['present', 'array'],
            'two_factor_required_roles.*' => ['string', 'distinct', Rule::in(Role::query()->pluck('name')->all())],
        ];
    }
}
