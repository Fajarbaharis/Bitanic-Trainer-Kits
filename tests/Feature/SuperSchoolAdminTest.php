<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Department;
use App\Models\School;
use App\Models\SchoolLicense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperSchoolAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveSchool(string $name, string $npsn): School
    {
        $school = School::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.$npsn,
            'npsn' => $npsn,
            'status' => 'active',
        ]);

        SchoolLicense::create([
            'school_id' => $school->id,
            'license_number' => 'LIC-'.$npsn,
            'status' => SchoolLicense::STATUS_ACTIVE,
            'entitlement_type' => SchoolLicense::ENTITLEMENT_STANDARD,
            'start_date' => now()->subDay(),
            'expiration_date' => now()->addYear(),
        ]);

        return $school;
    }

    public function test_super_admin_sekolah_can_be_created_without_school_id(): void
    {
        $user = User::create([
            'name' => 'Operator Yayasan',
            'email' => 'operator@bitanic.test',
            'password' => bcrypt('password123'),
            'role' => User::ROLE_SUPER_ADMIN_SEKOLAH,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->assertNull($user->school_id);
        $this->assertTrue($user->isSuperSchoolAdmin());
        $this->assertTrue($user->isAdmin());
        $this->assertTrue($user->isSchoolAdmin());
        $this->assertFalse($user->isSuperuser());
    }

    public function test_super_admin_sekolah_can_access_school_admin_routes_but_is_blocked_from_superuser_routes(): void
    {
        $school = $this->createActiveSchool('SMK Pertanian A', '10000001');

        $user = User::create([
            'school_id' => $school->id,
            'name' => 'Super Admin Sekolah',
            'email' => 'superadmin.sekolah@bitanic.test',
            'password' => bcrypt('password123'),
            'role' => User::ROLE_SUPER_ADMIN_SEKOLAH,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($user);

        $this->get('/')->assertOk();
        $this->get('/classes')->assertOk();
        $this->get('/schedules')->assertOk();
        $this->get('/users-data')->assertOk();
        $this->get('/settings')->assertOk();
        $this->get('/reports')->assertOk();
        $this->get('/iot-monitoring')->assertOk();

        // Blocked from platform superuser-only routes
        $this->get('/master/schools')->assertForbidden();
        $this->get('/master/licenses')->assertForbidden();
        $this->get('/serial-debugger')->assertForbidden();
    }

    public function test_super_admin_sekolah_can_switch_between_active_schools_without_relogin(): void
    {
        $schoolA = $this->createActiveSchool('SMK Negeri 1 Alpha', '20000001');
        $schoolB = $this->createActiveSchool('SMK Negeri 2 Beta', '20000002');
        $inactiveSchool = School::create([
            'name' => 'SMK Nonaktif',
            'slug' => 'smk-nonaktif',
            'npsn' => '20000003',
            'status' => 'inactive',
        ]);

        $deptA = Department::create([
            'school_id' => $schoolA->id,
            'code' => 'ATPH-A',
            'name' => 'ATPH Alpha',
            'is_active' => true,
        ]);
        $deptB = Department::create([
            'school_id' => $schoolB->id,
            'code' => 'ATPH-B',
            'name' => 'ATPH Beta',
            'is_active' => true,
        ]);

        Classroom::create([
            'school_id' => $schoolA->id,
            'department_id' => $deptA->id,
            'name' => 'XI ATPH Alpha',
            'grade_level' => 'XI',
            'department' => 'ATPH',
            'academic_year' => '2026/2027',
        ]);
        Classroom::create([
            'school_id' => $schoolB->id,
            'department_id' => $deptB->id,
            'name' => 'XI ATPH Beta',
            'grade_level' => 'XI',
            'department' => 'ATPH',
            'academic_year' => '2026/2027',
        ]);

        $user = User::create([
            'school_id' => $schoolA->id,
            'name' => 'Super Admin Sekolah',
            'email' => 'switcher@bitanic.test',
            'password' => bcrypt('password123'),
            'role' => User::ROLE_SUPER_ADMIN_SEKOLAH,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($user);

        // Initially scoped to School A
        $this->get('/classes')
            ->assertOk()
            ->assertSee('ATPH Alpha')
            ->assertDontSee('ATPH Beta');

        $this->get('/classes?department_id='.$deptA->id)
            ->assertOk()
            ->assertSee('XI ATPH Alpha')
            ->assertDontSee('XI ATPH Beta');

        // Switch to School B
        $this->post('/school-context/switch', ['school_id' => $schoolB->id])
            ->assertRedirect();

        $this->assertSame($schoolB->id, $user->effectiveSchoolId());

        $this->get('/classes')
            ->assertOk()
            ->assertSee('ATPH Beta')
            ->assertDontSee('ATPH Alpha');

        $this->get('/classes?department_id='.$deptB->id)
            ->assertOk()
            ->assertSee('XI ATPH Beta')
            ->assertDontSee('XI ATPH Alpha');

        // Cannot switch to inactive school
        $this->post('/school-context/switch', ['school_id' => $inactiveSchool->id])
            ->assertSessionHasErrors('school_id');
    }

    public function test_other_roles_cannot_switch_school_context(): void
    {
        $schoolA = $this->createActiveSchool('SMK Negeri 1', '30000001');
        $schoolB = $this->createActiveSchool('SMK Negeri 2', '30000002');

        foreach ([User::ROLE_ADMIN_SEKOLAH, User::ROLE_GURU, User::ROLE_SISWA] as $role) {
            $user = User::create([
                'school_id' => $schoolA->id,
                'name' => "User {$role}",
                'email' => "{$role}@bitanic.test",
                'password' => bcrypt('password123'),
                'role' => $role,
                'is_active' => true,
                'must_change_password' => false,
            ]);

            $this->actingAs($user)
                ->post('/school-context/switch', ['school_id' => $schoolB->id])
                ->assertForbidden();
        }
    }
}
