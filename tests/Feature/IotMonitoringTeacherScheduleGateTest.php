<?php

namespace Tests\Feature;

use App\Models\ActivitySchedule;
use App\Models\Classroom;
use App\Models\Department;
use App\Models\Device;
use App\Models\School;
use App\Models\TelemetryReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IotMonitoringTeacherScheduleGateTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $guruA;

    private User $guruB;

    private Classroom $classA;

    private Classroom $classB;

    private Device $device1;

    private Device $device2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create(['status' => 'active']);
        $department = Department::create([
            'school_id' => $this->school->id,
            'code' => 'ATPH',
            'name' => 'Agribisnis Tanaman Pangan dan Hortikultura',
            'is_active' => true,
        ]);

        $this->guruA = User::factory()->create([
            'role' => 'guru',
            'school_id' => $this->school->id,
        ]);
        $this->guruB = User::factory()->create([
            'role' => 'guru',
            'school_id' => $this->school->id,
        ]);

        $this->classA = Classroom::create([
            'school_id' => $this->school->id,
            'department_id' => $department->id,
            'name' => 'XI ATPH 1',
            'academic_year' => '2026/2027',
            'homeroom_teacher_id' => $this->guruA->id,
        ]);
        $this->classB = Classroom::create([
            'school_id' => $this->school->id,
            'department_id' => $department->id,
            'name' => 'XI ATPH 2',
            'academic_year' => '2026/2027',
            'homeroom_teacher_id' => $this->guruB->id,
        ]);

        $this->device1 = Device::factory()->create([
            'school_id' => $this->school->id,
            'code' => 'BITANIC-TK-01',
            'is_active' => true,
        ]);
        $this->device2 = Device::factory()->create([
            'school_id' => $this->school->id,
            'code' => 'BITANIC-TK-02',
            'is_active' => true,
        ]);
    }

    public function test_guru_without_active_schedule_sees_empty_state_and_cannot_query_devices(): void
    {
        $this->actingAs($this->guruA)
            ->get(route('iot.index'))
            ->assertOk()
            ->assertSee('Tidak Ada Sesi Praktikum Aktif Saat Ini')
            ->assertDontSee('BITANIC-TK-01');

        $this->actingAs($this->guruA)
            ->getJson(route('iot.live'))
            ->assertOk()
            ->assertJson([
                'has_device' => false,
                'blocked_by_schedule' => true,
            ]);

        $this->actingAs($this->guruA)
            ->get(route('iot.index', ['device_id' => $this->device1->id]))
            ->assertOk()
            ->assertSee('Jadwal Praktikum Sudah Habis')
            ->assertDontSee('Streaming Modbus Aktif');

        $this->actingAs($this->guruA)
            ->getJson(route('iot.live', ['device_id' => $this->device1->id]))
            ->assertForbidden();
    }

    public function test_guru_can_only_monitor_device_with_active_schedule_for_own_classroom(): void
    {
        $nowWib = Carbon::now('Asia/Jakarta');

        // Active schedule right now for Guru A on device1
        ActivitySchedule::create([
            'school_id' => $this->school->id,
            'classroom_id' => $this->classA->id,
            'device_id' => $this->device1->id,
            'title' => 'Sesi Aktif Kelas A',
            'activity_date' => $nowWib->toDateString(),
            'start_time' => $nowWib->copy()->subMinutes(15)->format('H:i:s'),
            'end_time' => $nowWib->copy()->addMinutes(45)->format('H:i:s'),
        ]);

        // Active schedule right now for Guru B on device2
        ActivitySchedule::create([
            'school_id' => $this->school->id,
            'classroom_id' => $this->classB->id,
            'device_id' => $this->device2->id,
            'title' => 'Sesi Aktif Kelas B',
            'activity_date' => $nowWib->toDateString(),
            'start_time' => $nowWib->copy()->subMinutes(15)->format('H:i:s'),
            'end_time' => $nowWib->copy()->addMinutes(45)->format('H:i:s'),
        ]);

        $this->actingAs($this->guruA)
            ->get(route('iot.index'))
            ->assertOk()
            ->assertSee('BITANIC-TK-01')
            ->assertDontSee('BITANIC-TK-02');

        $this->actingAs($this->guruA)
            ->getJson(route('iot.live', ['device_id' => $this->device1->id]))
            ->assertOk()
            ->assertJson(['has_device' => true]);

        // Guru A cannot peek at Guru B's active device2
        $this->actingAs($this->guruA)
            ->get(route('iot.index', ['device_id' => $this->device2->id]))
            ->assertOk()
            ->assertSee('Jadwal Praktikum Sudah Habis')
            ->assertDontSee('Streaming Modbus Aktif');

        $this->actingAs($this->guruA)
            ->getJson(route('iot.live', ['device_id' => $this->device2->id]))
            ->assertForbidden();
    }

    public function test_monitoring_renders_trends_threshold_source_and_chart_shortcut(): void
    {
        $nowWib = Carbon::now('Asia/Jakarta');

        ActivitySchedule::create([
            'school_id' => $this->school->id,
            'classroom_id' => $this->classA->id,
            'device_id' => $this->device1->id,
            'title' => 'Sesi Praktikum Tren',
            'activity_date' => $nowWib->toDateString(),
            'start_time' => $nowWib->copy()->subMinutes(15)->format('H:i:s'),
            'end_time' => $nowWib->copy()->addMinutes(45)->format('H:i:s'),
        ]);

        TelemetryReading::create([
            'device_id' => $this->device1->id,
            'ph' => 6.2,
            'humidity' => 55.0,
            'ec' => 1100,
            'temperature' => 26.0,
            'nitrogen' => 120,
            'phosphorus' => 60,
            'potassium' => 140,
            'provenance' => 'hardware',
            'recorded_at' => now()->subMinutes(5),
        ]);

        TelemetryReading::create([
            'device_id' => $this->device1->id,
            'ph' => 6.6,
            'humidity' => 50.0,
            'ec' => 1100,
            'temperature' => 26.0,
            'nitrogen' => 135,
            'phosphorus' => 60,
            'potassium' => 130,
            'provenance' => 'hardware',
            'recorded_at' => now()->subMinutes(1),
        ]);

        $this->actingAs($this->guruA)
            ->get(route('iot.index', ['device_id' => $this->device1->id]))
            ->assertOk()
            ->assertSee('Acuan:')
            ->assertSee('Lihat tren')
            ->assertSee('▲ +0.4')
            ->assertSee('▼ -5.0%')
            ->assertSee('• Stabil')
            ->assertSee('telemetry-trend-section');

        $this->actingAs($this->guruA)
            ->getJson(route('iot.live', ['device_id' => $this->device1->id]))
            ->assertOk()
            ->assertJsonPath('trends.ph.direction', 'up')
            ->assertJsonPath('trends.ph.label', '▲ +0.4')
            ->assertJsonPath('trends.humidity.direction', 'down')
            ->assertJsonPath('trends.humidity.label', '▼ -5.0%')
            ->assertJsonPath('trends.ec.direction', 'flat')
            ->assertJsonPath('trends.ec.label', '• Stabil');
    }
}
