<?php

namespace App\Http\Requests\Api;

class JoinRoomRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'room_code' => ['required', 'string', 'max:10'],
            'avatar' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Username and Room Code are required',
            'room_code.required' => 'Username and Room Code are required',
        ];
    }
}
