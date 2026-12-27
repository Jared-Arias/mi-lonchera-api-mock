@include('layouts.legal', [
    'pagePath' => '/privacidad',
    'seoTitle' => 'Política de Privacidad',
    'seoDescription' => 'Conoce cómo Mi Lonchera protege los datos de estudiantes, padres, tutores y bares escolares.',
    'eyebrow' => 'Legal · Política vigente',
    'heading' => 'Política de Privacidad',
    'lead' => 'Tu privacidad y la seguridad de los estudiantes son prioridad. Aquí resumimos cómo recopilamos, protegemos y utilizamos la información dentro del bar escolar.',
    'otherEyebrow' => 'Siguiente documento',
    'otherTitle' => 'Consulta también nuestros Términos de Servicio',
    'otherHref' => '/terminos',
    'otherLabel' => 'Ver Términos',
    'sections' => [
        [
            'number' => '01',
            'title' => 'Información que recopilamos',
            'body' => 'Mi Lonchera recopila datos de cuenta, rol de usuario (estudiante, tutor, cajero POS, operador o administrador), estudiantes vinculados, pedidos, saldos prepagados, productos, códigos QR de retiro y registros técnicos necesarios para operar la plataforma con estabilidad.',
        ],
        [
            'number' => '02',
            'title' => 'Uso de la información',
            'body' => 'Utilizamos la información únicamente para gestionar pedidos escolares anticipados, recargas de billetera, validaciones QR en el mostrador del bar, historiales de consumo, notificaciones en tiempo real, soporte técnico y seguridad de la cuenta.',
        ],
        [
            'number' => '03',
            'title' => 'Estudiantes y representantes',
            'body' => 'La información de estudiantes menores de edad es administrada y supervisada por representantes legales autorizados o por la institución educativa correspondiente para uso escolar, control de presupuesto diario y prevención de alergias alimentarias.',
        ],
        [
            'number' => '04',
            'title' => 'Pagos, billetera y transacciones',
            'body' => 'Los saldos prepagados, recargas, topes diarios y consumos en el bar escolar se registran con trazabilidad para confirmar, conciliar y auditar cada operación de manera transparente para familias y concesionarios.',
        ],
        [
            'number' => '05',
            'title' => 'Seguridad y resguardo',
            'body' => 'Aplicamos cifrado en tránsito (HTTPS/WSS), almacenamiento seguro en dispositivos móviles (SecureStore), autenticación por token y controles estrictos de acceso según el rol de cada usuario.',
        ],
        [
            'number' => '06',
            'title' => 'Derechos y contacto',
            'body' => 'Puedes solicitar la revisión, actualización o eliminación de tus datos personales en cualquier momento contactando al administrador de Mi Lonchera o al canal oficial definido por tu institución educativa.',
        ],
    ],
])
