<?php

namespace App\Application\UseCases\Auth;

use App\Application\DTOs\GoogleUserDTO;
use App\Domain\Enums\UserRole;
use App\Domain\Repositories\LeaveBalanceRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class AuthenticateWithGoogleUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private LeaveBalanceRepositoryInterface $leaveBalances,
    ) {}

    /**
     * @return array{user: User, token: string, is_new_user: bool}
     */
    public function execute(GoogleUserDTO $dto): array
    {
        $isNewUser = false;

        $user = DB::transaction(function () use ($dto, &$isNewUser): User {
            $user = $this->users->findByGoogleId($dto->googleId)
                ?? $this->users->findByEmail($dto->email);

            if ($user !== null) {
                $updates = array_filter([
                    'google_id' => $user->google_id ?? $dto->googleId,
                    'avatar' => $dto->avatar ?? $user->avatar,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ], static fn ($value): bool => $value !== null);

                return $this->users->update($user, $updates);
            }

            $isNewUser = true;

            $user = $this->users->create([
                'name' => $dto->name,
                'email' => $dto->email,
                'password' => null,
                'role' => UserRole::Employee,
                'google_id' => $dto->googleId,
                'avatar' => $dto->avatar,
                'email_verified_at' => now(),
            ]);

            $this->leaveBalances->findOrCreateForUserAndYear(
                userId: $user->id,
                year: (int) now()->format('Y'),
                defaultQuota: (int) config('leave.annual_quota', 12),
            );

            return $user;
        });

        $token = $user->createToken('google-oauth-token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
            'is_new_user' => $isNewUser,
        ];
    }
}
