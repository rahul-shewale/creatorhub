<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'       => 'required|string|max:255',
            'body'        => 'required|string',
            'cover_image' => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:4096',
            'status'      => 'sometimes|in:draft,published',
        ];
    }
}