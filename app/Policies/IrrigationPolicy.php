<?php

namespace App\Policies;

use App\Models\IrrigationSchedule;
use App\Models\User;

class IrrigationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperuser() || $user->isTeacher() || $user->isAdmin();
    }

    public function manage(User $user, ?IrrigationSchedule $schedule = null): bool
    {
        if ($user->isSuperuser()) {
            return true;
        }

        if (! $user->isTeacher() && ! $user->isAdmin()) {
            return false;
        }

        if (! $user->school_id) {
            return false;
        }

        if ($schedule !== null) {
            return (int) $user->school_id === (int) $schedule->school_id;
        }

        return true;
    }
}
