<?php

namespace Database\Seeders;

use App\Models\App;
use App\Models\FcmProject;
use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

class NotificationHubSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create FCM Project (Agesol Central)
        $project = FcmProject::updateOrCreate(
            ['project_id' => 'agesol'],
            [
                'name' => 'Agesol Firebase Platform',
                'service_account_json' => [
                    "type" => "service_account",
                    "project_id" => "agesol",
                    "private_key_id" => "164f87ead9455c4cf058faf8163eeb72fc9f10df",
                    "private_key" => "-----BEGIN PRIVATE KEY-----\nMIIEvgIBADANBgkqhkiG9w0BAQEFAASCBKgwggSkAgEAAoIBAQCjElc9UiI72CLc\nQ16phvUZdyaZ+SfjOUrRFG3LBe17wAMUIP3wxlz+tR3DAaHHrEkZD+XAGy/0a+Hb\nmzNmVzyKdwfvnIKK5lQoA6rTITiU4MZi/CGPG/pVlNOWIfCoMZBDiVfJOg1bxSg9\nslGydWY62u1shJcp/itGG761ixqnCRi7JR3B72Jj/UHBqjf8tJLOx2Hq46xO2IT9\nHxoN5lzCoGpCOaE04jT/vh335r8p6Uwd4aOvfnz8N4gmEzomIK/wfOYiwMU4rHts\n5KZeVONE2ToqkMnGbAURjpNTj3Y2NQwZTdpcWgQQjmMNeL0DdNj2RZ2FI6gLskCL\nrBrDByp9AgMBAAECggEAI93gV0nt4qi+viCJPRNEbHXzBRGyjr0msgbiwTFMExhf\n9PjusZsHkDQo2B/PQ/omV79R4qd4LDPgSOuBaiSM2c2lbrPHWKKhZu2rkGVxqvkn\nWVUoUnAuZs1lnlNXub6xAtG9/7Hnh0Q9fhhu9KfytMY7S098ag2P2gs3LnnqgktZ\ne1tXKdmsTSasUplKTTb1qmdNYJnlPqsBMU2beVSQdDrLyrIVaNxaqgF6BGZlnQZfo\n1oHVdrMRjNMYutjyvVdP5TnlwIPqLE0myidqKyG63GqZ1zHn5MCDM2j9Hd4DMf67\n+Em4rK4t6W97E9OTqbY3HE3cprBQIdSmi64tG+PW4QKBgQDSz8IWcFwD7rX1NZHp\ncH9slEPjgTMtlhbcfj9Gw7l5yXk1soICh4VdIUBBjOZa/45MABlwfnxx4/usAFvB\nM8DPaNpgbyrmqGD3dAHL/d6m3rlE2BVnAfGbUB5PY02XyguxxBZcu2KolaejxwYp\ncdyXizU3pvEVk8mf7y5WLBitLQKBgQDGBt1SpxnxH1kD1Vo+ARb38Jj4KuK2voGZ\nyPINC8i+DdkNcgQa9j9z+35SxKB0c4qCZ4bluOElx+Kte/SgiY4BEvuP2A1qsbsp\nVooQytPiTOXH/Bx5sVWtd3KMC9YMIuc5egeVhsXisWiLjYvrhPzFVFmB39mQDzNB\ntJZnlrXkkQKBgGgxBOVgPSo4Zjg+dNJipqf8k50y8x95yezKfO21uMsHl9/BTV6A\nqpp/36lGQWgCXMsVVX1zFoCXxICbYL4ZnRcl5KC68QI1gE9tR6IRjGSnOfxbrCBQQJqCztXdZRjVaR/NhTgghGT7nUIayzEnZm8ROqkvKN+eJNqLUbRtsCfo1AoGBAJ+WAqDMV6Sw/ZyQQOR9HlR7ydsdPI3HI0ya2y5WU9WN9WDXhKVx05sVjy0GlsSiJHqJEfZpstAusOfcYD1L/WuyL5cxp0ZXqxxaSHPV8UGLdRZgf1Y26nQcMezY0QwAyNTSGfCPp0PUcwsb7CnGh6pDGssGah+lkEogTaF3nGhxAoGBAMpWV3XvgHrKn2ToyhrmQo4K9/cZ1NsbinsUCwajb77kxOJN2QoXBkZR9eA97zJ9lXLlRS/s4kgwAH2RLzgaLux7ZdlU6ZL8bb4TCeNxoKLdS6SNWmUbUll1NThYozgC5AE+dVoBTW2OeR6TY3lHacgjFJbbPLeSEGbpLy6ANRVI\n-----END PRIVATE KEY-----\n",
                    "client_email" => "firebase-adminsdk-fbsvc@agesol.iam.gserviceaccount.com"
                ]
            ]
        );

        // 2. Create Apps (Agesol Platforms)
        App::updateOrCreate(['slug' => 'api-agesol'], ['name' => 'Agesol API / Mobile App', 'fcm_project_id' => $project->id]);
        App::updateOrCreate(['slug' => 'agesol-admin'], ['name' => 'Agesol Admin Panel (CB)', 'fcm_project_id' => $project->id]);

        // 3. Initialize common templates with both channels
        EmailTemplate::whereIn('slug', ['autoriza', 'asigna_tarea'])->update([
            'channels' => 'email,push'
        ]);
    }
}
