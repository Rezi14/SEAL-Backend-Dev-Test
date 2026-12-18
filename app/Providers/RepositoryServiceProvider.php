<?php

namespace App\Providers;

use App\Domain\Repositories\LeaveBalanceRepositoryInterface;
use App\Domain\Repositories\LeaveRequestRepositoryInterface;
use App\Domain\Repositories\LeaveStatusLogRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Storage\FileStorageInterface;
use App\Infrastructure\Persistence\Repositories\EloquentLeaveBalanceRepository;
use App\Infrastructure\Persistence\Repositories\EloquentLeaveRequestRepository;
use App\Infrastructure\Persistence\Repositories\EloquentLeaveStatusLogRepository;
use App\Infrastructure\Persistence\Repositories\EloquentUserRepository;
use App\Infrastructure\Storage\LocalFileStorage;
use Illuminate\Support\ServiceProvider;

final class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(LeaveBalanceRepositoryInterface::class, EloquentLeaveBalanceRepository::class);
        $this->app->bind(LeaveRequestRepositoryInterface::class, EloquentLeaveRequestRepository::class);
        $this->app->bind(LeaveStatusLogRepositoryInterface::class, EloquentLeaveStatusLogRepository::class);

        $this->app->bind(FileStorageInterface::class, function (): FileStorageInterface {
            return new LocalFileStorage((string) config('leave.attachment_disk', 'local'));
        });
    }
}
