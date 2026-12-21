@extends('layouts.app')
@section('title', 'Edit Pelanggan')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Edit Data Pelanggan</h6>
                    <a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">Kembali</a>
                </div>
                <div class="card-body p-3">
                    <form action="{{ route('customers.update', $customer) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Nama Pelanggan <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="customer_name"
                                       value="{{ old('customer_name', $customer->customer_name ?? $customer->name) }}"
                                       class="form-control form-control-sm rounded-3 @error('customer_name') is-invalid @enderror"
                                       required>
                                @error('customer_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">No. Telepon / WhatsApp</label>
                                <input type="text"
                                       name="phone"
                                       value="{{ old('phone', $customer->phone) }}"
                                       class="form-control form-control-sm rounded-3 @error('phone') is-invalid @enderror"
                                       placeholder="08xxxxxxxxxx">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email"
                                   name="email"
                                   value="{{ old('email', $customer->email) }}"
                                   class="form-control form-control-sm rounded-3 @error('email') is-invalid @enderror"
                                   placeholder="email@contoh.com (opsional)">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold">Alamat</label>
                            <textarea name="address"
                                      rows="2"
                                      class="form-control form-control-sm rounded-3 @error('address') is-invalid @enderror"
                                      placeholder="Alamat lengkap pelanggan (opsional)">{{ old('address', $customer->address) }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Catatan</label>
                            <textarea name="notes"
                                      rows="2"
                                      class="form-control form-control-sm rounded-3 @error('notes') is-invalid @enderror"
                                      placeholder="Catatan khusus pelanggan (opsional)">{{ old('notes', $customer->notes) }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-light border rounded-3">Batal</a>
                            <button type="submit" class="btn btn-sm btn-lime px-3">
                                <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection