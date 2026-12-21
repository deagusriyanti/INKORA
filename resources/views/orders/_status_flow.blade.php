@php
    $flowSteps = [
        'received' => ['label' => 'Diterima', 'icon' => 'bi-inbox'],
        'queued' => ['label' => 'Antrean Produksi', 'icon' => 'bi-hourglass-split'],
        'in_production' => ['label' => 'Diproduksi', 'icon' => 'bi-cpu'],
        'completed' => ['label' => 'Produksi Selesai', 'icon' => 'bi-check2-circle'],
        'ready' => ['label' => 'Siap Kirim/Ambil', 'icon' => 'bi-box-seam'],
        'handed_over' => ['label' => 'Diserahkan', 'icon' => 'bi-truck'],
    ];

    $statusKeys = array_keys($flowSteps);
    $currentStatus = (string) ($order->order_status ?? 'received');
    $isCancelled = $currentStatus === 'cancelled';
    $currentIndex = array_search($currentStatus, $statusKeys, true);

    if ($currentIndex === false) {
        $currentIndex = -1;
    }

    // Ambil waktu terakhir untuk masing-masing status dari production_logs
    $stepTimes = [];
    if ($order->relationLoaded('productionLogs') && $order->productionLogs) {
        foreach ($order->productionLogs->sortBy('updated_at') as $log) {
            $stepTimes[$log->status] = $log->updated_at;
        }
    }

    // Gabungkan log produksi & pengiriman menjadi 1 timeline riwayat
    $combinedLogs = collect();

    if ($order->relationLoaded('productionLogs') && $order->productionLogs) {
        foreach ($order->productionLogs as $pl) {
            $combinedLogs->push([
                'type' => 'Produksi',
                'status' => $flowSteps[$pl->status]['label'] ?? ucfirst(str_replace('_', ' ', (string) $pl->status)),
                'notes' => $pl->notes,
                'user' => $pl->updater?->name ?? 'Sistem',
                'time' => $pl->updated_at,
                'badge' => 'bg-info-subtle text-dark',
            ]);
        }
    }

    if ($order->relationLoaded('delivery') && $order->delivery && $order->delivery->relationLoaded('logs')) {
        $deliveryLabels = [
            'not_shipped' => 'Belum Dikirim',
            'in_transit' => 'Dalam Pengiriman',
            'delivered' => 'Diterima Pelanggan',
        ];

        foreach ($order->delivery->logs as $dl) {
            $combinedLogs->push([
                'type' => 'Pengiriman',
                'status' => $deliveryLabels[$dl->status] ?? ucfirst(str_replace('_', ' ', (string) $dl->status)),
                'notes' => $dl->notes,
                'user' => $dl->updater?->name ?? 'Sistem',
                'time' => $dl->updated_at,
                'badge' => 'bg-success-subtle text-success',
            ]);
        }
    }

    $combinedLogs = $combinedLogs->sortByDesc('time')->values();
@endphp

<div class="card mb-3">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <h6 class="fw-bold mb-0">Alur Progres Pesanan</h6>
                <p class="text-muted small mb-0">Pantau posisi terakhir pesanan {{ $order->order_number }}</p>
            </div>
            @if ($isCancelled)
                <span class="badge rounded-pill bg-danger-subtle text-danger">Pesanan Dibatalkan</span>
            @elseif ($order->delivery)
                <span class="badge rounded-pill bg-light border text-dark">
                    <i class="bi bi-truck me-1"></i> {{ $order->delivery->status_label }}
                </span>
            @endif
        </div>

        @if (!$isCancelled)
            <div class="inkora-flow">
                @foreach ($flowSteps as $key => $meta)
                    @php
                        $idx = array_search($key, $statusKeys, true);
                        $stateClass = '';
                        if ($idx < $currentIndex) {
                            $stateClass = 'is-done';
                        } elseif ($idx === $currentIndex) {
                            $stateClass = 'is-active';
                        }
                        $time = $stepTimes[$key] ?? null;
                    @endphp
                    <div class="inkora-flow-step {{ $stateClass }}">
                        <div class="inkora-flow-icon">
                            <i class="bi {{ $meta['icon'] }}"></i>
                        </div>
                        <div class="inkora-flow-label">{{ $meta['label'] }}</div>
                        @if ($time)
                            <div class="inkora-flow-time">{{ $time->format('d/m H:i') }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if ($combinedLogs->isNotEmpty())
            <div class="mt-3 pt-2 border-top">
                <div class="small fw-semibold text-muted mb-2">Riwayat Perubahan Status</div>
                <div class="d-flex flex-column gap-2">
                    @foreach ($combinedLogs as $log)
                        <div class="d-flex justify-content-between align-items-start gap-2 small">
                            <div>
                                <span class="badge rounded-pill {{ $log['badge'] }} me-1">{{ $log['type'] }}</span>
                                <span class="fw-semibold">{{ $log['status'] }}</span>
                                @if (!empty($log['notes']))
                                    <span class="text-muted">— {{ $log['notes'] }}</span>
                                @endif
                            </div>
                            <div class="text-muted text-nowrap">
                                {{ $log['user'] }}
                                @if ($log['time'])
                                    · {{ $log['time']->format('d/m/Y H:i') }}
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>