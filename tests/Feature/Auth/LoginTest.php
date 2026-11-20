<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Pembelajaran');
        $response->assertSee('Vokasi Pertanian');
        $response->assertSee('yang Lebih Nyata');
        $response->assertSee('Selamat datang kembali');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'guru@smk.id',
            'password' => Hash::make('password123'),
            'role' => 'guru',
        ]);

        $response = $this->post('/login', [
            'email' => 'guru@smk.id',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('schedules.index'));
    }

    public function test_student_is_redirected_to_modules_after_login(): void
    {
        $student = User::factory()->create([
            'email' => 'siswa@smk.id',
            'password' => Hash::make('password123'),
            'role' => 'siswa',
        ]);

        $response = $this->post('/login', [
            'email' => 'siswa@smk.id',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('modules.index'));
    }

    public function test_admin_is_redirected_to_dashboard_after_login(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@smk.id',
            'password' => Hash::make('password123'),
            'role' => 'superuser',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@smk.id',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
    }

    public function test_role_admin_authenticates_and_can_access_dashboard_and_settings(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.teknisi@smk.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin.teknisi@smk.id',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('settings.index'))->assertOk();
    }

    public function test_users_from_inactive_schools_cannot_authenticate(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive.guru@smk.id',
            'password' => Hash::make('password123'),
            'role' => 'guru',
        ]);
        $user->school->update(['status' => 'inactive']);

        $response = $this->from('/login')->post('/login', [
            'email' => 'inactive.guru@smk.id',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $this->assertSame(
            'Kredensial yang diberikan tidak cocok dengan data pengguna kami.',
            session('errors')->first('email')
        );
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'guru@smk.id',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'guru@smk.id',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_login_attempts_are_throttled_after_too_many_failures(): void
    {
        $user = User::factory()->create([
            'email' => 'siswa@smk.id',
            'password' => Hash::make('password123'),
        ]);

        RateLimiter::clear('login:siswa@smk.id|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'siswa@smk.id',
                'password' => 'wrong-password',
            ]);
        }

        // Attempt ke-6 harus di-throttle
        $response = $this->post('/login', [
            'email' => 'siswa@smk.id',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $errors = session('errors')->get('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', $errors[0]);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_sees_logout_confirmation_modal_in_sidebar(): void
    {
        $user = User::factory()->create([
            'role' => 'guru',
            'school_id' => 1,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('showLogoutModal', false);
        $response->assertSee('Konfirmasi Keluar');
        $response->assertSee('Apakah Anda yakin ingin keluar dari sistem Bitanic?');
        $response->assertSee('Ya, Keluar');
        $response->assertSee('Batal');
        $response->assertSee('data-turbo="false"', false);
        $response->assertSee('x-ref="cancelButton"', false);
        $response->assertSee('Tutup dialog konfirmasi');
    }
}
