<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Invoice {{ $invoice->invoice_number }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            color: #1f2937;
            margin: 0;
            padding: 24px;
            background: #f3f4f6;
        }

        .invoice-sheet {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            padding: 32px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
        }

        .no-print {
            max-width: 800px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .btn {
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: #111827;
            border-color: #111827;
            color: #ffffff;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #111827;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .brand-title {
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 4px;
        }

        .muted {
            color: #6b7280;
            font-size: 12px;
            margin: 2px 0;
        }

        .invoice-title {
            font-size: 22px;
            font-weight: 700;
            text-align: right;
            margin: 0 0 4px;
            letter-spacing: 0.5px;
        }

        .meta-grid {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 20px;
        }

        .meta-box {
            flex: 1;
        }

        .meta-label {
            font-size: 11px;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-paid {
            background: #dcfce7;
            color: #166534;
        }

        .status-partial {
            background: #e0f2fe;
            color: #075985;
        }

        .status-unpaid {
            background: #fef3c7;
            color: #92400e;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            padding: 9px 10px;
            border-bottom: 1px solid #e5e7eb;
        }

        thead th {
            background: #f9fafb;
            font-size: 11px;
            text-transform: uppercase;
            color: #4b5563;
            text-align: left;
            border-top: 1px solid #e5e7eb;
        }

        .text-center {
            text-align: center;
        }

        .text-end {
            text-align: right;
        }

        .totals-row td {
            border-bottom: none;
            padding: 5px 10px;
        }

        .totals-final td {
            border-top: 2px solid #111827;
            font-size: 14px;
            font-weight: 700;
            padding-top: 8px;
        }

        .notes-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 24px;
            font-size: 12px;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 28px;
            font-size: 12px;
        }

        .signature {
            text-align: center;
            width: 180px;
        }

        .signature-line {
            margin-top: 48px;
            border-top: 1px solid #1f2937;
            padding-top: 4px;
            font-weight: 600;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .invoice-sheet {
                border: none;
                border-radius: 0;
                padding: 0;
                max-width: 100%;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    @php
        $status = strtolower((string) ($invoice->payment_status ?? 'unpaid'));
        $statusLabel = \App\Http\Controllers\InvoiceController::PAYMENT_STATUSES[$status] ?? ucfirst($status);
        $statusClass = match ($status) {
            'paid' => 'status-paid',
            'partial' => 'status-partial',
            default => 'status-unpaid',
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

    <div class="no-print">
        <a href="{{ route('invoices.show', $invoice) }}" class="btn">Kembali</a>
        <a href="{{ route('invoices.pdf', $invoice) }}" class="btn">Download PDF</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Nota</button>
    </div>

    <div class="invoice-sheet">
        <div class="header">
            <div>
                <h1 class="brand-title">{{ $companyName }}</h1>
                @if (!empty($globalCompany->address))
                    <p class="muted">{{ $globalCompany->address }}</p>
                @endif
                @if (!empty($globalCompany->phone))
                    <p class="muted">Telp/WA: {{ $globalCompany->phone }}</p>
                @endif
            </div>
            <div>
                <div class="invoice-title">INVOICE</div>
                <p class="muted text-end"><strong>{{ $invoice->invoice_number }}</strong></p>
                <p class="muted text-end">Pesanan: {{ $invoice->order?->order_number ?? '-' }}</p>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-box">
                <div class="meta-label">Ditagihkan Kepada</div>
                <div><strong>{{ $customer?->customer_name ?? '-' }}</strong></div>
                @if (!empty($customer?->phone))
                    <div class="muted">{{ $customer->phone }}</div>
                @endif
                @if (!empty($customer?->address))
                    <div class="muted">{{ $customer->address }}</div>
                @endif
            </div>
            <div class="meta-box text-end">
                <div class="meta-label">Informasi Tagihan</div>
                <div>Tgl Terbit: <strong>{{ $invDate }}</strong></div>
                <div>Jatuh Tempo: <strong>{{ $dueDate }}</strong></div>
                <div style="margin-top: 6px;">
                    <span class="status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>
            </div>
        </div>

        <table>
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
                <tr class="totals-row">
                    <td colspan="3" class="text-end muted">Total Tagihan</td>
                    <td class="text-end"><strong>Rp {{ number_format($totalAmount, 0, ',', '.') }}</strong></td>
                </tr>
                <tr class="totals-row">
                    <td colspan="3" class="text-end muted">Sudah Dibayar</td>
                    <td class="text-end">Rp {{ number_format($paidAmount, 0, ',', '.') }}</td>
                </tr>
                <tr class="totals-row totals-final">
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

        <div class="footer">
            <div class="muted">
                Terima kasih atas kepercayaan Anda bertransaksi di {{ $companyName }}.
            </div>
            <div class="signature">
                <div>Hormat Kami,</div>
                <div class="signature-line">{{ $companyName }}</div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', () => {
            if (window.location.search.includes('autoprint=1')) {
                window.print();
            }
        });
    </script>
</body>

</html>