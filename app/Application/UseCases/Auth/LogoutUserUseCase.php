<?php

namespace App\Application\UseCases\Auth;

use App\Infrastructure\Persistence\Models\User;

final readonly class LogoutUserUseCase
{
    public function execute(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token !== null) {
            $token->delete();
        }
    }
}
