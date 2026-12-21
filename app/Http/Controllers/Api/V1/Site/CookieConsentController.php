<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Site;

use App\Http\Controllers\Api\V1\ResponseController;
use App\Models\CookieConsentLog;
use App\Models\CookieConsentSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

final class CookieConsentController extends ResponseController
{
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'consent_id' => ['required', 'uuid'],
            'policy_version' => ['required', 'string', 'max:32'],
            'action' => [
                'required',
                'string',
                Rule::in([
                    CookieConsentLog::ACTION_ACCEPT_ALL,
                    CookieConsentLog::ACTION_REJECT_ALL,
                    CookieConsentLog::ACTION_CUSTOM,
                ]),
            ],
            'preferences' => ['required', 'array'],
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation error', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $allowedKeys = collect(CookieConsentSetting::current()->resolvedCategories())
            ->pluck('key')
            ->all();

        $rawPreferences = $validated['preferences'];
        $normalizedPreferences = [];

        foreach ($allowedKeys as $key) {
            if ($key === 'necessary') {
                $normalizedPreferences[$key] = true;

                continue;
            }

            $normalizedPreferences[$key] = match ($validated['action']) {
                CookieConsentLog::ACTION_ACCEPT_ALL => true,
                CookieConsentLog::ACTION_REJECT_ALL => false,
                default => (bool) ($rawPreferences[$key] ?? false),
            };
        }

        $customerId = null;
        try {
            $customerId = auth('customer-api')->id();
        } catch (Throwable) {
            $customerId = null;
        }

        $log = CookieConsentLog::query()->create([
            'consent_id' => $validated['consent_id'],
            'customer_id' => $customerId,
            'policy_version' => $validated['policy_version'],
            'action' => $validated['action'],
            'preferences' => $normalizedPreferences,
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 512) ?: null,
            'consented_at' => now(),
        ]);

        return $this->returnResponse([
            'id' => $log->id,
            'consent_id' => $log->consent_id,
            'policy_version' => $log->policy_version,
            'action' => $log->action,
            'preferences' => $log->preferences,
            'consented_at' => $log->consented_at?->toIso8601String(),
        ], 'Cookie consent recorded successfully', 201);
    }
}

