<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Models\LeaveBalance;
use App\Infrastructure\Persistence\Models\LeaveRequest;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LeaveRequestEmployeeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_employee_can_submit_leave_request_with_working_days_and_attachment(): void
    {
        $employee = User::factory()->employee()->create();
        Sanctum::actingAs($employee);

        $file = UploadedFile::fake()->create('medical-note.pdf', 120, 'application/pdf');

        // 2026-06-05 (Fri) to 2026-06-09 (Tue) = 3 working days (excludes Sat & Sun)
        $response = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-06-05',
            'end_date' => '2026-06-09',
            'reason' => 'Medical recovery and follow-up checkup.',
            'attachment' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_days', 3)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.attachment.original_name', 'medical-note.pdf');

        $leaveRequest = LeaveRequest::query()->firstOrFail();
        Storage::disk('local')->assertExists($leaveRequest->attachment_path);

        // Quota must NOT be deducted while still pending
        $this->assertDatabaseHas('leave_balances', [
            'user_id' => $employee->id,
            'year' => 2026,
            'annual_quota' => 12,
            'used_days' => 0,
        ]);

        // Audit log recorded
        $this->assertDatabaseHas('leave_status_logs', [
            'leave_request_id' => $leaveRequest->id,
            'from_status' => null,
            'to_status' => 'pending',
            'changed_by' => $employee->id,
        ]);
    }

    public function test_employee_cannot_submit_weekend_only_leave_request(): void
    {
        $employee = User::factory()->employee()->create();
        Sanctum::actingAs($employee);

        $response = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-06-06', // Saturday
            'end_date' => '2026-06-07',   // Sunday
            'reason' => 'Weekend trip',
            'attachment' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()
            ->assertJsonPath('error_code', 'NO_WORKING_DAYS');
    }

    public function test_employee_cannot_submit_cross_year_leave_request(): void
    {
        $employee = User::factory()->employee()->create();
        Sanctum::actingAs($employee);

        $response = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-12-30',
            'end_date' => '2027-01-02',
            'reason' => 'Year-end family vacation',
            'attachment' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()
            ->assertJsonPath('error_code', 'CROSS_YEAR_LEAVE_REQUEST');
    }

    public function test_employee_cannot_submit_overlapping_leave_request(): void
    {
        $employee = User::factory()->employee()->create();
        Sanctum::actingAs($employee);

        $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-07-06',
            'end_date' => '2026-07-08',
            'reason' => 'First leave request',
            'attachment' => UploadedFile::fake()->create('doc1.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $overlap = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-07-08',
            'end_date' => '2026-07-10',
            'reason' => 'Overlapping leave request',
            'attachment' => UploadedFile::fake()->create('doc2.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $overlap->assertUnprocessable()
            ->assertJsonPath('error_code', 'OVERLAPPING_LEAVE_REQUEST');
    }

    public function test_employee_cannot_submit_when_quota_is_insufficient(): void
    {
        $employee = User::factory()->employee()->create();
        LeaveBalance::query()->create([
            'user_id' => $employee->id,
            'year' => 2026,
            'annual_quota' => 12,
            'used_days' => 10,
        ]);

        Sanctum::actingAs($employee);

        // 2026-08-03 (Mon) to 2026-08-05 (Wed) = 3 working days > 2 remaining
        $response = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-08-03',
            'end_date' => '2026-08-05',
            'reason' => 'Exceeding annual quota',
            'attachment' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()
            ->assertJsonPath('error_code', 'INSUFFICIENT_LEAVE_QUOTA')
            ->assertJsonPath('meta.requested_days', 3)
            ->assertJsonPath('meta.remaining_days', 2);
    }

    public function test_employee_can_only_access_own_leave_requests_and_attachments(): void
    {
        $owner = User::factory()->employee()->create();
        $other = User::factory()->employee()->create();

        Sanctum::actingAs($owner);
        $create = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-09-07',
            'end_date' => '2026-09-08',
            'reason' => 'Personal errand',
            'attachment' => UploadedFile::fake()->create('proof.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $leaveId = $create->json('data.id');

        // Owner can download attachment
        $this->get("/api/v1/leave-requests/{$leaveId}/attachment")
            ->assertOk();

        // Another employee cannot view or download
        Sanctum::actingAs($other);

        $this->getJson('/api/v1/leave-requests')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson("/api/v1/leave-requests/{$leaveId}")
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN_ACTION');

        $this->getJson("/api/v1/leave-requests/{$leaveId}/attachment")
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN_ACTION');
    }
}
