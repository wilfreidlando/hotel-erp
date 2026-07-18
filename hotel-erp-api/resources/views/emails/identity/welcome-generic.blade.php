@component('mail::message')
# Bienvenue chez Maison, {{ $name }} 👋

Votre compte est activé. Vous pouvez dès maintenant accéder à
votre espace.

[Se connecter]({{ $loginUrl }})

— L'équipe Maison

@slot('subcopy')
Si vous n'êtes pas à l'origine de cette demande, contactez-nous
à [security@hotel-erp.local](mailto:security@hotel-erp.local).
@endslot
@endcomponent
