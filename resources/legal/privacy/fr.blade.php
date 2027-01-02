@if ($v['privacy_intro'])
{!! $v['privacy_intro'] !!}

@endif
## Responsable du traitement

{!! $v['name'] !!}\
{!! $v['address'] !!}

- E-mail : {!! $v['email_link'] !!}
@if ($v['phone_link'])
- Téléphone : {!! $v['phone_link'] !!}
@endif
@if ($v['dpo'])

## Délégué à la protection des données

{!! $v['dpo'] !!}
@endif

## L'essentiel en bref

{!! $app !!} est une application familiale : les familles s'y répartissent des tâches et gardent une vue d'ensemble. Nous ne traitons que les données nécessaires à cela. Il n'y a ni suivi, ni publicité, ni outil d'analyse, ni transmission à des fins publicitaires. Les polices et les scripts sont fournis par l'application elle-même, pas par des tiers. Le contenu d'une famille n'est visible que par ses membres.

## Hébergement et journaux du serveur

@if ($v['hosting_provider'])
L'application fonctionne sur les serveurs de :\
{!! $v['hosting_provider'] !!}

Un contrat de sous-traitance a été conclu avec ce prestataire (art. 28 RGPD).
@else
L'application fonctionne sur des serveurs gérés par l'exploitant lui-même.
@endif

À chaque requête, le serveur enregistre brièvement l'adresse IP, la date et l'heure, l'adresse demandée, le code de statut et l'identifiant du navigateur. Nous avons besoin de ces données pour détecter les attaques et corriger les erreurs (art. 6, par. 1, point f) RGPD). Les journaux sont supprimés au bout de {{ $v['log_retention_days'] }} jours.
@if ($v['cdn_provider'])

## Service en amont

Toutes les requêtes passent par :\
{!! $v['cdn_provider'] !!}

Ce service protège l'application contre les attaques et la surcharge et voit pour cela chaque requête, y compris votre adresse IP (art. 6, par. 1, point f) RGPD). Si le prestataire est situé hors de l'UE, le transfert repose sur une décision d'adéquation (par ex. l'EU-US Data Privacy Framework) ou sur des clauses contractuelles types.
@endif

## Cookies et stockage sur votre appareil

L'application n'utilise que des cookies techniquement nécessaires : un cookie de session qui vous garde connecté et un cookie qui protège contre les requêtes falsifiées (§ 25, al. 2, n° 2 TDDDG). Pour que l'application fonctionne aussi hors ligne, votre navigateur conserve sur votre appareil les dernières pages ouvertes et les modifications pas encore envoyées. La déconnexion vide ce stockage.@if ($webPush) Si vous activez ou désactivez les notifications push, votre navigateur mémorise aussi ce choix pour l'appareil ; il est conservé après la déconnexion afin que la question ne vous soit pas posée à nouveau.@endif

@if ($accessRequests)
## Demande d'invitation

Si vous demandez une invitation, nous enregistrons votre prénom, votre nom, votre adresse e-mail, votre réponse à la question de savoir d'où vous nous connaissez, la langue et, si vous l'indiquez, votre numéro de téléphone. Le numéro de téléphone est facultatif. Vous confirmez ensuite votre adresse e-mail par un lien ; ce n'est qu'alors que nous prenons connaissance de la demande et vous envoyons un accusé de réception. Nous utilisons ces données uniquement pour décider de la demande et vous envoyer l'invitation (art. 6, par. 1, point b) RGPD). Seules les personnes qui gèrent cette instance peuvent les voir.

@endif
## Compte et connexion

Pour votre compte, nous enregistrons votre adresse e-mail, votre langue, l'heure de votre dernière connexion et, si vous vous êtes inscrit vous-même, le moment où vous avez confirmé l'âge minimum. Nous ne demandons pas votre date de naissance. La connexion fonctionne sans mot de passe :

- **Lien de connexion par e-mail :** le lien est valable 15 minutes et une seule fois. Nous n'en enregistrons qu'une empreinte irréversible.
- **Passkey :** nous n'enregistrons que la clé publique et le nom du passkey. Votre empreinte digitale, votre visage ou votre code PIN ne quittent jamais votre appareil.
- **Application sur le téléphone :** nous enregistrons le nom de l'appareil, la date de dernière utilisation de l'application et une empreinte de la clé de connexion. La connexion prend fin après {{ $appDays }} jours sans utilisation ou dès que vous vous déconnectez. La clé elle-même se trouve uniquement sur votre appareil.

La base juridique est la fourniture de l'application (art. 6, par. 1, point b) RGPD).

## Famille et contenus

Nous enregistrons le nom de votre famille, les noms et rôles de ses membres (parent ou enfant), les invitations avec l'adresse e-mail de la personne invitée et tout ce que vous saisissez dans l'application, par exemple des tâches avec notes, échéances, responsables et sous-tâches. Les photos jointes aux tâches ou envoyées comme photo de profil sont réenregistrées lors de l'envoi, ce qui supprime les métadonnées comme l'appareil photo et le lieu de prise de vue. Les photos ne sont pas publiques et seule votre famille peut les ouvrir (art. 6, par. 1, point b) RGPD).

## Import de recettes et IA

Lorsque vous importez une recette à partir d'un lien, notre serveur ouvre cette page ; son exploitant voit l'adresse de notre serveur, pas la vôtre. L'IA n'est utilisée que si un parent enregistre la propre clé de la famille pour un fournisseur d'IA de son choix (États-Unis ; disponibles : {{ $aiProviders }}). Le texte, la photo ou le contenu de la page à lire est alors envoyé à ce fournisseur dans le cadre du contrat propre de la famille ; les noms, les comptes et les autres données de la famille ne sont pas envoyés.@if ($openRouter) OpenRouter le transmet à l'exploitant du modèle d'IA utilisé.@endif Si une recette n'a pas d'image, le fournisseur peut en créer une à partir du titre et des ingrédients ; elle est signalée comme créée par IA. Nous enregistrons la clé sous forme chiffrée et ne conservons pas les photos envoyées pour la lecture. Les recettes importées que personne n'enregistre sont supprimées après {{ $importDays }} jours. L'app iPhone vous demande d'abord si le fournisseur nommé peut lire ce que vous partagez ; nous enregistrons votre réponse avec votre compte, et vous pouvez la modifier à tout moment dans l'app. Sans clé, aucune donnée n'est transmise à un fournisseur d'IA (art. 6, par. 1, point b) du RGPD). Merci de ne pas importer de photos ou de textes contenant des données personnelles d'autres personnes.

## Enfants

Les parents ajoutent leurs enfants à la famille et sont responsables de leurs données. Les enfants de moins de 16 ans n'obtiennent un compte personnel qu'avec le consentement de leurs parents : un parent les invite et confirme ce consentement, dont nous enregistrons la date. Toute autre personne confirme, lors de la création du compte, avoir au moins {{ $minimumAge }} ans.
@if ($webPush || $appPush)

## Notifications push
@if ($webPush)

Si vous activez les notifications push, nous enregistrons l'adresse que votre navigateur attribue à cet effet ainsi que les clés correspondantes. Les notifications passent par le service push de l'éditeur de votre navigateur (par ex. Apple, Google, Mozilla ou Microsoft). Le contenu est chiffré ; le service voit seulement qu'un message est remis. La base juridique est votre consentement (art. 6, par. 1, point a) RGPD), que vous pouvez retirer à tout moment dans l'application ou dans votre navigateur.
@endif
@if ($appPush)

Si vous autorisez les notifications dans l'application iPhone, nous enregistrons l'identifiant qu'Apple attribue pour cela à l'application sur votre iPhone. Les notifications passent par le service push d'Apple. Elles sont chiffrées pendant le transport, mais Apple peut techniquement lire leur contenu, par exemple le titre d'une tâche ou d'une recette. Nous supprimons l'identifiant lorsque vous vous déconnectez de l'application. La base juridique est votre consentement (art. 6, par. 1, point a) RGPD), que vous pouvez retirer à tout moment dans les réglages de votre iPhone.
@endif
@endif

## E-mails

@if ($v['mail_provider'])
Nous envoyons les liens de connexion, les invitations et les notifications via :\
{!! $v['mail_provider'] !!}

Le prestataire reçoit l'adresse du destinataire et le contenu de l'e-mail et les traite pour notre compte (art. 28 RGPD).
@else
Nous envoyons les liens de connexion, les invitations et les notifications via le serveur de messagerie de l'exploitant. L'adresse du destinataire et le contenu de l'e-mail sont transmis.
@endif

Les parents peuvent, en option, configurer leur propre compte e-mail pour leur famille. Les notifications que les membres souhaitent recevoir par e-mail passent alors par le prestataire de cette famille. Nous enregistrons son mot de passe sous forme chiffrée. Chaque membre choisit d'être notifié par push, par e-mail ou pas du tout.

## Durée de conservation

- Données du compte et de la famille : jusqu'à leur suppression dans l'application. Une famille supprimée est effacée définitivement au bout de {{ $graceDays }} jours, photos comprises.
- Liens de connexion : valables 15 minutes, puis supprimés automatiquement avec l'adresse e-mail.
@if ($accessRequests)
- Demandes d'invitation : {{ $confirmDays }} jours si l'adresse e-mail n'est pas confirmée, sinon jusqu'à la décision, puis encore {{ $requestDays }} jours. Si vous supprimez votre compte avant, la demande est également supprimée.
@endif
- Invitations non acceptées : supprimées automatiquement après {{ $invitationDays }} jours.
- Journaux du serveur : {{ $v['log_retention_days'] }} jours.
@if ($v['backup_retention_days'])
- Sauvegardes : {{ $v['backup_retention_days'] }} jours.
@endif

## Export et suppression

Les parents peuvent exporter toutes les données de leur famille dans l'application sous forme de fichier. Chaque membre peut supprimer immédiatement son compte dans l'application ; les parents peuvent supprimer toute la famille.

## Vos droits

Vous disposez d'un droit d'accès, de rectification, d'effacement, de limitation du traitement, de portabilité et d'opposition (art. 15 à 21 RGPD). Vous pouvez retirer un consentement à tout moment pour l'avenir (art. 7, par. 3 RGPD). Pour cela, écrivez à {!! $v['email_link'] !!}.

@if ($v['privacy_authority'])
Vous pouvez également introduire une réclamation auprès d'une autorité de contrôle de la protection des données. L'autorité compétente pour nous est :\
{!! $v['privacy_authority'] !!}
@else
Vous pouvez également introduire une réclamation auprès d'une autorité de contrôle de la protection des données, notamment dans le pays où vous résidez.
@endif
@if ($v['privacy_outro'])

{!! $v['privacy_outro'] !!}
@endif
