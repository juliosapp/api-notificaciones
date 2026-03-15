<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendEmailRequest;
use App\Mail\TemplateMail;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class NotificationController extends Controller
{
    public function send(SendEmailRequest $request): JsonResponse
    {
        $template = EmailTemplate::where('slug', $request->slug)->firstOrFail();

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

        return response()->json([
            'message' => 'Notification queued successfully',
            'log_id' => $log->id,
            'status' => $log->status,
        ]);
    }

    public function retry(int $id): JsonResponse
    {
        $log = EmailLog::findOrFail($id);

        if ($log->status === 'sent') {
            return response()->json(['message' => 'This notification has already been sent successfully'], 400);
        }

        $log->update([
            'status' => 'pending',
            'attempts' => $log->attempts + 1,
            'error_message' => null,
        ]);

        Mail::to($log->to)->send(new TemplateMail($log));

        $log->update(['status' => 'sent']);

        return response()->json([
            'message' => 'Retry queued successfully',
            'log_id' => $log->id,
        ]);
    }

    public function status(int $id): JsonResponse
    {
        $log = EmailLog::with('template')->findOrFail($id);

        return response()->json([
            'id' => $log->id,
            'status' => $log->status,
            'to' => $log->to,
            'attempts' => $log->attempts,
            'error' => $log->error_message,
            'created_at' => $log->created_at,
            'updated_at' => $log->updated_at,
        ]);
    }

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
            'from_name' => 'nullable|string|max:255',
            'from_email' => 'nullable|email|max:255',
            'cc_email' => 'nullable|string|max:500', // Might contain multiple comma separated emails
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

        // Efficiency calculation
        $efficiency = 0;
        if (($totalSent + $totalFailed) > 0) {
            $efficiency = round(($totalSent / ($totalSent + $totalFailed)) * 100, 2);
        }

        // Recent activity (last 7 days)
        $activity = EmailLog::selectRaw('CAST(created_at as DATE) as date, count(*) as total')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupByRaw('CAST(created_at as DATE)')
            ->orderByRaw('CAST(created_at as DATE)')
            ->get();

        return response()->json([
            'total_sent' => $totalSent,
            'total_failed' => $totalFailed,
            'total_templates' => $totalTemplates,
            'efficiency' => $efficiency,
            'activity' => $activity,
        ]);
    }
}
