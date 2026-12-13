@if ($v['imprint_intro'])
{!! $v['imprint_intro'] !!}

@endif
## Información según el § 5 DDG (ley alemana de servicios digitales)

{!! $v['name'] !!}\
{!! $v['address'] !!}
@if ($v['represented_by'])

Representado por: {!! $v['represented_by'] !!}
@endif

## Contacto

- Correo electrónico: {!! $v['email_link'] !!}
@if ($v['phone_link'])
- Teléfono: {!! $v['phone_link'] !!}
@endif
@if ($v['register_court'] || $v['register_number'])

## Inscripción registral

@if ($v['register_court'])
- Tribunal de registro: {!! $v['register_court'] !!}
@endif
@if ($v['register_number'])
- Número de registro: {!! $v['register_number'] !!}
@endif
@endif
@if ($v['vat_id'])

## NIF-IVA

Número de identificación a efectos del IVA según el § 27a UStG: {!! $v['vat_id'] !!}
@endif
@if ($v['supervisory_authority'])

## Autoridad de supervisión

{!! $v['supervisory_authority'] !!}
@endif
@if ($v['professional_info'])

## Normas profesionales

{!! $v['professional_info'] !!}
@endif
@if ($v['responsible_mstv'])

## Responsable del contenido según el § 18, apdo. 2 MStV

{!! $v['responsible_mstv'] !!}
@endif

## Resolución de litigios de consumo

@if ($v['consumer_arbitration'])
Participamos en procedimientos de resolución de litigios ante una entidad de arbitraje de consumo.
@if ($v['arbitration_body'])

La entidad competente es:\
{!! $v['arbitration_body'] !!}
@endif
@else
No estamos dispuestos ni obligados a participar en procedimientos de resolución de litigios ante una entidad de arbitraje de consumo.
@endif

## Sobre esta instancia

{!! $app !!} ({!! $url !!}) es una instancia de la aplicación de código abierto FamilyOS (licencia AGPL-3.0), gestionada por el operador indicado arriba.
@if ($v['imprint_outro'])

{!! $v['imprint_outro'] !!}
@endif
