{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($urls as $url)
    <url>
        <loc>{{ $url }}</loc>
@foreach ($urls as $code => $href)
        <xhtml:link rel="alternate" hreflang="{{ $code }}" href="{{ $href }}"/>
@endforeach
@if (in_array($defaultUrl, $urls, true))
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $defaultUrl }}"/>
@endif
    </url>
@endforeach
</urlset>
