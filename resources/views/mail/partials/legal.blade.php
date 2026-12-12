@php($legalLinks = app(\App\Services\Instance\InstanceService::class)->legalLinks())
@if ($legalLinks)

<small>@foreach ($legalLinks as $link)[{{ $link['label'] }}]({{ $link['url'] }})@unless ($loop->last) · @endunless @endforeach</small>
@endif
