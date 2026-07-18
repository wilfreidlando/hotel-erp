@component('mail::message')
# Réponse de l'équipe Maison à votre ticket

Bonjour {{ $customerName }},

L'équipe Maison a répondu à votre ticket **{{ $ticketSubject }}**
({{ $ticketCategory }} · priorité {{ $ticketPriority }}).

> {{ $messageBody }}

[Voir le ticket et répondre]({{ $ticketUrl }})

Si notre réponse résout votre problème, vous pouvez marquer le
ticket comme résolu depuis votre console.

— L'équipe Maison

@slot('subcopy')
Vous recevez cet email car vous avez ouvert un ticket support
sur [{{ config('app.url') }}]({{ config('app.url') }}). Pour ne plus
recevoir ces emails, fermez le ticket depuis votre console.
@endslot
@endcomponent
