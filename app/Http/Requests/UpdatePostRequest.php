<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'       => 'sometimes|string|max:255',
            'body'        => 'sometimes|string',
            'cover_image' => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:4096',
            'status'      => 'sometimes|in:draft,published,archived',
        ];
    }
}