<?php

namespace Tests\Feature;

use App\Models\HrEmployeeContract;
use App\Models\HrLeaveBalance;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollAdjustment;
use App\Models\HrPayrollPeriod;
use App\Models\HrPayrollProfile;
use App\Models\HrPayrollSlip;
use App\Models\Order;
use App\Models\Runsheet;
use App\Models\User;
use App\Services\Hr\HrPortalService;
use App\Services\Integrations\IntegrationCatalogService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-05-28 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_hr_routes_render_all_real_pages(): void
    {
        $hr = User::factory()->create([
            'role' => 'rh',
            'status' => 'active',
        ]);

        $employee = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'net_salary' => 1000,
        ]);

        $this->actingAs($hr)->get(route('hr.dashboard'))->assertOk()->assertSeeText('Centre RH & finance');
        $this->actingAs($hr)->get(route('hr.employees.index'))->assertOk()->assertSee('Employes internes');
        $this->actingAs($hr)->get(route('hr.managers.index'))->assertOk()->assertSee('Managers internes');
        $this->actingAs($hr)->get(route('hr.organigram.index'))->assertOk()->assertSee('Organigramme interne');
        $this->actingAs($hr)->get(route('hr.contracts.index'))->assertOk()->assertSee('Contrats collaborateurs');
        $this->actingAs($hr)->get(route('hr.documents.index'))->assertOk()->assertSee('Pieces chauffeur');
        $this->actingAs($hr)->get(route('hr.payroll.index'))->assertOk()->assertSeeText('Gestion de la paie');
        $this->actingAs($hr)->get(route('hr.payroll.slips.index'))->assertOk()->assertSeeText('Bulletins de paie');
        $this->actingAs($hr)->get(route('hr.payroll.adjustments.index'))->assertOk()->assertSeeText('Mouvements RH');
        $this->actingAs($hr)->get(route('hr.payroll.exports'))->assertOk()->assertSeeText('Exports & cloture');
        $this->actingAs($hr)->get(route('hr.payroll.legal'))->assertOk()->assertSeeText('Règles paie');
        $this->actingAs($hr)->get(route('hr.attendance.index'))->assertOk()->assertSeeText('Presences & retards');
        $this->actingAs($hr)->get(route('hr.attendance.history'))->assertOk()->assertSeeText('Historique complet presence');
        $this->actingAs($hr)->get(route('hr.payroll.employee.show', $employee))->assertOk()->assertSeeText('Fiche paie employe');
        $this->actingAs($hr)->get(route('hr.leaves.create'))->assertOk()->assertSeeText('Conge RH reel');
        $this->actingAs($hr)->get(route('hr.leaves.index'))->assertOk()->assertSeeText('Historique conges & absences');
    }

    public function test_annual_leave_uses_real_working_days_and_balance(): void
    {
        $hr = User::factory()->create([
            'role' => 'rh',
            'status' => 'active',
        ]);

        $employee = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'activated_at' => '2026-01-05 08:00:00',
            'created_at' => '2026-01-05 08:00:00',
        ]);

        HrEmployeeContract::create([
            'user_id' => $employee->id,
            'contract_type' => 'cdi',
            'status' => 'active',
            'start_date' => '2026-01-05',
            'salary_amount' => 900,
        ]);

        HrPayrollProfile::create([
            'user_id' => $employee->id,
            'base_salary' => 800,
            'transport_allowance' => 0,
            'attendance_bonus' => 0,
            'monthly_leave_accrual_rate' => 1.75,
            'delivery_rate' => 0,
            'payment_mode' => 'virement',
        ]);

        $this->actingAs($hr)->post(route('hr.leaves.store'), [
            'user_id' => $employee->id,
            'type' => 'annual',
            'status' => 'approved',
            'start_date' => '2026-05-25',
            'end_date' => '2026-05-31',
            'half_day' => 0,
            'reason' => 'Repos annuel',
        ])->assertRedirect(route('hr.leaves.index'));

        $leave = HrLeaveRequest::firstOrFail();
        $balance = HrLeaveBalance::where('user_id', $employee->id)->where('year', 2026)->firstOrFail();

        $this->assertSame('annual', $leave->type);
        $this->assertEquals(7.0, (float) $leave->days_count);
        $this->assertEquals(6.0, (float) $leave->working_days_count);
        $this->assertEquals(6.0, (float) $leave->deducted_days_count);
        $this->assertEquals(8.75, (float) $balance->acquired_days);
        $this->assertEquals(6.0, (float) $balance->used_days);
        $this->assertEquals(2.75, (float) $balance->remaining_days);
    }

    public function test_leave_rejects_external_accounts_and_overlap(): void
    {
        $hr = User::factory()->create([
            'role' => 'rh',
            'status' => 'active',
        ]);

        $external = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
        ]);

        $employee = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'activated_at' => '2026-01-05 08:00:00',
            'created_at' => '2026-01-05 08:00:00',
        ]);

        HrEmployeeContract::create([
            'user_id' => $employee->id,
            'contract_type' => 'cdi',
            'status' => 'active',
            'start_date' => '2026-01-05',
            'salary_amount' => 900,
        ]);

        HrPayrollProfile::create([
            'user_id' => $employee->id,
            'base_salary' => 800,
            'transport_allowance' => 0,
            'attendance_bonus' => 0,
            'monthly_leave_accrual_rate' => 1.75,
            'delivery_rate' => 0,
            'payment_mode' => 'virement',
        ]);

        $this->actingAs($hr)
            ->from(route('hr.leaves.create'))
            ->post(route('hr.leaves.store'), [
                'user_id' => $external->id,
                'type' => 'annual',
                'status' => 'pending',
                'start_date' => '2026-05-25',
                'end_date' => '2026-05-26',
                'half_day' => 0,
                'reason' => 'Test refus',
            ])
            ->assertSessionHasErrors('user_id');

        HrLeaveRequest::create([
            'user_id' => $employee->id,
            'type' => 'annual',
            'status' => 'approved',
            'start_date' => '2026-05-25',
            'end_date' => '2026-05-26',
            'days_count' => 2,
            'working_days_count' => 2,
            'deducted_days_count' => 2,
            'coefficient' => 1.75,
            'reason' => 'Absence existante',
        ]);

        $this->actingAs($hr)
            ->from(route('hr.leaves.create'))
            ->post(route('hr.leaves.store'), [
                'user_id' => $employee->id,
                'type' => 'annual',
                'status' => 'pending',
                'start_date' => '2026-05-26',
                'end_date' => '2026-05-27',
                'half_day' => 0,
                'reason' => 'Chevauchement',
            ])
            ->assertSessionHasErrors('start_date');
    }

    public function test_payroll_adjustments_and_slip_payment_workflow_are_real(): void
    {
        $hr = User::factory()->create([
            'role' => 'rh',
            'status' => 'active',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'net_salary' => 1000,
            'delivered_rate' => 5,
        ]);

        HrPayrollProfile::create([
            'user_id' => $driver->id,
            'base_salary' => 800,
            'transport_allowance' => 40,
            'attendance_bonus' => 30,
            'meal_allowance' => 0,
            'phone_allowance' => 0,
            'performance_bonus' => 0,
            'monthly_leave_accrual_rate' => 1.75,
            'delivery_rate' => 5,
            'delivery_target' => 0,
            'target_bonus' => 0,
            'fuel_allowance_per_km' => 0,
            'return_penalty_rate' => 0,
            'payment_mode' => 'virement',
        ]);

        $order = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_DELIVERED,
        ]);

        $runsheet = Runsheet::create([
            'status' => 'closed',
            'driver_id' => $driver->id,
            'opened_by' => $hr->id,
            'closed_by' => $hr->id,
            'opened_at' => '2026-05-20 08:00:00',
            'closed_at' => '2026-05-20 18:00:00',
        ]);
        $runsheet->orders()->attach($order);

        HrPayrollAdjustment::create([
            'user_id' => $driver->id,
            'type' => 'loan',
            'label' => 'Pret vehicule',
            'amount' => 300,
            'remaining_amount' => 300,
            'monthly_deduction' => 100,
            'status' => 'open',
            'effective_date' => '2026-05-01',
        ]);

        HrPayrollAdjustment::create([
            'user_id' => $driver->id,
            'type' => 'penalty',
            'label' => 'Penalite GPS',
            'amount' => 20,
            'remaining_amount' => 20,
            'status' => 'open',
            'effective_date' => '2026-05-02',
        ]);

        HrPayrollAdjustment::create([
            'user_id' => $driver->id,
            'type' => 'bonus',
            'label' => 'Prime qualite',
            'amount' => 50,
            'remaining_amount' => 50,
            'status' => 'open',
            'effective_date' => '2026-05-03',
        ]);

        $this->actingAs($hr);

        $service = app(HrPortalService::class);
        $slip = $service->generatePayrollSlip([
            'user_id' => $driver->id,
            'period_month' => '2026-05',
        ]);

        $this->assertEquals(5.0, (float) $slip->delivery_bonus);
        $this->assertEquals(925.0, (float) $slip->gross_salary);
        $this->assertEquals(84.91, (float) $slip->cnss_employee_amount);
        $this->assertEquals(88.25, (float) $slip->irpp_amount);
        $this->assertEquals(631.84, (float) $slip->net_salary);
        $this->assertSame('calculated', $slip->status);
        $this->assertCount(3, $slip->adjustments_breakdown ?? []);

        $service->transitionPayrollSlipStatus($slip, 'verified_hr');
        $service->transitionPayrollSlipStatus($slip->fresh(), 'validated_direction');
        $service->transitionPayrollSlipStatus($slip->fresh(), 'paid');

        $loan = HrPayrollAdjustment::where('label', 'Pret vehicule')->firstOrFail();
        $penalty = HrPayrollAdjustment::where('label', 'Penalite GPS')->firstOrFail();
        $bonus = HrPayrollAdjustment::where('label', 'Prime qualite')->firstOrFail();

        $this->assertSame('paid', $slip->fresh()->status);
        $this->assertEquals(200.0, (float) $loan->fresh()->remaining_amount);
        $this->assertSame('open', $loan->fresh()->status);
        $this->assertEquals(0.0, (float) $penalty->fresh()->remaining_amount);
        $this->assertSame('closed', $penalty->fresh()->status);
        $this->assertEquals(0.0, (float) $bonus->fresh()->remaining_amount);
        $this->assertSame('closed', $bonus->fresh()->status);
    }

    public function test_payroll_period_can_be_configured_and_closed(): void
    {
        $hr = User::factory()->create([
            'role' => 'rh',
            'status' => 'active',
        ]);

        $employee = User::factory()->create([
            'role' => 'financier',
            'status' => 'active',
            'net_salary' => 1500,
            'is_head_of_family' => true,
            'children_count' => 2,
        ]);

        HrPayrollProfile::create([
            'user_id' => $employee->id,
            'base_salary' => 1700,
            'transport_allowance' => 120,
            'attendance_bonus' => 80,
            'meal_allowance' => 70,
            'phone_allowance' => 30,
            'performance_bonus' => 55,
            'monthly_leave_accrual_rate' => 1.75,
            'delivery_rate' => 0,
            'delivery_target' => 0,
            'target_bonus' => 0,
            'fuel_allowance_per_km' => 0,
            'return_penalty_rate' => 0,
            'payment_mode' => 'virement',
        ]);

        $this->actingAs($hr);

        $service = app(HrPortalService::class);
        $service->updatePayrollPeriodSettings([
            'period_month' => '2026-05',
            'cnss_employee_rate' => 9.18,
            'cnss_employer_rate' => 16.57,
            'professional_expense_rate' => 10,
            'professional_expense_cap_annual' => 2000,
            'family_head_deduction_annual' => 300,
            'child_deduction_annual' => 100,
            'max_children_deduction' => 4,
            'irpp_brackets_json' => json_encode([
                ['up_to' => 5000, 'rate' => 0],
                ['up_to' => 10000, 'rate' => 26],
                ['up_to' => 20000, 'rate' => 28],
                ['up_to' => 30000, 'rate' => 32],
                ['up_to' => 50000, 'rate' => 35],
                ['up_to' => null, 'rate' => 40],
            ]),
        ]);

        $slip = $service->generatePayrollSlip([
            'user_id' => $employee->id,
            'period_month' => '2026-05',
        ]);

        $service->transitionPayrollSlipStatus($slip, 'verified_hr');
        $service->transitionPayrollSlipStatus($slip->fresh(), 'validated_direction');

        $service->closePayrollPeriod('2026-05');

        $period = HrPayrollPeriod::firstOrFail();

        $this->assertSame('closed', $period->status);

        try {
            $service->storePayrollAdjustment([
                'user_id' => $employee->id,
                'type' => 'advance',
                'label' => 'Avance hors periode',
                'amount' => 100,
                'effective_date' => '2026-05-15',
            ]);

            $this->fail('La periode cloturee doit bloquer les mouvements RH.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('period_month', $exception->errors());
        }
    }
}
