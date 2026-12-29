<?php

namespace App\Services;

use App\Exceptions\VersionConflictException;
use App\Models\ApprovalHistory;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PurchaseRequestService
{
    /**
     * Create a new purchase request in draft status.
     *
     * @param  array<int, array{name: string, quantity: int|string, unit_price: int|string}>  $items
     */
    public function create(User $requester, array $items, ?string $title = null): PurchaseRequest
    {
        return DB::transaction(function () use ($requester, $items, $title) {
            $normalizedItems = $this->normalizeItems($items);
            $grandTotal = array_sum(array_column($normalizedItems, 'line_total'));

            $pr = PurchaseRequest::create([
                'request_number' => $this->generateRequestNumber(),
                'requester_id' => $requester->id,
                'title' => $title,
                'status' => PurchaseRequest::STATUS_DRAFT,
                'grand_total' => $grandTotal,
            ]);

            $pr->items()->createMany($normalizedItems);

            ApprovalHistory::create([
                'purchase_request_id' => $pr->id,
                'actor_id' => $requester->id,
                'action' => 'created',
                'comment' => null,
            ]);

            return $pr->load(['requester', 'items', 'histories.actor']);
        });
    }

    /**
     * Update an existing draft purchase request.
     *
     * @param  array<int, array{name: string, quantity: int|string, unit_price: int|string}>  $items
     */
    public function update(PurchaseRequest $pr, User $actor, array $items, ?string $title = null, ?int $expectedVersion = null): PurchaseRequest
    {
        return DB::transaction(function () use ($pr, $actor, $items, $title, $expectedVersion) {
            /** @var PurchaseRequest $locked */
            $locked = PurchaseRequest::whereKey($pr->id)->lockForUpdate()->firstOrFail();

            if ($expectedVersion !== null && $locked->version !== $expectedVersion) {
                throw new VersionConflictException($expectedVersion, $locked->version, $locked->status);
            }

            if ($locked->requester_id !== $actor->id && ! $actor->isSuperAdmin()) {
                throw new AuthorizationException('Only the requester or super admin can edit this purchase request.');
            }

            if (! $locked->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Only draft purchase requests can be edited.'],
                ]);
            }

            $normalizedItems = $this->normalizeItems($items);
            $grandTotal = array_sum(array_column($normalizedItems, 'line_total'));

            $locked->update([
                'title' => $title ?? $locked->title,
                'grand_total' => $grandTotal,
                'version' => $locked->version + 1,
            ]);

            $locked->items()->delete();
            $locked->items()->createMany($normalizedItems);

            ApprovalHistory::create([
                'purchase_request_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => 'updated',
                'comment' => null,
            ]);

            return $locked->load(['requester', 'items', 'histories.actor']);
        });
    }

    /**
     * Submit a draft purchase request for manager approval.
     */
    public function submit(PurchaseRequest $pr, User $actor, ?int $expectedVersion = null): PurchaseRequest
    {
        return DB::transaction(function () use ($pr, $actor, $expectedVersion) {
            /** @var PurchaseRequest $locked */
            $locked = PurchaseRequest::whereKey($pr->id)->lockForUpdate()->firstOrFail();

            if ($expectedVersion !== null && $locked->version !== $expectedVersion) {
                throw new VersionConflictException($expectedVersion, $locked->version, $locked->status);
            }

            if ($locked->requester_id !== $actor->id && ! $actor->isSuperAdmin()) {
                throw new AuthorizationException('Only the requester or super admin can submit this purchase request.');
            }

            if (! $locked->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Only draft purchase requests can be submitted.'],
                ]);
            }

            if ($locked->items()->count() === 0) {
                throw ValidationException::withMessages([
                    'items' => ['Cannot submit a purchase request with no items.'],
                ]);
            }

            $locked->update([
                'status' => PurchaseRequest::STATUS_SUBMITTED,
                'submitted_at' => now(),
                'version' => $locked->version + 1,
            ]);

            ApprovalHistory::create([
                'purchase_request_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => 'submitted',
                'comment' => null,
            ]);

            return $locked->load(['requester', 'items', 'histories.actor']);
        });
    }

    /**
     * Approve a submitted purchase request.
     */
    public function approve(
        PurchaseRequest $pr,
        User $actor,
        ?string $comment = null,
        bool $simulateHistoryFailure = false,
        ?int $expectedVersion = null
    ): PurchaseRequest {
        return DB::transaction(function () use ($pr, $actor, $comment, $simulateHistoryFailure, $expectedVersion) {
            /** @var PurchaseRequest $locked */
            $locked = PurchaseRequest::whereKey($pr->id)->lockForUpdate()->firstOrFail();

            if ($expectedVersion !== null && $locked->version !== $expectedVersion) {
                throw new VersionConflictException($expectedVersion, $locked->version, $locked->status);
            }

            if (! $actor->isManager() && ! $actor->isSuperAdmin()) {
                throw new AuthorizationException('Only an authorised manager or super admin can approve purchase requests.');
            }

            if ($locked->isFinal()) {
                throw ValidationException::withMessages([
                    'status' => ["Purchase request is already {$locked->status} and cannot be modified."],
                ]);
            }

            if (! $locked->isSubmitted()) {
                throw ValidationException::withMessages([
                    'status' => ['Only submitted purchase requests can be approved.'],
                ]);
            }

            $locked->update([
                'status' => PurchaseRequest::STATUS_APPROVED,
                'decided_at' => now(),
                'version' => $locked->version + 1,
            ]);

            if ($simulateHistoryFailure) {
                throw new RuntimeException('Simulated history write failure; transaction rolled back.');
            }

            ApprovalHistory::create([
                'purchase_request_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => 'approved',
                'comment' => $comment,
            ]);

            return $locked->load(['requester', 'items', 'histories.actor']);
        });
    }

    /**
     * Reject a submitted purchase request with a mandatory reason.
     */
    public function reject(
        PurchaseRequest $pr,
        User $actor,
        string $comment,
        bool $simulateHistoryFailure = false,
        ?int $expectedVersion = null
    ): PurchaseRequest {
        return DB::transaction(function () use ($pr, $actor, $comment, $simulateHistoryFailure, $expectedVersion) {
            /** @var PurchaseRequest $locked */
            $locked = PurchaseRequest::whereKey($pr->id)->lockForUpdate()->firstOrFail();

            if ($expectedVersion !== null && $locked->version !== $expectedVersion) {
                throw new VersionConflictException($expectedVersion, $locked->version, $locked->status);
            }

            if (! $actor->isManager() && ! $actor->isSuperAdmin()) {
                throw new AuthorizationException('Only an authorised manager or super admin can reject purchase requests.');
            }

            if ($locked->isFinal()) {
                throw ValidationException::withMessages([
                    'status' => ["Purchase request is already {$locked->status} and cannot be modified."],
                ]);
            }

            if (! $locked->isSubmitted()) {
                throw ValidationException::withMessages([
                    'status' => ['Only submitted purchase requests can be rejected.'],
                ]);
            }

            if (trim($comment) === '') {
                throw ValidationException::withMessages([
                    'comment' => ['A rejection reason is required.'],
                ]);
            }

            $locked->update([
                'status' => PurchaseRequest::STATUS_REJECTED,
                'decided_at' => now(),
                'version' => $locked->version + 1,
            ]);

            if ($simulateHistoryFailure) {
                throw new RuntimeException('Simulated history write failure; transaction rolled back.');
            }

            ApprovalHistory::create([
                'purchase_request_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => 'rejected',
                'comment' => trim($comment),
            ]);

            return $locked->load(['requester', 'items', 'histories.actor']);
        });
    }

    /**
     * Compute line_total on the server, ignoring any client-supplied totals.
     *
     * @param  array<int, array{name: string, quantity: int|string, unit_price: int|string}>  $items
     * @return array<int, array{name: string, quantity: int, unit_price: int, line_total: int}>
     */
    private function normalizeItems(array $items): array
    {
        return array_map(function (array $item) {
            $quantity = (int) $item['quantity'];
            $unitPrice = (int) $item['unit_price'];

            return [
                'name' => trim((string) $item['name']),
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $quantity * $unitPrice,
            ];
        }, $items);
    }

    private function generateRequestNumber(): string
    {
        $year = now()->format('Y');
        $sequence = PurchaseRequest::count() + 1;

        do {
            $candidate = sprintf('PR-%s-%04d', $year, $sequence);
            $sequence++;
        } while (PurchaseRequest::where('request_number', $candidate)->exists());

        return $candidate;
    }
}
