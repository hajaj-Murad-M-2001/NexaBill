<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Team;
use App\Services\InvoicePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoicePdfGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_pdf_is_generated_and_stored_successfully(): void
    {
        Storage::fake('local');

        $team = Team::factory()->create();

        $invoice = Invoice::create([
            'team_id' => $team->id,
            'status' => 'paid',
            'currency' => 'USD',
            'subtotal' => 100,
            'discount_amount' => 10,
            'tax_amount' => 5,
            'paid_at' => now(),
        ]);

        $path = app(InvoicePdfService::class)->generate($invoice);

        $this->assertNotEmpty($path);

        Storage::disk('local')->assertExists($path);

        $pdfContent = Storage::disk('local')->get($path);

        $this->assertStringStartsWith('%PDF-', $pdfContent);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'pdf_path' => $path,
        ]);
    }
}
