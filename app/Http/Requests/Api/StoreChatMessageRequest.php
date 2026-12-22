<?php

namespace App\Http\Requests\Api;

class StoreChatMessageRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Empty message',
            'message.max' => 'Message cannot exceed 255 characters',
        ];
    }
}
