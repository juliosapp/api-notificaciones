<?php

namespace App\Services;

use App\Models\FcmProject;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Send a Push Notification using dynamic project credentials.
     */
    public function sendPush(FcmProject $project, string $deviceToken, string $title, string $body, int $badgeCount = 0): void
    {
        $accessToken = $this->getFcmAccessToken($project);
        if (!$accessToken) {
            Log::error("FcmService: Failed to obtain FCM Access Token for project: {$project->name}");
            return;
        }

        try {
            $client = new Client(['verify' => false]);
            $client->post("https://fcm.googleapis.com/v1/projects/{$project->project_id}/messages:send", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'message' => [
                        'token' => $deviceToken,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'android' => [
                            'notification' => [
                                'sound' => 'default',
                                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                            ],
                            'priority' => 'high',
                        ],
                        'apns' => [
                            'headers' => [
                                'apns-priority' => '10',
                            ],
                            'payload' => [
                                'aps' => [
                                    'sound' => 'default',
                                    'badge' => $badgeCount,
                                    'content-available' => 1,
                                    'mutable-content' => 1,
                                ],
                            ],
                        ],
                    ],
                ],
            ]);
            Log::info("FcmService: Push sent via v1 project {$project->project_id} to token " . substr($deviceToken, 0, 10) . "...");
        } catch (\Exception $e) {
            Log::error("FcmService Dispatch Error: " . $e->getMessage());
        }
    }

    /**
     * Obtains a Google OAuth2 Access Token for FCM v1 using stored credentials.
     */
    protected function getFcmAccessToken(FcmProject $project): ?string
    {
        try {
            $credentials = null;

            // 1. Try loading from file (More robust)
            if (!empty($project->service_account_path)) {
                $path = storage_path($project->service_account_path);
                if (file_exists($path)) {
                    $credentials = json_decode(file_get_contents($path), true);
                } else {
                    Log::warning("FcmService: Service account file not found at {$path}");
                }
            }

            // 2. Fallback to database JSON
            if (!$credentials) {
                $credentials = $project->service_account_json;
            }

            if (empty($credentials) || !isset($credentials['private_key'])) {
                return null;
            }

            $now = time();
            $payload = [
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/cloud-platform',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ];

            // Fix common formatting issues with the private key if it comes from DB
            $privateKey = $credentials['private_key'];
            if (strpos($privateKey, '\n') !== false) {
                $privateKey = str_replace(['\n', '\r'], ["\n", ""], $privateKey);
                $privateKey = trim($privateKey);
            }
            
            // Generate JWT
            $jwt = \Firebase\JWT\JWT::encode($payload, $privateKey, 'RS256');

            $client = new Client(['verify' => false]);
            $response = $client->post('https://oauth2.googleapis.com/token', [
                'form_params' => [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ],
            ]);

            $data = json_decode($response->getBody(), true);
            return $data['access_token'] ?? null;
        } catch (\Exception $e) {
            $sslError = openssl_error_string();
            Log::error("FcmService OAuth Error: " . $e->getMessage() . ($sslError ? " | OpenSSL: $sslError" : ""));
            return null;
        }
    }
}
