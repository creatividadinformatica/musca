<?php
/**
 * Memoria de Musca: lo que la mosca aprende queda guardado en el servidor.
 *   GET  ?s=<sesión>                        devuelve el cerebro (umbral, sensibilidades, historial)
 *   POST {s, accion:"ronda", resultado, etiqueta, sentidos, det, clave}   aplica una ronda
 *   POST {s, accion:"olvidar", clave}       vuelve a un cerebro nuevo
 * La regla de aprendizaje se aplica aquí, no en el navegador, así nadie puede inventar un cerebro.
 * "vivo" es la mosca compartida: todos la ven y solo se entrena con la clave.
 */
declare(strict_types=1);
require __DIR__ . '/_lib.php';

const SENTIDOS = ['gus', 'tmp', 'vis', 'olf'];
const RESULTADOS = ['acierto', 'falsa', 'perdida', 'ignorado'];

function cerebro_nuevo(): array
{
    return [
        'T' => 1.0,
        'gain' => array_fill_keys(SENTIDOS, 1.0),
        'eps' => [],
        'tHist' => [1.0],
        'rondas' => 0,
        'buenas' => 0,
        'desde' => time(),
        'version' => 0,
        'heredadas' => 0,
    ];
}

function cerebro_ruta(string $sid): string
{
    return musca_cfg()['datos'] . '/cerebros/' . $sid . '.json';
}

function cerebro_leer(string $sid): array
{
    $f = cerebro_ruta($sid);
    if (is_file($f)) {
        $j = json_decode((string) file_get_contents($f), true);
        if (is_array($j) && isset($j['T'], $j['gain'])) {
            return array_merge(cerebro_nuevo(), $j);
        }
    }
    // Una copia nueva parte desde la mosca en vivo ya entrenada (sin su historial).
    if ($sid !== 'vivo' && is_file(cerebro_ruta('vivo'))) {
        $v = cerebro_leer('vivo');
        $c = cerebro_nuevo();
        $c['T'] = $v['T'];
        $c['gain'] = $v['gain'];
        $c['tHist'] = [$v['T']];
        $c['heredadas'] = $v['rondas'];
        return $c;
    }
    return cerebro_nuevo();
}

function cerebro_publico(array $c): array
{
    return [
        'T' => $c['T'], 'gain' => $c['gain'],
        'eps' => array_slice($c['eps'], -40), 'tHist' => array_slice($c['tHist'], -60),
        'rondas' => $c['rondas'], 'buenas' => $c['buenas'],
        'desde' => $c['desde'], 'version' => $c['version'], 'heredadas' => $c['heredadas'],
    ];
}

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($metodo === 'GET') {
    $sid = musca_sid(isset($_GET['s']) ? (string) $_GET['s'] : null);
    if ($sid === null) {
        musca_json(['ok' => false, 'error' => 'Sesión inválida.'], 400);
    }
    musca_json(['ok' => true, 'cerebro' => cerebro_publico(cerebro_leer($sid))]);
}

if ($metodo !== 'POST') {
    musca_json(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$in = json_decode((string) file_get_contents('php://input'), true);
$sid = is_array($in) ? musca_sid(is_string($in['s'] ?? null) ? $in['s'] : null) : null;
$accion = is_array($in) ? ($in['accion'] ?? '') : '';
if ($sid === null || !in_array($accion, ['ronda', 'olvidar'], true)) {
    musca_json(['ok' => false, 'error' => 'Solicitud inválida.'], 400);
}
if ($sid === 'vivo') {
    $clave = (string) musca_cfg()['clave_vivo'];
    if ($clave === '' || !hash_equals($clave, (string) ($in['clave'] ?? ''))) {
        musca_json(['ok' => false, 'error' => 'Entrenar la mosca en vivo necesita la clave.'], 403);
    }
}

// Bloqueo para que dos personas entrenando a la vez no se pisen.
$lock = fopen(musca_cfg()['datos'] . '/cerebros/' . $sid . '.lock', 'c');
flock($lock, LOCK_EX);
$c = cerebro_leer($sid);

if ($accion === 'olvidar') {
    $c = cerebro_nuevo();   // olvidar es empezar de cero de verdad, sin heredar
} else {
    if (!musca_permitido()) {
        musca_json(['ok' => false, 'error' => 'Demasiadas rondas. Espera un rato.'], 429);
    }
    $resultado = $in['resultado'] ?? '';
    $etiqueta = $in['etiqueta'] ?? null;
    if (!in_array($resultado, RESULTADOS, true) || !in_array($etiqueta, ['real', 'falsa', null], true)) {
        musca_json(['ok' => false, 'error' => 'Ronda inválida.'], 400);
    }
    $sentidos = array_values(array_intersect(SENTIDOS, (array) ($in['sentidos'] ?? [])));
    $det = max(0.0, min(60.0, (float) ($in['det'] ?? 0)));

    // Misma regla que en el navegador: el azúcar refuerza, la falta de premio la vuelve paciente.
    if ($etiqueta === 'real') {
        foreach ($sentidos as $k) {
            $c['gain'][$k] = min(2.0, $c['gain'][$k] * 1.08);
        }
        $c['T'] = max(0.8, $c['T'] * ($det > 6 ? 0.8 : 0.96));
    } elseif ($etiqueta === 'falsa') {
        $c['T'] = min(8.0, $c['T'] * 1.45);
        foreach ($sentidos as $k) {
            $c['gain'][$k] = max(0.4, $c['gain'][$k] * 0.92);
        }
    }
    $c['eps'][] = $resultado;
    $c['tHist'][] = round($c['T'], 4);
    $c['eps'] = array_slice($c['eps'], -200);
    $c['tHist'] = array_slice($c['tHist'], -200);
    $c['rondas']++;
    if ($resultado === 'acierto' || $resultado === 'ignorado') {
        $c['buenas']++;
    }
}
$c['version']++;
file_put_contents(cerebro_ruta($sid), json_encode($c), LOCK_EX);
flock($lock, LOCK_UN);
fclose($lock);
musca_json(['ok' => true, 'cerebro' => cerebro_publico($c)]);
