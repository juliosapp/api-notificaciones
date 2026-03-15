<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Http\Requests\SendEmailRequest;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Mail\TemplateMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\JsonResponse;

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
}
