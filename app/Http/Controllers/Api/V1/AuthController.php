<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\DTOs\LoginUserDTO;
use App\Application\DTOs\RegisterUserDTO;
use App\Application\UseCases\Auth\LoginUserUseCase;
use App\Application\UseCases\Auth\LogoutUserUseCase;
use App\Application\UseCases\Auth\RegisterUserUseCase;
use App\Application\UseCases\Leave\GetLeaveBalanceUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\LeaveBalanceResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUserUseCase $useCase): JsonResponse
    {
        $result = $useCase->execute(new RegisterUserDTO(
            name: $request->validated('name'),
            email: $request->validated('email'),
            password: $request->validated('password'),
        ));

        return response()->json([
            'success' => true,
            'message' => 'Registration successful.',
            'data' => [
                'user' => new UserResource($result['user']),
                'token_type' => 'Bearer',
                'access_token' => $result['token'],
            ],
        ], Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request, LoginUserUseCase $useCase): JsonResponse
    {
        $result = $useCase->execute(new LoginUserDTO(
            email: $request->validated('email'),
            password: $request->validated('password'),
            deviceName: $request->validated('device_name', 'api-token'),
        ));

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'user' => new UserResource($result['user']),
                'token_type' => 'Bearer',
                'access_token' => $result['token'],
            ],
        ]);
    }

    public function logout(Request $request, LogoutUserUseCase $useCase): JsonResponse
    {
        $useCase->execute($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    public function me(Request $request, GetLeaveBalanceUseCase $getLeaveBalance): JsonResponse
    {
        $user = $request->user();
        $balance = $getLeaveBalance->execute($user->id);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => new UserResource($user),
                'leave_balance' => new LeaveBalanceResource($balance),
            ],
        ]);
    }
}
