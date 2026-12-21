@extends('layouts.app')
@section('title', 'Antrean Produksi')

@section('content')
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="text-muted small">Menunggu / Antrean</div>
                    <h4 class="fw-bold mb-0">{{ $summary['queued'] }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="text-muted small">Sedang Diproduksi</div>
                    <h4 class="fw-bold mb-0 text-primary">{{ $summary['in_production'] }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="text-muted small">Selesai / Siap Ambil</div>
                    <h4 class="fw-bold mb-0 text-success">{{ $summary['completed'] }}</h4>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <h6 class="fw-bold mb-0">Pemantauan & Status Produksi</h6>
                    <p class="text-muted small mb-0">Perbarui progres cetak setiap pesanan secara langsung</p>
                </div>
            </div>

            <form method="GET" action="{{ route('production.index') }}" class="row g-2 align-items-center mb-3">
                <div class="col-md-5">
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="form-control form-control-sm rounded-3"
                        placeholder="Cari no. pesanan atau nama pelanggan...">
                </div>
                <div class="col-md-3">
                    <div class="inkora-select-wrap">
                        <i class="bi bi-funnel select-lead-icon"></i>
                        <select name="order_status" class="form-select form-select-sm inkora-select" aria-label="Filter Status Produksi" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected((string) request('order_status') === (string) $key)>{{ $label }}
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
                @if (request()->filled('search') || request()->filled('order_status'))
                    <div class="col-auto">
                        <a href="{{ route('production.index') }}" class="btn btn-light btn-sm border rounded-3">Reset</a>
                    </div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-sm align-middle table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Rincian Item</th>
                            <th>Status Saat Ini</th>
                            <th>Update Progres</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $badgeClass = match ($order->order_status) {
                                    'completed', 'ready', 'handed_over' => 'bg-success-subtle text-success',
                                    'in_production', 'queued' => 'bg-info-subtle text-dark',
                                    default => 'bg-warning-subtle text-dark',
                                };
                                $statusLabel =
                                    $statuses[$order->order_status] ?? ucfirst((string) $order->order_status);
                                $latestLog = $order->productionLogs->sortByDesc('updated_at')->first();
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('orders.show', $order) }}"
                                        class="fw-semibold text-decoration-none text-dark">
                                        {{ $order->order_number }}
                                    </a>
                                    <div class="text-muted small">
                                        {{ $order->order_date ? \Illuminate\Support\Carbon::parse($order->order_date)->format('d/m/Y') : '-' }}
                                    </div>
                                </td>
                                <td class="fw-medium">{{ $order->customer?->customer_name ?? '-' }}</td>
                                <td>
                                    @foreach ($order->items->take(2) as $item)
                                        <div class="small">
                                            {{ $item->product_name ?? '-' }}
                                            <span
                                                class="text-muted">({{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',') }})</span>
                                        </div>
                                    @endforeach
                                    @if ($order->items->count() > 2)
                                        <div class="text-muted small">+{{ $order->items->count() - 2 }} item lainnya</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge rounded-pill {{ $badgeClass }}">{{ $statusLabel }}</span>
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
                                    <form action="{{ route('production.update-status', $order) }}" method="POST"
                                        class="d-flex flex-wrap gap-1 align-items-center">
                                        @csrf
                                        <select name="status" class="form-select form-select-sm rounded-3 w-auto" required>
                                            @foreach ($statuses as $value => $label)
                                                <option value="{{ $value }}" @selected((string) $order->order_status === (string) $value)>
                                                    {{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="notes"
                                            class="form-control form-control-sm rounded-3 w-auto"
                                            placeholder="Catatan (opsional)">
                                        <button type="submit" class="btn btn-sm btn-lime py-0 px-2">
                                            Simpan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    Belum ada pesanan dalam antrean produksi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="mt-2">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection