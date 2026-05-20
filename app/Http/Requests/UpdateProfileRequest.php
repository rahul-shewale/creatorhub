<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'sometimes|string|max:255',
            'username' => 'sometimes|string|max:50|unique:users,username,' . $this->user()->id,
            'bio'      => 'sometimes|string|max:500',
            'avatar'   => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.image'    => 'Avatar must be an image file',
            'avatar.mimes'    => 'Avatar must be jpg, jpeg, png or webp',
            'avatar.max'      => 'Avatar size must not exceed 2MB',
            'username.unique' => 'This username is already taken',
        ];
    }
}