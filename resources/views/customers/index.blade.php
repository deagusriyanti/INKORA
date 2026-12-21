@extends('layouts.app')
@section('title', 'Data Pelanggan')

@section('content')
    <div class="card">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <h6 class="fw-bold mb-0">Data Pelanggan</h6>
                    <p class="text-muted small mb-0">Kelola daftar pelanggan percetakan dan riwayat pesanannya</p>
                </div>
                <a href="{{ route('customers.create') }}" class="btn btn-lime btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Pelanggan
                </a>
            </div>

            <form method="GET" action="{{ route('customers.index') }}" class="row g-2 align-items-center mb-2">
                <div class="col-md-5">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           class="form-control form-control-sm rounded-3"
                           placeholder="Cari nama, no. HP, atau email pelanggan...">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark btn-sm px-3">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                </div>
                @if (request()->filled('search'))
                    <div class="col-auto">
                        <a href="{{ route('customers.index') }}" class="btn btn-light btn-sm border rounded-3">Reset</a>
                    </div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-sm align-middle table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>Kontak</th>
                            <th>Alamat</th>
                            <th class="text-center">Pesanan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $customer)
                            @php
                                $custName = $customer->customer_name ?? $customer->name ?? '-';
                                $initial  = strtoupper(substr($custName, 0, 1));
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center fw-semibold avatar-circle-sm flex-shrink-0">
                                            {{ $initial }}
                                        </div>
                                        <div>
                                            <div class="fw-semibold">{{ $custName }}</div>
                                            @if (!empty($customer->company_name))
                                                <div class="text-muted small">{{ $customer->company_name }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>{{ $customer->phone ?? '-' }}</div>
                                    @if (!empty($customer->email))
                                        <div class="text-muted small">{{ $customer->email }}</div>
                                    @endif
                                </td>
                                <td class="text-muted">{{ \Illuminate\Support\Str::limit($customer->address ?? '-', 45) }}</td>
                                <td class="text-center">
                                    <span class="badge rounded-pill text-bg-light border text-dark">
                                        {{ $customer->orders_count ?? $customer->orders?->count() ?? 0 }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                                            Detail
                                        </a>
                                        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                                            Edit
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    Belum ada data pelanggan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (method_exists($customers, 'hasPages') && $customers->hasPages())
                <div class="mt-2">
                    {{ $customers->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection