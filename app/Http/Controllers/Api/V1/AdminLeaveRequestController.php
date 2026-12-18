<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\DTOs\ReviewLeaveRequestDTO;
use App\Application\UseCases\Leave\ApproveLeaveRequestUseCase;
use App\Application\UseCases\Leave\GetLeaveRequestDetailUseCase;
use App\Application\UseCases\Leave\ListLeaveRequestsUseCase;
use App\Application\UseCases\Leave\RejectLeaveRequestUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\ReviewLeaveRequest;
use App\Http\Resources\LeaveRequestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminLeaveRequestController extends Controller
{
    public function index(Request $request, ListLeaveRequestsUseCase $useCase): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->integer('per_page', 15)));
        $paginator = $useCase->forAdmin(
            filters: $request->only(['status', 'user_id', 'year', 'search']),
            perPage: $perPage,
        );

        return response()->json([
            'success' => true,
            'data' => LeaveRequestResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(int $id, Request $request, GetLeaveRequestDetailUseCase $useCase): JsonResponse
    {
        $leaveRequest = $useCase->execute($id, $request->user(), requireAdminScope: true);

        return response()->json([
            'success' => true,
            'data' => new LeaveRequestResource($leaveRequest),
        ]);
    }

    public function approve(int $id, ReviewLeaveRequest $request, ApproveLeaveRequestUseCase $useCase): JsonResponse
    {
        $leaveRequest = $useCase->execute(new ReviewLeaveRequestDTO(
            leaveRequestId: $id,
            adminId: $request->user()->id,
            reviewNote: $request->validated('review_note'),
        ));

        return response()->json([
            'success' => true,
            'message' => 'Leave request approved successfully.',
            'data' => new LeaveRequestResource($leaveRequest),
        ]);
    }

    public function reject(int $id, ReviewLeaveRequest $request, RejectLeaveRequestUseCase $useCase): JsonResponse
    {
        $leaveRequest = $useCase->execute(new ReviewLeaveRequestDTO(
            leaveRequestId: $id,
            adminId: $request->user()->id,
            reviewNote: $request->validated('review_note'),
        ));

        return response()->json([
            'success' => true,
            'message' => 'Leave request rejected successfully.',
            'data' => new LeaveRequestResource($leaveRequest),
        ]);
    }
}
