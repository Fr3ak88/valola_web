<p>{{ __('crm.invitation_greeting', ['name' => $customer->name ?: $customer->email]) }}</p>

<p>{{ __('crm.invitation_text', ['company' => $tenant->company ?: $tenant->name]) }}</p>

<p><a href="{{ $invitationUrl }}">{{ __('crm.activate_account') }}</a></p>

<p>{{ __('crm.invitation_expires') }}</p>
