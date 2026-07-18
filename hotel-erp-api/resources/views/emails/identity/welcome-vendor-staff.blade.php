@component('mail::message')
# Bienvenue dans l'équipe Maison, {{ $name }} 👋

Vous venez d'être ajouté(e) à l'équipe plateforme Maison en tant
que **{{ $roleLabel }}**.

{{ $roleDescription }}

[Accéder à la console plateforme]({{ $loginUrl }})

— L'équipe Maison

@slot('subcopy')
Cet email vous a été envoyé car un super_admin vous a ajouté à
l'équipe plateforme Maison. Si vous n'êtes pas à l'origine de
cette demande, contactez-nous à [security@hotel-erp.local](mailto:security@hotel-erp.local).
@endslot
@endcomponent
