<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'muradmohhajaj@gmail.com')->first();

        if (! $user || ! $user->personalTeam) {
            return;
        }

        $team = $user->personalTeam;

        $invoices = [
            [
                'reference' => 'DEMO-INV-PAID-001',
                'status' => 'paid',
                'subtotal' => 10.00,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'due_date' => now()->subDays(20),
                'paid_at' => now()->subDays(22),
                'period_start' => now()->subMonth()->startOfMonth(),
                'period_end' => now()->subMonth()->endOfMonth(),
            ],
            [
                'reference' => 'DEMO-INV-PENDING-002',
                'status' => 'pending',
                'subtotal' => 29.00,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'due_date' => now()->addDays(7),
                'paid_at' => null,
                'period_start' => now()->startOfMonth(),
                'period_end' => now()->endOfMonth(),
            ],
            [
                'reference' => 'DEMO-INV-OPEN-003',
                'status' => 'open',
                'subtotal' => 100.00,
                'discount_amount' => 10.00,
                'tax_amount' => 0,
                'due_date' => now()->addDays(14),
                'paid_at' => null,
                'period_start' => now()->subYear()->startOfYear(),
                'period_end' => now()->subYear()->endOfYear(),
            ],
            [
                'reference' => 'DEMO-INV-OVERDUE-004',
                'status' => 'overdue',
                'subtotal' => 29.00,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'due_date' => now()->subDays(10),
                'paid_at' => null,
                'period_start' => now()->subMonths(2)->startOfMonth(),
                'period_end' => now()->subMonths(2)->endOfMonth(),
            ],
        ];

        foreach ($invoices as $data) {
            $team->invoices()->firstOrCreate(
                ['gateway_invoice_id' => $data['reference']],
                [
                    'subscription_id' => null,
                    'status' => $data['status'],
                    'currency' => 'USD',
                    'subtotal' => $data['subtotal'],
                    'discount_amount' => $data['discount_amount'],
                    'tax_amount' => $data['tax_amount'],
                    'due_date' => $data['due_date'],
                    'paid_at' => $data['paid_at'],
                    'billing_period_start' => $data['period_start'],
                    'billing_period_end' => $data['period_end'],
                    'gateway' => 'demo',
                ]
            );
        }
    }
}
