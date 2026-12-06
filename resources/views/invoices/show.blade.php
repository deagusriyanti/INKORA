@extends('layouts.app')
@section('title', 'Detail Tagihan ' . $invoice->invoice_number)

@section('content')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <a href="{{ route('invoices.index') }}" class="btn btn-light border rounded-3">
            <i class="bi bi-arrow-left me-1"></i> Daftar Tagihan
        </a>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-light border rounded-3">
                <i class="bi bi-printer me-1"></i> Cetak Nota
            </a>
            <a href="{{ route('invoices.pdf', $invoice) }}" class="btn btn-dark rounded-3">
                <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF
            </a>
            @if ($invoice->remaining_amount > 0 && $invoice->payment_status !== 'cancelled')
                <a href="{{ route('payments.create', ['invoice_id' => $invoice->id]) }}" class="btn btn-lime">
                    <i class="bi bi-wallet2 me-1"></i> Input Pembayaran
                </a>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-0">{{ $invoice->invoice_number }}</h5>
                        <small class="text-muted">
                            Tanggal Tagihan: {{ $invoice->invoice_date?->translatedFormat('d M Y') }}
                            @if ($invoice->due_date)
                                &bull; Jatuh Tempo: {{ $invoice->due_date->translatedFormat('d M Y') }}
                            @endif
                        </small>
                    </div>
                    @php
                        $statusBadge = match ($invoice->payment_status) {
                            'paid' => 'bg-success-subtle text-success border border-success-subtle',
                            'dp', 'partial' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                            'unpaid' => 'bg-danger-subtle text-danger border border-danger-subtle',
                            'cancelled' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                            default => 'bg-light text-dark border',
                        };
                    @endphp
                    <span class="badge rounded-pill px-3 py-2 {{ $statusBadge }}">
                        {{ $invoice->status_label }}
                    </span>
                </div>

                <div class="card-body p-4">
                    <div class="row g-3 mb-4 pb-3 border-bottom">
                        <div class="col-md-6">
                            <div class="small text-muted mb-1">Diterbitkan Oleh:</div>
                            <div class="fw-bold">{{ $company->company_name ?? 'INKORA Digital Printing' }}</div>
                            <div class="small text-muted">{{ $company->address ?? '-' }}</div>
                            <div class="small text-muted">{{ $company->phone ?? '' }}</div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <div class="small text-muted mb-1">Tagihan Kepada:</div>
                            <div class="fw-bold">{{ $invoice->order->customer->customer_name ?? '-' }}</div>
                            <div class="small text-muted">{{ $invoice->order->customer->phone ?? '-' }}</div>
                            <div class="small text-muted">{{ $invoice->order->customer->address ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>Deskripsi Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Harga Satuan</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($invoice->order->items ?? [] as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $item->product_name }}</div>
                                            @if ($item->item_notes)
                                                <div class="small text-muted">{{ $item->item_notes }}</div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            {{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }}
                                            {{ $item->unit }}
                                        </td>
                                        <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="text-end fw-semibold">Rp
                                            {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">Tidak ada rincian item.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <th colspan="3" class="text-end">Total Tagihan</th>
                                    <th class="text-end fs-5 fw-bold">Rp
                                        {{ number_format($invoice->total_amount, 0, ',', '.') }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Riwayat Pembayaran Invoice Ini ({{ $invoice->payments->count() }})</h6>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Tanggal</th>
                                    <th>Metode</th>
                                    <th>Catatan</th>
                                    <th>Dicatat Oleh</th>
                                    <th class="text-end">Nominal</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($invoice->payments as $payment)
                                    <tr>
                                        <td class="small">{{ $payment->payment_date?->translatedFormat('d M Y') }}</td>
                                        <td class="fw-semibold text-uppercase small">{{ $payment->payment_method }}</td>
                                        <td class="small text-muted">{{ $payment->notes ?? '-' }}</td>
                                        <td class="small">{{ $payment->creator->name ?? 'Sistem' }}</td>
                                        <td class="text-end fw-bold">Rp
                                            {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            @if ($payment->status === 'cancelled')
                                                <span class="badge rounded-pill bg-danger-subtle text-danger">Dibatalkan</span>
                                            @else
                                                <span class="badge rounded-pill bg-success-subtle text-success">Valid</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">Belum ada pembayaran masuk
                                            untuk tagihan ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="fw-bold mb-0">Ringkasan Pembayaran</h6>
                </div>
                <div class="card-body p-4 small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">No. Pesanan Terkait</span>
                        @if ($invoice->order)
                            <a href="{{ route('orders.show', $invoice->order) }}"
                                class="fw-bold text-decoration-none text-dark">
                                {{ $invoice->order->order_number }}
                            </a>
                        @else
                            <span>-</span>
                        @endif
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Tagihan</span>
                        <span class="fw-semibold">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Dibayar</span>
                        <span class="text-success fw-semibold">Rp
                            {{ number_format($invoice->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between fs-6 mt-2 pt-2 border-top">
                        <span class="fw-bold">Sisa Tagihan</span>
                        <span class="fw-bold {{ $invoice->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">
                            Rp {{ number_format($invoice->remaining_amount, 0, ',', '.') }}
                        </span>
                    </div>

                    @if (!empty($company->bank_info))
                        <div class="mt-4 p-3 bg-light rounded-3">
                            <div class="fw-bold mb-1"><i class="bi bi-bank me-1"></i> Info Rekening Pembayaran</div>
                            <div class="text-muted" style="white-space: pre-line;">{{ $company->bank_info }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection