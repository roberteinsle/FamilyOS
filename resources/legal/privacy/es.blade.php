@if ($v['privacy_intro'])
{!! $v['privacy_intro'] !!}

@endif
## Responsable del tratamiento

{!! $v['name'] !!}\
{!! $v['address'] !!}

- Correo electrónico: {!! $v['email_link'] !!}
@if ($v['phone_link'])
- Teléfono: {!! $v['phone_link'] !!}
@endif
@if ($v['dpo'])

## Delegado de protección de datos

{!! $v['dpo'] !!}
@endif

## Lo más importante

{!! $app !!} es una aplicación familiar: las familias reparten tareas en ella y mantienen una visión de conjunto. Solo tratamos los datos necesarios para ello. No hay seguimiento, ni publicidad, ni herramientas de análisis, ni cesión con fines publicitarios. Las fuentes y los scripts los sirve la propia aplicación, no terceros. El contenido de una familia solo lo ven sus miembros.

## Alojamiento y registros del servidor

@if ($v['hosting_provider'])
La aplicación funciona en servidores de:\
{!! $v['hosting_provider'] !!}

Con este proveedor existe un contrato de encargo del tratamiento (art. 28 RGPD).
@else
La aplicación funciona en servidores que gestiona el propio operador.
@endif

En cada solicitud, el servidor guarda brevemente la dirección IP, la fecha y la hora, la dirección solicitada, el código de estado y el identificador del navegador. Necesitamos estos datos para detectar ataques y corregir errores (art. 6, apdo. 1, letra f) RGPD). Los registros se eliminan a los {{ $v['log_retention_days'] }} días.
@if ($v['cdn_provider'])

## Servicio intermedio

Todas las solicitudes pasan por:\
{!! $v['cdn_provider'] !!}

El servicio protege la aplicación frente a ataques y sobrecargas y para ello ve cada solicitud, incluida tu dirección IP (art. 6, apdo. 1, letra f) RGPD). Si el proveedor está fuera de la UE, la transferencia se basa en una decisión de adecuación (p. ej., el EU-US Data Privacy Framework) o en cláusulas contractuales tipo.
@endif

## Cookies y almacenamiento en tu dispositivo

La aplicación solo usa cookies técnicamente necesarias: una cookie de sesión que mantiene tu sesión iniciada y una cookie que protege frente a solicitudes falsificadas (§ 25, apdo. 2, n.º 2 TDDDG). Para que la aplicación funcione también sin conexión, tu navegador guarda en tu dispositivo las últimas páginas abiertas y los cambios aún no enviados. Al cerrar sesión se vacía este almacenamiento.@if ($webPush) Si activas o desactivas las notificaciones push, tu navegador también recuerda esta elección para el dispositivo; se conserva después de cerrar sesión para no volver a preguntarte.@endif

@if ($accessRequests)
## Solicitud de invitación

Si solicitas una invitación, guardamos tu nombre, tus apellidos, tu dirección de correo electrónico, tu respuesta a la pregunta de qué nos conoces, el idioma y, si lo indicas, tu número de teléfono. El teléfono es opcional. Después confirmas tu dirección de correo con un enlace; solo entonces conocemos la solicitud y te enviamos un acuse de recibo. Usamos estos datos solo para decidir sobre la solicitud y enviarte la invitación (art. 6, apdo. 1, letra b) RGPD). Solo pueden verlos las personas que gestionan esta instancia.

@endif
## Cuenta e inicio de sesión

Para tu cuenta guardamos tu dirección de correo electrónico, tu idioma, la hora de tu último inicio de sesión y, si te registraste por tu cuenta, cuándo confirmaste la edad mínima. No pedimos tu fecha de nacimiento. El inicio de sesión funciona sin contraseña:

- **Enlace de acceso por correo:** el enlace es válido durante 15 minutos y una sola vez. Solo guardamos un hash irreversible del mismo.
- **Passkey:** solo guardamos la clave pública y el nombre de la passkey. Tu huella, tu rostro o tu PIN nunca salen de tu dispositivo.
- **App en el móvil:** guardamos el nombre del dispositivo, cuándo se usó la app por última vez y una suma de comprobación de la clave de acceso. La sesión termina tras {{ $appDays }} días sin uso o en cuanto cierras sesión. La clave en sí solo está en tu dispositivo.

La base jurídica es la prestación de la aplicación (art. 6, apdo. 1, letra b) RGPD).

## Familia y contenidos

Guardamos el nombre de vuestra familia, los nombres y funciones de sus miembros (madre/padre o hijo/a), las invitaciones con la dirección de correo de la persona invitada y todo lo que introducís en la aplicación, por ejemplo tareas con notas, fechas de vencimiento, responsables y subtareas. Las fotos que adjuntáis a las tareas o subís como foto de perfil se vuelven a guardar al subirlas, lo que elimina metadatos como la cámara y el lugar de la toma. Las fotos no son públicas y solo vuestra familia puede abrirlas (art. 6, apdo. 1, letra b) RGPD).

## Importar recetas e IA

Cuando importas una receta desde un enlace, nuestro servidor abre esa página; su operador ve la dirección de nuestro servidor, no la tuya. La IA solo se usa si un padre o una madre guarda la clave propia de la familia para un proveedor de IA de su elección (EE. UU.; disponibles: {{ $aiProviders }}). El texto, la foto o el contenido de la página que se va a leer se envía entonces a ese proveedor en el marco del contrato propio de la familia; no se envían nombres, cuentas ni otros datos de la familia.@if ($openRouter) OpenRouter lo transmite al operador del modelo de IA utilizado.@endif Si una receta no tiene imagen, el proveedor puede crear una a partir del título y los ingredientes; se indica que la ha creado una IA. Guardamos la clave cifrada y no conservamos las fotos enviadas para la lectura. Las recetas importadas que nadie guarda se eliminan a los {{ $importDays }} días. La app para iPhone te pregunta antes si el proveedor indicado puede leer lo que compartes; guardamos tu respuesta con tu cuenta y puedes cambiarla en la app en cualquier momento. Sin clave, ningún dato llega a un proveedor de IA (art. 6.1.b del RGPD). No importes fotos ni textos que contengan datos personales de otras personas.

## Menores

Los padres añaden a sus hijos a la familia y son responsables de sus datos. Los menores de 16 años solo obtienen una cuenta propia con el consentimiento de sus padres: uno de ellos los invita y confirma el consentimiento, cuya fecha guardamos. Las demás personas confirman al crear la cuenta que tienen al menos {{ $minimumAge }} años.
@if ($webPush || $appPush)

## Notificaciones push
@if ($webPush)

Si activas las notificaciones push, guardamos la dirección que tu navegador asigna para ello y las claves correspondientes. Las notificaciones pasan por el servicio push del fabricante de tu navegador (p. ej., Apple, Google, Mozilla o Microsoft). El contenido está cifrado; el servicio solo ve que se entrega un mensaje. La base jurídica es tu consentimiento (art. 6, apdo. 1, letra a) RGPD), que puedes retirar en cualquier momento en la aplicación o en tu navegador.
@endif
@if ($appPush)

Si permites las notificaciones en la aplicación para iPhone, guardamos el identificador que Apple asigna para ello a la aplicación en tu iPhone. Las notificaciones pasan por el servicio push de Apple. Se transmiten cifradas, pero Apple puede leer técnicamente su contenido, por ejemplo el título de una tarea o de una receta. Borramos el identificador cuando cierras sesión en la aplicación. La base jurídica es tu consentimiento (art. 6, apdo. 1, letra a) RGPD), que puedes retirar en cualquier momento en los ajustes de tu iPhone.
@endif
@endif

## Correos electrónicos

@if ($v['mail_provider'])
Enviamos los enlaces de acceso, las invitaciones y las notificaciones a través de:\
{!! $v['mail_provider'] !!}

El proveedor recibe la dirección del destinatario y el contenido del correo y los trata por encargo nuestro (art. 28 RGPD).
@else
Enviamos los enlaces de acceso, las invitaciones y las notificaciones a través del servidor de correo del operador. Se transmiten la dirección del destinatario y el contenido del correo.
@endif

Los padres pueden configurar opcionalmente una cuenta de correo propia para su familia. Las notificaciones que los miembros quieran recibir por correo pasan entonces por el proveedor de esa familia. Guardamos su contraseña cifrada. Cada miembro elige si recibe avisos por push, por correo o ninguno.

## Plazo de conservación

- Datos de la cuenta y de la familia: hasta que los eliminéis en la aplicación. Una familia eliminada se borra definitivamente a los {{ $graceDays }} días, incluidas todas las fotos.
- Enlaces de acceso: válidos durante 15 minutos; después se eliminan automáticamente junto con la dirección de correo.
@if ($accessRequests)
- Solicitudes de invitación: {{ $confirmDays }} días si no se confirma la dirección de correo; en caso contrario, hasta la decisión y después {{ $requestDays }} días más. Si eliminas tu cuenta antes, también se elimina la solicitud.
@endif
- Invitaciones no aceptadas: se eliminan automáticamente después de {{ $invitationDays }} días.
- Registros del servidor: {{ $v['log_retention_days'] }} días.
@if ($v['backup_retention_days'])
- Copias de seguridad: {{ $v['backup_retention_days'] }} días.
@endif

## Exportación y eliminación

Los padres pueden exportar en la aplicación todos los datos de su familia como archivo. Cada miembro puede eliminar su cuenta en la aplicación de inmediato; los padres pueden eliminar toda la familia.

## Tus derechos

Tienes derecho de acceso, rectificación, supresión, limitación del tratamiento, portabilidad y oposición (arts. 15 a 21 RGPD). Puedes retirar un consentimiento en cualquier momento con efecto para el futuro (art. 7, apdo. 3 RGPD). Para ello, escribe a {!! $v['email_link'] !!}.

@if ($v['privacy_authority'])
También puedes presentar una reclamación ante una autoridad de control de protección de datos. La autoridad competente para nosotros es:\
{!! $v['privacy_authority'] !!}
@else
También puedes presentar una reclamación ante una autoridad de control de protección de datos, en particular en el país en el que vives.
@endif
@if ($v['privacy_outro'])

{!! $v['privacy_outro'] !!}
@endif
