<?php

namespace App\Http\Middleware;

use App\Services\KeycloakService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class KeycloakMiddleware
{
    protected KeycloakService $keycloakService;

    public function __construct(KeycloakService $keycloakService)
    {
        $this->keycloakService = $keycloakService;
    }

    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Token de acceso no proporcionado.',
            ], 401);
        }

        try {
            $decoded = $this->keycloakService->decodeToken($token);

            if (!$this->keycloakService->hasRequiredRole($decoded)) {
                Log::warning('Keycloak Forbidden: Role missing. Payload:', [
                    'realm_roles' => $decoded->realm_access->roles ?? [],
                    'resource_access' => (array)($decoded->resource_access ?? []),
                    'required_role' => config('keycloak.required_role')
                ]);
                return response()->json([
                    'error' => 'Forbidden',
                    'message' => 'Acceso denegado: El cliente no tiene el rol necesario.',
                ], 403);
            }

            // Attach client info to the request for auditing
            $request->merge([
                'client_id' => $decoded->azp ?? $decoded->client_id ?? 'unknown',
                'keycloak_token_payload' => (array) $decoded,
            ]);

        } catch (\Exception $e) {
            Log::warning('Keycloak token validation failed: ' . $e->getMessage());

            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Token inválido o expirado.',
            ], 401);
        }

        return $next($request);
    }
}
