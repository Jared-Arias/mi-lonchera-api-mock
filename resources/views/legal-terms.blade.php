@include('layouts.legal', [
    'pagePath' => '/terminos',
    'seoTitle' => 'Términos de Servicio',
    'seoDescription' => 'Condiciones de uso, custodia de fondos prepagados, plazos de reembolso, pérdida de carnet QR y responsabilidades en Mi Lonchera.',
    'eyebrow' => 'Legal · Condiciones de uso',
    'heading' => 'Términos de Servicio',
    'lead' => 'Estas condiciones regulan el uso de Mi Lonchera por parte de colegios, administradores de bar, operadores, cajeros POS, padres o tutores y estudiantes, incluyendo reglas claras sobre custodia de saldos y reembolsos.',
    'otherEyebrow' => 'Siguiente documento',
    'otherTitle' => 'Revisa cómo cuidamos los datos en nuestra Privacidad',
    'otherHref' => '/privacidad',
    'otherLabel' => 'Ver Privacidad',
    'sections' => [
        [
            'number' => '01',
            'title' => 'Identificación y alcance de la plataforma',
            'body' => 'Mi Lonchera (domicilio en Ecuador; correo oficial privacidad@milonchera.app; WhatsApp +593 96 958 5943) provee una plataforma tecnológica SaaS para administrar bares escolares, pedidos anticipados con QR, control parental y conciliación escolar. Al usar la aplicación aceptas estos términos y el reglamento de tu institución educativa.',
        ],
        [
            'number' => '02',
            'title' => 'Roles, cuentas y autorización de menores',
            'body' => 'El acceso se asigna por rol (Familia, Bar escolar y Colegio). Las cuentas de estudiantes menores de edad solo pueden ser habilitadas por la institución educativa o su representante legal autorizado, quien controla topes diarios, horarios permitidos y restricciones alimentarias.',
        ],
        [
            'number' => '03',
            'title' => 'Custodia del dinero prepagado y responsabilidad financiera',
            'body' => 'Los fondos recargados en la billetera escolar o bajo modalidad de mensualidad son recaudados y custodiados directamente por la institución educativa o por el concesionario del bar escolar autorizado, según el contrato vigente con cada colegio. Quien recauda y custodia dichos fondos es el responsable directo frente a las familias por el saldo disponible; Mi Lonchera actúa exclusivamente como software de registro, trazabilidad y liquidación.',
        ],
        [
            'number' => '04',
            'title' => 'Plazos concretos de anulaciones y reembolsos de saldo sobrante',
            'body' => 'Anulación de pedidos del día: cuando un pedido se cancela antes de su entrega, el monto se reintegra de forma inmediata al saldo de la billetera del estudiante. Devolución de saldo sobrante (por retiro del estudiante o cierre de año lectivo): el representante solicita la devolución a través del colegio o bar custodio y el reintegro se realiza por transferencia bancaria o efectivo en un plazo máximo de 5 a 10 días hábiles.',
        ],
        [
            'number' => '05',
            'title' => 'Carnet QR, pérdida y seguridad en mostrador',
            'body' => 'El carnet QR impreso o pase digital permite pagar o retirar pedidos sin que el estudiante lleve celular. Si el carnet se extravía, el tutor debe activar inmediatamente la pausa de compras en la app (o notificar a secretaría) para bloquear su uso en el POS. El cajero verifica nombre, curso y estado habilitado en pantalla antes de aprobar el cobro.',
        ],
        [
            'number' => '06',
            'title' => 'Alergias y preparación de alimentos',
            'body' => 'Mi Lonchera ofrece bloqueos automáticos de productos y normativa nutricional escolar; sin embargo, la higiene, manipulación de alimentos, exactitud de ingredientes y prevención de contaminación cruzada son responsabilidad exclusiva del concesionario u operador del bar escolar.',
        ],
        [
            'number' => '07',
            'title' => 'Suspensión de cuentas y baja del servicio',
            'body' => 'El administrador escolar (Rectorado) puede pausar los bares ante eventos institucionales, suspender cuentas de personal o restablecer contraseñas con cierre inmediato de sesiones. Cualquier familia puede solicitar la baja de su cuenta y eliminación de datos tras liquidar saldos pendientes.',
        ],
        [
            'number' => '08',
            'title' => 'Contacto oficial y resolución de reclamos',
            'body' => 'Para soporte técnico, reclamos sobre saldos o consultas legales, escríbenos a privacidad@milonchera.app o por WhatsApp al +593 96 958 5943. Nota: antes del despliegue comercial con instituciones educativas, estos términos se formalizan junto al contrato de servicio con asesoría legal local.',
        ],
    ],
])
