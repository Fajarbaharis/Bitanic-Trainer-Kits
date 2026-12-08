<?php

namespace Tests\Feature\Security;

use App\Actions\Payment\ProcessMidtransWebhookAction;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DeviceApiKey;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PhaseThreeSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_midtrans_webhook_fails_closed_when_server_key_is_empty_and_does_not_log_signature(): void
    {
        Config::set('midtrans.server_key', '');

        $action = app(ProcessMidtransWebhookAction::class);
        $result = $action->execute([
            'order_id' => 'ORD-EMPTY-KEY',
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => hash('sha512', 'ORD-EMPTY-KEY20050000.00'),
            'transaction_status' => 'settlement',
        ]);

        $this->assertFalse($result['success']);
        $this->assertSame(503, $result['code']);
        $this->assertSame('not_configured', $result['status']);

        Config::set('midtrans.server_key', 'SB-Mid-server-secret-test');
        $expectedDigest = hash('sha512', 'ORD-BAD-SIG20050000.00SB-Mid-server-secret-test');

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context = []) use ($expectedDigest) {
                $serialized = $message.json_encode($context);

                return ! str_contains($serialized, $expectedDigest)
                    && ! str_contains($serialized, 'wrong-signature');
            });

        $invalid = $action->execute([
            'order_id' => 'ORD-BAD-SIG',
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => 'wrong-signature',
            'transaction_status' => 'settlement',
        ]);

        $this->assertFalse($invalid['success']);
        $this->assertSame(403, $invalid['code']);
    }

    public function test_device_ingest_rate_limiter_blocks_excessive_requests(): void
    {
        $school = School::create(['name' => 'SMK Rate', 'slug' => 'smk-rate-30000001', 'npsn' => '30000001', 'status' => 'active']);
        $device = Device::create(['school_id' => $school->id, 'code' => 'TK-RATE-01', 'name' => 'Kit 1', 'is_active' => true]);
        $issued = DeviceApiKey::generateForDevice($device);

        for ($i = 0; $i < 30; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.99.99.99'])
                ->postJson('/api/v1/telemetry/ingest', [
                    'soilrs485' => ['Ph' => 6.5],
                ], ['X-Device-Key' => $issued['plain_key']])->assertCreated();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.99.99.99'])
            ->postJson('/api/v1/telemetry/ingest', [
                'soilrs485' => ['Ph' => 6.5],
            ], ['X-Device-Key' => $issued['plain_key']])->assertStatus(429);
    }

    public function test_email_change_requires_current_password_while_name_change_does_not(): void
    {
        $school = School::create(['name' => 'SMK Profile', 'slug' => 'smk-profile-30000002', 'npsn' => '30000002', 'status' => 'active']);
        $user = User::factory()->create([
            'school_id' => $school->id,
            'email' => 'old@profile.test',
            'password' => bcrypt('Secret123!'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        // Name-only update succeeds without current_password
        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'old@profile.test',
        ])->assertRedirect(route('profile.edit'));

        // Email update without current_password fails
        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'new@profile.test',
        ])->assertSessionHasErrors('current_password');

        // Email update with valid current_password succeeds
        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'new@profile.test',
            'current_password' => 'Secret123!',
        ])->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'new@profile.test']);
    }

    public function test_audit_export_sanitizes_csv_formula_injection(): void
    {
        $superuser = User::factory()->create([
            'role' => 'superuser',
            'school_id' => null,
            'must_change_password' => false,
            'is_active' => true,
        ]);

        AuditLog::create([
            'user_id' => $superuser->id,
            'actor_name' => '=CMD|"/C calc"!A0',
            'actor_role' => 'superuser',
            'action' => '+SUM(1,2)',
            'details' => '@HYPERLINK("http://evil.test")',
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($superuser)->get(route('settings.audit.export'));
        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=CMD", $csv);
        $this->assertStringContainsString("'+SUM", $csv);
        $this->assertStringContainsString("'@HYPERLINK", $csv);
    }
}
