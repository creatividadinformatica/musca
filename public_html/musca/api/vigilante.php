<?php
/**
 * Vigilante de Musca: revisa los sitios configurados aunque nadie tenga la página abierta,
 * y avisa por correo o WhatsApp cuando una falla se sostiene en el tiempo.
 * Solo corre por línea de comandos. Cron en Hestia (cada minuto):
 *   php /home/creatividad/web/lab.creatividadinformatica.cl/public_html/musca/api/vigilante.php
 * Lee la configuración de private/musca/config.php, igual que el resto de Musca.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/_lib.php';
$cfg = musca_cfg();
if (empty($cfg['vigilar'])) {
    fwrite(STDERR, "Sin sitios para vigilar: completa private/musca/config.php.\n");
    exit(1);
}
$memoriaArchivo = $cfg['datos'] . '/vigilante.json';

/** Un chequeo: estado HTTP, latencia, contenido esperado y días de certificado. */
function chequear(array $sitio, array $cfg): array
{
    $ch = curl_init($sitio['url']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_CERTINFO       => true,
        CURLOPT_USERAGENT      => 'Musca/1.0 (+https://lab.creatividadinformatica.cl/musca/)',
    ]);
    $cuerpo = curl_exec($ch);
    $err = curl_error($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $ms = (int) round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000);
    $certs = curl_getinfo($ch, CURLINFO_CERTINFO);
    curl_close($ch);

    $dias = null;
    if (!empty($certs[0]['Expire date'])) {
        $dias = (int) floor((strtotime($certs[0]['Expire date']) - time()) / 86400);
    }

    $problema = null;
    if ($cuerpo === false) {
        $problema = 'no responde (' . $err . ')';
    } elseif ($codigo >= 500) {
        $problema = 'responde error ' . $codigo;
    } elseif ($ms > ($cfg['lento_ms'] ?? 2000)) {
        $problema = 'responde lento (' . $ms . ' ms)';
    } elseif (!empty($sitio['debe_contener']) && strpos((string) $cuerpo, $sitio['debe_contener']) === false) {
        $problema = 'el contenido cambió';
    }
    return ['problema' => $problema, 'codigo' => $codigo, 'ms' => $ms, 'dias_cert' => $dias];
}

function avisar(string $asunto, string $texto, array $cfg): void
{
    if (!empty($cfg['avisar_correo'])) {
        $cab = 'From: Musca <' . ($cfg['remitente'] ?? 'no-responder@localhost') . ">\r\nContent-Type: text/plain; charset=utf-8";
        @mail($cfg['avisar_correo'], '=?UTF-8?B?' . base64_encode($asunto) . '?=', $texto, $cab);
    }
    $wa = $cfg['whatsapp'] ?? [];
    if (!empty($wa['token']) && !empty($wa['phone_id']) && !empty($wa['para'])) {
        $msg = ['messaging_product' => 'whatsapp', 'to' => $wa['para']];
        if (!empty($wa['plantilla'])) {
            // Fuera de la ventana de 24 h, Meta exige una plantilla aprobada.
            $msg += ['type' => 'template', 'template' => [
                'name' => $wa['plantilla'], 'language' => ['code' => 'es'],
                'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $asunto]]]],
            ]];
        } else {
            $msg += ['type' => 'text', 'text' => ['body' => $asunto . "\n" . $texto]];
        }
        $ch = curl_init('https://graph.facebook.com/v21.0/' . rawurlencode($wa['phone_id']) . '/messages');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $wa['token'], 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($msg),
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
    echo date('c') . "  {$asunto}\n";
}

$vueltas = max(1, (int) floor(60 / max(10, (int) ($cfg['cada_segundos'] ?? 60))));
for ($v = 0; $v < $vueltas; $v++) {
    $memoria = is_file($memoriaArchivo) ? (array) json_decode((string) file_get_contents($memoriaArchivo), true) : [];
    foreach ($cfg['vigilar'] ?? [] as $sitio) {
        $k = md5($sitio['url']);
        $m = $memoria[$k] ?? ['fallas' => 0, 'alertado' => false, 'desde' => null, 'aviso_cert' => ''];
        $r = chequear($sitio, $cfg);

        if ($r['problema']) {
            $m['fallas']++;
            $m['desde'] ??= time();
            if (!$m['alertado'] && $m['fallas'] >= ($cfg['fallas_para_alertar'] ?? 3)) {
                avisar("Musca: {$sitio['nombre']} {$r['problema']}",
                    "Sitio: {$sitio['url']}\nFalla desde: " . date('H:i:s', $m['desde']) . "\nChequeos seguidos con falla: {$m['fallas']}", $cfg);
                $m['alertado'] = true;
            }
        } else {
            if ($m['alertado']) {
                $min = (int) round((time() - (int) $m['desde']) / 60);
                avisar("Musca: {$sitio['nombre']} volvió a la normalidad", "Sitio: {$sitio['url']}\nEstuvo con fallas cerca de {$min} min.", $cfg);
            }
            $m = ['fallas' => 0, 'alertado' => false, 'desde' => null, 'aviso_cert' => $m['aviso_cert']];
        }

        if ($r['dias_cert'] !== null && $r['dias_cert'] <= ($cfg['dias_certificado'] ?? 14) && $m['aviso_cert'] !== date('Y-m-d')) {
            avisar("Musca: el certificado de {$sitio['nombre']} vence en {$r['dias_cert']} días", "Sitio: {$sitio['url']}", $cfg);
            $m['aviso_cert'] = date('Y-m-d');
        }
        $memoria[$k] = $m;
    }
    file_put_contents($memoriaArchivo, json_encode($memoria), LOCK_EX);
    if ($v < $vueltas - 1) {
        sleep((int) floor(60 / $vueltas));
    }
}
