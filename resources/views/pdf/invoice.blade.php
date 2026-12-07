
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <style>
  .ltr {
    direction: ltr;
    unicode-bidi: embed;
    text-align: left;
    display: inline-block;
}

.number {
    direction: ltr;
    unicode-bidi: embed;
    white-space: nowrap;
}

.details td {
    width: 50%;
}
        @page {
            margin: 35px;
        }

        body {
            font-family: 'xbriyaz', sans-serif;
            direction: rtl;
            text-align: right;
            color: #263244;
            font-size: 12px;
            line-height: 1.8;
        }

        .header {
            border-bottom: 2px solid #334155;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .brand {
            font-size: 24px;
            font-weight: bold;
            color: #1e293b;
        }

        .invoice-title {
            font-size: 22px;
            font-weight: bold;
            margin: 20px 0;
        }

        .details {
            width: 100%;
            margin-bottom: 25px;
        }

        .details td {
            padding: 5px;
            vertical-align: top;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .items th,
        .items td {
            border: 1px solid #dbe2ea;
            padding: 10px;
        }

        .items th {
            background-color: #f1f5f9;
        }

        .total {
            margin-top: 20px;
            width: 45%;
            margin-right: auto;
            border-top: 2px solid #334155;
            padding-top: 10px;
            font-size: 16px;
            font-weight: bold;
        }

        .footer {
            margin-top: 50px;
            border-top: 1px solid #dbe2ea;
            padding-top: 12px;
            text-align: center;
            color: #64748b;
            font-size: 10px;
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="brand">NexaBill</div>
        <div>نظام إدارة الاشتراكات والفوترة</div>
    </div>

    <div class="invoice-title">فاتورة ضريبية</div>

    <table class="details">
    <tr>
        <td>
            <strong>الفريق:</strong>
            {{ $invoice->team->name }}
        </td>
        <td>
            <strong>رقم الفاتورة:</strong>
            <span>
    {{ str_replace('-', "\u{200E}-\u{200E}", $invoice->invoice_number) }}
</span>
        </td>
    </tr>
    <tr>
        <td>
            <strong>تاريخ الإصدار:</strong>
            <span class="number">
                {{ $invoice->created_at?->format('Y-m-d') ?? '-' }}
            </span>
        </td>
        <td>
            <strong>تاريخ الدفع:</strong>
            <span class="number">
                {{ $invoice->paid_at?->format('Y-m-d') ?? '-' }}
            </span>
        </td>
    </tr>
    <tr>
        <td>
            <strong>بداية الفترة:</strong>
            <span class="number">
                {{ $invoice->billing_period_start?->format('Y-m-d') ?? '-' }}
            </span>
        </td>
        <td>
            <strong>نهاية الفترة:</strong>
            <span class="number">
                {{ $invoice->billing_period_end?->format('Y-m-d') ?? '-' }}
            </span>
        </td>
    </tr>
</table>

    <table class="items">
        <thead>
            <tr>
                <th>الوصف</th>
                <th>المبلغ</th>
            </tr>
        </thead>
        <tbody>
    <tr>
        <td>الإجمالي قبل الخصم والضريبة</td>
        <td>
            <span class="number">
                {{ strtoupper($invoice->currency) }}
                {{ number_format((float) $invoice->subtotal, 2) }}
            </span>
        </td>
    </tr>
    <tr>
        <td>الخصم</td>
        <td>
            <span class="number">
                {{ strtoupper($invoice->currency) }}
                {{ number_format((float) $invoice->discount_amount, 2) }}
            </span>
        </td>
    </tr>
    <tr>
        <td>الضريبة</td>
        <td>
            <span class="number">
                {{ strtoupper($invoice->currency) }}
                {{ number_format((float) $invoice->tax_amount, 2) }}
            </span>
        </td>
    </tr>
</tbody>
    </table>

<div class="total">
    الإجمالي النهائي:
    <span class="number">
        {{ strtoupper($invoice->currency) }}
        {{ number_format((float) $invoice->total, 2) }}
    </span>
</div>

    <div class="footer">
        شكراً لاستخدامك NexaBill.
        <br>
        تم إنشاء هذه الفاتورة إلكترونياً.
    </div>

</body>
</html>
