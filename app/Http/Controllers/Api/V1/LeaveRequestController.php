<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\DTOs\SubmitLeaveRequestDTO;
use App\Application\UseCases\Leave\DownloadAttachmentUseCase;
use App\Application\UseCases\Leave\GetLeaveRequestDetailUseCase;
use App\Application\UseCases\Leave\ListLeaveRequestsUseCase;
use App\Application\UseCases\Leave\SubmitLeaveRequestUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\SubmitLeaveRequest;
use App\Http\Resources\LeaveRequestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LeaveRequestController extends Controller
{
    public function index(Request $request, ListLeaveRequestsUseCase $useCase): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->integer('per_page', 15)));
        $paginator = $useCase->forEmployee(
            userId: $request->user()->id,
            filters: $request->only(['status', 'year']),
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

    public function store(SubmitLeaveRequest $request, SubmitLeaveRequestUseCase $useCase): JsonResponse
    {
        $leaveRequest = $useCase->execute(new SubmitLeaveRequestDTO(
            userId: $request->user()->id,
            startDate: $request->validated('start_date'),
            endDate: $request->validated('end_date'),
            reason: $request->validated('reason'),
            attachment: $request->file('attachment'),
        ));

        return response()->json([
            'success' => true,
            'message' => 'Leave request submitted successfully.',
            'data' => new LeaveRequestResource($leaveRequest),
        ], Response::HTTP_CREATED);
    }

    public function show(int $id, Request $request, GetLeaveRequestDetailUseCase $useCase): JsonResponse
    {
        $leaveRequest = $useCase->execute($id, $request->user(), requireAdminScope: false);

        return response()->json([
            'success' => true,
            'data' => new LeaveRequestResource($leaveRequest),
        ]);
    }

    public function downloadAttachment(int $id, Request $request, DownloadAttachmentUseCase $useCase): StreamedResponse
    {
        return $useCase->execute($id, $request->user());
    }
}
