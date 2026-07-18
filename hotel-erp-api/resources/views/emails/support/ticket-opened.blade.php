@component('mail::message')
# Nouveau ticket · {{ $ticketPriority }} — {{ $hotelName }}

**{{ $customerName }}** ({{ $customerEmail }}) vient d'ouvrir un
ticket de catégorie **{{ $ticketCategory }}**.

## {{ $ticketSubject }}

> {{ $ticketBody }}

@component('mail::button', ['url' => $ticketUrl, 'color' => 'gold'])
Répondre au ticket
@endcomponent

— L'équipe Maison

@slot('subcopy')
Email automatique — pour ne plus recevoir ces alertes, configure
les canaux de notification dans votre console plateforme.
@endslot
@endcomponent
