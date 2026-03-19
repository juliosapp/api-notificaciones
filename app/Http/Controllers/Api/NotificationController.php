<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendEmailRequest;
use App\Mail\TemplateMail;
use App\Models\App;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\FcmToken;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NotificationController extends Controller
{
    public function __construct(protected FcmService $fcmService)
    {
    }

    public function send(SendEmailRequest $request): JsonResponse
    {
        $template = EmailTemplate::where('slug', $request->slug)->firstOrFail();
        $app = App::with('fcmProject')->where('slug', $request->app_slug)->firstOrFail();
        
        $channels = explode(',', $template->channels);
        $results = [];

        // 1. Email Channel
        if (in_array('email', $channels)) {
            try {
                $log = EmailLog::create([
                    'email_template_id' => $template->id,
                    'to' => $request->to,
                    'subject' => $template->subject,
                    'payload' => $request->data,
                    'status' => 'pending',
                    'attempts' => 1,
                ]);

                Mail::to($request->to)->send(new TemplateMail($log));
                $log->update(['status' => 'sent']);
                $results['email'] = 'sent';
            } catch (\Exception $e) {
                Log::error("Hub Email Error: " . $e->getMessage());
                $results['email'] = 'error: ' . $e->getMessage();
            }
        }

        // 2. Push Channel
        if (in_array('push', $channels) && $app->fcmProject) {
            $tokens = FcmToken::where('app_id', $app->id)
                ->where('user_email', $request->to)
                ->pluck('token')
                ->toArray();

            if (!empty($tokens)) {
                $title = strip_tags($template->subject);
                // Clean HTML from body for Push Notifications
                $rawBody = $request->data['f_descripcion'] ?? $request->data['formulario'] ?? $template->name;
                $body = html_entity_decode(strip_tags($rawBody), ENT_QUOTES, 'UTF-8');

                foreach ($tokens as $token) {
                    $this->fcmService->sendPush($app->fcmProject, $token, $title, $body);
                }
                $results['push'] = 'dispatched to ' . count($tokens) . ' devices';
            } else {
                $results['push'] = 'no tokens found for this user/app';
            }
        }

        return response()->json([
            'message' => 'Notification processed',
            'channels' => $results,
            'app' => $app->name
        ]);
    }

    // ... (rest of the methods retry, status, templates, etc. remain similar) ...
    public function templates(): JsonResponse
    {
        return response()->json(EmailTemplate::all());
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:email_templates,slug',
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'channels' => 'nullable|string', // e.g. "email,push"
            'from_name' => 'nullable|string|max:255',
            'from_email' => 'nullable|email|max:255',
            'cc_email' => 'nullable|string|max:500',
        ]);

        $template = EmailTemplate::create($validated);
        return response()->json($template, 201);
    }

    public function updateTemplate(Request $request, int $id): JsonResponse
    {
        $template = EmailTemplate::findOrFail($id);
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|unique:email_templates,slug,'.$id,
            'subject' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'channels' => 'nullable|string',
            'from_name' => 'nullable|string|max:255',
            'from_email' => 'nullable|email|max:255',
            'cc_email' => 'nullable|string|max:500',
        ]);

        $template->update($validated);
        return response()->json($template);
    }

    public function destroyTemplate(int $id): JsonResponse
    {
        $template = EmailTemplate::findOrFail($id);
        $template->delete();
        return response()->json(['message' => 'Template deleted successfully']);
    }

    public function logs(): JsonResponse
    {
        return response()->json(EmailLog::with('template')->latest()->limit(100)->get());
    }

    public function stats(): JsonResponse
    {
        $totalSent = EmailLog::where('status', 'sent')->count();
        $totalFailed = EmailLog::where('status', 'failed')->count();
        $totalTemplates = EmailTemplate::count();
        $efficiency = ($totalSent + $totalFailed) > 0 ? round(($totalSent / ($totalSent + $totalFailed)) * 100, 2) : 0;

        return response()->json([
            'total_sent' => $totalSent,
            'total_failed' => $totalFailed,
            'total_templates' => $totalTemplates,
            'efficiency' => $efficiency,
        ]);
    }
}
