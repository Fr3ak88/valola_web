@extends('layouts.app')
@section('title', 'Plan Detail')
@section('content')
    <div style="display:flex;align-items:center;gap:var(--space-4);margin-bottom:var(--space-6)">
        <a href="{{ route('fba-shipments.plans') }}" class="btn btn-ghost btn-sm">
            <i data-lucide="arrow-left" width="16" height="16"></i>
        </a>
        <div>
            <h2 class="font-semibold text-xl" style="color:var(--text-primary);line-height:1.2">
                {{ $plan['name'] ?? 'Plan ' . substr($plan['inboundPlanId'] ?? '', 0, 12) }}
            </h2>
            <p class="text-sm" style="color:var(--text-secondary);margin-top:2px">{{ $plan['inboundPlanId'] ?? '–' }}</p>
        </div>
        @php
            $status = $plan['status'] ?? 'UNKNOWN';
            $statusBg = match($status) {
                'ACTIVE' => 'var(--success-bg)',
                'VOIDED', 'CANCELLED' => 'var(--error-bg)',
                default => 'var(--bg-tertiary)',
            };
            $statusColor = match($status) {
                'ACTIVE' => 'var(--success)',
                'VOIDED', 'CANCELLED' => 'var(--error)',
                default => 'var(--text-secondary)',
            };
        @endphp
        <span style="margin-left:auto;font-size:0.75rem;font-weight:600;padding:var(--space-1) var(--space-3);border-radius:var(--radius-full);background:{{ $statusBg }};color:{{ $statusColor }};">
            {{ $status }}
        </span>
    </div>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Plan-Grunddaten --}}
            <div class="card" style="padding:var(--space-6);margin-bottom:var(--space-6)">
                <h3 style="font-size:1rem;font-weight:600;color:var(--text-primary);margin-bottom:var(--space-4)">
                    <i data-lucide="info" width="16" height="16" style="display:inline;vertical-align:middle;margin-right:var(--space-2)"></i>
                    Plan-Informationen
                </h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:var(--space-4)">
                    <div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);margin-bottom:2px">Plan-ID</div>
                        <div style="font-size:0.875rem;color:var(--text-primary);font-weight:500;font-family:monospace">{{ $plan['inboundPlanId'] ?? '–' }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);margin-bottom:2px">Name</div>
                        <div style="font-size:0.875rem;color:var(--text-primary);font-weight:500">{{ $plan['name'] ?? '–' }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);margin-bottom:2px">Marketplace</div>
                        <div style="font-size:0.875rem;color:var(--text-primary);font-weight:500">{{ $plan['marketplaceId'] ?? '–' }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);margin-bottom:2px">Labeling</div>
                        <div style="font-size:0.875rem;color:var(--text-primary);font-weight:500">{{ $plan['labelingPreference'] ?? '–' }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);margin-bottom:2px">Erstellt</div>
                        <div style="font-size:0.875rem;color:var(--text-primary);font-weight:500">{{ $plan['creationTime'] ?? '–' }}</div>
                    </div>
                </div>
            </div>

            {{-- Shipments --}}
            @if(!empty($plan['shipments']))
                @foreach($plan['shipments'] as $shipment)
                    @php
                        $sid = $shipment['shipmentId'] ?? '';
                        $items = $shipmentItems[$sid] ?? [];
                        $ss = $shipment['status'] ?? 'UNKNOWN';
                        $ssBg = match($ss) {
                            'SHIPPED' => 'var(--success-bg)',
                            'RECEIVING', 'READY_TO_SHIP' => 'var(--info-bg)',
                            'ERROR', 'VOIDED' => 'var(--error-bg)',
                            default => 'var(--bg-tertiary)',
                        };
                        $ssColor = match($ss) {
                            'SHIPPED' => 'var(--success)',
                            'RECEIVING', 'READY_TO_SHIP' => 'var(--info)',
                            'ERROR', 'VOIDED' => 'var(--error)',
                            default => 'var(--text-secondary)',
                        };
                    @endphp
                    <div class="card" style="padding:var(--space-6);margin-bottom:var(--space-6)">
                        <div style="display:flex;align-items:center;gap:var(--space-3);margin-bottom:var(--space-4)">
                            <i data-lucide="package" width="18" height="18" style="color:var(--accent)"></i>
                            <h3 style="font-size:1rem;font-weight:600;color:var(--text-primary)">{{ $shipment['name'] ?? $sid }}</h3>
                            <span style="font-size:0.75rem;font-weight:500;padding:var(--space-1) var(--space-2);border-radius:var(--radius-full);background:{{ $ssBg }};color:{{ $ssColor }};">
                                {{ $ss }}
                            </span>
                        </div>

                        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:var(--space-4);margin-bottom:var(--space-4)">
                            <div>
                                <div style="font-size:0.75rem;color:var(--text-secondary);margin-bottom:2px">Shipment-ID</div>
                                <div style="font-size:0.875rem;color:var(--text-primary);font-weight:500;font-family:monospace">{{ $sid }}</div>
                            </div>
                            <div>
                                <div style="font-size:0.75rem;color:var(--text-secondary);margin-bottom:2px">Ziel-FC</div>
                                <div style="font-size:0.875rem;color:var(--text-primary);font-weight:500">{{ $shipment['destinationFC'] ?? '–' }}</div>
                            </div>
                            <div>
                                <div style="font-size:0.75rem;color:var(--text-secondary);margin-bottom:2px">Label-Pflicht</div>
                                <div style="font-size:0.875rem;color:var(--text-primary);font-weight:500">{{ $shipment['labelingRequirement'] ?? '–' }}</div>
                            </div>
                            <div>
                                <div style="font-size:0.75rem;color:var(--text-secondary);margin-bottom:2px">Carrier</div>
                                <div style="font-size:0.875rem;color:var(--text-primary);font-weight:500">{{ $shipment['carrierName'] ?? '–' }}</div>
                            </div>
                        </div>

                        {{-- Items --}}
                        @if(count($items) > 0)
                            <div style="border-top:1px solid var(--border);padding-top:var(--space-4)">
                                <h4 style="font-size:0.875rem;font-weight:600;color:var(--text-primary);margin-bottom:var(--space-3)">
                                    <i data-lucide="list" width="14" height="14" style="display:inline;vertical-align:middle;margin-right:var(--space-1)"></i>
                                    Artikel ({{ count($items) }})
                                </h4>
                                <div style="overflow-x:auto">
                                    <table style="width:100%;border-collapse:collapse;font-size:0.8125rem">
                                        <thead>
                                            <tr>
                                                <th style="text-align:left;padding:var(--space-2) var(--space-3);border-bottom:2px solid var(--border);color:var(--text-secondary);font-weight:500">MSKU</th>
                                                <th style="text-align:left;padding:var(--space-2) var(--space-3);border-bottom:2px solid var(--border);color:var(--text-secondary);font-weight:500">ASIN</th>
                                                <th style="text-align:right;padding:var(--space-2) var(--space-3);border-bottom:2px solid var(--border);color:var(--text-secondary);font-weight:500">Menge</th>
                                                <th style="text-align:left;padding:var(--space-2) var(--space-3);border-bottom:2px solid var(--border);color:var(--text-secondary);font-weight:500">Prep</th>
                                                <th style="text-align:left;padding:var(--space-2) var(--space-3);border-bottom:2px solid var(--border);color:var(--text-secondary);font-weight:500">Label</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($items as $item)
                                                <tr style="border-bottom:1px solid var(--border)">
                                                    <td style="padding:var(--space-2) var(--space-3);color:var(--text-primary);font-weight:500">{{ $item['msku'] ?? '–' }}</td>
                                                    <td style="padding:var(--space-2) var(--space-3);color:var(--text-secondary);font-family:monospace;font-size:0.75rem">{{ $item['asin'] ?? '–' }}</td>
                                                    <td style="padding:var(--space-2) var(--space-3);color:var(--text-primary);text-align:right;font-weight:500">{{ $item['quantity'] ?? '–' }}</td>
                                                    <td style="padding:var(--space-2) var(--space-3);color:var(--text-secondary)">{{ $item['prepDetails'][0]['prepOwner'] ?? 'NONE' }}</td>
                                                    <td style="padding:var(--space-2) var(--space-3);color:var(--text-secondary)">{{ $item['prepDetails'][0]['labelOwner'] ?? 'NONE' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @else
                            <div style="border-top:1px solid var(--border);padding-top:var(--space-3);color:var(--text-secondary);font-size:0.8125rem">
                                Keine Artikel-Details verfügbar
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif

            {{-- Rohdaten (Debug) --}}
            @if(!empty($plan['operationProblems']))
                <div class="card" style="padding:var(--space-6);border:1px solid var(--error)">
                    <h3 style="font-size:1rem;font-weight:600;color:var(--error);margin-bottom:var(--space-4)">
                        <i data-lucide="alert-triangle" width="16" height="16" style="display:inline;vertical-align:middle;margin-right:var(--space-2)"></i>
                        Operation-Probleme
                    </h3>
                    <pre style="font-size:0.75rem;color:var(--text-primary);background:var(--bg-secondary);padding:var(--space-4);border-radius:var(--radius-sm);overflow-x:auto">{{ json_encode($plan['operationProblems'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            @endif
        </div>
    </div>

    <script>lucide.createIcons();</script>
@endsection
