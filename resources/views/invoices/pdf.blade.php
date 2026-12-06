<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Nota {{ $invoice->invoice_number }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 0;
            padding: 24px;
            background: #fff;
        }

        .print-toolbar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px dashed #d1d5db;
        }

        .btn-print {
            background: #111827;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-back {
            background: #f3f4f6;
            color: #111827;
            border: 1px solid #d1d5db;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            text-decoration: none;
        }

        @media print {
            .print-toolbar {
                display: none !important;
            }

            body {
                padding: 0;
            }
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border-bottom: 2px solid #111827;
            padding-bottom: 14px;
        }

        .company-name {
            font-size: 20px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 4px;
        }

        .company-meta {
            font-size: 11px;
            color: #4b5563;
            line-height: 1.5;
        }

        .invoice-title {
            font-size: 22px;
            font-weight: bold;
            text-align: right;
            color: #111827;
            letter-spacing: 1px;
        }

        .invoice-meta {
            text-align: right;
            font-size: 11px;
            color: #374151;
            line-height: 1.6;
            margin-top: 4px;
        }

        .badge-status {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            margin-top: 4px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .info-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 12px;
            vertical-align: top;
        }

        .info-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        .items-table th {
            background: #111827;
            color: #ffffff;
            text-align: left;
            padding: 9px 10px;
            font-size: 11px;
        }

        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }

        .text-right {
            text-align: right !important;
        }

        .text-center {
            text-align: center !important;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .totals-box {
            width: 45%;
            margin-left: auto;
            border-collapse: collapse;
        }

        .totals-box td {
            padding: 6px 10px;
            border-bottom: 1px solid #e5e7eb;
        }

        .totals-box .grand-row td {
            background: #f3f4f6;
            font-weight: bold;
            font-size: 13px;
            border-top: 2px solid #111827;
            border-bottom: 2px solid #111827;
        }

        .footer-note {
            margin-top: 28px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
            font-size: 11px;
            color: #4b5563;
        }
    </style>
</head>

<body>
    @if (!empty($isPrint))
        <div class="print-toolbar">
            <a href="{{ route('invoices.show', $invoice) }}" class="btn-back">&larr; Kembali ke Detail</a>
            <button type="button" onclick="window.print()" class="btn-print">Cetak Nota Sekarang</button>
        </div>
    @endif

    <table class="header-table">
        <tr>
            <td style="width: 58%; vertical-align: top;">
                <div class="company-name">{{ $company->company_name ?? 'INKORA Digital Printing' }}</div>
                <div class="company-meta">
                    {{ $company->address ?? 'Alamat Workshop Percetakan' }}<br>
                    @if (!empty($company->phone))
                        Telp/WA: {{ $company->phone }}
                    @endif
                    @if (!empty($company->email))
                        &bull; Email: {{ $company->email }}
                    @endif
                </div>
            </td>
            <td style="width: 42%; vertical-align: top;">
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-meta">
                    <strong>No. Invoice:</strong> {{ $invoice->invoice_number }}<br>
                    <strong>No. Pesanan:</strong> {{ $invoice->order->order_number ?? '-' }}<br>
                    <strong>Tanggal:</strong> {{ $invoice->invoice_date?->translatedFormat('d M Y') }}<br>
                    @if ($invoice->due_date)
                        <strong>Jatuh Tempo:</strong> {{ $invoice->due_date->translatedFormat('d M Y') }}<br>
                    @endif
                    <span class="badge-status">{{ $invoice->status_label }}</span>
                </div>
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td class="info-box" style="width: 52%;">
                <div class="info-label">Ditagihkan Kepada</div>
                <div style="font-weight: bold; font-size: 13px; margin-bottom: 2px;">
                    {{ $invoice->order->customer->customer_name ?? '-' }}
                </div>
                <div style="color: #4b5563; line-height: 1.5;">
                    Telp/WA: {{ $invoice->order->customer->phone ?? '-' }}<br>
                    {{ $invoice->order->customer->address ?? '-' }}
                </div>
            </td>
            <td style="width: 4%;"></td>
            <td class="info-box" style="width: 44%;">
                <div class="info-label">Informasi Pembayaran</div>
                <div style="color: #4b5563; line-height: 1.5; white-space: pre-line;">{{ $company->bank_info ?? 'Pembayaran dapat dilakukan melalui Tunai / Transfer Bank / QRIS.' }}</div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">No</th>
                <th style="width: 44%;">Deskripsi Item Cetak</th>
                <th style="width: 14%;" class="text-center">Qty</th>
                <th style="width: 18%;" class="text-right">Harga Satuan</th>
                <th style="width: 18%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoice->order->items ?? [] as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if ($item->item_notes)
                            <div style="font-size: 10px; color: #6b7280; margin-top: 2px;">{{ $item->item_notes }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        {{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }} {{ $item->unit }}
                    </td>
                    <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="color: #6b7280;">Tidak ada item pesanan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals-box">
        <tr>
            <td>Total Tagihan</td>
            <td class="text-right"><strong>Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</strong></td>
        </tr>
        <tr>
            <td>Sudah Dibayar</td>
            <td class="text-right">Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</td>
        </tr>
        <tr class="grand-row">
            <td>Sisa Tagihan</td>
            <td class="text-right">Rp {{ number_format($invoice->remaining_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="footer-note">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 65%; vertical-align: top;">
                    <strong>Catatan:</strong><br>
                    Terima kasih telah mempercayakan kebutuhan cetak Anda kepada
                    {{ $company->company_name ?? 'INKORA' }}.<br>
                    Harap simpan nota ini sebagai bukti transaksi yang sah.
                </td>
                <td style="width: 35%; text-align: center; vertical-align: top;">
                    Hormat Kami,<br><br><br><br>
                    <strong>{{ $company->company_name ?? 'Admin INKORA' }}</strong>
                </td>
            </tr>
        </table>
    </div>

    @if (!empty($isPrint))
        <script>
            window.addEventListener('load', function() {
                window.print();
            });
        </script>
    @endif
</body>

</html>