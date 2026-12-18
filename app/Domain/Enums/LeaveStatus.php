<?php

namespace App\Domain\Enums;

enum LeaveStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function canTransitionTo(self $target): bool
    {
        return $this === self::Pending
            && in_array($target, [self::Approved, self::Rejected], true);
    }
}
