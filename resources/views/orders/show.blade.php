@extends('layouts.app')
@section('title', 'Detail Pesanan ' . $order->order_number)

@section('content')
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div
                            class="rounded-circle bg-dark text-white d-flex align-items-center justify-content-center fw-bold fs-4 avatar-circle-lg">
                            {{ strtoupper(substr($order->customer->customer_name ?? 'P', 0, 1)) }}
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0">{{ $order->order_number }}</h5>
                            <small class="text-muted">Dibuat
                                {{ $order->order_date?->translatedFormat('d M Y') }}</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted">Customer / Pemesan</div>
                        <div class="fw-semibold">{{ $order->customer->customer_name ?? '-' }}</div>
                        <div class="small text-muted">{{ $order->customer->phone ?? '-' }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Status Pesanan</div>
                        <span class="badge rounded-pill bg-dark px-3 py-1 mt-1">{{ $order->status_label }}</span>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Dicatat Oleh</div>
                        <div class="fw-semibold">{{ $order->creator->name ?? 'Sistem' }}</div>
                    </div>
                    <div class="mb-4">
                        <div class="small text-muted">Catatan Pesanan</div>
                        <div class="fw-semibold">{{ $order->notes ?? '-' }}</div>
                    </div>

                    <div class="d-flex gap-2">
                        @if ($order->order_status !== 'cancelled')
                            <a href="{{ route('orders.edit', $order) }}" class="btn btn-lime flex-grow-1">
                                <i class="bi bi-pencil me-1"></i> Edit Pesanan
                            </a>
                        @endif
                        <a href="{{ route('orders.index') }}" class="btn btn-light border rounded-3">Kembali</a>
                    </div>
                </div>
            </div>

            @if ($order->latestInvoice)
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">Ringkasan Tagihan</h6>
                        @php $payStatus = $order->latestInvoice->payment_status; @endphp
                        <span
                            class="badge rounded-pill {{ $payStatus === 'paid' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-dark' }}">
                            {{ $order->latestInvoice->status_label }}
                        </span>
                    </div>
                    <div class="card-body p-4 small">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">No. Invoice</span>
                            <a href="{{ route('invoices.show', $order->latestInvoice) }}"
                                class="fw-bold text-decoration-none text-dark">
                                {{ $order->latestInvoice->invoice_number }}
                            </a>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Jatuh Tempo</span>
                            <span>{{ $order->latestInvoice->due_date?->translatedFormat('d M Y') ?? '-' }}</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total Tagihan</span>
                            <span class="fw-semibold">Rp
                                {{ number_format($order->latestInvoice->total_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Sudah Dibayar</span>
                            <span class="text-success fw-semibold">Rp
                                {{ number_format($order->latestInvoice->paid_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between fs-6 mt-2 pt-2 border-top mb-3">
                            <span class="fw-bold">Sisa Tagihan</span>
                            <span class="fw-bold text-danger">Rp
                                {{ number_format($order->latestInvoice->remaining_amount, 0, ',', '.') }}</span>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="{{ route('invoices.show', $order->latestInvoice) }}"
                                class="btn btn-sm btn-dark rounded-3">
                                <i class="bi bi-file-earmark-text me-1"></i> Buka Detail Invoice
                            </a>
                            @if ($order->latestInvoice->remaining_amount > 0 && $order->order_status !== 'cancelled')
                                <a href="{{ route('payments.create', ['invoice_id' => $order->latestInvoice->id]) }}"
                                    class="btn btn-sm btn-lime">
                                    <i class="bi bi-wallet2 me-1"></i> Input Pembayaran
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Daftar Item Pesanan ({{ $order->items->count() }})</h6>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Produk / Item Cetak</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Harga Satuan</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($order->items as $item)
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
                                        <td class="text-end fw-bold">Rp
                                            {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">Tidak ada item pada pesanan
                                            ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <th colspan="3" class="text-end">Total Pesanan</th>
                                    <th class="text-end fs-5 fw-bold">Rp
                                        {{ number_format($order->total_amount, 0, ',', '.') }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection