<?php
/**
 * Sitio objetivo de Musca: un sitio real que falla de verdad según el estado de cada sesión.
 *   ?s=<sesión>   copia del visitante (16 hex) o "vivo"
 *   ?ping=1       responde al instante (para que Musca sepa que está conectada)
 */
declare(strict_types=1);
require __DIR__ . '/../api/_lib.php';

header('X-Musca: 1');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: SAMEORIGIN');
header('Access-Control-Expose-Headers: X-Musca, X-Musca-Cert');

if (isset($_GET['ping'])) {
    http_response_code(204);
    exit;
}

$sid = musca_sid(isset($_GET['s']) ? (string) $_GET['s'] : null);
$estado = $sid ? musca_leer($sid) : ['modo' => 'ok'];
$modo = $estado['modo'];

function pagina(string $titulo, string $cuerpo, string $clase = ''): void
{
    $hora = date('H:i:s');
    echo <<<HTML
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>{$titulo}</title>
<style>
*{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;background:#f6f7fb;color:#141826}
header{display:flex;justify-content:space-between;align-items:center;padding:12px 18px;background:#0b1020;color:#e8eefc;font-size:14px}
header b{font-weight:600}header span{opacity:.7;font-variant-numeric:tabular-nums}
main{padding:18px}h1{font-size:22px;line-height:1.15;margin:0 0 6px;letter-spacing:-.02em}p{margin:0 0 12px;color:#4a5370}
.cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.cards div{background:#fff;border:1px solid #e3e6ef;border-radius:10px;padding:10px;font-size:13px}
.err{background:repeating-linear-gradient(135deg,#fff1f3 0 12px,#fff 12px 24px)}.err h1{color:#d61f45}
.def{background:#050505;color:#7dff3c;font-family:ui-monospace,monospace}.def h1{color:#7dff3c}.def p{color:#9be37a}
</style></head>
<body class="{$clase}">
<header><b>Creatividad Informática</b><span>Sitio de prueba · {$hora}</span></header>
<main>{$cuerpo}</main>
</body></html>
HTML;
}

$normal = '<!-- ci-firma-original -->'
    . '<h1>Tu empresa no puede detenerse. Tus sistemas tampoco.</h1>'
    . '<p>Este es el sitio que Musca vigila. Sabotéalo desde el panel y mira cómo lo siente.</p>'
    . '<div class="cards"><div>Software a medida</div><div>Datos y BI</div><div>Continuidad TI</div></div>';

switch ($modo) {
    case 'down':
        // El servidor no contesta a tiempo: Musca corta a los 4 s.
        set_time_limit(15);
        sleep(6);
        http_response_code(504);
        pagina('504 Gateway Timeout', '<h1>504 · Gateway Timeout</h1><p>El servidor tardó demasiado y no respondió.</p>', 'err');
        break;
    case 'e500':
        http_response_code(500);
        pagina('500 Internal Server Error', '<h1>500 · Internal Server Error</h1><p>La aplicación encontró un error y no pudo completar la solicitud.</p>', 'err');
        break;
    case 'slow':
        usleep(3200000);
        pagina('Creatividad Informática', $normal);
        break;
    case 'cert':
        // Un certificado vencido no se puede provocar por sesión: se avisa con esta cabecera.
        header('X-Musca-Cert: vencido');
        pagina('Creatividad Informática', $normal);
        break;
    case 'deface':
        pagina('h4ck3d', '<h1>h4ck3d by n0b0dy</h1><p>Esta no es la portada que publicaste.</p>', 'def');
        break;
    default:
        pagina('Creatividad Informática', $normal);
}
