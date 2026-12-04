<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Depot;
use App\Models\HrAttendanceRecord;
use App\Models\HrPayrollProfile;
use App\Models\User;
use App\Services\Hr\HrPortalService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-05-29 09:30:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_chef_stock_only_sees_his_depot_and_rh_receives_attendance_alerts(): void
    {
        $chef = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
        ]);

        $rh = User::factory()->create([
            'role' => 'rh',
            'status' => 'active',
        ]);

        $otherRh = User::factory()->create([
            'role' => 'financier',
            'status' => 'active',
        ]);

        $managedDepot = Depot::create([
            'name' => 'Depot Tunis Centre',
            'code' => 'DTC',
            'status' => 'active',
            'responsible_user_id' => $chef->id,
        ]);

        $otherDepot = Depot::create([
            'name' => 'Depot Ariana',
            'code' => 'DAR',
            'status' => 'active',
        ]);

        $driverManaged = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'phone' => '22110011',
            'address' => 'Rue de Tunis',
        ]);

        $driverOutside = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'phone' => '22990099',
            'address' => 'Rue d Ariana',
        ]);

        $driverManaged->depots()->attach($managedDepot->id);
        $driverOutside->depots()->attach($otherDepot->id);

        $this->actingAs($chef)
            ->get(route('admin.depot-attendance.today', [
                'depot_id' => $managedDepot->id,
                'date' => '2026-05-29',
            ]))
            ->assertOk()
            ->assertSee($driverManaged->name)
            ->assertDontSee($driverOutside->name);

        $this->actingAs($chef)
            ->post(route('admin.depot-attendance.submit'), [
                'depot_id' => $managedDepot->id,
                'attendance_date' => '2026-05-29',
                'entries' => [
                    [
                        'user_id' => $driverManaged->id,
                        'status' => 'absent',
                        'scheduled_start_at' => '08:00',
                        'check_in_at' => null,
                        'check_out_at' => null,
                        'late_minutes' => 0,
                        'notes' => 'Absence non justifiee',
                    ],
                ],
            ])
            ->assertRedirect();

        $record = HrAttendanceRecord::firstOrFail();

        $this->assertSame($managedDepot->id, $record->depot_id);
        $this->assertSame('absent', $record->status);
        $this->assertSame('submitted', $record->workflow_status);

        $notifications = AdminNotification::query()
            ->where('type', 'attendance_absence')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $notifications);
        $this->assertStringContainsString($driverManaged->name, $notifications[0]->message);
        $this->assertStringContainsString($driverManaged->phone, $notifications[0]->message);
        $this->assertStringContainsString($driverManaged->address, $notifications[0]->message);
        $this->assertStringContainsString('29/05/2026', $notifications[0]->message);

        $this->actingAs($rh)
            ->get(route('hr.attendance.index', [
                'date' => '2026-05-29',
                'depot_id' => $managedDepot->id,
            ]))
            ->assertOk()
            ->assertSee($driverManaged->name)
            ->assertSee('Absent');

        $this->actingAs($rh)
            ->post(route('hr.attendance.validate'), [
                'attendance_date' => '2026-05-29',
                'depot_id' => $managedDepot->id,
            ])
            ->assertRedirect();

        $this->assertSame('validated', $record->fresh()->workflow_status);
        $this->assertSame($rh->id, $record->fresh()->validated_by);

        $this->actingAs($otherRh)
            ->getJson(route('hr.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);
    }

    public function test_admin_can_open_presence_and_history_without_entering_responsible_profile(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $depot = Depot::create([
            'name' => 'Depot Centre',
            'code' => 'DPC',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.depot-attendance.today', [
                'depot_id' => $depot->id,
                'date' => '2026-05-29',
            ]))
            ->assertOk()
            ->assertSee('Vue admin centralisee')
            ->assertSee('Depot Centre');

        $this->actingAs($admin)
            ->get(route('admin.depot-attendance.history', [
                'depot_id' => $depot->id,
            ]))
            ->assertOk()
            ->assertSee('L administration consulte ici l historique complet');
    }

    public function test_payroll_uses_submitted_attendance_absence_for_real_absence_days(): void
    {
        $hr = User::factory()->create([
            'role' => 'rh',
            'status' => 'active',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'net_salary' => 1000,
        ]);

        $depot = Depot::create([
            'name' => 'Depot Sousse',
            'code' => 'DSS',
            'status' => 'active',
        ]);

        $driver->depots()->attach($depot->id);

        HrPayrollProfile::create([
            'user_id' => $driver->id,
            'base_salary' => 1000,
            'transport_allowance' => 0,
            'attendance_bonus' => 0,
            'meal_allowance' => 0,
            'phone_allowance' => 0,
            'performance_bonus' => 0,
            'monthly_leave_accrual_rate' => 1.75,
            'delivery_rate' => 0,
            'delivery_target' => 0,
            'target_bonus' => 0,
            'fuel_allowance_per_km' => 0,
            'return_penalty_rate' => 0,
            'payment_mode' => 'virement',
        ]);

        HrAttendanceRecord::create([
            'user_id' => $driver->id,
            'depot_id' => $depot->id,
            'attendance_date' => '2026-05-04',
            'status' => 'absent',
            'workflow_status' => 'submitted',
            'scheduled_start_at' => '08:00',
            'late_minutes' => 0,
            'marked_by' => $hr->id,
            'submitted_to_rh_at' => now(),
        ]);

        $this->actingAs($hr);

        $slip = app(HrPortalService::class)->generatePayrollSlip([
            'user_id' => $driver->id,
            'period_month' => '2026-05',
        ]);

        $this->assertEquals(1.0, (float) $slip->absence_days);
        $this->assertGreaterThan(0, (float) $slip->presence_days);
        $this->assertLessThan(1000.0, (float) $slip->gross_salary);
    }
}
