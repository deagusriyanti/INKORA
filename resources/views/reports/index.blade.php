@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Laporan</h4>
        <p class="text-muted mb-0">Tinjau transaksi, pembayaran, tagihan, dan aktivitas produksi.</p>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4" role="tablist" aria-label="Jenis laporan">
        @foreach ($reports as $reportType => $reportLabel)
            @if (($reportType === 'invoices' && \App\Services\FeatureGateService::allows('unpaid_reports')) ||
                ($reportType === 'production' && \App\Services\FeatureGateService::allows('operational_reports')) ||
                in_array($reportType, ['transactions', 'payments'], true))
                <a href="{{ route('reports.index', ['type' => $reportType]) }}"
                    class="btn {{ $type === $reportType ? 'btn-dark' : 'btn-light border' }} rounded-3">
                    {{ $reportLabel }}
                </a>
            @endif
        @endforeach
    </div>

    <section class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('reports.index') }}" class="row g-3 align-items-end">
                <input type="hidden" name="type" value="{{ $type }}">
                <div class="col-sm-6 col-lg-3">
                    <label for="date-from" class="form-label fw-semibold">Dari tanggal</label>
                    <input id="date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}"
                        class="form-control rounded-3">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="date-to" class="form-label fw-semibold">Sampai tanggal</label>
                    <input id="date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}"
                        class="form-control rounded-3">
                </div>
                <div class="col-sm-8 col-lg-4">
                    <label for="status" class="form-label fw-semibold">Status</label>
                    <select id="status" name="status" class="form-select rounded-3">
                        @if ($type === 'invoices')
                            <option value="" @selected($filters['status'] === '')>Tagihan belum lunas (default)</option>
                        @elseif ($type === 'payments')
                            <option value="" @selected($filters['status'] === '')>Pembayaran valid (default)</option>
                        @else
                            <option value="" @selected($filters['status'] === '')>Semua kecuali dibatalkan (default)</option>
                        @endif
                        @foreach ($statuses as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}" @selected($filters['status'] === $statusValue)>
                                {{ $statusLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dark rounded-3 flex-grow-1">Terapkan</button>
                    <a href="{{ route('reports.index', ['type' => $type]) }}" class="btn btn-light border rounded-3">Reset</a>
                </div>
            </form>
        </div>
    </section>

    <div class="row g-3 mb-4">
        @foreach ($summary as $item)
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <div class="text-muted small mb-2">{{ $item['label'] }}</div>
                        <div class="fs-4 fw-bold">
                            @if ($item['format'] === 'currency')
                                Rp {{ number_format($item['value'], 0, ',', '.') }}
                            @else
                                {{ number_format($item['value'], 0, ',', '.') }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <section class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h5 class="fw-bold mb-1">{{ $title }}</h5>
                    <p class="text-muted small mb-0">
                        {{ $rows->count() }} baris data &middot; Dibuat {{ $generatedAt->translatedFormat('d M Y H:i') }}
                    </p>
                </div>
                <a href="{{ route('reports.export', request()->query()) }}" class="btn btn-lime rounded-3 fw-semibold">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
                </a>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="table-light text-secondary small text-uppercase">
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor</th>
                            <th>Pelanggan</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="text-end">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="text-nowrap">{{ $row['date'] }}</td>
                                <td class="fw-semibold">{{ $row['reference'] }}</td>
                                <td>{{ $row['party'] }}</td>
                                <td><span class="badge rounded-pill bg-light text-dark border">{{ $row['status'] }}</span></td>
                                <td>{{ $row['detail'] }}</td>
                                <td class="text-end text-nowrap">Rp {{ number_format($row['amount'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">Tidak ada data untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($rows->isNotEmpty())
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="5" class="text-end">Total nominal pada daftar</th>
                                <th class="text-end text-nowrap">Rp {{ number_format($rows->sum('amount'), 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </section>
@endsection
