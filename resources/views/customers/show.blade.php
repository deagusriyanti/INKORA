@extends('layouts.app')
@section('title', 'Detail Pelanggan')

@section('content')
    @php
        $custName = $customer->customer_name ?? $customer->name ?? '-';
        $initial  = strtoupper(substr($custName, 0, 1));
        $orders   = $customer->orders ?? collect();
    @endphp

    <div class="row g-3">
        <!-- Profil Pelanggan (Kiri) -->
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Profil Pelanggan</h6>
                    <a href="{{ route('customers.index') }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">Kembali</a>
                </div>
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center fw-bold avatar-circle-lg flex-shrink-0">
                            {{ $initial }}
                        </div>
                        <div class="min-w-0">
                            <h6 class="fw-bold mb-0 text-truncate">{{ $custName }}</h6>
                            @if (!empty($customer->company_name))
                                <div class="text-muted small text-truncate">{{ $customer->company_name }}</div>
                            @endif
                            <span class="badge rounded-pill bg-success-subtle text-success mt-1">
                                {{ $orders->count() }} Pesanan
                            </span>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2 border-top pt-2 small">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">Telepon / WA</span>
                            <span class="fw-medium text-end">{{ $customer->phone ?? '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">Email</span>
                            <span class="fw-medium text-end text-break">{{ $customer->email ?? '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">Alamat</span>
                            <span class="fw-medium text-end">{{ $customer->address ?? '-' }}</span>
                        </div>
                        @if (!empty($customer->notes))
                            <div class="border-top pt-2">
                                <div class="text-muted mb-1">Catatan</div>
                                <div class="bg-light border rounded-3 p-2">{{ $customer->notes }}</div>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex gap-2 mt-3 pt-2 border-top">
                        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-lime flex-grow-1">
                            <i class="bi bi-pencil me-1"></i> Edit
                        </a>
                        <form action="{{ route('customers.destroy', $customer) }}" method="POST"
                              onsubmit="return confirm('Hapus pelanggan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Pesanan Pelanggan (Kanan) -->
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0">Riwayat Pesanan</h6>
                        <small class="text-muted">Daftar transaksi atas nama {{ $custName }}</small>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('orders.create'))
                        <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="btn btn-sm btn-dark">
                            <i class="bi bi-plus-lg me-1"></i> Pesanan Baru
                        </a>
                    @endif
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No. Pesanan</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($orders as $order)
                                    <tr>
                                        <td class="fw-semibold">{{ $order->order_number }}</td>
                                        <td>{{ $order->order_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>
                                            <span class="badge rounded-pill text-bg-light border text-dark">
                                                {{ $order->status_label ?? $order->order_status }}
                                            </span>
                                        </td>
                                        <td class="text-end fw-semibold">
                                            Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                        </td>
                                        <td class="text-end">
                                            @if (\Illuminate\Support\Facades\Route::has('orders.show'))
                                                <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                                                    Detail
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">
                                            Belum ada riwayat pesanan untuk pelanggan ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection