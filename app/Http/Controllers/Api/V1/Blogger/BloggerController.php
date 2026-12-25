<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Blogger;

use App\Http\Controllers\Api\V1\ResponseController;
use App\Models\Blogger;
use App\Models\BloggerSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BloggerController extends ResponseController
{
    /**
     * Publicly check whether a blogger referral code is active and return free-gift threshold.
     */
    public function check(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $settings = BloggerSetting::current();
        if (! $settings->is_enabled) {
            return $this->sendError('Blogger program is currently disabled.', 400);
        }

        $code = mb_strtoupper(trim($request->string('code')->toString()));
        $blogger = Blogger::query()->active()->where('code', $code)->first();

        if (! $blogger) {
            return $this->sendError('Invalid or inactive blogger code.', 404);
        }

        return $this->returnResponse([
            'eligible' => true,
            'code' => $blogger->code,
            'blogger_name' => $blogger->name,
            'free_gift' => [
                'item_name' => $settings->free_gift_item_name,
                'min_order_amount' => (float) $settings->free_gift_min_order_amount,
            ],
        ], 'Blogger code is valid.');
    }
}

