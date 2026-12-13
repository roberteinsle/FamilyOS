@if ($v['imprint_intro'])
{!! $v['imprint_intro'] !!}

@endif
## Informations selon le § 5 DDG (loi allemande sur les services numériques)

{!! $v['name'] !!}\
{!! $v['address'] !!}
@if ($v['represented_by'])

Représenté par : {!! $v['represented_by'] !!}
@endif

## Contact

- E-mail : {!! $v['email_link'] !!}
@if ($v['phone_link'])
- Téléphone : {!! $v['phone_link'] !!}
@endif
@if ($v['register_court'] || $v['register_number'])

## Immatriculation

@if ($v['register_court'])
- Tribunal d'enregistrement : {!! $v['register_court'] !!}
@endif
@if ($v['register_number'])
- Numéro d'immatriculation : {!! $v['register_number'] !!}
@endif
@endif
@if ($v['vat_id'])

## Numéro de TVA

Numéro d'identification à la TVA selon le § 27a UStG : {!! $v['vat_id'] !!}
@endif
@if ($v['supervisory_authority'])

## Autorité de contrôle

{!! $v['supervisory_authority'] !!}
@endif
@if ($v['professional_info'])

## Règles professionnelles

{!! $v['professional_info'] !!}
@endif
@if ($v['responsible_mstv'])

## Responsable du contenu selon le § 18, al. 2 MStV

{!! $v['responsible_mstv'] !!}
@endif

## Règlement des litiges de consommation

@if ($v['consumer_arbitration'])
Nous participons aux procédures de règlement des litiges devant un organisme de médiation de la consommation.
@if ($v['arbitration_body'])

L'organisme compétent est :\
{!! $v['arbitration_body'] !!}
@endif
@else
Nous ne sommes ni disposés ni tenus à participer à une procédure de règlement des litiges devant un organisme de médiation de la consommation.
@endif

## À propos de cette instance

{!! $app !!} ({!! $url !!}) est une instance de l'application open source FamilyOS (licence AGPL-3.0), exploitée par l'exploitant mentionné ci-dessus.
@if ($v['imprint_outro'])

{!! $v['imprint_outro'] !!}
@endif
