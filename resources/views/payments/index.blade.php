@extends('layouts.app')
@section('title', 'Riwayat Pembayaran')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-0">Riwayat Pembayaran</h5>
                <small class="text-muted">Catatan pembayaran masuk (DP, cicilan, dan pelunasan) dari pelanggan</small>
            </div>
            <a href="{{ route('payments.create') }}" class="btn btn-lime">
                <i class="bi bi-plus-lg me-1"></i> Input Pembayaran
            </a>
        </div>

        <div class="card-body p-4">
            <form method="GET" action="{{ route('payments.index') }}" class="row g-2 mb-4">
                <div class="col-md-5">
                    <input type="text" name="search" value="{{ $search }}" class="form-control rounded-3"
                        placeholder="Cari nomor invoice atau nama customer...">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark rounded-3 px-3">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                    @if ($search)
                        <a href="{{ route('payments.index') }}" class="btn btn-light border rounded-3">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-muted small">
                            <th>Tanggal Bayar</th>
                            <th>No. Invoice</th>
                            <th>Customer</th>
                            <th>Metode</th>
                            <th>Catatan</th>
                            <th class="text-end">Nominal Bayar</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $payment)
                            <tr>
                                <td class="small">
                                    <div class="fw-semibold">{{ $payment->payment_date?->translatedFormat('d M Y') }}</div>
                                    <div class="text-muted">Oleh: {{ $payment->creator->name ?? 'Sistem' }}</div>
                                </td>
                                <td class="fw-semibold">
                                    @if ($payment->invoice)
                                        <a href="{{ route('invoices.show', $payment->invoice) }}"
                                            class="text-decoration-none text-dark">
                                            {{ $payment->invoice->invoice_number }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $payment->invoice->order->customer->customer_name ?? '-' }}
                                    </div>
                                    <div class="small text-muted">
                                        {{ $payment->invoice->order->order_number ?? '' }}
                                    </div>
                                </td>
                                <td>
                                    <span class="badge rounded-pill bg-light text-dark border px-3 text-uppercase">
                                        {{ $payment->payment_method }}
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    {{ \Illuminate\Support\Str::limit($payment->notes, 35) ?? '-' }}
                                </td>
                                <td class="text-end fw-bold">
                                    Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    @if ($payment->status === 'cancelled')
                                        <span
                                            class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-3">
                                            Dibatalkan
                                        </span>
                                    @else
                                        <span
                                            class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3">
                                            Valid
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($payment->invoice)
                                        <a href="{{ route('invoices.show', $payment->invoice) }}"
                                            class="btn btn-sm btn-light border rounded-3" title="Lihat Invoice">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </a>
                                    @endif
                                    @if ($payment->status !== 'cancelled')
                                        <form action="{{ route('payments.cancel', $payment) }}" method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Batalkan pembayaran Rp {{ number_format($payment->amount, 0, ',', '.') }} ini? Sisa tagihan invoice akan dihitung ulang.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"
                                                title="Batalkan Pembayaran">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Belum ada riwayat pembayaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $payments->links() }}
            </div>
        </div>
    </div>
@endsection