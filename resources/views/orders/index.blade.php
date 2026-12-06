@extends('layouts.app')
@section('title', 'Manajemen Pesanan')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-0">Daftar Pesanan</h5>
                <small class="text-muted">Kelola data pesanan percetakan dan pantau status produksinya</small>
            </div>
            <a href="{{ route('orders.create') }}" class="btn btn-lime">
                <i class="bi bi-plus-lg me-1"></i> Tambah Pesanan
            </a>
        </div>

        <div class="card-body p-4">
            <form method="GET" action="{{ route('orders.index') }}" class="row g-2 mb-4">
                <div class="col-md-4">
                    <input type="text" name="search" value="{{ $search }}" class="form-control rounded-3"
                        placeholder="Cari nomor pesanan atau nama customer...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select rounded-3">
                        <option value="">-- Semua Status --</option>
                        <option value="received" {{ $status === 'received' ? 'selected' : '' }}>Pesanan Diterima</option>
                        <option value="queued" {{ $status === 'queued' ? 'selected' : '' }}>Menunggu Produksi</option>
                        <option value="in_production" {{ $status === 'in_production' ? 'selected' : '' }}>Sedang Diproduksi</option>
                        <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Produksi Selesai</option>
                        <option value="ready" {{ $status === 'ready' ? 'selected' : '' }}>Siap Dikirim/Diambil</option>
                        <option value="handed_over" {{ $status === 'handed_over' ? 'selected' : '' }}>Sudah Diserahkan</option>
                        <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark rounded-3 px-3">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                    @if ($search || $status)
                        <a href="{{ route('orders.index') }}" class="btn btn-light border rounded-3">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-muted small">
                            <th>No. Pesanan</th>
                            <th>Customer</th>
                            <th>Tanggal Pesan</th>
                            <th class="text-end">Total Tagihan</th>
                            <th class="text-center">Status Pesanan</th>
                            <th class="text-center">Status Pembayaran</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            @php
                                $orderBadge = match($order->order_status) {
                                    'received' => 'bg-info-subtle text-info border border-info-subtle',
                                    'queued' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                                    'in_production' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                    'completed', 'ready' => 'bg-primary-subtle text-primary border border-primary-subtle',
                                    'handed_over' => 'bg-success-subtle text-success border border-success-subtle',
                                    'cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                    default => 'bg-light text-dark border',
                                };
                                $invStatus = $order->latestInvoice?->payment_status;
                                $payBadge = match($invStatus) {
                                    'paid' => 'bg-success-subtle text-success',
                                    'dp', 'partial' => 'bg-warning-subtle text-warning-emphasis',
                                    'unpaid' => 'bg-danger-subtle text-danger',
                                    'cancelled' => 'bg-secondary-subtle text-secondary',
                                    default => 'bg-light text-muted',
                                };
                            @endphp
                            <tr>
                                <td class="fw-semibold">
                                    <a href="{{ route('orders.show', $order) }}"
                                        class="text-decoration-none text-dark">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $order->customer->customer_name ?? '-' }}</div>
                                    <div class="small text-muted">{{ $order->customer->phone ?? '-' }}</div>
                                </td>
                                <td>{{ $order->order_date?->format('d M Y') }}</td>
                                <td class="text-end fw-semibold">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-3 {{ $orderBadge }}">
                                        {{ $order->status_label }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if($order->latestInvoice)
                                        <a href="{{ route('invoices.show', $order->latestInvoice) }}" class="text-decoration-none">
                                            <span class="badge rounded-pill px-3 {{ $payBadge }}">
                                                {{ $order->latestInvoice->status_label }}
                                            </span>
                                        </a>
                                    @else
                                        <span class="badge rounded-pill bg-light text-muted border px-3">-</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('orders.show', $order) }}"
                                        class="btn btn-sm btn-light border rounded-3" title="Detail Pesanan">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($order->order_status !== 'cancelled')
                                        <a href="{{ route('orders.edit', $order) }}"
                                            class="btn btn-sm btn-light border rounded-3" title="Edit Pesanan">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('orders.destroy', $order) }}" method="POST"
                                            class="d-inline" onsubmit="return confirm('Batalkan pesanan {{ $order->order_number }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"
                                                title="Batalkan Pesanan">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada data pesanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $orders->links() }}
            </div>
        </div>
    </div>
@endsection