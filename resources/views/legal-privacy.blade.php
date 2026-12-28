@include('layouts.legal', [
    'pagePath' => '/privacidad',
    'seoTitle' => 'Política de Privacidad',
    'seoDescription' => 'Responsable del tratamiento, consentimiento de representantes para menores y alergias, proveedores terceros, plazos de retención y derechos LOPDP en Mi Lonchera.',
    'eyebrow' => 'Legal · Protección de datos (LOPDP Ecuador)',
    'heading' => 'Política de Privacidad',
    'lead' => 'Tu privacidad y la protección integral de los estudiantes son prioridad. Aquí detallamos quién responde por los datos, cómo se registra y revoca el consentimiento del tutor, qué proveedores participan y por cuánto tiempo se conserva la información.',
    'otherEyebrow' => 'Siguiente documento',
    'otherTitle' => 'Consulta también nuestros Términos de Servicio',
    'otherHref' => '/terminos',
    'otherLabel' => 'Ver Términos',
    'sections' => [
        [
            'number' => '01',
            'title' => 'Responsable del tratamiento de datos',
            'body' => 'Responsable: Mi Lonchera (Plataforma de Gestión Escolar — Razón social / RUC por formalizar previo a operación comercial). Domicilio: Ecuador. Correo oficial de privacidad y protección de datos: privacidad@milonchera.app. Canal directo de atención: WhatsApp +593 96 958 5943. Cuando un colegio contrata el servicio, la institución educativa actúa como corresponsable respecto de los datos académicos y de matrícula.',
        ],
        [
            'number' => '02',
            'title' => 'Información que recopilamos',
            'body' => 'Recopilamos únicamente los datos necesarios para operar el bar escolar: nombre y credenciales de cuenta, rol asignado (Estudiante, Tutor, Cajero POS, Operador, Administrador de Bar o Rectorado), curso, vínculo familiar, historial de pedidos, saldos prepagados, consumos con cargo a mensualidad, códigos QR de retiro, restricciones alimentarias y registros técnicos de seguridad.',
        ],
        [
            'number' => '03',
            'title' => 'Consentimiento del representante legal y datos de menores (alergias)',
            'body' => 'Registro del consentimiento: al activar la cuenta familiar o matricular al estudiante mediante la institución, el padre, madre o representante legal acepta expresamente esta política y registra las alergias o restricciones desde la sección Controles (quedando constancia con fecha, hora y usuario). Retiro del consentimiento: el representante puede modificar o eliminar alergias, pausar el carnet QR en 1 toque o revocar su autorización en cualquier momento escribiendo a privacidad@milonchera.app, con bloqueo operativo inmediato en el bar.',
        ],
        [
            'number' => '04',
            'title' => 'Uso de la información y prohibición de venta de datos',
            'body' => 'Los datos se utilizan exclusivamente para gestionar pedidos anticipados, validaciones QR en mostrador, bloqueos preventivos por alergias, recargas, reportes para tutores y conciliación financiera del colegio. Mi Lonchera jamás vende, alquila ni utiliza datos de menores con fines publicitarios.',
        ],
        [
            'number' => '05',
            'title' => 'Proveedores terceros y transferencia internacional',
            'body' => 'Para operar la plataforma utilizamos proveedores tecnológicos especializados bajo acuerdos de confidencialidad y seguridad: alojamiento e infraestructura en la nube (Render, servidores en Estados Unidos), notificaciones push (Apple APNs y Google Firebase Cloud Messaging) y, cuando el colegio habilite recargas digitales, pasarelas de pago autorizadas en Ecuador. Dichos servicios pueden implicar transferencia internacional de datos conforme a las garantías previstas en la LOPDP.',
        ],
        [
            'number' => '06',
            'title' => 'Plazos concretos de retención de datos',
            'body' => 'Datos de cuenta, vínculo familiar, alergias e historial operativo: se conservan mientras la cuenta o el año lectivo permanezcan activos y se eliminan o anonimizan en un plazo máximo de 90 días calendario tras solicitar la baja. Registros técnicos y bitácoras de seguridad: máximo 12 meses. Comprobantes contables y registros de transacciones necesarios para obligaciones tributarias: 7 años conforme a la normativa del SRI en Ecuador, almacenados de forma minimizada.',
        ],
        [
            'number' => '07',
            'title' => 'Seguridad técnica y bloqueo de carnet QR',
            'body' => 'Aplicamos cifrado en tránsito (HTTPS/WSS), contraseñas hasheadas, almacenamiento seguro en el dispositivo (SecureStore) y revocación inmediata de sesiones. En caso de extravío del carnet QR impreso, el tutor puede pausar las compras en 1 toque desde su teléfono —bloqueando automáticamente el POS y la validación QR— y el cajero verifica nombre, curso y estado activo antes de autorizar cualquier cobro.',
        ],
        [
            'number' => '08',
            'title' => 'Derechos de los titulares (LOPDP) y contacto',
            'body' => 'Conforme a la Ley Orgánica de Protección de Datos Personales (LOPDP) de Ecuador, puedes ejercer tus derechos de acceso, rectificación, actualización, portabilidad, oposición y eliminación definitiva escribiendo a privacidad@milonchera.app o por WhatsApp al +593 96 958 5943. Respondemos toda solicitud formal en un plazo máximo de 15 días hábiles.',
        ],
    ],
])
