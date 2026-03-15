<?php

namespace App\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class KeycloakService
{
    protected string $baseUrl;
    protected string $realm;
    protected string $clientId;
    protected array $algorithms;
    protected int $jwksCacheTtl;
    protected string $requiredRole;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('keycloak.base_url'), '/');
        $this->realm = config('keycloak.realm');
        $this->clientId = config('keycloak.client_id');
        $this->algorithms = config('keycloak.algorithms', ['RS256']);
        $this->jwksCacheTtl = config('keycloak.jwks_cache_ttl', 86400);
        $this->requiredRole = config('keycloak.required_role', 'notificaciones-api-client');
    }

    public function getCertsUrl(): string
    {
        return "{$this->baseUrl}/realms/{$this->realm}/protocol/openid-connect/certs";
    }

    public function getJwks(): array
    {
        $cacheKey = "keycloak_jwks_{$this->realm}";

        $jwks = Cache::remember($cacheKey, $this->jwksCacheTtl, function () {
            try {
                $client = new Client(['timeout' => 10, 'verify' => false]);
                $response = $client->get($this->getCertsUrl());
                return json_decode((string) $response->getBody(), true);
            } catch (\Exception $e) {
                Log::error('Keycloak JWKS fetch failed: '.$e->getMessage());
                throw $e;
            }
        });

        return JWK::parseKeySet($jwks);
    }

    public function decodeToken(string $token): object
    {
        $keys = $this->getJwks();
        return JWT::decode($token, $keys);
    }

    public function hasRequiredRole(object $decodedToken): bool
    {
        $roleToFind = $this->requiredRole;
        
        // 1. Check in Realm Roles
        $realmRoles = $decodedToken->realm_access->roles ?? [];
        if (in_array($roleToFind, $realmRoles)) {
            return true;
        }

        // 2. Check in ALL Client Roles (resource_access)
        // This handles cases where roles are assigned to specific clients (like in M2M)
        $resourceAccess = (array)($decodedToken->resource_access ?? []);
        foreach ($resourceAccess as $client) {
            $clientRoles = $client->roles ?? [];
            if (in_array($roleToFind, $clientRoles)) {
                return true;
            }
        }

        return false;
    }
}
