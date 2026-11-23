<?php

namespace Tests\Feature;

use App\Models\CropType;
use App\Models\School;
use App\Models\SoilType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoilAndCropMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $superuser;

    private User $teacher;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'npsn' => '10203050',
            'name' => 'SMK Pertanian Sejahtera',
            'slug' => 'smk-pertanian-sejahtera',
            'status' => 'active',
        ]);

        $this->superuser = User::factory()->create([
            'role' => 'superuser',
            'name' => 'Root Superuser',
        ]);

        $this->teacher = User::factory()->create([
            'role' => 'guru',
            'school_id' => $this->school->id,
            'name' => 'Guru Agronomi',
        ]);
    }

    public function test_superuser_can_crud_soil_types(): void
    {
        // 1. Create
        $createResponse = $this->actingAs($this->superuser)->post(route('master.soil-types.store'), [
            'name' => 'Tanah Vertisol Lempung Hitam',
            'code' => 'SOIL-VRT-01',
            'characteristics' => 'Kadar lempung montmorilonit tinggi, mengembang saat basah dan retak saat kering.',
            'ideal_ph_min' => 6.5,
            'ideal_ph_max' => 7.8,
            'ideal_ec_min' => 800,
            'ideal_ec_max' => 1800,
            'ideal_moisture_min' => 40,
            'ideal_moisture_max' => 60,
            'recommended_crops' => 'Padi, Tebu, Kedelai',
        ]);

        $createResponse->assertRedirect();
        $this->assertDatabaseHas('soil_types', [
            'name' => 'Tanah Vertisol Lempung Hitam',
            'code' => 'SOIL-VRT-01',
        ]);

        $soil = SoilType::where('code', 'SOIL-VRT-01')->first();
        $this->assertNotNull($soil);
        $this->assertEquals(['Padi', 'Tebu', 'Kedelai'], $soil->recommended_crops);

        // 2. Read Index
        $indexResponse = $this->actingAs($this->superuser)->get(route('master.soil-types.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Tanah Vertisol Lempung Hitam');

        // 3. Update
        $updateResponse = $this->actingAs($this->superuser)->put(route('master.soil-types.update', $soil->id), [
            'name' => 'Tanah Vertisol Lempung Hitam Revisi',
            'code' => 'SOIL-VRT-01-REV',
            'ideal_ph_min' => 6.2,
            'ideal_ph_max' => 7.5,
            'ideal_ec_min' => 850,
            'ideal_ec_max' => 1900,
            'ideal_moisture_min' => 45,
            'ideal_moisture_max' => 65,
        ]);
        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('soil_types', [
            'id' => $soil->id,
            'name' => 'Tanah Vertisol Lempung Hitam Revisi',
            'code' => 'SOIL-VRT-01-REV',
        ]);

        // 4. Delete
        $deleteResponse = $this->actingAs($this->superuser)->delete(route('master.soil-types.destroy', $soil->id));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('soil_types', ['id' => $soil->id]);
    }

    public function test_superuser_can_crud_crop_types(): void
    {
        // 1. Create
        $createResponse = $this->actingAs($this->superuser)->post(route('master.crop-types.store'), [
            'name' => 'Selada Romaine Hidroponik',
            'scientific_name' => 'Lactuca sativa L. var. longifolia',
            'category' => 'Sayuran Daun',
            'growing_days' => 45,
            'description' => 'Selada renyah kebutuhan EC rendah-sedang.',
            'optimal_ph_min' => 6.0,
            'optimal_ph_max' => 6.8,
            'optimal_ec_min' => 1200,
            'optimal_ec_max' => 1800,
            'optimal_temp_min' => 18,
            'optimal_temp_max' => 24,
            'optimal_moisture_min' => 65,
            'optimal_moisture_max' => 85,
            'optimal_n_min' => 120,
            'optimal_n_max' => 180,
            'optimal_p_min' => 30,
            'optimal_p_max' => 60,
            'optimal_k_min' => 150,
            'optimal_k_max' => 220,
        ]);

        $createResponse->assertRedirect();
        $this->assertDatabaseHas('crop_types', [
            'name' => 'Selada Romaine Hidroponik',
            'scientific_name' => 'Lactuca sativa L. var. longifolia',
        ]);

        $crop = CropType::where('name', 'Selada Romaine Hidroponik')->first();
        $this->assertNotNull($crop);

        // 2. Read Index
        $indexResponse = $this->actingAs($this->superuser)->get(route('master.crop-types.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Selada Romaine Hidroponik');

        // 3. Update
        $updateResponse = $this->actingAs($this->superuser)->put(route('master.crop-types.update', $crop->id), [
            'name' => 'Selada Romaine Super Green',
            'scientific_name' => 'Lactuca sativa L.',
            'category' => 'Sayuran Daun',
            'optimal_ph_min' => 6.0,
            'optimal_ph_max' => 6.7,
            'optimal_ec_min' => 1300,
            'optimal_ec_max' => 1900,
            'optimal_temp_min' => 19,
            'optimal_temp_max' => 25,
            'optimal_moisture_min' => 70,
            'optimal_moisture_max' => 90,
        ]);
        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('crop_types', [
            'id' => $crop->id,
            'name' => 'Selada Romaine Super Green',
        ]);

        // 4. Delete
        $deleteResponse = $this->actingAs($this->superuser)->delete(route('master.crop-types.destroy', $crop->id));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('crop_types', ['id' => $crop->id]);
    }

    public function test_non_superuser_cannot_access_or_mutate_soil_and_crop_masters(): void
    {
        $this->actingAs($this->teacher)->get(route('master.soil-types.index'))->assertForbidden();
        $this->actingAs($this->teacher)->get(route('master.crop-types.index'))->assertForbidden();

        $this->actingAs($this->teacher)->post(route('master.soil-types.store'), [
            'name' => 'Tanah Ilegal',
        ])->assertForbidden();

        $this->actingAs($this->teacher)->post(route('master.crop-types.store'), [
            'name' => 'Tanaman Ilegal',
        ])->assertForbidden();
    }
}
