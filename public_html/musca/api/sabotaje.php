<?php
/**
 * Cambia el estado del sitio objetivo para una sesión.
 * POST JSON: {s, modo, dur, real, clave}
 *  - s: sesión del visitante (16 hex) o "vivo" (requiere clave)
 *  - modo: ok | down | e500 | slow | cert | deface
 *  - dur: segundos (0 = hasta que se restaure); los tropiezos usan 2 a 3 s
 */
declare(strict_types=1);
require __DIR__ . '/_lib.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    musca_json(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in)) {
    musca_json(['ok' => false, 'error' => 'Solicitud inválida.'], 400);
}

$sid = musca_sid(is_string($in['s'] ?? null) ? $in['s'] : null);
$modo = $in['modo'] ?? '';
if ($sid === null || !in_array($modo, MUSCA_MODOS, true)) {
    musca_json(['ok' => false, 'error' => 'Solicitud inválida.'], 400);
}

if ($sid === 'vivo') {
    $clave = (string) musca_cfg()['clave_vivo'];
    if ($clave === '' || !hash_equals($clave, (string) ($in['clave'] ?? ''))) {
        musca_json(['ok' => false, 'error' => 'El modo en vivo necesita la clave.'], 403);
    }
}

if ($modo !== 'ok' && !musca_permitido()) {
    musca_json(['ok' => false, 'error' => 'Demasiados sabotajes. Espera un rato.'], 429);
}

$dur = max(0.0, min(10.0, (float) ($in['dur'] ?? 0)));
$estado = [
    'modo'  => $modo,
    'hasta' => $dur > 0 ? microtime(true) + $dur : 0,
    'real'  => (bool) ($in['real'] ?? true),
];
musca_escribir($sid, $estado);
musca_json(['ok' => true, 'estado' => $estado]);
