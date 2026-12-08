<?php
/**
 * Musca: funciones compartidas entre el sitio objetivo y la API de sabotaje.
 * La configuración y los datos viven fuera de public_html, en private/musca/.
 */
declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === '_lib.php') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('America/Santiago');

const MUSCA_MODOS = ['ok', 'down', 'e500', 'slow', 'cert', 'deface'];

function musca_cfg(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $privado = dirname(__DIR__, 3) . '/private/musca';
    $cfg = [
        'datos'          => $privado . '/datos',
        'clave_vivo'     => '',
        'max_sabotajes'  => 120,   // por IP y por hora
    ];
    if (is_file($privado . '/config.php')) {
        $cfg = array_merge($cfg, (array) require $privado . '/config.php');
    }
    foreach (['', '/estados', '/limites', '/cerebros'] as $d) {
        if (!is_dir($cfg['datos'] . $d)) {
            @mkdir($cfg['datos'] . $d, 0750, true);
        }
    }
    return $cfg;
}

/** Identificador de sesión: 16 hex por visitante, o "vivo" para el sitio compartido. */
function musca_sid(?string $s): ?string
{
    return ($s !== null && preg_match('/^(vivo|[a-f0-9]{16})$/', $s)) ? $s : null;
}

function musca_ruta(string $sid): string
{
    return musca_cfg()['datos'] . '/estados/' . $sid . '.json';
}

function musca_leer(string $sid): array
{
    $e = ['modo' => 'ok', 'hasta' => 0, 'real' => true];
    $f = musca_ruta($sid);
    if (is_file($f)) {
        $j = json_decode((string) file_get_contents($f), true);
        if (is_array($j)) {
            $e = array_merge($e, $j);
        }
    }
    if ($e['hasta'] > 0 && $e['hasta'] < microtime(true)) {
        $e = ['modo' => 'ok', 'hasta' => 0, 'real' => true];
    }
    return $e;
}

function musca_escribir(string $sid, array $e): void
{
    file_put_contents(musca_ruta($sid), json_encode($e), LOCK_EX);
    // Limpieza ocasional de copias abandonadas (más de 2 horas).
    if (mt_rand(1, 50) === 1) {
        foreach (glob(musca_cfg()['datos'] . '/{estados,limites,cerebros}/*.{json,lock}', GLOB_BRACE) ?: [] as $f) {
            if (!str_starts_with(basename($f), 'vivo.') && filemtime($f) < time() - 7200) {
                @unlink($f);
            }
        }
    }
}

/** Límite de sabotajes por IP y por hora. */
function musca_permitido(): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    $f = musca_cfg()['datos'] . '/limites/' . hash('sha256', $ip) . '.json';
    $ahora = time();
    $marcas = is_file($f) ? (array) json_decode((string) file_get_contents($f), true) : [];
    $marcas = array_values(array_filter($marcas, fn($t) => is_int($t) && $t > $ahora - 3600));
    if (count($marcas) >= (int) musca_cfg()['max_sabotajes']) {
        return false;
    }
    $marcas[] = $ahora;
    file_put_contents($f, json_encode($marcas), LOCK_EX);
    return true;
}

function musca_json(array $data, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
