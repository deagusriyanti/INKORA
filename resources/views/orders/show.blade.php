@extends('layouts.app')
@section('title', 'Detail Pesanan')

@section('content')
    @include('orders._status_flow', ['order' => $order])

    @php
        $statusLabels = \App\Http\Controllers\OrderController::ORDER_STATUSES;
        $statusText = $statusLabels[$order->order_status] ?? ucfirst((string) $order->order_status);
        $statusBadge = match ($order->order_status) {
            'completed', 'ready', 'handed_over' => 'bg-success-subtle text-success',
            'in_production', 'queued' => 'bg-info-subtle text-dark',
            'cancelled' => 'bg-danger-subtle text-danger',
            default => 'bg-warning-subtle text-dark',
        };
        $customerName = $order->customer?->customer_name ?? $order->customer?->name ?? '-';
        $orderDate = $order->order_date
            ? \Illuminate\Support\Carbon::parse($order->order_date)->format('d/m/Y')
            : '-';
    @endphp

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-0">Detail Pesanan: {{ $order->order_number }}</h6>
                <small class="text-muted">Ringkasan data pelanggan dan rincian item cetak</small>
            </div>
            <div class="d-flex gap-1">
                <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-lime py-0 px-2">
                    <i class="bi bi-pencil-square me-1"></i> Edit Pesanan
                </a>
                <a href="{{ route('orders.index') }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                    Kembali
                </a>
            </div>
        </div>

        <div class="card-body p-3">
            <div class="row g-2 mb-3">
                <div class="col-sm-6 col-md-4">
                    <div class="p-2 bg-light border rounded-3 h-100">
                        <div class="text-muted small">Pelanggan</div>
                        <div class="fw-semibold">{{ $customerName }}</div>
                        @if (!empty($order->customer?->phone))
                            <div class="text-muted small">{{ $order->customer->phone }}</div>
                        @endif
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="p-2 bg-light border rounded-3 h-100">
                        <div class="text-muted small">Tanggal Pesanan</div>
                        <div class="fw-semibold">{{ $orderDate }}</div>
                        <div class="text-muted small">Dibuat oleh: {{ $order->creator?->name ?? '-' }}</div>
                    </div>
                </div>
                <div class="col-sm-12 col-md-4">
                    <div class="p-2 bg-light border rounded-3 h-100">
                        <div class="text-muted small mb-1">Status</div>
                        <span class="badge rounded-pill {{ $statusBadge }}">{{ $statusText }}</span>
                    </div>
                </div>
            </div>

            @if (!empty($order->notes))
                <div class="p-2 bg-light border rounded-3 mb-3">
                    <div class="text-muted small">Catatan</div>
                    <div>{{ $order->notes }}</div>
                </div>
            @endif

            <h6 class="fw-bold mb-2">Rincian Item</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-end">Subtotal Item</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($order->items as $item)
                            @php
                                $itemName = $item->product_name ?? $item->item_name ?? '-';
                                $qty = (float) ($item->quantity ?? 0);
                                $unitPrice = (float) ($item->unit_price ?? 0);
                                $subtotal = (float) ($item->subtotal ?? $item->line_total ?? ($qty * $unitPrice));
                            @endphp
                            <tr>
                                <td class="fw-medium">{{ $itemName }}</td>
                                <td class="text-center">{{ rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',') }}</td>
                                <td class="text-end">Rp {{ number_format($unitPrice, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">Belum ada item pesanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total Pesanan</th>
                            <th class="text-end">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection