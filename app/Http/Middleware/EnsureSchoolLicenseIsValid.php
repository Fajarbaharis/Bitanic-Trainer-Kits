<?php

namespace App\Http\Middleware;

use App\Models\SchoolLicense;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolLicenseIsValid
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Safety Rollout Gate & LMS Auto-Lock:
        // Always enforce license validity on learning modules and reports, or if global flag is true
        $isRestrictedLmsRoute = $request->routeIs('modules.*', 'reports.*') || $request->is('modules*', 'reports*');
        $enforcementActive = config('license.enforcement_enabled', false) || $isRestrictedLmsRoute;
        if (! $enforcementActive) {
            return $next($request);
        }

        // 2. Unauthenticated requests bypass (guest routes, login, etc.)
        if (! auth()->check()) {
            return $next($request);
        }

        $user = auth()->user();

        // 3. Platform Superuser is never locked out
        if ($user->isSuperuser()) {
            return $next($request);
        }

        // 4. Allowlist: Routes and paths that must always remain accessible for all users
        if (
            $request->routeIs(
                'logout',
                'school.license.show',
                'school.license.expired',
                'password.*',
                'api.regions.*'
            ) || $request->is('school/license*', 'logout')
        ) {
            return $next($request);
        }

        $globalEnforcement = config('license.enforcement_enabled', false);

        // 5. Fail-closed: Authenticated non-Superuser accounts must have valid school association
        if (! $user->school_id) {
            if (! $globalEnforcement) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Identitas tenant institusi tidak valid atau belum terasosiasi dengan sekolah resmi.',
                    'license_status' => 'invalid_tenant',
                ], 403);
            }

            auth()->logout();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun pengguna Anda tidak terasosiasi dengan institusi sekolah yang sah.']);
        }

        // 6. Check school existence and active status
        $school = $user->school;
        if (! $school || $school->status !== 'active') {
            if (! $globalEnforcement) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Institusi sekolah akun Anda tidak aktif atau tidak ditemukan pada sistem.',
                    'license_status' => 'inactive_school',
                ], 403);
            }

            auth()->logout();

            return redirect()->route('login')
                ->withErrors(['email' => 'Institusi sekolah akun Anda saat ini tidak berstatus aktif.']);
        }

        // 7. Check school license entitlement
        $license = $school->license;

        // Condition A: School license is not initialized yet
        if (! $license) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Lisensi LMS Bitanic untuk sekolah Anda belum diinisialisasi.',
                    'license_status' => 'uninitialized',
                    'redirect' => route('school.license.expired'),
                ], 403);
            }

            // Tenant Admins: allow viewing basic settings (GET), otherwise redirect to license show
            if ($user->isAdmin() && $request->isMethod('GET') && $request->routeIs('settings.index')) {
                return $next($request);
            }

            if ($user->isAdmin()) {
                return redirect()->route('school.license.show')
                    ->with('error', 'Lisensi LMS Bitanic untuk sekolah Anda belum diinisialisasi oleh Superuser Bitanic. Operasi sistem dibatasi.');
            }

            // Guru and Siswa: redirect to polite suspension / waiting notice page
            return redirect()->route('school.license.expired');
        }

        $status = $license->computed_status;

        // Condition B: License is active -> allow full operational access
        if ($status === SchoolLicense::STATUS_ACTIVE) {
            return $next($request);
        }

        // Condition C: License is NOT active (expired, pending, suspended, etc.)
        if ($request->expectsJson()) {
            $jsonMessage = match ($status) {
                SchoolLicense::STATUS_EXPIRED => 'Masa berlaku lisensi LMS Bitanic sekolah Anda telah berakhir.',
                SchoolLicense::STATUS_PENDING => 'Lisensi LMS Bitanic sekolah Anda berstatus Menunggu Efektif dan belum aktif.',
                default => 'Lisensi LMS Bitanic sekolah Anda saat ini tidak aktif.',
            };

            return response()->json([
                'message' => $jsonMessage,
                'license_status' => $status,
                'redirect' => route('school.license.expired'),
            ], 403);
        }

        // Tenant Admins (admin_sekolah, legacy admin):
        // Allow GET on settings.index so they can view settings/license info
        if ($user->isAdmin() && $request->isMethod('GET') && $request->routeIs('settings.index')) {
            return $next($request);
        }

        // Tenant Admins get redirected to the license overview page with specific status warning
        if ($user->isAdmin()) {
            if ($status === SchoolLicense::STATUS_EXPIRED) {
                $formattedExp = $license->expiration_date?->translatedFormat('d F Y') ?? 'sebelumnya';

                return redirect()->route('school.license.show')
                    ->with('error', "Masa berlaku lisensi LMS Bitanic sekolah Anda telah berakhir pada {$formattedExp}. Operasi sistem dibatasi hingga lisensi diperpanjang.");
            }

            if ($status === SchoolLicense::STATUS_PENDING) {
                $formattedStart = $license->start_date?->translatedFormat('d F Y') ?? 'jadwal efektif';

                return redirect()->route('school.license.show')
                    ->with('error', "Lisensi LMS Bitanic sekolah Anda berstatus Menunggu Efektif (mulai {$formattedStart}). Operasi sistem belum dapat digunakan.");
            }

            return redirect()->route('school.license.show')
                ->with('error', 'Status lisensi LMS Bitanic sekolah Anda saat ini tidak aktif. Silakan hubungi Superuser Bitanic.');
        }

        // Guru and Siswa: Redirect to polite suspension notice page
        return redirect()->route('school.license.expired');
    }
}
