<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 0;
            padding: 16px;
        }

        .w-100 {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table {
            border-bottom: 2px solid #111827;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .brand-title {
            font-size: 18px;
            font-weight: bold;
            margin: 0 0 3px;
        }

        .invoice-title {
            font-size: 20px;
            font-weight: bold;
            text-align: right;
            margin: 0 0 3px;
        }

        .muted {
            color: #6b7280;
            font-size: 11px;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .meta-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .items-table {
            margin-top: 16px;
            margin-bottom: 16px;
        }

        .items-table th {
            background: #f3f4f6;
            border-top: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
            padding: 8px;
            font-size: 10px;
            text-transform: uppercase;
            color: #374151;
            text-align: left;
        }

        .items-table td {
            border-bottom: 1px solid #e5e7eb;
            padding: 8px;
        }

        .totals td {
            border-bottom: none;
            padding: 4px 8px;
        }

        .totals-final td {
            border-top: 2px solid #111827;
            font-size: 13px;
            font-weight: bold;
            padding-top: 7px;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-paid {
            background: #dcfce7;
            color: #166534;
        }

        .badge-partial {
            background: #e0f2fe;
            color: #075985;
        }

        .badge-unpaid {
            background: #fef3c7;
            color: #92400e;
        }

        .notes-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 8px 10px;
            margin-top: 10px;
            font-size: 11px;
        }

        .signature-wrap {
            margin-top: 32px;
        }
    </style>
</head>

<body>
    @php
        $status = strtolower((string) ($invoice->payment_status ?? 'unpaid'));
        $statusLabel = \App\Http\Controllers\InvoiceController::PAYMENT_STATUSES[$status] ?? ucfirst($status);
        $badgeClass = match ($status) {
            'paid' => 'badge-paid',
            'partial' => 'badge-partial',
            default => 'badge-unpaid',
        };
        $customer = $invoice->order?->customer;
        $invDate = $invoice->invoice_date
            ? \Illuminate\Support\Carbon::parse($invoice->invoice_date)->format('d/m/Y')
            : '-';
        $dueDate = $invoice->due_date
            ? \Illuminate\Support\Carbon::parse($invoice->due_date)->format('d/m/Y')
            : '-';
        $totalAmount = (float) ($invoice->total_amount ?? 0);
        $paidAmount = (float) ($invoice->paid_amount ?? 0);
        $remaining = max(0, $totalAmount - $paidAmount);
        $companyName = $globalCompany->company_name ?? 'Inkora Digital Printing';
    @endphp

    <table class="w-100 header-table">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <div class="brand-title">{{ $companyName }}</div>
                @if (!empty($globalCompany->address))
                    <div class="muted">{{ $globalCompany->address }}</div>
                @endif
                @if (!empty($globalCompany->phone))
                    <div class="muted">Telp/WA: {{ $globalCompany->phone }}</div>
                @endif
            </td>
            <td style="width: 40%; vertical-align: top;" class="text-end">
                <div class="invoice-title">INVOICE</div>
                <div><strong>{{ $invoice->invoice_number }}</strong></div>
                <div class="muted">Pesanan: {{ $invoice->order?->order_number ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="w-100" style="margin-bottom: 10px;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="meta-label">Ditagihkan Kepada</div>
                <div><strong>{{ $customer?->customer_name ?? '-' }}</strong></div>
                @if (!empty($customer?->phone))
                    <div class="muted">{{ $customer->phone }}</div>
                @endif
                @if (!empty($customer?->address))
                    <div class="muted">{{ $customer->address }}</div>
                @endif
            </td>
            <td style="width: 45%; vertical-align: top;" class="text-end">
                <div class="meta-label">Informasi Tagihan</div>
                <div>Tgl Terbit: <strong>{{ $invDate }}</strong></div>
                <div>Jatuh Tempo: <strong>{{ $dueDate }}</strong></div>
                <div style="margin-top: 4px;">
                    <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                </div>
            </td>
        </tr>
    </table>

    <table class="w-100 items-table">
        <thead>
            <tr>
                <th style="width: 48%;">Produk / Jasa Cetak</th>
                <th class="text-center" style="width: 12%;">Qty</th>
                <th class="text-end" style="width: 20%;">Harga Satuan</th>
                <th class="text-end" style="width: 20%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoice->order?->items ?? [] as $item)
                @php
                    $qty = (float) ($item->quantity ?? 0);
                    $price = (float) ($item->unit_price ?? 0);
                    $subtotal = (float) ($item->subtotal ?? ($qty * $price));
                @endphp
                <tr>
                    <td>{{ $item->product_name ?? '-' }}</td>
                    <td class="text-center">{{ rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',') }}</td>
                    <td class="text-end">Rp {{ number_format($price, 0, ',', '.') }}</td>
                    <td class="text-end">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center muted">Tidak ada rincian item.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="totals">
                <td colspan="3" class="text-end muted">Total Tagihan</td>
                <td class="text-end"><strong>Rp {{ number_format($totalAmount, 0, ',', '.') }}</strong></td>
            </tr>
            <tr class="totals">
                <td colspan="3" class="text-end muted">Sudah Dibayar</td>
                <td class="text-end">Rp {{ number_format($paidAmount, 0, ',', '.') }}</td>
            </tr>
            <tr class="totals totals-final">
                <td colspan="3" class="text-end">Sisa Tagihan</td>
                <td class="text-end">Rp {{ number_format($remaining, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    @if (!empty($invoice->notes))
        <div class="notes-box">
            <div class="meta-label">Catatan</div>
            <div>{{ $invoice->notes }}</div>
        </div>
    @endif

    <table class="w-100 signature-wrap">
        <tr>
            <td style="width: 65%; vertical-align: bottom;" class="muted">
                Terima kasih atas kepercayaan Anda bertransaksi di {{ $companyName }}.
            </td>
            <td style="width: 35%;" class="text-center">
                <div>Hormat Kami,</div>
                <div style="margin-top: 44px; border-top: 1px solid #1f2937; padding-top: 4px; font-weight: bold;">
                    {{ $companyName }}
                </div>
            </td>
        </tr>
    </table>
</body>

</html>