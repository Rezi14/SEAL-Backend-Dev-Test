<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AdminLeaveApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_employee_cannot_access_admin_endpoints(): void
    {
        $employee = User::factory()->employee()->create();
        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/admin/leave-requests')
            ->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN_ROLE');
    }

    public function test_admin_can_approve_leave_request_and_deduct_quota(): void
    {
        $employee = User::factory()->employee()->create();
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($employee);
        $leaveId = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-06-01', // Mon
            'end_date' => '2026-06-03',   // Wed -> 3 working days
            'reason' => 'Family event',
            'attachment' => UploadedFile::fake()->create('invitation.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        Sanctum::actingAs($admin);

        $approveResponse = $this->patchJson("/api/v1/admin/leave-requests/{$leaveId}/approve", [
            'review_note' => 'Approved by HR.',
        ]);

        $approveResponse->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.review.review_note', 'Approved by HR.');

        $this->assertDatabaseHas('leave_balances', [
            'user_id' => $employee->id,
            'year' => 2026,
            'annual_quota' => 12,
            'used_days' => 3,
        ]);

        // Re-approving or rejecting an already approved request must fail (409)
        $this->patchJson("/api/v1/admin/leave-requests/{$leaveId}/approve")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'INVALID_STATUS_TRANSITION');

        $this->patchJson("/api/v1/admin/leave-requests/{$leaveId}/reject")
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'INVALID_STATUS_TRANSITION');
    }

    public function test_admin_can_reject_leave_request_without_deducting_quota(): void
    {
        $employee = User::factory()->employee()->create();
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($employee);
        $leaveId = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-16',
            'reason' => 'Short break',
            'attachment' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/admin/leave-requests/{$leaveId}/reject", [
            'review_note' => 'Critical release deadline.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.review.review_note', 'Critical release deadline.');

        $this->assertDatabaseHas('leave_balances', [
            'user_id' => $employee->id,
            'year' => 2026,
            'used_days' => 0,
        ]);
    }

    public function test_admin_approval_rechecks_quota_across_multiple_pending_requests(): void
    {
        $employee = User::factory()->employee()->create();
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($employee);

        // Request 1: 8 working days (2026-06-01 Mon .. 2026-06-10 Wed)
        $firstId = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-10',
            'reason' => 'Long annual trip',
            'attachment' => UploadedFile::fake()->create('trip1.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        // Request 2: 6 working days (2026-07-06 Mon .. 2026-07-13 Mon) - valid when submitted because used_days=0
        $secondId = $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-07-06',
            'end_date' => '2026-07-13',
            'reason' => 'Second trip',
            'attachment' => UploadedFile::fake()->create('trip2.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        Sanctum::actingAs($admin);

        // Approve first (8 days) -> succeeds, remaining = 4
        $this->patchJson("/api/v1/admin/leave-requests/{$firstId}/approve")->assertOk();

        // Approve second (6 days) -> fails because only 4 remaining
        $this->patchJson("/api/v1/admin/leave-requests/{$secondId}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'INSUFFICIENT_LEAVE_QUOTA')
            ->assertJsonPath('meta.requested_days', 6)
            ->assertJsonPath('meta.remaining_days', 4);
    }

    public function test_admin_can_list_all_requests_and_check_employee_balance(): void
    {
        $employee = User::factory()->employee()->create(['name' => 'Rina Kusuma']);
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($employee);
        $this->post('/api/v1/leave-requests', [
            'start_date' => '2026-10-05',
            'end_date' => '2026-10-06',
            'reason' => 'Dental appointment',
            'attachment' => UploadedFile::fake()->create('dental.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/leave-requests?status=pending&search=Rina')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.employee.name', 'Rina Kusuma');

        $this->getJson("/api/v1/admin/employees/{$employee->id}/leave-balance?year=2026")
            ->assertOk()
            ->assertJsonPath('data.annual_quota', 12)
            ->assertJsonPath('data.remaining_days', 12);
    }
}
