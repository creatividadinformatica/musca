<?php
/**
 * Configuración de Musca. Copia este archivo como config.php (en esta misma carpeta)
 * y completa los valores. config.php no se sube a GitHub.
 */
return [
    // Carpeta de datos (estados de cada sesión, límites y memoria del vigilante).
    'datos' => __DIR__ . '/datos',

    // Clave para sabotear el sitio compartido (modo "En vivo"). Vacía = nadie puede.
    'clave_vivo' => '',

    // Sabotajes permitidos por IP y por hora.
    'max_sabotajes' => 120,

    // ---- Vigilante (cron) ----
    'vigilar' => [
        ['nombre' => 'Sitio Creatividad Informática', 'url' => 'https://creatividadinformatica.cl/', 'debe_contener' => 'Creatividad'],
        ['nombre' => 'Musca · sitio en vivo', 'url' => 'https://lab.creatividadinformatica.cl/musca/objetivo/?s=vivo', 'debe_contener' => 'ci-firma-original'],
    ],
    'lento_ms'            => 2000, // más que esto cuenta como falla
    'fallas_para_alertar' => 3,    // chequeos seguidos con falla antes de avisar (evita falsas alarmas)
    'dias_certificado'    => 14,   // avisar cuando falten estos días para que venza
    'cada_segundos'       => 30,   // el cron corre cada minuto; con 30 revisa dos veces por minuto

    // Avisos por correo (usa el correo del servidor Hestia).
    'avisar_correo' => 'contacto@creatividadinformatica.cl',
    'remitente'     => 'no-responder@creatividadinformatica.cl',

    // Avisos por WhatsApp (API de WhatsApp Cloud de Meta). Déjalo vacío para no usarlo.
    'whatsapp' => [
        'token'     => '',   // token permanente de la app en Meta
        'phone_id'  => '',   // ID del número de WhatsApp Business
        'para'      => '',   // número destino, ej. 56999985263
        'plantilla' => '',   // nombre de una plantilla aprobada con 1 variable; vacío = texto libre
    ],
];
