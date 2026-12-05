<?php

namespace Tests\Feature;

use App\Models\OutboundLead;
use App\Models\OutboundLeadActivity;
use App\Models\OutboundSale;
use App\Models\SellerMonthlyTarget;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AdminRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesCrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdminRoleSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_sales_manager_can_access_team_crm_but_not_admin_dashboard(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('sales-manager');
        $seller = $this->seller('seller-a@example.test');

        $this->post(route('admin.login.store'), [
            'email' => $manager->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.sales-performance.index'));
        $this->assertAuthenticatedAs($manager);

        $this->actingAs($manager)
            ->get(route('admin.sales-performance.index'))
            ->assertOk()
            ->assertSee($seller->name);
        $this->get(route('admin.outbound-leads.index'))->assertOk();
        $this->get(route('admin.dashboard'))->assertForbidden();

        $this->post(route('admin.outbound-leads.store'), $this->leadData('700000001'))
            ->assertRedirect();
        $lead = OutboundLead::firstOrFail();
        $this->assertSame($seller->id, $lead->owner_id);

        $otherSeller = $this->seller('seller-b@example.test');
        $this->put(route('admin.outbound-leads.update', $lead), [
            ...$this->leadData('700000001'),
            'owner_id' => $otherSeller->id,
        ])->assertRedirect();
        $this->assertSame($otherSeller->id, $lead->fresh()->owner_id);
        $this->delete(route('admin.outbound-leads.destroy', $lead))->assertForbidden();
    }

    public function test_manager_assignment_is_round_robin_and_duplicate_phone_is_blocked(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('sales-manager');
        $first = $this->seller('first@example.test');
        $second = $this->seller('second@example.test');

        $this->actingAs($manager);
        foreach (['700000011', '700000012', '700000013'] as $phone) {
            $this->post(route('admin.outbound-leads.store'), $this->leadData($phone))->assertRedirect();
        }

        $this->assertSame(
            [$first->id, $second->id, $first->id],
            OutboundLead::query()->orderBy('id')->pluck('owner_id')->all(),
        );
        $this->assertDatabaseCount('outbound_lead_assignments', 3);
        $this->post(route('admin.outbound-leads.bulk'), [
            'lead_ids' => [OutboundLead::firstOrFail()->id],
            'recycle' => 1,
        ])->assertRedirect();
        $this->assertSame($second->id, OutboundLead::firstOrFail()->owner_id);
        $this->assertDatabaseCount('outbound_lead_assignments', 4);

        $caller = $this->actingAs($first);
        $caller->post(route('admin.outbound-leads.store'), $this->leadData('700000099'))
            ->assertRedirect();
        $caller->post(route('admin.outbound-leads.store'), $this->leadData('700-000-099'))
            ->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('outbound_leads', 4);
    }

    public function test_sales_metrics_use_collected_net_revenue_refunds_commission_and_configured_weights(): void
    {
        Carbon::setTestNow('2026-12-05 10:00:00');
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('sales-manager');
        $seller = $this->seller('metrics@example.test');
        $seller->update(['commission_rate_basis_points' => 1000]);
        $this->actingAs($manager);

        $this->post(route('admin.outbound-leads.store'), $this->leadData('700000021'))
            ->assertRedirect();
        $lead = OutboundLead::firstOrFail();

        $activity = function (string $outcome, string $occurredAt, ?string $followUpAt = null) use ($seller, $lead): void {
            $this->actingAs($seller)->post(route('admin.outbound-leads.activities.store', $lead), [
                'type' => 'call',
                'outcome' => $outcome,
                'notes' => 'CRM activity',
                'duration_minutes' => 3,
                'occurred_at' => $occurredAt,
                'follow_up_due_at' => $followUpAt,
            ])->assertRedirect();
        };
        $activity('no-answer', '2026-12-05 10:05:00', '2026-12-06 10:05:00');
        $activity('connected', '2026-12-06 10:05:00');
        $activity('no-answer', '2026-12-06 11:00:00');
        $activity('qualified', '2026-12-06 11:30:00');

        $this->actingAs($manager)->post(route('admin.outbound-leads.sales.store', $lead), [
            'name' => 'Automation package',
            'contract_value' => '1000.00',
            'direct_cost' => '20.00',
        ])->assertRedirect();
        $sale = OutboundSale::firstOrFail();
        $this->actingAs($seller)->put(route('admin.outbound-sales.update', $sale), [
            'status' => 'won',
        ])->assertSessionHasErrors('status');
        $this->actingAs($manager)->put(route('admin.outbound-sales.update', $sale), [
            'status' => 'won',
        ])->assertRedirect();

        $this->post(route('admin.outbound-sales.transactions.store', $sale), [
            'type' => 'payment',
            'amount' => '1000.00',
            'transaction_date' => '2026-12-06',
            'reference' => 'INV-100',
        ])->assertRedirect();
        $this->post(route('admin.outbound-sales.transactions.store', $sale), [
            'type' => 'refund',
            'amount' => '100.00',
            'transaction_date' => '2026-12-06',
            'reference' => 'RF-100',
        ])->assertRedirect();
        $this->post(route('admin.outbound-sales.transactions.store', $sale), [
            'type' => 'refund',
            'amount' => '1000.00',
            'transaction_date' => '2026-12-06',
        ])->assertSessionHasErrors('amount');

        $this->actingAs($manager)->put(route('admin.sales-performance.target', $seller), [
            'month' => '2026-12',
            'calls_target' => 100,
            'connections_target' => 20,
            'qualified_target' => 1,
            'sales_target' => 2,
            'net_revenue_target' => '2000.00',
            'follow_up_target_percent' => 100,
            'weight_sales' => 40,
            'weight_revenue' => 40,
            'weight_qualified' => 15,
            'weight_follow_up' => 5,
            'commission_rate' => '10.00',
        ])->assertRedirect();

        $target = SellerMonthlyTarget::firstOrFail();
        $this->assertSame(200000, $target->net_revenue_target_cents);
        $this->assertSame(1000, $seller->fresh()->commission_rate_basis_points);
        $this->assertSame(1, OutboundLeadActivity::where('lead_id', $lead->id)->whereNotNull('follow_up_due_at')->whereNotNull('completed_at')->count());
        $this->assertDatabaseHas('outbound_lead_activities', [
            'lead_id' => $lead->id,
            'outcome' => 'qualified',
        ]);
        $reportResponse = $this->get(route('admin.sales-performance.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('58%')
            ->assertSee('€900.00')
            ->assertSee('€90.00')
            ->assertSee('€790.00');
        $reportResponse->assertViewHas('reports', function ($reports): bool {
            $report = $reports->first();

            $this->assertSame(4, $report['calls']);
            $this->assertSame(2, $report['connections']);
            $this->assertSame(1, $report['qualified']);
            $this->assertSame(1, $report['sales']);
            $this->assertSame(100.0, round($report['conversion_rate'], 1));
            $this->assertSame(100000, $report['average_deal_cents']);
            $this->assertSame(22500, $report['revenue_per_call_cents']);
            $this->assertSame(100.0, round($report['follow_up_rate'], 1));
            $this->assertSame(1, $report['follow_ups_due']);
            $this->assertSame(1, $report['follow_ups_completed']);
            $this->assertSame(5, $report['average_response_minutes']);
            $this->assertSame(58, $report['score']);

            return true;
        });

        $this->put(route('admin.sales-performance.target', $seller), [
            'month' => '2026-12',
            'calls_target' => 100,
            'connections_target' => 20,
            'qualified_target' => 1,
            'sales_target' => 2,
            'net_revenue_target' => '2000.00',
            'follow_up_target_percent' => 100,
            'weight_sales' => 40,
            'weight_revenue' => 30,
            'weight_qualified' => 15,
            'weight_follow_up' => 5,
            'commission_rate' => '10.00',
        ])->assertSessionHasErrors('weight_sales');
    }

    private function seller(string $email): User
    {
        $seller = User::factory()->create(['email' => $email, 'is_active' => true]);
        $seller->assignRole('cold-caller');

        return $seller;
    }

    private function leadData(string $phone): array
    {
        return [
            'contact_name' => 'Alex Smith',
            'organization' => 'Example Company',
            'phone' => $phone,
            'email' => null,
            'country' => 'Spain',
            'city' => 'Madrid',
            'source' => 'cold-list',
            'status' => 'new',
            'call_notes' => 'Initial lead note',
        ];
    }
}
