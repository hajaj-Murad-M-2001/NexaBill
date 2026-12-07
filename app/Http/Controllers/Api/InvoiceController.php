<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $team = $user->currentTeam();

        if (! $team) {
            return response()->json([
                'status' => 'error',
                'message' => 'No associated team found.',
            ], 404);
        }

        if (! $user->canManageBilling($team)) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to view this team invoices.',
            ], 403);
        }

        $invoices = $team->invoices()
            ->latest('created_at')
            ->paginate(10);

        return response()->json([
            'status' => 'success',
            'invoices' => $invoices->getCollection()->map(function ($invoice) {
                return [
                    'id' => $invoice->id,
                    'number' => $invoice->invoice_number,
                    'date' => (
                        $invoice->paid_at ?? $invoice->created_at
                    )->translatedFormat('d F Y'),
                    'amount_paid' => number_format(
                        (float) $invoice->total,
                        2
                    ),
                    'currency' => $invoice->currency,
                    'status' => $invoice->status,
                    'pdf_url' => null,
                ];
            })->values(),
            'pagination' => [
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
            ],
        ]);
    }
}
