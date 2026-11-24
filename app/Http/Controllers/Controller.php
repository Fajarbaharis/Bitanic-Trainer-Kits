<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    /**
     * Authorize a given action for the current user.
     */
    public function authorize(string $ability, mixed $arguments = []): mixed
    {
        return Gate::authorize($ability, $arguments);
    }

    /**
     * Resolve and validate items per page for table pagination.
     * Allowed options: 10, 25, 50, 100.
     */
    protected function resolvePerPage(Request $request, int $default = 10): int
    {
        $allowed = [10, 25, 50, 100];
        $perPage = (int) $request->query('per_page', $default);

        return in_array($perPage, $allowed, true) ? $perPage : $default;
    }
}
