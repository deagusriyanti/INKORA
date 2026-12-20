@extends('layouts.app')
@section('title', 'Daftar Pesanan')

@section('content')
    @if (session('success'))
        <div class="alert alert-success rounded-3 mb-3">
            {{ session('success') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Daftar Pesanan</h4>
                    <p class="text-muted small mb-0">Kelola data pesanan dan transaksi percetakan Anda</p>
                </div>
                <a href="{{ route('orders.create') }}" class="btn btn-lime px-3 py-2 fw-semibold rounded-3">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Pesanan
                </a>
            </div>

            <form method="GET" action="{{ route('orders.index') }}" class="row g-2 align-items-center mb-4">
                <div class="col-md-5">
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="form-control rounded-3" placeholder="Cari no. pesanan atau pelanggan...">
                </div>
                <div class="col-md-3">
                    <select name="order_status" class="form-select rounded-3">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(request('order_status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark px-4 rounded-3">
                        <i class="bi bi-search me-1"></i> Filter
                    </button>
                </div>
                @if (request()->filled('search') || request()->filled('order_status'))
                    <div class="col-auto">
                        <a href="{{ route('orders.index') }}" class="btn btn-light border rounded-3">Reset</a>
                    </div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="table-light text-secondary small text-uppercase">
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Pelanggan</th>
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
                                <td>{{ $order->customer->name ?? '-' }}</td>
                                <td>{{ $order->order_date?->format('d/m/Y') ?? '-' }}</td>
                                <td>
                                    <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">
                                        {{ $order->status_label }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-light border rounded-3">
                                            Detail
                                        </a>
                                        <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-light border rounded-3">
                                            Edit
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    Belum ada data pesanan.
                                </td>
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