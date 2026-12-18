<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\UseCases\Leave\GetLeaveBalanceUseCase;
use App\Http\Controllers\Controller;
use App\Http\Resources\LeaveBalanceResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LeaveBalanceController extends Controller
{
    public function me(Request $request, GetLeaveBalanceUseCase $useCase): JsonResponse
    {
        $year = $request->filled('year') ? (int) $request->integer('year') : null;
        $balance = $useCase->execute($request->user()->id, $year);

        return response()->json([
            'success' => true,
            'data' => new LeaveBalanceResource($balance),
        ]);
    }

    public function showForEmployee(int $employeeId, Request $request, GetLeaveBalanceUseCase $useCase): JsonResponse
    {
        $year = $request->filled('year') ? (int) $request->integer('year') : null;
        $balance = $useCase->execute($employeeId, $year);

        return response()->json([
            'success' => true,
            'data' => new LeaveBalanceResource($balance),
        ]);
    }
}
