@component('mail::message')
# Bonjour {{ $name }} 👋

Votre établissement **{{ $hotelName }}** est en ligne. Vous pouvez
commencer à utiliser Maison immédiatement.

**Plan activé** : {{ $planName }} — {{ $trialDays }} jours d'essai.

Pendant cette période, vous avez accès à toutes les fonctionnalités
de votre plan, sans carte bancaire requise. Vous serez prévenu(e) par
email avant la fin de l'essai.

[Accéder à mon espace]({{ $loginUrl }})

@component('mail::button', ['url' => $onboardingUrl, 'color' => 'gold'])
Configurer mon premier hôtel
@endcomponent

## Et maintenant ?

1. **Configurez vos chambres** — créez vos catégories (Standard,
   Deluxe, Suite…) et vos chambres physiques.
2. **Définissez vos tarifs** — un plan BAR + vos saisons hautes
   et basses.
3. **Invitez votre équipe** — réception, gouvernante, technique,
   avec les bons rôles.
4. **Si vous gérez une chaîne** — ajoutez vos autres hôtels
   depuis votre console ; chacun hérite d'un essai gratuit.

Notre équipe est disponible dans votre console si vous avez la
moindre question. Bon démarrage !

— L'équipe Maison

@slot('subcopy')
Cet email vous a été envoyé car vous venez de créer un compte
sur [{{ config('app.url') }}]({{ config('app.url') }}).
@endslot
@endcomponent
