<?php

namespace App\Http\Requests\Leave;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $allowedMimes = implode(',', (array) config('leave.attachment_allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']));
        $maxSizeKb = (int) config('leave.attachment_max_size_kb', 5120);

        return [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['required', 'file', "mimes:{$allowedMimes}", "max:{$maxSizeKb}"],
        ];
    }
}
