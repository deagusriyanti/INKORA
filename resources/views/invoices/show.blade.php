@extends('layouts.app')
@section('title', 'Detail Tagihan')

@section('content')
    @php
        $invoiceNumber = $invoice->invoice_number
            ?? $invoice->number
            ?? $invoice->code
            ?? ('INV-' . str_pad($invoice->id, 4, '0', STR_PAD_LEFT));

        $customerName = $invoice->customer->name
            ?? $invoice->customer->customer_name
            ?? $invoice->order->customer->name
            ?? $invoice->order->customer->customer_name
            ?? '-';

        $customerPhone = $invoice->customer->phone
            ?? $invoice->order->customer->phone
            ?? null;

        $orderNumber = $invoice->order->order_number
            ?? $invoice->order->code
            ?? null;

        $invoiceDate = $invoice->invoice_date ?? $invoice->issued_at ?? $invoice->created_at;
        $dueDate = $invoice->due_date ?? null;
        $statusVal = $invoice->status_label ?? $invoice->status ?? 'Belum Dibayar';

        $totalAmount = (float) ($invoice->total_amount ?? $invoice->total ?? $invoice->amount ?? 0);

        $paymentsCollection = $invoice->payments ?? collect();
        $paidAmount = isset($invoice->paid_amount)
            ? (float) $invoice->paid_amount
            : (float) $paymentsCollection->sum(fn($p) => (float) ($p->amount ?? $p->paid_amount ?? 0));

        $remainingAmount = isset($invoice->remaining_amount)
            ? (float) $invoice->remaining_amount
            : max($totalAmount - $paidAmount, 0);
    @endphp

    @if (session('success'))
        <div class="alert alert-success rounded-3 mb-3">
            {{ session('success') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-4 border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h4 class="fw-bold mb-0">{{ $invoiceNumber }}</h4>
                        <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">
                            {{ str_replace('_', ' ', ucfirst((string) $statusVal)) }}
                        </span>
                    </div>
                    <p class="text-muted small mb-0">
                        Pelanggan: <strong class="text-dark">{{ $customerName }}</strong>
                        @if ($customerPhone)
                            &bull; {{ $customerPhone }}
                        @endif
                        @if ($orderNumber)
                            &bull; No. Pesanan: <strong class="text-dark">{{ $orderNumber }}</strong>
                        @endif
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('invoices.index') }}" class="btn btn-light border rounded-3">
                        Kembali
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('payments.create'))
                        <a href="{{ route('payments.create', ['invoice_id' => $invoice->id]) }}"
                            class="btn btn-lime px-3 py-2 fw-semibold rounded-3">
                            <i class="bi bi-wallet2 me-1"></i> Input Pembayaran
                        </a>
                    @endif
                </div>
            </div>

            <div class="row g-3 mt-2">
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="text-muted small mb-1">Total Tagihan</div>
                        <div class="fs-5 fw-bold text-dark">Rp {{ number_format($totalAmount, 0, ',', '.') }}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="text-muted small mb-1">Sudah Dibayar</div>
                        <div class="fs-5 fw-bold text-dark">Rp {{ number_format($paidAmount, 0, ',', '.') }}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="text-muted small mb-1">Sisa Tagihan</div>
                        <div class="fs-5 fw-bold text-dark">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mt-3 pt-2">
                <div class="col-md-6">
                    <div class="text-muted small">Tanggal Nota</div>
                    <div class="fw-medium">
                        @if ($invoiceDate)
                            {{ \Illuminate\Support\Carbon::parse($invoiceDate)->format('d/m/Y') }}
                        @else
                            -
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Jatuh Tempo</div>
                    <div class="fw-medium">
                        @if ($dueDate)
                            {{ \Illuminate\Support\Carbon::parse($dueDate)->format('d/m/Y') }}
                        @else
                            -
                        @endif
                    </div>
                </div>
            </div>

            @if (!empty($invoice->notes))
                <div class="mt-3 pt-3 border-top">
                    <div class="text-muted small mb-1">Catatan</div>
                    <div class="text-dark">{{ $invoice->notes }}</div>
                </div>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-0">Riwayat Pembayaran Tagihan</h5>
                    <p class="text-muted small mb-0">Daftar transaksi pembayaran yang tercatat pada nota ini</p>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('payments.index'))
                    <a href="{{ route('payments.index') }}" class="btn btn-sm btn-light border rounded-3">
                        Lihat Semua Pembayaran
                    </a>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="table-light text-secondary small text-uppercase">
                        <tr>
                            <th>Tanggal Bayar</th>
                            <th>Metode</th>
                            <th>Catatan</th>
                            <th class="text-end">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($paymentsCollection as $payment)
                            @php
                                $payDate = $payment->payment_date ?? $payment->paid_at ?? $payment->created_at;
                                $payMethod = $payment->payment_method ?? $payment->method ?? '-';
                                $payAmount = (float) ($payment->amount ?? $payment->paid_amount ?? 0);
                            @endphp
                            <tr>
                                <td>
                                    @if ($payDate)
                                        {{ \Illuminate\Support\Carbon::parse($payDate)->format('d/m/Y') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ str_replace('_', ' ', ucfirst((string) $payMethod)) }}</td>
                                <td class="text-muted">{{ $payment->notes ?? ($payment->note ?? '-') }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($payAmount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Belum ada pembayaran tercatat untuk tagihan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection