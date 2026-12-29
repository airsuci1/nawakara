<?php

namespace Tests\Feature;

use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;
    private User $otherEmployee;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->employee = User::factory()->create(['name' => 'Rina Wijaya', 'role' => User::ROLE_EMPLOYEE]);
        $this->otherEmployee = User::factory()->create(['name' => 'Andi Pratama', 'role' => User::ROLE_EMPLOYEE]);
        $this->manager = User::factory()->create(['name' => 'Budi Santoso', 'role' => User::ROLE_MANAGER]);
    }

    public function test_employee_can_create_edit_submit_and_manager_can_approve(): void
    {
        $createRes = $this->actingAs($this->employee)->postJson('/api/purchase-requests', [
            'title' => 'IT Equipment',
            'items' => [
                ['name' => 'Laptop', 'quantity' => 2, 'unit_price' => 15000000],
            ],
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.grand_total', 30000000);

        $prId = $createRes->json('data.id');

        $updateRes = $this->actingAs($this->employee)->putJson("/api/purchase-requests/{$prId}", [
            'title' => 'IT Equipment Updated',
            'items' => [
                ['name' => 'Laptop', 'quantity' => 2, 'unit_price' => 15500000],
                ['name' => 'Monitor', 'quantity' => 1, 'unit_price' => 3400000],
            ],
        ]);

        $updateRes->assertOk()
            ->assertJsonPath('data.grand_total', 34400000);

        $this->actingAs($this->employee)
            ->postJson("/api/purchase-requests/{$prId}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');

        $approveRes = $this->actingAs($this->manager)
            ->postJson("/api/purchase-requests/{$prId}/approve", ['comment' => 'Approved for Q1']);

        $approveRes->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->assertDatabaseCount('history', 4);
    }

    public function test_manager_must_provide_reason_when_rejecting(): void
    {
        $pr = PurchaseRequest::create([
            'request_number' => 'PR-2026-9001',
            'requester_id' => $this->employee->id,
            'status' => PurchaseRequest::STATUS_SUBMITTED,
            'grand_total' => 1000000,
        ]);

        $this->actingAs($this->manager)
            ->postJson("/api/purchase-requests/{$pr->id}/reject", ['comment' => ''])
            ->assertStatus(422);

        $this->actingAs($this->manager)
            ->postJson("/api/purchase-requests/{$pr->id}/reject", ['comment' => 'Over budget'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
    }

    public function test_e1_prevents_submitting_request_with_no_items(): void
    {
        $pr = PurchaseRequest::create([
            'request_number' => 'PR-2026-9002',
            'requester_id' => $this->employee->id,
            'status' => PurchaseRequest::STATUS_DRAFT,
            'grand_total' => 0,
        ]);

        $this->actingAs($this->employee)
            ->postJson("/api/purchase-requests/{$pr->id}/submit")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_e2_prevents_unauthorised_actions(): void
    {
        $pr = PurchaseRequest::create([
            'request_number' => 'PR-2026-9003',
            'requester_id' => $this->employee->id,
            'status' => PurchaseRequest::STATUS_SUBMITTED,
            'grand_total' => 5000000,
        ]);

        $this->actingAs($this->employee)
            ->postJson("/api/purchase-requests/{$pr->id}/approve")
            ->assertStatus(403);

        $this->actingAs($this->otherEmployee)
            ->postJson("/api/purchase-requests/{$pr->id}/submit")
            ->assertStatus(403);
    }

    public function test_e3_prevents_duplicate_decision_after_final_status(): void
    {
        $pr = PurchaseRequest::create([
            'request_number' => 'PR-2026-9004',
            'requester_id' => $this->employee->id,
            'status' => PurchaseRequest::STATUS_APPROVED,
            'grand_total' => 5000000,
        ]);

        $this->actingAs($this->manager)
            ->postJson("/api/purchase-requests/{$pr->id}/approve")
            ->assertStatus(422);

        $this->actingAs($this->manager)
            ->postJson("/api/purchase-requests/{$pr->id}/reject", ['comment' => 'Too late'])
            ->assertStatus(422);
    }

    public function test_e4_calculates_totals_on_server_ignoring_tampered_client_totals(): void
    {
        $res = $this->actingAs($this->employee)->postJson('/api/purchase-requests', [
            'title' => 'Tampered Test',
            'grand_total' => 1,
            'items' => [
                ['name' => 'Desk', 'quantity' => 3, 'unit_price' => 2000000, 'line_total' => 1],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.grand_total', 6000000)
            ->assertJsonPath('data.items.0.line_total', 6000000);
    }

    public function test_e6_rolls_back_status_when_history_write_fails(): void
    {
        $pr = PurchaseRequest::create([
            'request_number' => 'PR-2026-9005',
            'requester_id' => $this->employee->id,
            'status' => PurchaseRequest::STATUS_SUBMITTED,
            'grand_total' => 5000000,
        ]);

        $this->actingAs($this->manager)
            ->postJson("/api/purchase-requests/{$pr->id}/approve", [
                'simulate_history_failure' => true,
            ])
            ->assertStatus(500);

        $this->assertDatabaseHas('purchase_requests', [
            'id' => $pr->id,
            'status' => PurchaseRequest::STATUS_SUBMITTED,
        ]);
        $this->assertDatabaseMissing('history', [
            'purchase_request_id' => $pr->id,
            'action' => 'approved',
        ]);
    }

    public function test_unauthenticated_user_is_redirected_to_login_and_can_login(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->post('/login', [
            'email' => $this->employee->email,
            'password' => 'password',
        ])->assertRedirect('/');

        $this->actingAs($this->employee)->get('/')->assertOk();
    }

    public function test_super_admin_can_edit_submit_and_approve_any_purchase_request(): void
    {
        $superAdmin = User::factory()->create(['name' => 'Super Admin', 'role' => User::ROLE_SUPER_ADMIN]);

        $pr = PurchaseRequest::create([
            'request_number' => 'PR-2026-9006',
            'requester_id' => $this->employee->id,
            'status' => PurchaseRequest::STATUS_DRAFT,
            'grand_total' => 1000000,
        ]);
        $pr->items()->create(['name' => 'Mouse', 'quantity' => 1, 'unit_price' => 1000000, 'line_total' => 1000000]);

        $this->actingAs($superAdmin)
            ->putJson("/api/purchase-requests/{$pr->id}", [
                'title' => 'Edited by Super Admin',
                'items' => [['name' => 'Keyboard', 'quantity' => 2, 'unit_price' => 500000]],
            ])
            ->assertOk()
            ->assertJsonPath('data.grand_total', 1000000);

        $this->actingAs($superAdmin)
            ->postJson("/api/purchase-requests/{$pr->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');

        $this->actingAs($superAdmin)
            ->postJson("/api/purchase-requests/{$pr->id}/approve", ['comment' => 'Approved by Super Admin'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
    }

    public function test_concurrent_decision_with_stale_version_returns_409_conflict(): void
    {
        $managerTwo = User::factory()->create(['name' => 'Sari Lestari', 'role' => User::ROLE_MANAGER]);

        $pr = PurchaseRequest::create([
            'request_number' => 'PR-2026-0042',
            'requester_id' => $this->employee->id,
            'status' => PurchaseRequest::STATUS_SUBMITTED,
            'version' => 2,
            'grand_total' => 38100000,
        ]);

        // Manager 1 approves with version 2 -> succeeds, increments to version 3
        $this->actingAs($this->manager)
            ->postJson("/api/purchase-requests/{$pr->id}/approve", [
                'version' => 2,
                'comment' => 'Approved for onboarding',
            ])
            ->assertOk()
            ->assertJsonPath('data.version', 3)
            ->assertJsonPath('data.status', 'approved');

        // Manager 2 rejects with stale version 2 -> 409 Conflict
        $this->actingAs($managerTwo)
            ->postJson("/api/purchase-requests/{$pr->id}/reject", [
                'version' => 2,
                'comment' => 'Duplicate of PR-0039',
            ])
            ->assertStatus(409)
            ->assertJsonPath('expected_version', 2)
            ->assertJsonPath('current_version', 3)
            ->assertJsonPath('current_status', 'approved');
    }
}
