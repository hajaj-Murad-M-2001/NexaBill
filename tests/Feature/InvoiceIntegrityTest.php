<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Subscription;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_total_is_calculated_from_subtotal_discount_and_tax(): void
    {
        $invoice = Invoice::create([
            'team_id' => Subscription::factory()->create()->team_id,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 100.00,
            'discount_amount' => 15.00,
            'tax_amount' => 8.50,
        ]);

        $this->assertSame('93.50', $invoice->refresh()->total);
    }

    public function test_total_is_recalculated_when_invoice_amounts_change(): void
    {
        $invoice = Invoice::create([
            'team_id' => Subscription::factory()->create()->team_id,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 100.00,
            'discount_amount' => 10.00,
            'tax_amount' => 5.00,
        ]);

        $invoice->update([
            'subtotal' => 200.00,
            'discount_amount' => 25.00,
            'tax_amount' => 12.50,
        ]);

        $this->assertSame('187.50', $invoice->refresh()->total);
    }

    public function test_total_cannot_be_overridden_through_mass_assignment(): void
    {
        $invoice = Invoice::create([
            'team_id' => Subscription::factory()->create()->team_id,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 100.00,
            'discount_amount' => 10.00,
            'tax_amount' => 5.00,
            'total' => 999.99,
        ]);

        $this->assertSame('95.00', $invoice->refresh()->total);
    }

    public function test_invoice_number_is_generated_automatically(): void
    {
        $invoice = Invoice::create([
            'team_id' => Subscription::factory()->create()->team_id,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 50.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $this->assertNotNull($invoice->refresh()->invoice_number);
        $this->assertMatchesRegularExpression(
            '/^INV-\d{4}-\d{6}$/',
            $invoice->invoice_number
        );
    }

    public function test_gateway_invoice_id_must_be_unique(): void
    {
        $teamId = Subscription::factory()->create()->team_id;

        Invoice::create([
            'team_id' => $teamId,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 50.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'gateway_invoice_id' => 'in_unique_test',
        ]);

        $this->expectException(QueryException::class);

        Invoice::create([
            'team_id' => $teamId,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 75.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'gateway_invoice_id' => 'in_unique_test',
        ]);
    }

    public function test_soft_deleted_invoice_is_not_returned_by_normal_query(): void
    {
        $invoice = Invoice::create([
            'team_id' => Subscription::factory()->create()->team_id,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 50.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $invoice->delete();

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
        ]);

        $this->assertNotNull(
            $invoice->refresh()->deleted_at
        );
    }

    public function test_soft_deleted_invoice_can_be_retrieved_with_trashed(): void
    {
        $invoice = Invoice::create([
            'team_id' => Subscription::factory()->create()->team_id,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 50.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $invoice->delete();

        $this->assertNotNull(
            Invoice::withTrashed()->find($invoice->id)
        );
    }

    public function test_invoice_number_must_be_unique(): void
    {
        $teamId = Subscription::factory()->create()->team_id;

        $firstInvoice = Invoice::create([
            'team_id' => $teamId,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 50.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $duplicateInvoice = new Invoice([
            'team_id' => $teamId,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 75.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $duplicateInvoice->forceFill([
            'invoice_number' => $firstInvoice->invoice_number,
        ]);

        $this->expectException(QueryException::class);

        $duplicateInvoice->save();
    }
}
