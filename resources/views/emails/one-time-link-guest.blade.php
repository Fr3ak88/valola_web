<p>Hallo{{ $link->guest_name ? ' '.$link->guest_name : '' }},</p>

<p>{{ $tenant->company ?: $tenant->name }} hat einen vertraulichen Einmal-Link für Sie bereitgestellt.</p>

<p><strong>{{ $link->title }}</strong></p>

<p><a href="{{ $shareUrl }}">Vertrauliche Daten einmalig anzeigen</a></p>

<p>Der Link kann nur einmal geöffnet werden und ist bis {{ $link->expires_at->format('d.m.Y H:i') }} gültig.</p>
