@if ($v['imprint_intro'])
{!! $v['imprint_intro'] !!}

@endif
## Information according to § 5 DDG (German Digital Services Act)

{!! $v['name'] !!}\
{!! $v['address'] !!}
@if ($v['represented_by'])

Represented by: {!! $v['represented_by'] !!}
@endif

## Contact

- Email: {!! $v['email_link'] !!}
@if ($v['phone_link'])
- Phone: {!! $v['phone_link'] !!}
@endif
@if ($v['register_court'] || $v['register_number'])

## Register entry

@if ($v['register_court'])
- Register court: {!! $v['register_court'] !!}
@endif
@if ($v['register_number'])
- Register number: {!! $v['register_number'] !!}
@endif
@endif
@if ($v['vat_id'])

## VAT ID

VAT identification number according to § 27a UStG: {!! $v['vat_id'] !!}
@endif
@if ($v['supervisory_authority'])

## Supervisory authority

{!! $v['supervisory_authority'] !!}
@endif
@if ($v['professional_info'])

## Professional regulations

{!! $v['professional_info'] !!}
@endif
@if ($v['responsible_mstv'])

## Responsible for the content according to § 18(2) MStV

{!! $v['responsible_mstv'] !!}
@endif

## Consumer dispute resolution

@if ($v['consumer_arbitration'])
We take part in dispute resolution proceedings before a consumer arbitration board.
@if ($v['arbitration_body'])

The competent board is:\
{!! $v['arbitration_body'] !!}
@endif
@else
We are neither willing nor obliged to take part in dispute resolution proceedings before a consumer arbitration board.
@endif

## About this instance

{!! $app !!} ({!! $url !!}) is an instance of the open-source app FamilyOS (licence AGPL-3.0), run by the operator named above.
@if ($v['imprint_outro'])

{!! $v['imprint_outro'] !!}
@endif
