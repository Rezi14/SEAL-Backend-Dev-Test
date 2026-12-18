<?php

namespace App\Domain\Repositories;

use App\Infrastructure\Persistence\Models\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function findByGoogleId(string $googleId): ?User;

    public function create(array $attributes): User;

    public function update(User $user, array $attributes): User;
}
