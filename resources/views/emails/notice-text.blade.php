{!! $title !!}

Bonjour {!! $name !!},

@foreach ($lines as $line)
{!! $line !!}

@endforeach
@foreach ($rows as $label => $value)
{!! $label !!} : {!! $value !!}
@endforeach
@if ($actionUrl)

{!! $actionLabel !!} : {!! $actionUrl !!}
@endif
@if ($note)

{!! $note !!}
@endif

--
DEAL TO DEAL. Gardez vos échanges et vos paiements sur la plateforme.
@if ($optOutUrl)
Ne plus recevoir ces alertes : {!! $optOutUrl !!}
@endif
