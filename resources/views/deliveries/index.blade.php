@extends('layouts.app')
@section('title', 'Pengiriman')

@section('content')
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="text-muted small">Belum Dikirim</div>
                    <h4 class="fw-bold mb-0">{{ $summary['not_shipped'] }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="text-muted small">Dalam Pengiriman</div>
                    <h4 class="fw-bold mb-0 text-primary">{{ $summary['in_transit'] }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="text-muted small">Sudah Diterima</div>
                    <h4 class="fw-bold mb-0 text-success">{{ $summary['delivered'] }}</h4>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <h6 class="fw-bold mb-0">Daftar Pengiriman</h6>
                    <p class="text-muted small mb-0">Kelola jadwal, resi, dan status serah terima pesanan</p>
                </div>
                <button type="button" class="btn btn-sm btn-lime" data-bs-toggle="modal"
                    data-bs-target="#addDeliveryModal">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Pengiriman
                </button>
            </div>

            <form method="GET" action="{{ route('deliveries.index') }}" class="row g-2 align-items-center mb-3">
                <div class="col-md-5">
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="form-control form-control-sm rounded-3"
                        placeholder="Cari no. pesanan, pelanggan, alamat, atau resi...">
                </div>
                <div class="col-md-3">
                    <div class="inkora-select-wrap">
                        <i class="bi bi-funnel select-lead-icon"></i>
                        <select name="delivery_status" class="form-select form-select-sm inkora-select" aria-label="Filter Status Pengiriman" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected((string) request('delivery_status') === (string) $key)>{{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark btn-sm px-3">
                        <i class="bi bi-search me-1"></i> Filter
                    </button>
                </div>
                @if (request()->filled('search') || request()->filled('delivery_status'))
                    <div class="col-auto">
                        <a href="{{ route('deliveries.index') }}" class="btn btn-light btn-sm border rounded-3">Reset</a>
                    </div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-sm align-middle table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Pesanan / Pelanggan</th>
                            <th>Metode & Alamat</th>
                            <th>Tanggal Kirim</th>
                            <th>Status</th>
                            <th>Update Status & Resi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($deliveries as $delivery)
                            @php
                                $badgeClass = match ($delivery->delivery_status) {
                                    'delivered' => 'bg-success-subtle text-success',
                                    'in_transit' => 'bg-info-subtle text-dark',
                                    default => 'bg-warning-subtle text-dark',
                                };
                                $latestLog = $delivery->logs->first();
                            @endphp
                            <tr>
                                <td>
                                    @if ($delivery->order)
                                        <a href="{{ route('orders.show', $delivery->order) }}"
                                            class="fw-semibold text-decoration-none text-dark">
                                            {{ $delivery->order->order_number }}
                                        </a>
                                    @else
                                        <span class="fw-semibold">-</span>
                                    @endif
                                    <div class="text-muted small">{{ $delivery->order?->customer?->customer_name ?? '-' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium small">{{ $delivery->delivery_method }}</div>
                                    <div class="text-muted small">{{ $delivery->delivery_address }}</div>
                                    @if (!empty($delivery->tracking_number))
                                        <div class="small text-primary">Resi: {{ $delivery->tracking_number }}</div>
                                    @endif
                                </td>
                                <td>{{ $delivery->delivery_date?->format('d/m/Y') ?? '-' }}</td>
                                <td>
                                    <span
                                        class="badge rounded-pill {{ $badgeClass }}">{{ $delivery->status_label }}</span>
                                    @if ($latestLog)
                                        <div class="text-muted small mt-1">
                                            {{ $latestLog->updater?->name ?? 'Sistem' }}
                                            @if ($latestLog->updated_at)
                                                · {{ $latestLog->updated_at->format('d/m H:i') }}
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <form action="{{ route('deliveries.update-status', $delivery) }}" method="POST"
                                        class="d-flex flex-wrap gap-1 align-items-center">
                                        @csrf
                                        <select name="delivery_status" class="form-select form-select-sm rounded-3 w-auto"
                                            required>
                                            @foreach ($statuses as $value => $label)
                                                <option value="{{ $value }}" @selected((string) $delivery->delivery_status === (string) $value)>
                                                    {{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="tracking_number"
                                            value="{{ $delivery->tracking_number }}"
                                            class="form-control form-control-sm rounded-3 w-auto" placeholder="No. resi">
                                        <input type="text" name="notes"
                                            class="form-control form-control-sm rounded-3 w-auto" placeholder="Catatan">
                                        <button type="submit" class="btn btn-sm btn-lime py-0 px-2">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    Belum ada data pengiriman.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($deliveries->hasPages())
                <div class="mt-2">
                    {{ $deliveries->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Modal Tambah Pengiriman -->
    <div class="modal fade" id="addDeliveryModal" tabindex="-1" aria-labelledby="addDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <form action="{{ route('deliveries.store') }}" method="POST">
                    @csrf
                    <div class="modal-header py-2 px-3">
                        <h6 class="modal-title fw-bold mb-0" id="addDeliveryModalLabel">Tambah Pengiriman</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-3">
                        <div class="mb-2">
                            <label class="form-label fw-semibold small mb-1">Pesanan <span
                                    class="text-danger">*</span></label>
                            <select name="order_id" id="deliveryOrderSelect" class="form-select form-select-sm rounded-3"
                                required>
                                <option value="">-- Pilih Pesanan --</option>
                                @foreach ($availableOrders as $ord)
                                    <option value="{{ $ord->id }}"
                                        data-address="{{ $ord->customer?->address ?? '' }}">
                                        {{ $ord->order_number }} — {{ $ord->customer?->customer_name ?? '-' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Tanggal Kirim <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="delivery_date" value="{{ now()->toDateString() }}"
                                    class="form-control form-control-sm rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Metode <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="delivery_method"
                                    class="form-control form-control-sm rounded-3" placeholder="Kurir Toko / JNE / Ambil"
                                    required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold small mb-1">No. Resi (opsional)</label>
                            <input type="text" name="tracking_number" class="form-control form-control-sm rounded-3"
                                placeholder="Masukkan nomor resi jika ada">
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold small mb-1">Alamat Tujuan <span
                                    class="text-danger">*</span></label>
                            <textarea name="delivery_address" id="deliveryAddressInput" rows="2"
                                class="form-control form-control-sm rounded-3" placeholder="Alamat lengkap pengiriman" required></textarea>
                        </div>
                        <div>
                            <label class="form-label fw-semibold small mb-1">Catatan</label>
                            <input type="text" name="notes" class="form-control form-control-sm rounded-3"
                                placeholder="Catatan tambahan (opsional)">
                        </div>
                    </div>
                    <div class="modal-footer py-2 px-3">
                        <button type="button" class="btn btn-sm btn-light border rounded-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-lime px-3">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const orderSelect = document.getElementById('deliveryOrderSelect');
                const addressInput = document.getElementById('deliveryAddressInput');
                if (orderSelect && addressInput) {
                    orderSelect.addEventListener('change', () => {
                        const selected = orderSelect.options[orderSelect.selectedIndex];
                        if (selected && selected.dataset.address && !addressInput.value.trim()) {
                            addressInput.value = selected.dataset.address;
                        }
                    });
                }
            });
        </script>
    @endpush
@endsection