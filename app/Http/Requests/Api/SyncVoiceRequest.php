<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class SyncVoiceRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'last_signal_id' => ['nullable', 'integer', 'min:0'],
            'outbound' => ['nullable', 'array', 'max:40'],
            'outbound.*.target_id' => ['required', 'integer', 'min:1'],
            'outbound.*.type' => ['required', 'string', Rule::in(['offer', 'answer', 'ice', 'renegotiate', 'bye'])],
            'outbound.*.payload' => ['nullable', 'string', 'max:16384'],
        ];
    }
}
