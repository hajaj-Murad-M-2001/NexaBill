<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InvoicePageController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $team = $user->currentTeam();

        abort_unless($team, 404);

        abort_unless($user->canViewInvoices($team), 403);

        $invoices = $team->invoices()
            ->latest('created_at')
            ->paginate(10);
        $canManageBilling = $user->canManageBilling($team);

        return view('subscriptions.invoices', compact(
            'team',
            'invoices',
            'canManageBilling'
        ));
    }

    public function download(Request $request, int $invoice)
    {
        $user = $request->user();
        $team = $user->currentTeam();

        abort_unless($team, 404);

        abort_unless($user->canManageBilling($team), 403);

        $invoice = $team->invoices()->findOrFail($invoice);
        $expectedPath = "invoices/{$team->id}/{$invoice->invoice_number}.pdf";

        abort_unless(
            $invoice->pdf_path === $expectedPath
            && Storage::disk('local')->exists($expectedPath),
            404
        );

        return Storage::disk('local')->download($invoice->pdf_path);
    }
}
