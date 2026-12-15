<?php

namespace App\Http\Requests\Api;

class UpdateVoiceStateRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'joined' => ['nullable', 'boolean'],
            'muted' => ['nullable', 'boolean'],
        ];
    }
}
