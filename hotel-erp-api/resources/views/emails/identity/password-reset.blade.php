@component('mail::message')
# Réinitialisation de votre mot de passe

Bonjour {{ $name }},

Vous (ou quelqu'un se faisant passer pour vous) a demandé la
réinitialisation du mot de passe de votre compte Maison.

[Choisir un nouveau mot de passe]({{ $resetUrl }})

Ce lien expire dans **{{ $expiresInMinutes }} minutes**. Passé ce
délai, vous devrez refaire une demande depuis l'écran de connexion.

Si vous n'êtes pas à l'origine de cette demande, vous pouvez
ignorer cet email — votre mot de passe actuel reste inchangé.

— L'équipe Maison

@slot('subcopy')
Lien direct : [{{ $resetUrl }}]({{ $resetUrl }})
@endslot
@endcomponent
