@component('mail::message')
# Connexion depuis un nouvel appareil

Bonjour {{ $userName }},

Une connexion à votre compte **MYHOTEL237** vient d'être détectée
depuis un appareil que nous n'avions **pas encore vu** associé à
votre profil.

@component('mail::panel')
**Date** : {{ $loginAt }}
**Adresse IP** : {{ $ipAddress }}
**Appareil / Navigateur** : {{ $userAgent }}
@endcomponent

Si **c'est bien vous** (nouveau téléphone, nouveau poste, navigateur
réinstallé), vous n'avez rien à faire — cette alerte ne se
reproduira plus pour cet appareil.

Si **ce n'est pas vous**, révoquez immédiatement la session depuis
votre profil et changez votre mot de passe.

[Gérer mes sessions]({{ $sessionsUrl }})

@slot('subcopy')
Cet email fait partie du dispositif de sécurité MYHOTEL237. Si vous
ne reconnaissez pas cette activité, contactez-nous à
[security@hotel-erp.local](mailto:security@hotel-erp.local).
@endslot
@endcomponent
