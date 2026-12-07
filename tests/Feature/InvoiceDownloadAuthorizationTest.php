
<?php

use App\Models\Invoice;
use App\Models\TeamUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createInvoiceForDownload(int $teamId): Invoice
{
    $invoice = Invoice::create([
        'team_id' => $teamId,
        'status' => 'paid',
        'currency' => 'USD',
        'subtotal' => 50,
        'discount_amount' => 0,
        'tax_amount' => 0,
    ]);

    $path = "invoices/{$teamId}/{$invoice->invoice_number}.pdf";

    $invoice->forceFill([
        'pdf_path' => $path,
    ])->save();

    return $invoice;
}

it('allows the team owner to download an invoice PDF', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = $owner->personalTeam;
    $owner->setCurrentTeam($team);

    $invoice = createInvoiceForDownload($team->id);

    Storage::disk('local')->put($invoice->pdf_path, 'PDF content');

    $response = $this->actingAs($owner)
        ->get(route('invoices.download', $invoice->id));

    $response->assertOk();
    $response->assertDownload();
});

it('denies a normal member from downloading an invoice PDF', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = $owner->personalTeam;

    $member = User::factory()->create();

    $team->users()->attach($member->id, [
        'role' => TeamUser::ROLE_MEMBER,
    ]);

    $member->setCurrentTeam($team);

    $invoice = createInvoiceForDownload($team->id);

    Storage::disk('local')->put($invoice->pdf_path, 'PDF content');

    $response = $this->actingAs($member)
        ->get(route('invoices.download', $invoice->id));

    $response->assertForbidden();
});

it('prevents a team owner from downloading another team invoice', function () {
    Storage::fake('local');

    $ownerA = User::factory()->create();
    $teamA = $ownerA->personalTeam;
    $ownerA->setCurrentTeam($teamA);

    $ownerB = User::factory()->create();
    $teamB = $ownerB->personalTeam;

    $invoice = createInvoiceForDownload($teamB->id);

    Storage::disk('local')->put($invoice->pdf_path, 'PDF content');

    $response = $this->actingAs($ownerA)
        ->get(route('invoices.download', $invoice->id));

    $response->assertNotFound();
});

it('allows a billing manager to download an invoice PDF', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = $owner->personalTeam;

    $billingManager = User::factory()->create();

    $team->users()->attach($billingManager->id, [
        'role' => TeamUser::ROLE_BILLING_MANAGER,
    ]);

    $billingManager->setCurrentTeam($team);

    $invoice = createInvoiceForDownload($team->id);

    Storage::disk('local')->put($invoice->pdf_path, 'PDF content');

    $response = $this->actingAs($billingManager)
        ->get(route('invoices.download', $invoice->id));

    $response->assertOk();
    $response->assertDownload();
});

it('allows a team admin to download an invoice PDF', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = $owner->personalTeam;

    $admin = User::factory()->create();

    $team->users()->attach($admin->id, [
        'role' => TeamUser::ROLE_ADMIN,
    ]);

    $admin->setCurrentTeam($team);

    $invoice = createInvoiceForDownload($team->id);

    Storage::disk('local')->put($invoice->pdf_path, 'PDF content');

    $response = $this->actingAs($admin)
        ->get(route('invoices.download', $invoice->id));

    $response->assertOk();
    $response->assertDownload();
});

it('returns not found when an invoice has no PDF file', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = $owner->personalTeam;
    $owner->setCurrentTeam($team);

    $invoice = Invoice::create([
        'team_id' => $team->id,
        'status' => 'paid',
        'currency' => 'USD',
        'subtotal' => 50,
        'discount_amount' => 0,
        'tax_amount' => 0,
    ]);

    $response = $this->actingAs($owner)
        ->get(route('invoices.download', $invoice->id));

    $response->assertNotFound();
});

it('redirects guests to login when attempting to download an invoice', function () {
    $owner = User::factory()->create();
    $team = $owner->personalTeam;

    $invoice = createInvoiceForDownload($team->id);

    $response = $this->get(
        route('invoices.download', $invoice->id)
    );

    $response->assertRedirect(route('login'));
});

it('does not modify invoice data when downloading the PDF', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = $owner->personalTeam;
    $owner->setCurrentTeam($team);

    $invoice = createInvoiceForDownload($team->id);

    Storage::disk('local')->put($invoice->pdf_path, 'PDF content');

    $originalData = $invoice->only([
        'invoice_number',
        'total',
        'pdf_path',
    ]);

    $response = $this->actingAs($owner)
        ->get(route('invoices.download', $invoice->id));

    $response->assertOk();

    expect($invoice->fresh()->only([
        'invoice_number',
        'total',
        'pdf_path',
    ]))->toBe($originalData);
});

it('rejects invoice PDF paths containing directory traversal', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $team = $owner->personalTeam;
    $owner->setCurrentTeam($team);

    $invoice = createInvoiceForDownload($team->id);

    $invoice->forceFill([
        'pdf_path' => "invoices/{$team->id}/../outside/{$invoice->invoice_number}.pdf",
    ])->save();

    Storage::disk('local')->put(
        "invoices/{$team->id}/../outside/{$invoice->invoice_number}.pdf",
        'PDF content'
    );

    $response = $this->actingAs($owner)
        ->get(route('invoices.download', $invoice->id));

    $response->assertNotFound();
});
