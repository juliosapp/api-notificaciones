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
        ]);

        $app = App::where('slug', $validated['app_slug'])->firstOrFail();

        // Update or create based on unique constraint
        $fcmToken = FcmToken::updateOrCreate(
            [
                'app_id' => $app->id,
                'user_email' => $validated['email'],
                'token' => $validated['token'],
            ]
        );

        return response()->json([
            'message' => 'Token registered successfully',
            'id' => $fcmToken->id,
        ]);
    }
}
