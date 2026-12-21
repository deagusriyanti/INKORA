@extends('layouts.app')
@section('title', 'Detail Invoice')

@section('content')
    @php
        $status = strtolower((string) ($invoice->payment_status ?? 'unpaid'));
        $statusLabels = \App\Http\Controllers\InvoiceController::PAYMENT_STATUSES;
        $statusText = $statusLabels[$status] ?? ucfirst($status);
        $statusBadge = match ($status) {
            'paid' => 'bg-success-subtle text-success',
            'partial' => 'bg-info-subtle text-dark',
            default => 'bg-warning-subtle text-dark',
        };
        $customer = $invoice->order?->customer;
        $customerName = $customer?->customer_name ?? '-';
        $invDate = $invoice->invoice_date
            ? \Illuminate\Support\Carbon::parse($invoice->invoice_date)->format('d/m/Y')
            : '-';
        $dueDate = $invoice->due_date
            ? \Illuminate\Support\Carbon::parse($invoice->due_date)->format('d/m/Y')
            : '-';
        $totalAmount = (float) ($invoice->total_amount ?? 0);
        $paidAmount = (float) ($invoice->paid_amount ?? 0);
        $remaining = max(0, $totalAmount - $paidAmount);
    @endphp

    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-0">Invoice: {{ $invoice->invoice_number }}</h6>
                        <small class="text-muted">Pesanan: {{ $invoice->order?->order_number ?? '-' }}</small>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="button" onclick="window.print()" class="btn btn-sm btn-lime py-0 px-2">
                            <i class="bi bi-printer me-1"></i> Cetak
                        </button>
                        <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                            Kembali
                        </a>
                    </div>
                </div>

                <div class="card-body p-3">
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6 col-md-4">
                            <div class="p-2 bg-light border rounded-3 h-100">
                                <div class="text-muted small">Ditagihkan Kepada</div>
                                <div class="fw-semibold">{{ $customerName }}</div>
                                @if (!empty($customer?->phone))
                                    <div class="text-muted small">{{ $customer->phone }}</div>
                                @endif
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="p-2 bg-light border rounded-3 h-100">
                                <div class="text-muted small">Tanggal Terbit / Jatuh Tempo</div>
                                <div class="fw-semibold">{{ $invDate }}</div>
                                <div class="text-muted small">Tempo: {{ $dueDate }}</div>
                            </div>
                        </div>
                        <div class="col-sm-12 col-md-4">
                            <div class="p-2 bg-light border rounded-3 h-100">
                                <div class="text-muted small mb-1">Status Pembayaran</div>
                                <span class="badge rounded-pill {{ $statusBadge }}">{{ $statusText }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Produk / Jasa</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="text-end">Harga Satuan</th>
                                    <th class="text-end">Subtotal</th>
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
                                        <td class="fw-medium">{{ $item->product_name ?? '-' }}</td>
                                        <td class="text-center">{{ rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',') }}</td>
                                        <td class="text-end">Rp {{ number_format($price, 0, ',', '.') }}</td>
                                        <td class="text-end fw-semibold">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">Tidak ada rincian item.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Total Tagihan</th>
                                    <th class="text-end">Rp {{ number_format($totalAmount, 0, ',', '.') }}</th>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end text-muted">Sudah Dibayar</td>
                                    <td class="text-end text-success fw-semibold">Rp {{ number_format($paidAmount, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <th colspan="3" class="text-end">Sisa Tagihan</th>
                                    <th class="text-end {{ $remaining > 0 ? 'text-danger' : 'text-success' }}">
                                        Rp {{ number_format($remaining, 0, ',', '.') }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if (!empty($invoice->notes))
                        <div class="p-2 bg-light border rounded-3">
                            <div class="text-muted small">Catatan</div>
                            <div>{{ $invoice->notes }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection