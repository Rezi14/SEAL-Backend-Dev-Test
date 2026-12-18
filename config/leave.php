<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Annual Leave Quota (Working Days per Calendar Year)
    |--------------------------------------------------------------------------
    */
    'annual_quota' => (int) env('LEAVE_ANNUAL_QUOTA', 12),

    /*
    |--------------------------------------------------------------------------
    | Attachment Storage Settings
    |--------------------------------------------------------------------------
    */
    'attachment_disk' => env('LEAVE_ATTACHMENT_DISK', 'local'),
    'attachment_directory' => 'leave-attachments',
    'attachment_max_size_kb' => 5120, // 5 MB
    'attachment_allowed_mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'],
];
