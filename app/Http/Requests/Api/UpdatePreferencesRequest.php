<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePreferencesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'theme_mode' => ['sometimes', 'in:light,dark,system'],
            'theme_accent' => ['sometimes', 'string', 'max:30'],
            'locale' => ['sometimes', 'in:en,fr'],
        ];
    }
}
