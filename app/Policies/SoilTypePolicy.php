<?php

namespace App\Policies;

use App\Models\SoilType;
use App\Models\User;

class SoilTypePolicy
{
    /**
     * Determine whether the user can view the list of soil types.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperuser() || $user->isAdmin() || $user->isTeacher() || $user->isStudent();
    }

    /**
     * Determine whether the user can create a soil type.
     */
    public function create(User $user): bool
    {
        if ($user->isSuperuser()) {
            return true;
        }

        if (($user->isAdmin() || $user->isTeacher()) && ! empty($user->school_id)) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can update the soil type.
     */
    public function update(User $user, SoilType $soilType): bool
    {
        if ($user->isSuperuser()) {
            return true;
        }

        // Global templates cannot be edited by school users
        if ($soilType->is_global || empty($soilType->school_id)) {
            return false;
        }

        // School users can only edit items belonging to their own school
        if (($user->isAdmin() || $user->isTeacher()) && ! empty($user->school_id)) {
            return (int) $user->school_id === (int) $soilType->school_id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the soil type.
     */
    public function delete(User $user, SoilType $soilType): bool
    {
        if ($user->isSuperuser()) {
            return true;
        }

        // Global templates cannot be deleted by school users
        if ($soilType->is_global || empty($soilType->school_id)) {
            return false;
        }

        // School users can only delete items belonging to their own school
        if (($user->isAdmin() || $user->isTeacher()) && ! empty($user->school_id)) {
            return (int) $user->school_id === (int) $soilType->school_id;
        }

        return false;
    }
}
