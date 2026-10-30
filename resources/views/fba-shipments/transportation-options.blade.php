@extends('layouts.app')

@section('title', 'Transportoption auswählen')

@section('content')
<div class="page-header">
    <a href="{{ route('fba-shipments.show', $shipment) }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)">
        <i data-lucide="arrow-left" width="14" height="14"></i> Zurück
    </a>
    <div class="page-title">Transportoption auswählen</div>
    <div class="page-subtitle">
        {{ $shipment->internal_ref }}
        <span class="status-badge {{ $shipment->packaging_type === 'ltl' ? 'status-warn' : 'status-ok' }}" style="margin-left:var(--space-2)">
            @if($shipment->packaging_type === 'ltl')
                <i data-lucide="package" width="12" height="12"></i> Palette (LTL)
            @else
                <i data-lucide="box" width="12" height="12"></i> Paket (SPD)
            @endif
        </span>
    </div>
</div>

@if(Session::has('success'))
    <div class="alert alert-ok">
        <i data-lucide="check-circle" width="18" height="18" class="alert-icon"></i>
        <div>{{ Session::get('success') }}</div>
    </div>
@endif
@if(Session::has('error'))
    <div class="alert alert-error">
        <i data-lucide="alert-triangle" width="18" height="18" class="alert-icon"></i>
        <div>{{ Session::get('error') }}</div>
    </div>
@endif

@foreach($optionsPerShipment as $amazonShipmentId => $options)
@php
    $allOptions = collect($options);
    $pcpOptions = $allOptions->filter(fn ($o) => strtoupper($o['shippingSolution'] ?? '') === 'AMAZON_PARTNERED_CARRIER');
    $selfShipOptions = $allOptions->filter(fn ($o) => strtoupper($o['shippingSolution'] ?? '') !== 'AMAZON_PARTNERED_CARRIER');
    $pcpGrouped = $pcpOptions->groupBy(fn ($o) => $o['shippingMode'] ?? 'UNKNOWN');
    $selfGrouped = $selfShipOptions->groupBy(fn ($o) => $o['shippingMode'] ?? 'UNKNOWN');
@endphp
<div class="card" style="margin-bottom:var(--space-4)">
    <div class="card-title">
        <i data-lucide="truck" width="16" height="16"></i>
        Shipment: {{ substr($amazonShipmentId, 0, 16) }}…
    </div>

    @if($allOptions->isEmpty())
        <p style="color:var(--text-muted);font-size:0.875rem">Keine Transportoptionen verfügbar.</p>
    @else

        {{-- ── Amazon Partnered Carrier (PCP) — immer sichtbar ── --}}
        @if($pcpOptions->isNotEmpty())
        <div style="margin-bottom:var(--space-3)">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-2)">
                <i data-lucide="badge-check" width="14" height="14" style="color:var(--color-success)"></i>
                <span style="font-weight:600;font-size:0.875rem">Amazon Partnered Carrier</span>
                <span class="status-badge status-ok" style="font-size:0.7rem">Empfohlen</span>
            </div>

            <div style="overflow-x:auto">
                <table class="article-table">
                    <thead>
                        <tr>
                            <th>Carrier</th>
                            <th>Versandart</th>
                            <th>Label-Kosten</th>
                            <th>Lieferung bis</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pcpOptions as $option)
                            @php
                                $optionId = $option['transportationOptionId'] ?? '';
                                $carrierAlpha = $option['carrier']['alphaCode'] ?? '';
                                $carrierName = $option['carrier']['name'] ?? $carrierAlpha ?? 'Unbekannt';
                                $shippingMode = $option['shippingMode'] ?? '';
                                $deliveryDate = $option['estimatedDeliveryDate'] ?? null;
                                $quote = $option['quote'] ?? null;
                                $labelCost = $quote['cost']['amount'] ?? null;
                                $labelCurrency = $quote['cost']['code'] ?? null;
                                $isAlreadySelected = $shipment->transportationOptions()
                                    ->where('amazon_shipment_id', $amazonShipmentId)
                                    ->where('transportation_option_id', $optionId)
                                    ->whereNotNull('confirmed_at')
                                    ->exists();
                            @endphp
                            <tr style="{{ $isAlreadySelected ? 'background:var(--bg-secondary)' : '' }}">
                                <td style="font-weight:500">
                                    {{ $carrierName }}
                                    @if($carrierAlpha && $carrierAlpha !== $carrierName)
                                        <span style="color:var(--text-muted);font-size:0.75rem">({{ $carrierAlpha }})</span>
                                    @endif
                                </td>
                                <td>
                                    @if(strtoupper($shippingMode) === 'GROUND_SMALL_PARCEL')
                                        <span>Paket (SPD)</span>
                                    @elseif(in_array(strtoupper($shippingMode), ['FREIGHT_LTL', 'FREIGHT_FTL_PALLET', 'FREIGHT_FTL_NONPALLET']))
                                        <span>Fracht (LTL)</span>
                                    @else
                                        <span>{{ $shippingMode }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($labelCost !== null)
                                        <span style="font-weight:600;color:var(--color-success)">{{ number_format($labelCost, 2, ',', '.') }} {{ $labelCurrency }}</span>
                                    @else
                                        <span style="color:var(--text-muted)">–</span>
                                    @endif
                                </td>
                                <td>{{ $deliveryDate ? \Carbon\Carbon::parse($deliveryDate)->format('d.m.Y') : '–' }}</td>
                                <td>
                                    @if($isAlreadySelected)
                                        <span class="status-badge status-ok"><i data-lucide="check" width="12" height="12"></i> Ausgewählt</span>
                                    @else
                                        @php
                                            $confirmMsg = "Amazon-Partner-Carrier " . $carrierName . " auswählen?";
                                            $confirmMsg .= "\nPreis: " . ($labelCost !== null ? number_format($labelCost, 2, ',', '.') . ' ' . $labelCurrency : 'unbekannt');
                                            $confirmMsg .= "\nVersandart: " . $shippingMode;
                                            $confirmMsg .= "\nShipment: " . substr($amazonShipmentId, 0, 20) . "…";
                                        @endphp
                                        <form method="POST" action="{{ route('fba-shipments.select-transportation-option', $shipment) }}" style="display:inline">
                                            @csrf
                                            <input type="hidden" name="shipment_id" value="{{ $amazonShipmentId }}">
                                            <input type="hidden" name="transportation_option_id" value="{{ $optionId }}">
                                            <input type="hidden" name="shipment_type" value="PCP">
                                            <input type="hidden" name="carrier_name" value="{{ $carrierName }}">
                                            <input type="hidden" name="carrier_id" value="{{ $carrierAlpha }}">
                                            <input type="hidden" name="shipping_mode" value="{{ $shippingMode }}">
                                            <input type="hidden" name="shipping_solution" value="{{ $option['shippingSolution'] ?? 'AMAZON_PARTNERED_CARRIER' }}">
                                            <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('{{ addslashes($confirmMsg) }}')">
                                                <i data-lucide="check-circle" width="14" height="14"></i> Bestätigen
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ── Eigenversand — collapsible ── --}}
        @if($selfShipOptions->isNotEmpty())
        @php
            $selfShipId = 'self-ship-' . $amazonShipmentId;
        @endphp
        <details style="margin-bottom:var(--space-3)">
            <summary style="cursor:pointer;display:flex;align-items:center;gap:var(--space-2);padding:var(--space-2) 0;font-weight:600;font-size:0.875rem;color:var(--text-muted);user-select:none">
                <i data-lucide="truck" width="14" height="14"></i>
                Eigenversand ({{ $selfShipOptions->count() }} Option{{ $selfShipOptions->count() > 1 ? 'en' : '' }})
                <i data-lucide="chevron-down" width="14" height="14" style="transition:transform 0.2s"></i>
            </summary>

            @foreach($selfGrouped as $shippingMode => $modeOptions)
            @php
                $isLtlMode = in_array(strtoupper($shippingMode), ['FREIGHT_LTL', 'FREIGHT_FTL_PALLET', 'FREIGHT_FTL_NONPALLET']);
            @endphp
            <div style="margin-bottom:var(--space-2);margin-left:var(--space-4)">
                <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-1)">
                    @if($isLtlMode)
                        <i data-lucide="package" width="12" height="12" style="color:var(--text-muted)"></i>
                        <span style="font-size:0.8rem;font-weight:500">Fracht (LTL / Palette)</span>
                    @elseif(strtoupper($shippingMode) === 'GROUND_SMALL_PARCEL')
                        <i data-lucide="box" width="12" height="12" style="color:var(--text-muted)"></i>
                        <span style="font-size:0.8rem;font-weight:500">Paket (SPD)</span>
                    @else
                        <span style="font-size:0.8rem;font-weight:500">{{ $shippingMode }}</span>
                    @endif
                </div>

                <div style="overflow-x:auto">
                    <table class="article-table">
                        <thead>
                            <tr>
                                <th>Carrier</th>
                                <th>Versandart</th>
                                <th>Lieferung bis</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($modeOptions as $option)
                                @php
                                    $optionId = $option['transportationOptionId'] ?? '';
                                    $carrierAlpha = $option['carrier']['alphaCode'] ?? '';
                                    $carrierName = $option['carrier']['name'] ?? $carrierAlpha ?? 'Unbekannt';
                                    $deliveryDate = $option['estimatedDeliveryDate'] ?? null;
                                    $isAlreadySelected = $shipment->transportationOptions()
                                        ->where('amazon_shipment_id', $amazonShipmentId)
                                        ->where('transportation_option_id', $optionId)
                                        ->whereNotNull('confirmed_at')
                                        ->exists();
                                @endphp
                                <tr style="{{ $isAlreadySelected ? 'background:var(--bg-secondary)' : '' }}">
                                    <td style="font-weight:500">
                                        {{ $carrierName }}
                                        @if($carrierAlpha && $carrierAlpha !== $carrierName)
                                            <span style="color:var(--text-muted);font-size:0.75rem">({{ $carrierAlpha }})</span>
                                        @endif
                                    </td>
                                    <td style="font-size:0.85rem">
                                        @if(strtoupper($shippingMode) === 'GROUND_SMALL_PARCEL')
                                            Paket (SPD)
                                        @elseif(in_array(strtoupper($shippingMode), ['FREIGHT_LTL', 'FREIGHT_FTL_PALLET', 'FREIGHT_FTL_NONPALLET']))
                                            Fracht (LTL)
                                        @else
                                            {{ $shippingMode }}
                                        @endif
                                    </td>
                                    <td>{{ $deliveryDate ? \Carbon\Carbon::parse($deliveryDate)->format('d.m.Y') : '–' }}</td>
                                    <td>
                                        @if($isAlreadySelected)
                                            <span class="status-badge status-ok"><i data-lucide="check" width="12" height="12"></i> Ausgewählt</span>
                                        @else
                                            <form method="POST" action="{{ route('fba-shipments.select-transportation-option', $shipment) }}" style="display:inline">
                                                @csrf
                                                <input type="hidden" name="shipment_id" value="{{ $amazonShipmentId }}">
                                                <input type="hidden" name="transportation_option_id" value="{{ $optionId }}">
                                                <input type="hidden" name="shipment_type" value="NON_PCP">
                                                <input type="hidden" name="shipping_mode" value="{{ $shippingMode }}">
                                                <input type="hidden" name="shipping_solution" value="{{ $option['shippingSolution'] ?? 'USE_YOUR_OWN_CARRIER' }}">
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    <i data-lucide="check" width="14" height="14"></i> Auswählen
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        </details>
        @endif

    @endif
</div>
@endforeach

<script>lucide.createIcons();</script>
@endsection
