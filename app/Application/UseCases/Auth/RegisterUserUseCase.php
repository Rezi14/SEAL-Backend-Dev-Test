<?php

namespace App\Application\UseCases\Auth;

use App\Application\DTOs\RegisterUserDTO;
use App\Domain\Enums\UserRole;
use App\Domain\Repositories\LeaveBalanceRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final readonly class RegisterUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private LeaveBalanceRepositoryInterface $leaveBalances,
    ) {}

    /**
     * @return array{user: User, token: string}
     */
    public function execute(RegisterUserDTO $dto): array
    {
        $user = DB::transaction(function () use ($dto): User {
            $user = $this->users->create([
                'name' => $dto->name,
                'email' => $dto->email,
                'password' => Hash::make($dto->password),
                'role' => UserRole::Employee,
            ]);

            $this->leaveBalances->findOrCreateForUserAndYear(
                userId: $user->id,
                year: (int) now()->format('Y'),
                defaultQuota: (int) config('leave.annual_quota', 12),
            );

            return $user;
        });

        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
