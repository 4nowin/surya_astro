<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendTestFcmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'app_target' => ['required', 'string', Rule::in(['astro_setu', 'pandit_setu'])],
            'recipient_id' => ['nullable', 'integer'],
            'token' => ['nullable', 'string', 'max:512'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:2000'],
            'data_json' => ['nullable', 'string', 'max:4000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $token = trim((string) $this->input('token', ''));
            $recipientId = $this->input('recipient_id');

            if ($token === '' && empty($recipientId)) {
                $validator->errors()->add('recipient_id', 'Please select a recipient or enter a raw FCM token.');
            }

            $dataJson = trim((string) $this->input('data_json', ''));
            if ($dataJson !== '') {
                $decoded = json_decode($dataJson, true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    $validator->errors()->add('data_json', 'Data payload must be a valid JSON object (e.g., {"type":"test"}).');
                }
            }
        });
    }
}
