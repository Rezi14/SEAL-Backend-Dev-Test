<?php

namespace App\Http\Requests\Leave;

use Illuminate\Foundation\Http\FormRequest;

final class ReviewLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'review_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
