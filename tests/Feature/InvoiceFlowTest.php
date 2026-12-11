<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_update_accept_and_generate_invoice_pdf(): void
    {
        $customer = Customer::create([
            'name' => 'Test Client',
            'phone' => '03001234567',
            'cnic' => '12345-1234567-1',
            'address' => 'Test Address',
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'event_date' => '2026-12-20',
            'event_type' => 'Wedding Reception',
            'session_time' => '7:00 PM - 10:00 PM',
            'hall' => 'Crystal Hall',
            'guest_count' => 40,
            'booking_reference' => 'BK-001',
            'payment_mode' => 'Cash',
            'discount_mode' => 'amount',
            'discount_value' => 200,
            'tax_percent' => 10,
            'service_charge_mode' => 'amount',
            'service_charge_value' => 400,
            'advance_paid' => 5000,
            'terms' => 'Full balance before commencement.',
            'notes' => 'Client notes',
            'lines' => [
                [
                    'description' => 'Catering & Banquet Menu',
                    'billing_mode' => 'per_guest',
                    'quantity' => 1,
                    'guests' => 40,
                    'rate' => 1000,
                ],
                [
                    'description' => 'Stage Decor',
                    'billing_mode' => 'per_qty',
                    'quantity' => 1,
                    'guests' => null,
                    'rate' => 5000,
                ],
            ],
        ];

        $createResponse = $this->post(route('invoices.store'), $payload);

        $invoice = Invoice::with('lines')->firstOrFail();
        $createResponse->assertRedirect(route('invoices.edit', $invoice));
        $this->assertSame('draft', $invoice->status);
        $this->assertStringStartsWith('QZ-'.now()->format('Y').'-', $invoice->invoice_number);
        $this->assertCount(2, $invoice->lines);
        $this->assertSame('45000.00', $invoice->subtotal);
        $this->assertSame('4520.00', $invoice->tax);
        $this->assertSame('49720.00', $invoice->grand_total);
        $this->assertSame('44720.00', $invoice->balance_due);

        $payload['discount_value'] = 100;
        $payload['guest_count'] = 50;
        $payload['lines'][0]['guests'] = 50;

        $this->put(route('invoices.update', $invoice), $payload)
            ->assertRedirect(route('invoices.edit', $invoice));

        $invoice->refresh()->load('lines');
        $this->assertSame('50000.00', $invoice->lines->first()->amount);

        $this->post(route('invoices.accept', $invoice))
            ->assertRedirect();

        $invoice->refresh();
        $this->assertSame('accepted', $invoice->status);
        $this->assertNotNull($invoice->accepted_at);

        $this->from(route('invoices.show', $invoice))
            ->put(route('invoices.update', $invoice), $payload)
            ->assertForbidden();

        $this->get(route('invoices.pdf', $invoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_company_logo_is_saved_and_served(): void
    {
        Storage::fake('public');

        $logo = UploadedFile::fake()->image('company-logo.png', 240, 240)->size(3072);

        $response = $this->post(route('settings.update'), [
            'company_name' => 'Qasr E Zauq Test',
            'phone' => '03001234567',
            'email' => 'test@example.com',
            'address' => 'Test Address',
            'logo' => $logo,
        ]);

        $response->assertRedirect();

        $setting = AppSetting::firstOrFail();
        $this->assertNotNull($setting->logo);
        $this->assertTrue(str_starts_with($setting->logo, 'logos/'));
        $this->assertTrue(Storage::disk('public')->exists($setting->logo));

        $this->get(route('settings.logo'))->assertOk();
    }

    public function test_second_invoice_number_is_incremented(): void
    {
        $customer = Customer::create(['name' => 'Second Client']);

        foreach ([1, 2] as $sequence) {
            $this->post(route('invoices.store'), [
                'customer_id' => $customer->id,
                'event_date' => '2026-12-20',
                'discount' => 0,
                'tax_percent' => 0,
                'service_charges' => 0,
                'advance_paid' => 0,
                'terms' => null,
                'notes' => null,
                'lines' => [[
                    'description' => 'Service '.$sequence,
                    'billing_mode' => 'per_qty',
                    'quantity' => 1,
                    'guests' => null,
                    'rate' => 100,
                ]],
            ]);
        }

        $numbers = Invoice::orderBy('id')->pluck('invoice_number')->all();
        $this->assertCount(2, $numbers);
        $this->assertNotSame($numbers[0], $numbers[1]);
    }
}
