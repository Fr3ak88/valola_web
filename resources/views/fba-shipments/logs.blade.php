@extends('layouts.app')
@section('title', 'Logs: ' . $shipment->internal_ref)
@section('content')
    <div style="display:flex;align-items:center;gap:var(--space-4);margin-bottom:var(--space-6)">
        <a href="{{ route('fba-shipments.show', $shipment) }}" class="btn btn-ghost btn-sm">
            <i data-lucide="arrow-left" width="16" height="16"></i>
        </a>
        <div>
            <h2 class="font-semibold text-xl" style="color:var(--text-primary);line-height:1.2">
                Logs: {{ $shipment->internal_ref }}
            </h2>
            <p class="text-sm" style="color:var(--text-secondary);margin-top:2px">Shipment #{{ $shipment->id }} · {{ count($logEntries) }} Einträge</p>
        </div>
    </div>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Inbound Plan Request --}}
            @if($planRequest)
                <div class="card" style="padding:var(--space-6);margin-bottom:var(--space-6)">
                    <h3 style="font-size:1rem;font-weight:600;color:var(--text-primary);margin-bottom:var(--space-4)">
                        <i data-lucide="file-json" width="16" height="16" style="display:inline;vertical-align:middle;margin-right:var(--space-2)"></i>
                        Letzter Inbound Plan Request
                    </h3>
                    <pre style="font-size:0.75rem;color:var(--text-primary);background:var(--bg-secondary);padding:var(--space-4);border-radius:var(--radius-sm);overflow-x:auto;max-height:500px;white-space:pre-wrap">{{ $planRequest }}</pre>
                </div>
            @endif

            {{-- Laravel Logs --}}
            <div class="card" style="padding:var(--space-6)">
                <h3 style="font-size:1rem;font-weight:600;color:var(--text-primary);margin-bottom:var(--space-4)">
                    <i data-lucide="terminal" width="16" height="16" style="display:inline;vertical-align:middle;margin-right:var(--space-2)"></i>
                    Laravel Log (letzte 500 Zeilen, gefiltert)
                </h3>

                @if(count($logEntries) > 0)
                    <div style="font-family:monospace;font-size:0.6875rem;line-height:1.6;background:#0d1117;color:#c9d1d9;padding:var(--space-4);border-radius:var(--radius-sm);overflow-x:auto;max-height:600px;overflow-y:auto">
                        @foreach($logEntries as $line)
                            @php
                                $line = htmlspecialchars($line);
                                if (str_contains($line, 'ERROR')) {
                                    $color = '#f85149';
                                } elseif (str_contains($line, 'WARNING')) {
                                    $color = '#d29922';
                                } elseif (str_contains($line, 'INFO')) {
                                    $color = '#58a6ff';
                                } else {
                                    $color = '#c9d1d9';
                                }
                            @endphp
                            <div style="color:{{ $color }};border-bottom:1px solid #21262d;padding:2px 0">{{ $line }}</div>
                        @endforeach
                    </div>
                @else
                    <div style="text-align:center;padding:var(--space-8) 0;color:var(--text-secondary)">
                        <i data-lucide="inbox" width="32" height="32" style="margin:0 auto var(--space-2);opacity:0.3"></i>
                        <p>Keine passenden Log-Einträge gefunden</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>lucide.createIcons();</script>
@endsection
