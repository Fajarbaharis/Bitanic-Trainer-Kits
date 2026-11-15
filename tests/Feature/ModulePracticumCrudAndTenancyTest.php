<?php

namespace Tests\Feature;

use App\Models\ModulePracticum;
use App\Models\School;
use App\Models\StudentReport;
use App\Models\User;
use Database\Seeders\ModulePracticumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModulePracticumCrudAndTenancyTest extends TestCase
{
    use RefreshDatabase;

    private School $schoolA;

    private School $schoolB;

    private User $teacherA;

    private User $teacherB;

    private User $studentA;

    private User $studentB;

    private User $superuser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModulePracticumSeeder::class);

        $this->schoolA = School::create([
            'npsn' => '20201111',
            'name' => 'SMK Pertanian A',
            'slug' => 'smk-pertanian-a',
            'status' => 'active',
        ]);

        $this->schoolB = School::create([
            'npsn' => '20202222',
            'name' => 'SMK Pertanian B',
            'slug' => 'smk-pertanian-b',
            'status' => 'active',
        ]);

        $this->teacherA = User::factory()->create([
            'role' => 'guru',
            'school_id' => $this->schoolA->id,
            'name' => 'Guru A',
            'email' => 'guru.a@smk-a.sch.id',
        ]);

        $this->teacherB = User::factory()->create([
            'role' => 'guru',
            'school_id' => $this->schoolB->id,
            'name' => 'Guru B',
            'email' => 'guru.b@smk-b.sch.id',
        ]);

        $this->studentA = User::factory()->create([
            'role' => 'siswa',
            'school_id' => $this->schoolA->id,
            'name' => 'Siswa A',
            'email' => 'siswa.a@smk-a.sch.id',
        ]);

        $this->studentB = User::factory()->create([
            'role' => 'siswa',
            'school_id' => $this->schoolB->id,
            'name' => 'Siswa B',
            'email' => 'siswa.b@smk-b.sch.id',
        ]);

        $this->superuser = User::factory()->create([
            'role' => 'superuser',
            'name' => 'Super User',
            'email' => 'super@bitanic.id',
        ]);
    }

    public function test_guest_can_view_modules_catalog_and_global_module_detail(): void
    {
        $response = $this->get(route('modules.index'));
        $response->assertOk();
        $response->assertSee('12 Modul Praktikum Pertanian Presisi');

        $globalModule = ModulePracticum::where('is_global', true)->firstOrFail();
        $detailResponse = $this->get(route('modules.show', $globalModule->id));
        $detailResponse->assertOk();
        $detailResponse->assertSee($globalModule->title);
    }

    public function test_guest_cannot_access_create_form_or_submit_custom_module(): void
    {
        $createResponse = $this->get(route('modules.create'));
        $createResponse->assertRedirect(route('login'));

        $storeResponse = $this->post(route('modules.store'), [
            'title' => 'Modul Ilegal Guest',
            'duration_minutes' => 120,
            'badge' => 'Ilegal',
        ]);
        $storeResponse->assertRedirect(route('login'));
    }

    public function test_teacher_can_create_custom_module_for_own_school(): void
    {
        $response = $this->actingAs($this->teacherA)->post(route('modules.store'), [
            'title' => 'Eksperimen Pemupukan Organik Cair Lokal',
            'subtitle' => 'Pembuatan POC Berbasis Limbah Pasar dan Uji EC Terukur',
            'meeting_number' => 13,
            'duration_minutes' => 180,
            'badge' => 'Agronomi & Pupuk',
            'capaian_pembelajaran' => 'Peserta didik mampu meracik POC dan mengukur kenaikan EC tanah.',
            'tujuan_pembelajaran' => ['Membuat starter fermentasi', 'Mengukur nilai EC larutan POC'],
            'alat_bahan' => ['Ember fermentasi 20L', 'BITANIC Trainer Kit Probe EC'],
            'theory_summary' => 'Fermentasi anaerobik melepaskan ion mineral terlarut yang terbaca sebagai konduktivitas listrik.',
            'wiring_pinout' => [
                ['pin' => 'RS485_A', 'port' => 'TB2', 'component' => 'MAX485', 'functionDesc' => 'Komunikasi data'],
            ],
            'steps' => [
                ['stepNumber' => 1, 'title' => 'Pencampuran Bahan', 'instruction' => 'Campurkan EM4, tetes tebu, dan limbah sayur.'],
            ],
            'rubric' => [
                [
                    'id' => 'r1',
                    'name' => 'Presisi Takaran Formula',
                    'weight' => 100,
                    'criteria' => [
                        'score4' => 'Formula presisi dan higienis',
                        'score3' => 'Formula tepat dengan bimbingan',
                        'score2' => 'Takaran kurang presisi',
                        'score1' => 'Gagal fermentasi',
                    ],
                ],
            ],
            'lks_questions' => [
                ['id' => 'q1', 'question' => 'Berapa nilai EC larutan POC pada hari ke-3?'],
            ],
        ]);

        $customModule = ModulePracticum::where('title', 'Eksperimen Pemupukan Organik Cair Lokal')->first();
        $this->assertNotNull($customModule);
        $this->assertEquals($this->schoolA->id, $customModule->school_id);
        $this->assertFalse($customModule->is_global);
        $this->assertEquals($this->teacherA->id, $customModule->created_by);
        $this->assertEquals(13, $customModule->meeting_number);

        $response->assertRedirect(route('modules.show', $customModule->id));
        $response->assertSessionHas('success');
    }

    public function test_student_and_teacher_from_other_school_cannot_access_custom_module_idor(): void
    {
        // Buat modul kustom milik Sekolah A
        $moduleA = ModulePracticum::create([
            'school_id' => $this->schoolA->id,
            'is_global' => false,
            'created_by' => $this->teacherA->id,
            'meeting_number' => 14,
            'title' => 'Modul Rahasia Sekolah A',
            'duration_minutes' => 120,
            'badge' => 'Kustom A',
        ]);

        // Siswa A (sekolah yang sama) bisa melihat
        $this->actingAs($this->studentA)->get(route('modules.show', $moduleA->id))->assertOk();

        // Siswa B (sekolah beda) DITOLAK 403 (IDOR)
        $this->actingAs($this->studentB)->get(route('modules.show', $moduleA->id))->assertStatus(403);

        // Guru B (sekolah beda) DITOLAK 403 (IDOR)
        $this->actingAs($this->teacherB)->get(route('modules.show', $moduleA->id))->assertStatus(403);

        // Guru B mencoba edit modul milik Sekolah A DITOLAK 403
        $this->actingAs($this->teacherB)->get(route('modules.edit', $moduleA->id))->assertStatus(403);
        $this->actingAs($this->teacherB)->put(route('modules.update', $moduleA->id), [
            'title' => 'Hacked Title',
            'duration_minutes' => 90,
            'badge' => 'Hacked',
        ])->assertStatus(403);

        // Guru B mencoba hapus modul milik Sekolah A DITOLAK 403
        $this->actingAs($this->teacherB)->delete(route('modules.destroy', $moduleA->id))->assertStatus(403);
    }

    public function test_teacher_cannot_edit_or_delete_global_core_module(): void
    {
        $globalModule = ModulePracticum::where('is_global', true)->firstOrFail();

        // Guru A tidak boleh membuka form edit modul standar nasional (403)
        $this->actingAs($this->teacherA)->get(route('modules.edit', $globalModule->id))->assertStatus(403);

        // Guru A tidak boleh mengupdate modul standar nasional (403)
        $this->actingAs($this->teacherA)->put(route('modules.update', $globalModule->id), [
            'title' => 'Mencoba Mengubah Modul Standar',
            'duration_minutes' => 100,
            'badge' => 'Ubah',
        ])->assertStatus(403);

        // Guru A tidak boleh menghapus modul standar nasional (403)
        $this->actingAs($this->teacherA)->delete(route('modules.destroy', $globalModule->id))->assertStatus(403);
    }

    public function test_student_cannot_create_or_edit_or_delete_modules(): void
    {
        $moduleA = ModulePracticum::create([
            'school_id' => $this->schoolA->id,
            'is_global' => false,
            'created_by' => $this->teacherA->id,
            'meeting_number' => 15,
            'title' => 'Modul Uji Siswa',
            'duration_minutes' => 120,
            'badge' => 'Uji',
        ]);

        $this->actingAs($this->studentA)->get(route('modules.create'))->assertStatus(403);
        $this->actingAs($this->studentA)->post(route('modules.store'), ['title' => 'Fail'])->assertStatus(403);
        $this->actingAs($this->studentA)->get(route('modules.edit', $moduleA->id))->assertStatus(403);
        $this->actingAs($this->studentA)->put(route('modules.update', $moduleA->id), ['title' => 'Fail'])->assertStatus(403);
        $this->actingAs($this->studentA)->delete(route('modules.destroy', $moduleA->id))->assertStatus(403);
    }

    public function test_teacher_can_clone_global_module_into_own_school_custom_module(): void
    {
        $globalModule = ModulePracticum::where('meeting_number', 1)->where('is_global', true)->firstOrFail();

        $response = $this->actingAs($this->teacherA)->post(route('modules.clone', $globalModule->id));

        $clonedModule = ModulePracticum::where('school_id', $this->schoolA->id)
            ->where('title', 'like', '%(Kustom)%')
            ->first();

        $this->assertNotNull($clonedModule);
        $this->assertEquals($this->schoolA->id, $clonedModule->school_id);
        $this->assertFalse($clonedModule->is_global);
        $this->assertEquals($this->teacherA->id, $clonedModule->created_by);
        $this->assertEquals($globalModule->duration_minutes, $clonedModule->duration_minutes);

        $response->assertRedirect(route('modules.edit', $clonedModule->id));
        $response->assertSessionHas('success');
    }

    public function test_teacher_cannot_delete_custom_module_if_student_reports_exist(): void
    {
        $moduleA = ModulePracticum::create([
            'school_id' => $this->schoolA->id,
            'is_global' => false,
            'created_by' => $this->teacherA->id,
            'meeting_number' => 16,
            'title' => 'Modul Terpakai',
            'duration_minutes' => 120,
            'badge' => 'Terpakai',
        ]);

        // Simulasikan siswa sudah mengumpulkan laporan pada modul ini
        StudentReport::create([
            'user_id' => $this->studentA->id,
            'module_id' => $moduleA->id,
            'status' => 'submitted',
            'lks_answers' => ['q1' => 'Hasil praktikum siswa A'],
        ]);

        $response = $this->actingAs($this->teacherA)->delete(route('modules.destroy', $moduleA->id));

        // Harus gagal hapus karena ada laporan siswa aktif
        $this->assertDatabaseHas('module_practicums', ['id' => $moduleA->id]);
        $response->assertSessionHasErrors('module');
    }

    public function test_teacher_can_delete_unused_custom_module(): void
    {
        $moduleA = ModulePracticum::create([
            'school_id' => $this->schoolA->id,
            'is_global' => false,
            'created_by' => $this->teacherA->id,
            'meeting_number' => 17,
            'title' => 'Modul Siap Hapus',
            'duration_minutes' => 120,
            'badge' => 'Draft',
        ]);

        $response = $this->actingAs($this->teacherA)->delete(route('modules.destroy', $moduleA->id));

        $this->assertDatabaseMissing('module_practicums', ['id' => $moduleA->id]);
        $response->assertRedirect(route('modules.index'));
        $response->assertSessionHas('success');
    }

    public function test_superuser_can_manage_global_and_any_school_custom_modules(): void
    {
        $globalModule = ModulePracticum::where('is_global', true)->firstOrFail();

        // Superuser boleh edit modul global
        $editResponse = $this->actingAs($this->superuser)->get(route('modules.edit', $globalModule->id));
        $editResponse->assertOk();

        // Superuser boleh update modul global
        $updateResponse = $this->actingAs($this->superuser)->put(route('modules.update', $globalModule->id), [
            'title' => 'Pengenalan Trainer Kit BITANIC (Edisi Revisi Nasional)',
            'duration_minutes' => 180,
            'badge' => 'Hardware & K3 Nasional',
            'is_global' => 1,
        ]);
        $updateResponse->assertRedirect(route('modules.show', $globalModule->id));
        $this->assertDatabaseHas('module_practicums', [
            'id' => $globalModule->id,
            'title' => 'Pengenalan Trainer Kit BITANIC (Edisi Revisi Nasional)',
        ]);
    }
}
