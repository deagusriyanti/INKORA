@extends('layouts.app')
@section('title', 'Daftar Pesanan')

@section('content')
    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0">Daftar Pesanan</h5>
                    <p class="text-muted small mb-0">Kelola data pesanan dan transaksi percetakan Anda</p>
                </div>
                <a href="{{ route('orders.create') }}" class="btn btn-lime">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Pesanan
                </a>
            </div>

            <form method="GET" action="{{ route('orders.index') }}" class="row g-2 align-items-center mb-3">
                <div class="col-md-5">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           class="form-control rounded-3"
                           placeholder="Cari no. pesanan atau pelanggan...">
                </div>
                <div class="col-md-3">
                    <div class="inkora-select-wrap">
                        <i class="bi bi-funnel select-lead-icon"></i>
                        <select name="order_status" class="form-select inkora-select" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected((string) request('order_status') === (string) $key)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark px-3">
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
                    <thead>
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
                                <td>{{ $order->customer->customer_name ?? $order->customer->name ?? '-' }}</td>
                                <td>{{ $order->order_date?->format('d/m/Y') ?? '-' }}</td>
                                <td>
                                    <span class="badge rounded-pill text-bg-light border text-dark">
                                        {{ $order->status_label }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-light border rounded-3">
                                            Detail
                                        </a>
                                        <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-light border rounded-3">
                                            Edit
                                        </a>
                                        <form action="{{ route('orders.destroy', $order) }}"
                                              method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Yakin ingin menghapus pesanan {{ $order->order_number }}? Semua item di dalamnya akan ikut terhapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus Pesanan">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Belum ada data pesanan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="mt-3">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection