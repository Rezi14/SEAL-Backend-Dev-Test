<?php

namespace App\Application\UseCases\Auth;

use App\Application\DTOs\LoginUserDTO;
use App\Domain\Exceptions\InvalidCredentialsException;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Hash;

final readonly class LoginUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
    ) {}

    /**
     * @return array{user: User, token: string}
     */
    public function execute(LoginUserDTO $dto): array
    {
        $user = $this->users->findByEmail($dto->email);

        if ($user === null) {
            throw new InvalidCredentialsException();
        }

        if ($user->password === null) {
            throw new InvalidCredentialsException(
                'This account is registered via Google OAuth and has no password set. Please sign in with Google.'
            );
        }

        if (! Hash::check($dto->password, $user->password)) {
            throw new InvalidCredentialsException();
        }

        $token = $user->createToken($dto->deviceName)->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
