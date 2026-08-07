@component('mail::message')
# Einladung zu {{ config('app.name') }}

Hallo,

du wurdest zu **{{ config('app.name') }}** eingeladen. Über den folgenden Link kannst du dein Konto einrichten:

@component('mail::button', ['url' => $registrationUrl])
Konto einrichten
@endcomponent

Dieser Link ist gültig bis **{{ $expiresAt->format('d.m.Y H:i') }} Uhr**.

Falls du diese Einladung nicht erwartet hast, kannst du diese E-Mail einfach ignorieren.

Viele Grüße
{{ config('app.name') }}
@endcomponent
