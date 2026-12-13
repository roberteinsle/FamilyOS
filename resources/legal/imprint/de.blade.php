@if ($v['imprint_intro'])
{!! $v['imprint_intro'] !!}

@endif
## Angaben gemäß § 5 DDG

{!! $v['name'] !!}\
{!! $v['address'] !!}
@if ($v['represented_by'])

Vertreten durch: {!! $v['represented_by'] !!}
@endif

## Kontakt

- E-Mail: {!! $v['email_link'] !!}
@if ($v['phone_link'])
- Telefon: {!! $v['phone_link'] !!}
@endif
@if ($v['register_court'] || $v['register_number'])

## Registereintrag

@if ($v['register_court'])
- Registergericht: {!! $v['register_court'] !!}
@endif
@if ($v['register_number'])
- Registernummer: {!! $v['register_number'] !!}
@endif
@endif
@if ($v['vat_id'])

## Umsatzsteuer-ID

Umsatzsteuer-Identifikationsnummer gemäß § 27a UStG: {!! $v['vat_id'] !!}
@endif
@if ($v['supervisory_authority'])

## Aufsichtsbehörde

{!! $v['supervisory_authority'] !!}
@endif
@if ($v['professional_info'])

## Berufsrechtliche Angaben

{!! $v['professional_info'] !!}
@endif
@if ($v['responsible_mstv'])

## Verantwortlich für den Inhalt nach § 18 Abs. 2 MStV

{!! $v['responsible_mstv'] !!}
@endif

## Verbraucherstreitbeilegung

@if ($v['consumer_arbitration'])
Wir nehmen an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teil.
@if ($v['arbitration_body'])

Zuständig ist:\
{!! $v['arbitration_body'] !!}
@endif
@else
Wir sind nicht bereit und nicht verpflichtet, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen.
@endif

## Über diese Instanz

{!! $app !!} ({!! $url !!}) ist eine Instanz der Open-Source-App FamilyOS (Lizenz AGPL-3.0) und wird von dem oben genannten Betreiber betrieben.
@if ($v['imprint_outro'])

{!! $v['imprint_outro'] !!}
@endif
