<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\App;
use App\Models\FcmToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FcmTokenController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'app_slug' => 'required|string|exists:apps,slug',
            'device_id' => 'nullable|string',
        ]);

        $app = App::where('slug', $validated['app_slug'])->firstOrFail();

        // Delete the token if it is registered to another user or another device of the same user
        FcmToken::where('app_id', $app->id)
            ->where('token', $validated['token'])
            ->where(function ($query) use ($validated) {
                $query->where('user_email', '!=', $validated['email']);
                if (!empty($validated['device_id'])) {
                    $query->orWhere('device_id', '!=', $validated['device_id']);
                }
            })
            ->delete();

        $matchAttributes = [];
        if (!empty($validated['device_id'])) {
            $matchAttributes = [
                'app_id' => $app->id,
                'user_email' => $validated['email'],
                'device_id' => $validated['device_id'],
            ];
        } else {
            $matchAttributes = [
                'app_id' => $app->id,
                'user_email' => $validated['email'],
                'token' => $validated['token'],
            ];
        }

        // Update or create based on unique constraint
        $fcmToken = FcmToken::updateOrCreate(
            $matchAttributes,
            [
                'device_id' => $validated['device_id'] ?? null,
                'token' => $validated['token'],
            ]
        );

        return response()->json([
            'message' => 'Token registered successfully',
            'id' => $fcmToken->id,
        ]);
    }
}
