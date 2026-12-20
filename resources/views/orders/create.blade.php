@extends('layouts.app')
@section('title', 'Tambah Pesanan')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            @if ($errors->any())
                <div class="alert alert-danger rounded-3 mb-3">
                    <div class="fw-semibold mb-1">Periksa kembali data yang dimasukkan:</div>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Tambah Pesanan Baru</h5>
                    <a href="{{ route('orders.index') }}" class="btn btn-sm btn-light border rounded-3">Kembali</a>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('orders.store') }}" method="POST">
                        @csrf

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Pelanggan <span class="text-danger">*</span></label>
                                <select name="customer_id" class="form-select rounded-3" required>
                                    <option value="">-- Pilih Pelanggan --</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                            {{ $customer->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Tanggal Pesanan <span class="text-danger">*</span></label>
                                <input type="date" name="order_date" value="{{ old('order_date', now()->toDateString()) }}"
                                    class="form-control rounded-3" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Item Pesanan <span class="text-danger">*</span></label>
                            <div class="p-3 bg-light border rounded-3">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted mb-1">Nama Produk / Jasa Cetak</label>
                                        <input type="text" name="items[0][item_name]" value="{{ old('items.0.item_name') }}"
                                            class="form-control rounded-3" placeholder="Nama produk / jasa cetak" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small text-muted mb-1">Jumlah</label>
                                        <input type="number" name="items[0][quantity]" value="{{ old('items.0.quantity', 1) }}"
                                            min="1" class="form-control rounded-3" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-muted mb-1">Harga Satuan</label>
                                        <input type="number" step="0.01" name="items[0][unit_price]"
                                            value="{{ old('items.0.unit_price', 0) }}" min="0" class="form-control rounded-3" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Catatan</label>
                            <textarea name="notes" rows="3" class="form-control rounded-3"
                                placeholder="Catatan tambahan pesanan atau produksi (opsional)">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('orders.index') }}" class="btn btn-light border rounded-3">Batal</a>
                            <button type="submit" class="btn btn-lime px-4">
                                <i class="bi bi-check-lg me-1"></i> Simpan Pesanan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
