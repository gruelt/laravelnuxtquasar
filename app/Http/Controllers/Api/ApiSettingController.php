<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ApiSettingController extends Controller
{
    /**
     * Read the application settings.
     */
    public function show(): JsonResponse
    {
        Gate::authorize('view', Setting::class);

        return $this->settingsResponse();
    }

    /**
     * Update the application settings.
     */
    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        Gate::authorize('update', Setting::class);

        Setting::setValue(Setting::TwoFactorRequiredRoles, array_values($request->validated('two_factor_required_roles')));

        return $this->settingsResponse();
    }

    /**
     * Build the settings payload.
     */
    protected function settingsResponse(): JsonResponse
    {
        return response()->json([
            'two_factor_required_roles' => array_values(Setting::getValue(Setting::TwoFactorRequiredRoles, [])),
        ]);
    }
}
