<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\TrainerKitInventory;
use App\Models\User;
use App\Services\Hardware\TrainerKitConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainerKitConfigSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_superuser_cannot_update_trainer_kit_config(): void
    {
        $school = School::factory()->create(['status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'school_id' => $school->id]);
        $guru = User::factory()->create(['role' => 'guru', 'school_id' => $school->id]);
        $siswa = User::factory()->create(['role' => 'siswa', 'school_id' => $school->id]);

        foreach ([$admin, $guru, $siswa] as $actor) {
            $this->actingAs($actor)
                ->post(route('master.trainer-kits.settings.update'), [
                    'model_name' => 'Hacked Model',
                    'hardware_revision' => 'rev9.9',
                    'serial_prefix' => 'HACK-',
                    'serial_digits' => 4,
                ])
                ->assertStatus(403);
        }
    }

    public function test_superuser_can_update_trainer_kit_config_and_subsequent_registrations_follow_it(): void
    {
        $superuser = User::factory()->create(['role' => 'superuser', 'school_id' => null]);

        $response = $this->actingAs($superuser)
            ->post(route('master.trainer-kits.settings.update'), [
                'model_name' => 'Bitanic Trainer Kit V3 Pro',
                'hardware_revision' => 'rev3.1',
                'serial_prefix' => 'BTK-V3-',
                'serial_digits' => 4,
            ]);

        $response->assertRedirect(route('master.trainer-kits.index'));
        $response->assertSessionHas('status');

        $config = app(TrainerKitConfigService::class)->get();
        $this->assertSame('Bitanic Trainer Kit V3 Pro', $config['model_name']);
        $this->assertSame('rev3.1', $config['hardware_revision']);
        $this->assertSame('BTK-V3-', $config['serial_prefix']);
        $this->assertSame(4, $config['serial_digits']);

        // Check index view renders suggested serial
        $indexResponse = $this->actingAs($superuser)->get(route('master.trainer-kits.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('BTK-V3-0001');
        $indexResponse->assertSee('Bitanic Trainer Kit V3 Pro');
        $indexResponse->assertSee('Pengaturan Format');

        // Store single unit with empty inputs, should follow config defaults
        $storeResponse = $this->actingAs($superuser)
            ->post(route('master.trainer-kits.store'), []);

        $storeResponse->assertRedirect(route('master.trainer-kits.index'));

        $inventory = TrainerKitInventory::where('serial_number', 'BTK-V3-0001')->first();
        $this->assertNotNull($inventory);
        $this->assertSame('Bitanic Trainer Kit V3 Pro', $inventory->model_name);
        $this->assertSame('rev3.1', $inventory->hardware_revision);

        // Next suggestion should increment to 0002
        $nextSerial = app(TrainerKitConfigService::class)->suggestNextSerialNumber();
        $this->assertSame('BTK-V3-0002', $nextSerial);
    }
}
