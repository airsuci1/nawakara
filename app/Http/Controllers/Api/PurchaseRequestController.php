<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\VersionConflictException;
use App\Http\Controllers\Controller;
use App\Models\ApprovalHistory;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\PurchaseRequestService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PurchaseRequestController extends Controller
{
    public function __construct(
        private readonly PurchaseRequestService $service
    ) {}

    public function users(): JsonResponse
    {
        return response()->json([
            'data' => User::select(['id', 'name', 'email', 'role'])->orderBy('id')->get(),
        ]);
    }

    public function auditTrails(): JsonResponse
    {
        $logs = ApprovalHistory::with([
            'purchaseRequest:id,request_number,title,status',
            'actor:id,name,role',
        ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $logs,
        ]);
    }

    public function index(): JsonResponse
    {
        $requests = PurchaseRequest::with(['requester:id,name,email,role'])
            ->withCount('items')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $requests,
        ]);
    }

    public function show(PurchaseRequest $purchaseRequest): JsonResponse
    {
        return response()->json([
            'data' => $purchaseRequest->load(['requester:id,name,email,role', 'items', 'histories.actor:id,name,role']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $this->resolveActor($request);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
        ]);

        $pr = $this->service->create($actor, $validated['items'], $validated['title'] ?? null);

        return response()->json([
            'message' => 'Purchase request created.',
            'data' => $pr,
        ], 201);
    }

    public function update(Request $request, PurchaseRequest $purchaseRequest): JsonResponse
    {
        $actor = $this->resolveActor($request);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'version' => ['nullable', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
        ]);

        try {
            $pr = $this->service->update(
                $purchaseRequest,
                $actor,
                $validated['items'],
                $validated['title'] ?? null,
                isset($validated['version']) ? (int) $validated['version'] : null
            );

            return response()->json([
                'message' => 'Purchase request updated.',
                'data' => $pr,
            ]);
        } catch (VersionConflictException $e) {
            return $this->conflictResponse($e);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }
    }

    public function submit(Request $request, PurchaseRequest $purchaseRequest): JsonResponse
    {
        $actor = $this->resolveActor($request);

        $validated = $request->validate([
            'version' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $pr = $this->service->submit(
                $purchaseRequest,
                $actor,
                isset($validated['version']) ? (int) $validated['version'] : null
            );

            $formattedTotal = 'Rp ' . number_format($pr->grand_total, 0, ',', '.');

            return response()->json([
                'message' => "status Draft → Submitted. Total {$formattedTotal} (recomputed on server).",
                'data' => $pr,
            ]);
        } catch (VersionConflictException $e) {
            return $this->conflictResponse($e);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }
    }

    public function approve(Request $request, PurchaseRequest $purchaseRequest): JsonResponse
    {
        $actor = $this->resolveActor($request);

        $validated = $request->validate([
            'comment' => ['nullable', 'string', 'max:1000'],
            'version' => ['nullable', 'integer', 'min:1'],
            'simulate_history_failure' => ['sometimes', 'boolean'],
        ]);

        try {
            $pr = $this->service->approve(
                $purchaseRequest,
                $actor,
                $validated['comment'] ?? null,
                (bool) ($validated['simulate_history_failure'] ?? false),
                isset($validated['version']) ? (int) $validated['version'] : null
            );

            return response()->json([
                'message' => 'status Submitted → Approved. History row written in the same transaction.',
                'data' => $pr,
            ]);
        } catch (VersionConflictException $e) {
            return $this->conflictResponse($e);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function reject(Request $request, PurchaseRequest $purchaseRequest): JsonResponse
    {
        $actor = $this->resolveActor($request);

        $validated = $request->validate([
            'comment' => ['required', 'string', 'min:1', 'max:1000'],
            'version' => ['nullable', 'integer', 'min:1'],
            'simulate_history_failure' => ['sometimes', 'boolean'],
        ]);

        try {
            $pr = $this->service->reject(
                $purchaseRequest,
                $actor,
                $validated['comment'],
                (bool) ($validated['simulate_history_failure'] ?? false),
                isset($validated['version']) ? (int) $validated['version'] : null
            );

            return response()->json([
                'message' => 'status Submitted → Rejected. History row written in the same transaction.',
                'data' => $pr,
            ]);
        } catch (VersionConflictException $e) {
            return $this->conflictResponse($e);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function conflictResponse(VersionConflictException $e): JsonResponse
    {
        return response()->json([
            'message' => '409 Conflict: ' . $e->getMessage(),
            'expected_version' => $e->expectedVersion,
            'current_version' => $e->currentVersion,
            'current_status' => $e->currentStatus,
        ], 409);
    }

    private function resolveActor(Request $request): User
    {
        if ($request->user()) {
            return $request->user();
        }

        $userId = $request->header('X-User-Id');
        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                return $user;
            }
        }

        abort(401, 'Unauthenticated. Provide a valid user session or X-User-Id header.');
    }
}
