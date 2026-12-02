<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('app_cfg')) {
    function app_cfg(string $clave, mixed $default = null): mixed
    {
        $config = $GLOBALS['APP_CONFIG'] ?? [];
        $partes = explode('.', $clave);
        $valor = $config;

        foreach ($partes as $parte) {
            if (!is_array($valor) || !array_key_exists($parte, $valor)) {
                return $default;
            }

            $valor = $valor[$parte];
        }

        return $valor;
    }
}

if (!function_exists('e')) {
    function e(mixed $valor): string
    {
        if (is_array($valor)) {
            $partes = [];
            array_walk_recursive($valor, static function ($item) use (&$partes): void {
                if (is_scalar($item)) {
                    $txt = trim((string)$item);
                    if ($txt !== '') {
                        $partes[] = $txt;
                    }
                }
            });
            $valor = implode(', ', array_unique($partes));
        } elseif (is_object($valor) && !method_exists($valor, '__toString')) {
            $valor = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }
        return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('app_base_url')) {
    function app_base_url(): string
    {
        $baseConfigurada = trim((string)app_cfg('base_url', ''));
        if ($baseConfigurada !== '') {
            return rtrim($baseConfigurada, '/');
        }

        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');

        return ($base === '' || $base === '.' || $base === '/') ? '' : $base;
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $ruta): string
    {
        return app_base_url() . '/' . ltrim($ruta, '/');
    }
}

if (!function_exists('ruta_url')) {
    function ruta_url(string $ruta, array $parametros = []): string
    {
        $query = array_merge(['ruta' => $ruta], $parametros);
        return app_base_url() . '/index.php?' . http_build_query($query);
    }
}

if (!function_exists('redirigir_ruta')) {
    function redirigir_ruta(string $ruta, array $parametros = []): void
    {
        $url = ruta_url($ruta, $parametros);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        if (!headers_sent()) {
            http_response_code(302);
            header('Location: ' . $url, true, 302);
        }

        exit;
    }
}

if (!function_exists('token_csrf')) {
    function token_csrf(): string
    {
        $claveSesion = (string)app_cfg('seguridad.csrf_token', '_token_inverskc');

        if (empty($_SESSION[$claveSesion])) {
            $_SESSION[$claveSesion] = bin2hex(random_bytes(32));
        }

        return (string)$_SESSION[$claveSesion];
    }
}

if (!function_exists('input_csrf')) {
    function input_csrf(): string
    {
        $token = token_csrf();
        return '<input type="hidden" name="_token" value="' . e($token) . '">'
            . '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
    }
}

if (!function_exists('validar_csrf')) {
    function validar_csrf(): bool
    {
        $claveSesion = (string)app_cfg('seguridad.csrf_token', '_token_inverskc');
        $tokenSesion = $_SESSION[$claveSesion] ?? null;
        $tokenForm = $_POST['_token'] ?? ($_POST['csrf_token'] ?? null);

        if (!is_string($tokenSesion) || !is_string($tokenForm) || $tokenSesion === '' || $tokenForm === '') {
            return false;
        }

        return hash_equals($tokenSesion, $tokenForm);
    }
}

if (!function_exists('establecer_flash')) {
    function establecer_flash(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'][$tipo] = $mensaje;
    }
}

if (!function_exists('obtener_flash')) {
    function obtener_flash(string $tipo): ?string
    {
        if (!isset($_SESSION['flash'][$tipo])) {
            return null;
        }

        $mensaje = (string)$_SESSION['flash'][$tipo];
        unset($_SESSION['flash'][$tipo]);

        return $mensaje;
    }
}

if (!function_exists('esta_autenticado')) {
    function esta_autenticado(): bool
    {
        return isset($_SESSION['usuario']['id']);
    }
}

if (!function_exists('usuario_actual')) {
    function usuario_actual(): array
    {
        return $_SESSION['usuario'] ?? [];
    }
}

if (!function_exists('requerir_autenticacion')) {
    function requerir_autenticacion(): void
    {
        if (!esta_autenticado()) {
            redirigir_ruta('login');
        }
    }
}

if (!function_exists('formato_moneda')) {
    function formato_moneda(mixed $valor): string
    {
        return '$' . number_format((float)$valor, 0, ',', '.');
    }
}

if (!function_exists('numero_seguro')) {
    function numero_seguro(mixed $valor, float $default = 0.0): float
    {
        if ($valor === null || $valor === '') {
            return $default;
        }

        if (is_string($valor)) {
            $texto = trim($valor);
            $texto = preg_replace('/[^0-9,.-]/', '', $texto) ?? '';

            if ($texto === '' || $texto === '-' || $texto === ',' || $texto === '.') {
                return $default;
            }

            $contienePunto = str_contains($texto, '.');
            $contieneComa = str_contains($texto, ',');

            if ($contienePunto && $contieneComa) {
                $texto = str_replace('.', '', $texto);
                $texto = str_replace(',', '.', $texto);
            } elseif ($contieneComa && !$contienePunto) {
                $texto = str_replace(',', '.', $texto);
            } elseif ($contienePunto && !$contieneComa) {
                if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $texto) === 1) {
                    $texto = str_replace('.', '', $texto);
                }
            }

            $valor = $texto;
        }

        return is_numeric($valor) ? (float)$valor : $default;
    }
}

if (!function_exists('fecha_legible')) {
    function fecha_legible(?string $fecha): string
    {
        if (empty($fecha)) {
            return '-';
        }

        $timestamp = strtotime($fecha);
        if ($timestamp === false) {
            return (string)$fecha;
        }

        return date('d/m/Y', $timestamp);
    }
}
