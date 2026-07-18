@component('mail::message')
@slot('subcopy')
{{ $subcopy ?? '' }}
@endslot
@endcomponent
