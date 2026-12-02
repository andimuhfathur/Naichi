<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCafeSettingRequest;
use App\Http\Resources\CafeSettingResource;
use App\Services\CafeSettingService;
use Illuminate\Http\JsonResponse;

class CafeSettingController extends Controller
{
    public function __construct(
        protected CafeSettingService $cafeSettingService
    ) {}

    public function show(): CafeSettingResource
    {
        $setting = $this->cafeSettingService->getSettings();

        return new CafeSettingResource($setting);
    }

    public function update(
        UpdateCafeSettingRequest $request
    ): CafeSettingResource {
        $setting = $this->cafeSettingService->updateSettings(
            $request->validated(),
            $request->user()?->id
        );

        return new CafeSettingResource($setting);
    }
}