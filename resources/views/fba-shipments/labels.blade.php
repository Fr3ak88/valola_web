@extends('layouts.app')
@section('title', 'Labels')
@section('content')
    <div style="display:flex;align-items:center;gap:var(--space-4);margin-bottom:var(--space-6)">
        <a href="{{ route('fba-shipments.show', $shipment) }}" class="btn btn-ghost btn-sm">
            <i data-lucide="arrow-left" width="16" height="16"></i>
        </a>
        <div>
            <h2 class="font-semibold text-xl" style="color:var(--text-primary);line-height:1.2">Shipping Labels</h2>
            <p class="text-sm" style="color:var(--text-secondary);margin-top:2px">{{ $shipment->title }}</p>
        </div>
    </div>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @if(session('error'))
                <div style="background:var(--danger-bg);border:1px solid var(--danger-border);color:var(--danger-text);padding:var(--space-4);border-radius:var(--radius);margin-bottom:var(--space-6);font-size:0.875rem">
                    {{ session('error') }}
                </div>
            @endif

            @if(count($labels) > 0)
                @foreach($labels as $label)
                    @if(!empty($label['download_url']))
                        <div style="margin-bottom:var(--space-4)">
                            <div style="font-size:0.875rem;font-weight:500;color:var(--text-primary);margin-bottom:var(--space-2)">
                                {{ $label['shipment_confirmation_id'] ?? $label['filename'] }}
                            </div>
                            <iframe id="pdf-frame-{{ $loop->index }}" src="{{ $label['download_url'] }}" style="width:100%;height:600px;border:none;border-radius:var(--radius)"></iframe>
                        </div>
                    @endif
                @endforeach

                <div style="display:flex;gap:var(--space-3);margin-top:var(--space-6)">
                    <button onclick="printAllPdfs()" class="btn btn-primary">
                        <i data-lucide="printer" width="16" height="16"></i> Alle drucken
                    </button>
                    <a href="{{ route('fba-shipments.show', $shipment) }}" class="btn btn-secondary">Zurück</a>
                </div>
            @else
                <div class="card" style="padding:var(--space-6)">
                    <div style="text-align:center;padding:var(--space-8) 0;color:var(--text-secondary)">
                        <i data-lucide="printer" width="48" height="48" style="margin:0 auto var(--space-3);opacity:0.3"></i>
                        <p style="font-size:1rem;font-weight:500;color:var(--text-primary)">Keine Labels vorhanden</p>
                        <p style="font-size:0.875rem;margin-top:var(--space-2)">Labels werden erst nach Registrierung bei Amazon generiert.</p>
                    </div>
                </div>
                <div style="display:flex;gap:var(--space-3);margin-top:var(--space-4)">
                    <a href="{{ route('fba-shipments.show', $shipment) }}" class="btn btn-secondary">Zurück</a>
                </div>
            @endif
        </div>
    </div>

    <script>
        lucide.createIcons();

        function printAllPdfs() {
            var frames = document.querySelectorAll('iframe[id^="pdf-frame-"]');
            frames.forEach(function(frame, index) {
                setTimeout(function() {
                    if (frame.contentWindow) {
                        frame.contentWindow.print();
                    }
                }, index * 1000);
            });
        }
    </script>
@endsection
