@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
    <div class="d-flex flex-wrap gap-2 mb-3" role="tablist" aria-label="Jenis laporan">
        @foreach ($reports as $reportType => $reportLabel)
            @if (($reportType === 'invoices' && \App\Services\FeatureGateService::allows('unpaid_reports')) ||
                ($reportType === 'production' && \App\Services\FeatureGateService::allows('operational_reports')) ||
                in_array($reportType, ['transactions', 'payments'], true))
                <a href="{{ route('reports.index', ['type' => $reportType]) }}"
                    class="btn btn-sm {{ $type === $reportType ? 'btn-dark' : 'btn-light border' }} rounded-3">
                    {{ $reportLabel }}
                </a>
            @endif
        @endforeach
    </div>

    <section class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="type" value="{{ $type }}">
                <div class="col-sm-6 col-lg-3">
                    <label for="date-from" class="form-label small fw-semibold mb-1">Dari tanggal</label>
                    <input id="date-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                        class="form-control form-control-sm rounded-3" onchange="this.form.submit()">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="date-to" class="form-label small fw-semibold mb-1">Sampai tanggal</label>
                    <input id="date-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                        class="form-control form-control-sm rounded-3" onchange="this.form.submit()">
                </div>
                <div class="col-sm-12 col-lg">
                    <label for="status" class="form-label small fw-semibold mb-1">Status</label>
                    <div class="inkora-select-wrap">
                        <i class="bi bi-funnel select-lead-icon"></i>
                        <select id="status" name="status" class="form-select form-select-sm inkora-select"
                            onchange="this.form.submit()">
                            @if ($type === 'invoices')
                                <option value="" @selected((string) ($filters['status'] ?? '') === '')>Tagihan belum lunas (default)</option>
                            @elseif ($type === 'payments')
                                <option value="" @selected((string) ($filters['status'] ?? '') === '')>Pembayaran valid (default)</option>
                            @else
                                <option value="" @selected((string) ($filters['status'] ?? '') === '')>Semua kecuali dibatalkan (default)</option>
                            @endif
                            @foreach ($statuses as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}" @selected((string) ($filters['status'] ?? '') === (string) $statusValue)>
                                    {{ $statusLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-sm-12 col-lg-auto d-flex gap-2">
                    <button type="submit" class="btn btn-dark btn-sm px-3 rounded-3">
                        <i class="bi bi-search me-1"></i> Terapkan
                    </button>
                    @if (!empty($filters['date_from']) || !empty($filters['date_to']) || (string) ($filters['status'] ?? '') !== '')
                        <a href="{{ route('reports.index', ['type' => $type]) }}"
                            class="btn btn-light btn-sm border rounded-3">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    <div class="row g-2 mb-3">
        @foreach ($summary as $item)
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body p-3">
                        <div class="text-muted small mb-1">{{ $item['label'] }}</div>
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

    <section class="card">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0">{{ $title }}</h6>
                    <p class="text-muted small mb-0">
                        {{ $rows->count() }} baris data &middot; Dibuat {{ $generatedAt->translatedFormat('d M Y H:i') }}
                    </p>
                </div>
                <a href="{{ route('reports.export', request()->query()) }}" class="btn btn-sm btn-lime rounded-3 fw-semibold">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle table-hover mb-0">
                    <thead>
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
                                <td colspan="6" class="text-center text-muted py-4">Tidak ada data untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($rows->isNotEmpty())
                        <tfoot>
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