<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportsAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_report_applies_date_and_status_filters(): void
    {
        config(['printing.grade' => 'basic']);
        $user = $this->createOwner();
        $customerId = DB::table('customers')->insertGetId([
            'name' => 'Pelanggan Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Order::create([
            'customer_id' => $customerId,
            'order_number' => 'ORD-UJI-01',
            'order_date' => '2026-12-10',
            'total_amount' => 100000,
            'order_status' => 'received',
            'created_by' => $user->id,
        ]);
        Order::create([
            'customer_id' => $customerId,
            'order_number' => 'ORD-UJI-02',
            'order_date' => '2026-12-11',
            'total_amount' => 200000,
            'order_status' => 'cancelled',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('reports.index', [
            'type' => 'transactions',
            'date_from' => '2026-12-10',
            'date_to' => '2026-12-10',
        ]));

        $response->assertOk()
            ->assertSee('ORD-UJI-01')
            ->assertDontSee('ORD-UJI-02')
            ->assertSee('Pelanggan Uji');
    }

    public function test_invoice_report_is_unavailable_in_basic_grade(): void
    {
        config(['printing.grade' => 'basic']);
        $user = $this->createOwner();

        $this->actingAs($user)
            ->get(route('reports.index', ['type' => 'invoices']))
            ->assertForbidden();
    }

    public function test_invoice_report_shows_the_remaining_valid_balance(): void
    {
        config(['printing.grade' => 'standard']);
        $user = $this->createOwner();
        $order = $this->createOrder($user, 'ORD-INVOICE-01', '2026-12-10', 'received');
        $invoice = Invoice::create([
            'order_id' => $order->id,
            'invoice_number' => 'INV-OPEN-01',
            'invoice_date' => '2026-12-10',
            'due_date' => '2026-12-20',
            'total_amount' => 100000,
            'payment_status' => 'partial',
        ]);
        Payment::create([
            'invoice_id' => $invoice->id,
            'payment_date' => '2026-12-12',
            'amount' => 30000,
            'payment_method' => 'cash',
            'status' => 'valid',
        ]);

        $this->actingAs($user)
            ->get(route('reports.index', ['type' => 'invoices']))
            ->assertOk()
            ->assertSee('INV-OPEN-01')
            ->assertSee('Sisa Rp 70.000')
            ->assertSee('Rp 70.000');
    }

    public function test_payment_report_excludes_cancelled_payments_by_default(): void
    {
        config(['printing.grade' => 'basic']);
        $user = $this->createOwner();
        $order = $this->createOrder($user, 'ORD-PAYMENT-01', '2026-12-10', 'received');
        $invoice = Invoice::create([
            'order_id' => $order->id,
            'invoice_number' => 'INV-PAYMENT-01',
            'invoice_date' => '2026-12-10',
            'total_amount' => 100000,
            'payment_status' => 'partial',
        ]);
        Payment::create([
            'invoice_id' => $invoice->id,
            'payment_date' => '2026-12-11',
            'amount' => 30000,
            'payment_method' => 'cash',
            'status' => 'valid',
        ]);
        Payment::create([
            'invoice_id' => $invoice->id,
            'payment_date' => '2026-12-12',
            'amount' => 10000,
            'payment_method' => 'transfer',
            'status' => 'cancelled',
        ]);

        $this->actingAs($user)
            ->get(route('reports.index', ['type' => 'payments']))
            ->assertOk()
            ->assertSee('Cash')
            ->assertDontSee('Transfer')
            ->assertSee('Rp 30.000');
    }

    public function test_production_report_is_only_available_in_premium_grade(): void
    {
        config(['printing.grade' => 'standard']);
        $user = $this->createOwner();

        $this->actingAs($user)
            ->get(route('reports.index', ['type' => 'production']))
            ->assertForbidden();
    }

    public function test_transaction_report_can_be_exported_as_pdf(): void
    {
        config(['printing.grade' => 'basic']);
        $user = $this->createOwner();

        $this->actingAs($user)
            ->get(route('reports.export', ['type' => 'transactions']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_owner_can_update_company_profile(): void
    {
        config(['printing.grade' => 'basic']);
        $user = $this->createOwner();
        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Profil Perusahaan');

        $this->post(route('settings.company.update'), [
            'company_name' => 'Inkora Uji',
            'email' => 'usaha@example.test',
            'phone' => '08123456789',
            'address' => 'Jalan Uji 1',
            'invoice_footer_note' => 'Terima kasih.',
        ])->assertRedirect();

        $this->assertDatabaseHas('company_settings', [
            'company_name' => 'Inkora Uji',
            'email' => 'usaha@example.test',
        ]);
    }

    public function test_owner_can_save_notification_schedule_in_standard_grade(): void
    {
        config(['printing.grade' => 'standard']);
        $user = $this->createOwner();

        $this->actingAs($user)
            ->post(route('settings.notifications.store'), [
                'channel' => 'whatsapp',
                'reminder_days' => 3,
                'message_template' => 'Tagihan {no_invoice} segera jatuh tempo.',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reminder_settings', [
            'channel' => 'whatsapp',
            'reminder_days' => 3,
            'is_active' => true,
        ]);
    }

    private function createOwner(): User
    {
        return User::create([
            'name' => 'Owner Uji',
            'email' => 'owner@example.test',
            'password' => 'password',
            'role' => 'owner',
            'is_active' => true,
        ]);
    }

    private function createOrder(User $user, string $number, string $date, string $status): Order
    {
        $customerId = DB::table('customers')->insertGetId([
            'name' => 'Pelanggan Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Order::create([
            'customer_id' => $customerId,
            'order_number' => $number,
            'order_date' => $date,
            'total_amount' => 100000,
            'order_status' => $status,
            'created_by' => $user->id,
        ]);
    }
}
