<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendEmailRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'slug' => 'required|string|exists:email_templates,slug',
            'to' => 'required|email',
            'data' => 'nullable|array',
            'app_slug' => 'required|string|exists:apps,slug',
        ];
    }
}
