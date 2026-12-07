<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlertWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alerts' => ['required', 'array', 'min:1', 'max:100'],
            'alerts.*.status' => ['required', Rule::in(['firing', 'resolved'])],
            'alerts.*.labels' => ['required', 'array'],
            'alerts.*.labels.alertname' => ['required', 'string', 'max:200'],
            'alerts.*.annotations' => ['sometimes', 'array'],
            'alerts.*.startsAt' => ['sometimes', 'nullable', 'string', 'max:64'],
            'alerts.*.endsAt' => ['sometimes', 'nullable', 'string', 'max:64'],
            'alerts.*.fingerprint' => ['sometimes', 'string', 'max:64'],
        ];
    }
}
