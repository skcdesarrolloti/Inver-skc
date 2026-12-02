<?php
declare(strict_types=1);

class FirmaDigitalGateway
{
    private Configuracion $configModel;

    private const PROVEEDORES = [
        'signio' => 'Signio',
        'signatures' => 'Signatures',
    ];

    public function __construct()
    {
        $this->configModel = new Configuracion();
    }

    public function obtenerResumenConfiguracion(): array
    {
        $habilitada = $this->obtenerBool('firma_digital_habilitada', false);
        $proveedorDefault = $this->normalizarProveedor($this->obtenerStr('firma_digital_proveedor_default', 'signio'));

        $proveedores = [];
        foreach (self::PROVEEDORES as $clave => $label) {
            $proveedores[$clave] = [
                'label' => $label,
                'habilitado' => $this->obtenerBool('firma_digital_' . $clave . '_habilitado', false),
            ];
        }

        $habilitados = array_filter($proveedores, static fn(array $item): bool => (bool)($item['habilitado'] ?? false));

        return [
            'habilitada' => $habilitada,
            'proveedor_default' => $proveedorDefault,
            'proveedores' => $proveedores,
            'proveedores_habilitados' => $habilitados,
            'auto_aprobar' => $this->obtenerBool('firma_digital_auto_aprobar', true),
        ];
    }

    public function debeAutoAprobar(): bool
    {
        return $this->obtenerBool('firma_digital_auto_aprobar', true);
    }

    public function obtenerWebhookSecret(string $proveedor): string
    {
        $proveedor = $this->normalizarProveedor($proveedor);
        return $this->obtenerStr('firma_digital_' . $proveedor . '_webhook_secret', '');
    }

    public function normalizarProveedor(string $proveedor): string
    {
        $clave = strtolower(trim($proveedor));
        if ($clave === 'signios') {
            $clave = 'signio';
        } elseif ($clave === 'signature') {
            $clave = 'signatures';
        }
        if (!isset(self::PROVEEDORES[$clave])) {
            return 'signio';
        }

        return $clave;
    }


    public function probarConexionProveedor(string $proveedor): array
    {
        $proveedor = $this->normalizarProveedor($proveedor);
        $cfgProv = $this->obtenerConfigProveedor($proveedor);
        $label = self::PROVEEDORES[$proveedor] ?? ucfirst($proveedor);

        if (!$cfgProv['habilitado']) {
            return [
                'ok' => false,
                'reach' => false,
                'http_code' => 0,
                'mensaje' => 'El proveedor ' . $label . ' no esta habilitado en Configuracion.',
            ];
        }
        if ($cfgProv['base_url'] === '') {
            return [
                'ok' => false,
                'reach' => false,
                'http_code' => 0,
                'mensaje' => 'Completa la Base URL de ' . $label . ' antes de probar conexion.',
            ];
        }

        $url = $this->unirUrl($cfgProv['base_url'], '');
        $headers = $this->construirHeaders($cfgProv);
        $http = $this->requestJson('GET', $url, $headers, null, $cfgProv['timeout']);

        $code = (int)($http['http_code'] ?? 0);
        if (($http['ok'] ?? false)) {
            return [
                'ok' => true,
                'reach' => true,
                'http_code' => $code,
                'mensaje' => 'Conexion correcta con ' . $label . '. HTTP ' . $code . '.',
            ];
        }

        $error = trim((string)($http['error'] ?? ''));
        if ($code > 0) {
            $detalle = $error !== '' ? $error : 'El proveedor respondio con error.';
            if (in_array($code, [401, 403], true)) {
                $detalle = 'Hay conexion, pero la autenticacion fue rechazada. Revisa token y tipo de auth.';
            } elseif (in_array($code, [404, 405], true)) {
                $detalle = 'Hay conexion, pero la ruta no corresponde. Revisa Base URL y endpoint.';
            }

            return [
                'ok' => false,
                'reach' => true,
                'http_code' => $code,
                'mensaje' => 'Respuesta de ' . $label . ': HTTP ' . $code . '. ' . $detalle,
                'error' => $error,
            ];
        }

        return [
            'ok' => false,
            'reach' => false,
            'http_code' => 0,
            'mensaje' => ($error !== '' ? $error : 'No se pudo establecer conexion de red con ' . $label . '.'),
            'error' => $error,
        ];
    }
    public function enviarDocumento(string $proveedor, array $documento, array $expediente, string $rutaArchivoAbsoluta): array
    {
        $cfgGeneral = $this->obtenerResumenConfiguracion();
        if (!($cfgGeneral['habilitada'] ?? false)) {
            return ['ok' => false, 'error' => 'La firma digital global no esta habilitada en Configuracion.'];
        }

        $proveedor = $this->normalizarProveedor($proveedor);
        $cfgProv = $this->obtenerConfigProveedor($proveedor);
        if (!$cfgProv['habilitado']) {
            return ['ok' => false, 'error' => 'El proveedor seleccionado no esta habilitado en Configuracion.'];
        }
        if ($cfgProv['base_url'] === '' || $cfgProv['endpoint_envio'] === '') {
            return ['ok' => false, 'error' => 'Completa base URL y endpoint de envio para ' . (self::PROVEEDORES[$proveedor] ?? $proveedor) . '.'];
        }

        if (!is_file($rutaArchivoAbsoluta) || !is_readable($rutaArchivoAbsoluta)) {
            return ['ok' => false, 'error' => 'No se puede leer el archivo local para firma digital.'];
        }

        $contenido = @file_get_contents($rutaArchivoAbsoluta);
        if (!is_string($contenido) || $contenido === '') {
            return ['ok' => false, 'error' => 'No fue posible cargar el contenido del archivo para firma digital.'];
        }

        $mime = $this->mimePorExtension((string)($documento['extension'] ?? ''));
        $callbackUrl = $this->obtenerCallbackUrl($proveedor);

        $signers = [[
            'name' => (string)($expediente['firmante_nombre'] ?? ''),
            'identification' => (string)($expediente['firmante_identificacion'] ?? ''),
            'email' => (string)($expediente['cliente_correo'] ?? ''),
            'phone' => (string)($expediente['cliente_telefono'] ?? ''),
            'role' => 'firmante_principal',
        ]];

        if (trim((string)($expediente['codeudor_nombre'] ?? '')) !== '') {
            $signers[] = [
                'name' => (string)($expediente['codeudor_nombre'] ?? ''),
                'identification' => (string)($expediente['codeudor_identificacion'] ?? ''),
                'email' => '',
                'phone' => '',
                'role' => 'codeudor',
            ];
        }

        $payload = [
            'document' => [
                'name' => (string)($documento['nombre_archivo'] ?? ('documento_' . (int)($documento['id'] ?? 0))),
                'mime_type' => $mime,
                'content_base64' => base64_encode($contenido),
                'type' => (string)($documento['tipo_documento'] ?? 'otro'),
            ],
            'signers' => $signers,
            'metadata' => [
                'expediente_id' => (int)($expediente['id'] ?? 0),
                'credito_id' => (int)($expediente['credito_id'] ?? 0),
                'documento_id' => (int)($documento['id'] ?? 0),
                'cliente' => (string)($expediente['cliente_nombre'] ?? ($expediente['nombre_obligado'] ?? '')),
            ],
            'callback' => [
                'url' => $callbackUrl,
                'secret' => $cfgProv['webhook_secret'],
            ],
        ];

        $url = $this->unirUrl($cfgProv['base_url'], $cfgProv['endpoint_envio']);
        $headers = $this->construirHeaders($cfgProv);
        $http = $this->requestJson('POST', $url, $headers, $payload, $cfgProv['timeout']);

        if (!($http['ok'] ?? false)) {
            return [
                'ok' => false,
                'error' => (string)($http['error'] ?? 'Error enviando solicitud de firma digital.'),
                'request_payload' => $payload,
                'response_payload' => (array)($http['json'] ?? []),
                'http_code' => (int)($http['http_code'] ?? 0),
            ];
        }

        $json = is_array($http['json'] ?? null) ? $http['json'] : [];
        $externalId = $this->extraerValor($json, ['external_id', 'request_id', 'envelope_id', 'document_id', 'id', 'uuid']);
        $signUrl = $this->extraerValor($json, ['sign_url', 'signing_url', 'url_firma', 'url']);
        $estado = $this->normalizarEstado($this->extraerValor($json, ['status', 'estado', 'state']) ?? 'enviado');

        return [
            'ok' => true,
            'estado' => $estado,
            'external_id' => $externalId,
            'sign_url' => $signUrl,
            'request_payload' => $payload,
            'response_payload' => $json,
            'http_code' => (int)($http['http_code'] ?? 200),
        ];
    }

    public function consultarEstado(string $proveedor, string $externalId): array
    {
        $cfgGeneral = $this->obtenerResumenConfiguracion();
        if (!($cfgGeneral['habilitada'] ?? false)) {
            return ['ok' => false, 'error' => 'La firma digital global no esta habilitada en Configuracion.'];
        }

        $proveedor = $this->normalizarProveedor($proveedor);
        $cfgProv = $this->obtenerConfigProveedor($proveedor);
        if (!$cfgProv['habilitado']) {
            return ['ok' => false, 'error' => 'El proveedor seleccionado no esta habilitado en Configuracion.'];
        }
        if ($cfgProv['base_url'] === '' || $cfgProv['endpoint_estado'] === '') {
            return ['ok' => false, 'error' => 'Completa base URL y endpoint de estado para ' . (self::PROVEEDORES[$proveedor] ?? $proveedor) . '.'];
        }

        $ext = trim($externalId);
        if ($ext === '') {
            return ['ok' => false, 'error' => 'La solicitud no tiene external_id para consultar estado.'];
        }

        $endpoint = str_replace('{external_id}', rawurlencode($ext), $cfgProv['endpoint_estado']);
        $url = $this->unirUrl($cfgProv['base_url'], $endpoint);
        $headers = $this->construirHeaders($cfgProv);
        $http = $this->requestJson('GET', $url, $headers, null, $cfgProv['timeout']);

        if (!($http['ok'] ?? false)) {
            return [
                'ok' => false,
                'error' => (string)($http['error'] ?? 'Error consultando estado de firma digital.'),
                'response_payload' => (array)($http['json'] ?? []),
                'http_code' => (int)($http['http_code'] ?? 0),
            ];
        }

        $json = is_array($http['json'] ?? null) ? $http['json'] : [];
        $estado = $this->normalizarEstado($this->extraerValor($json, ['status', 'estado', 'state']) ?? 'en_proceso');
        $signUrl = $this->extraerValor($json, ['sign_url', 'signing_url', 'url_firma', 'url']);

        return [
            'ok' => true,
            'estado' => $estado,
            'sign_url' => $signUrl,
            'response_payload' => $json,
            'http_code' => (int)($http['http_code'] ?? 200),
        ];
    }

    public function normalizarEstado(string $estadoExterno): string
    {
        $estado = strtolower(trim($estadoExterno));
        if ($estado === '') {
            return 'en_proceso';
        }

        if ($this->contieneAlguno($estado, ['signed', 'completed', 'done', 'firmado', 'aprobado', 'success'])) {
            return 'firmado';
        }
        if ($this->contieneAlguno($estado, ['reject', 'declin', 'rechaz', 'denied'])) {
            return 'rechazado';
        }
        if ($this->contieneAlguno($estado, ['cancel', 'void', 'anulad'])) {
            return 'cancelado';
        }
        if ($this->contieneAlguno($estado, ['error', 'fail', 'invalid'])) {
            return 'error';
        }
        if ($this->contieneAlguno($estado, ['sent', 'enviado', 'dispatch'])) {
            return 'enviado';
        }

        return 'en_proceso';
    }

    private function obtenerConfigProveedor(string $proveedor): array
    {
        $prefix = 'firma_digital_' . $proveedor . '_';

        return [
            'habilitado' => $this->obtenerBool($prefix . 'habilitado', false),
            'base_url' => $this->obtenerStr($prefix . 'base_url', ''),
            'endpoint_envio' => $this->obtenerStr($prefix . 'endpoint_envio', '/api/v1/sign-requests'),
            'endpoint_estado' => $this->obtenerStr($prefix . 'endpoint_estado', '/api/v1/sign-requests/{external_id}'),
            'auth_tipo' => $this->obtenerStr($prefix . 'auth_tipo', 'bearer'),
            'auth_header' => $this->obtenerStr($prefix . 'auth_header', 'X-API-Key'),
            'auth_token' => $this->obtenerStr($prefix . 'auth_token', ''),
            'timeout' => max(10, (int)numero_seguro($this->obtenerStr($prefix . 'timeout', '30'))),
            'webhook_secret' => $this->obtenerStr($prefix . 'webhook_secret', ''),
        ];
    }

    private function construirHeaders(array $cfgProv): array
    {
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];

        $token = trim((string)($cfgProv['auth_token'] ?? ''));
        $tipo = strtolower(trim((string)($cfgProv['auth_tipo'] ?? 'none')));

        if ($token !== '') {
            if ($tipo === 'bearer') {
                $headers[] = 'Authorization: Bearer ' . $token;
            } elseif ($tipo === 'x_api_key') {
                $headers[] = 'X-API-Key: ' . $token;
            } elseif ($tipo === 'custom_header') {
                $headerName = trim((string)($cfgProv['auth_header'] ?? ''));
                if ($headerName === '') {
                    $headerName = 'X-API-Key';
                }
                $headers[] = $headerName . ': ' . $token;
            }
        }

        return $headers;
    }

    private function obtenerCallbackUrl(string $proveedor): string
    {
        $manual = $this->obtenerStr('firma_digital_webhook_url', '');
        if ($manual !== '') {
            return $manual;
        }

        $base = $this->obtenerBasePublicaApp();
        $path = 'index.php?ruta=webhook-firma-digital&proveedor=' . rawurlencode($proveedor);

        return rtrim($base, '/') . '/' . $path;
    }

    private function obtenerBasePublicaApp(): string
    {
        $manual = $this->obtenerStr('firma_digital_url_publica', '');
        if ($manual !== '') {
            return rtrim($manual, '/');
        }

        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $https = (string)($_SERVER['HTTPS'] ?? '');
        $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
        $script = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $basePath = trim(str_replace('\\', '/', dirname($script)), '/.');

        return $scheme . '://' . $host . ($basePath !== '' ? '/' . $basePath : '');
    }

    private function requestJson(string $method, string $url, array $headers, ?array $payload, int $timeout): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'http_code' => 0, 'error' => 'cURL no esta disponible en PHP.'];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'http_code' => 0, 'error' => 'No fue posible iniciar cURL.'];
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => max(10, $timeout),
        ];

        if ($payload !== null) {
            $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);
            if ($jsonPayload === false) {
                return ['ok' => false, 'http_code' => 0, 'error' => 'No fue posible codificar JSON para firma digital.'];
            }
            $opts[CURLOPT_POSTFIELDS] = $jsonPayload;
        }

        curl_setopt_array($ch, $opts);

        $body = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return [
                'ok' => false,
                'http_code' => $httpCode,
                'error' => $curlError !== '' ? $curlError : 'Error de red enviando solicitud de firma digital.',
            ];
        }

        $json = null;
        $decoded = json_decode((string)$body, true);
        if (is_array($decoded)) {
            $json = $decoded;
        }

        $ok = $httpCode >= 200 && $httpCode < 300;
        $error = '';
        if (!$ok) {
            $error = $this->extraerValor($json ?? [], ['message', 'mensaje', 'error', 'detail']) ?? ('HTTP ' . $httpCode . ' en proveedor de firma digital.');
        }

        return [
            'ok' => $ok,
            'http_code' => $httpCode,
            'json' => $json,
            'raw' => (string)$body,
            'error' => $error,
        ];
    }

    private function unirUrl(string $base, string $path): string
    {
        $base = trim($base);
        $path = trim($path);

        if ($path === '') {
            return rtrim($base, '/');
        }

        if (preg_match('/^https?:\/\//i', $path) === 1) {
            return $path;
        }

        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }

    private function extraerValor(array $json, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $json)) {
                continue;
            }
            $value = $json[$key];
            if (is_scalar($value) && trim((string)$value) !== '') {
                return trim((string)$value);
            }
        }

        foreach ($json as $value) {
            if (is_array($value)) {
                $nested = $this->extraerValor($value, $keys);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    private function contieneAlguno(string $texto, array $fragmentos): bool
    {
        foreach ($fragmentos as $fragmento) {
            if (str_contains($texto, strtolower((string)$fragmento))) {
                return true;
            }
        }

        return false;
    }

    private function mimePorExtension(string $extension): string
    {
        $ext = strtolower(trim($extension));
        return match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }

    private function obtenerStr(string $clave, string $default = ''): string
    {
        $valor = trim($this->configModel->obtener($clave, $default));
        if ($valor === '') {
            return $default;
        }

        return $valor;
    }

    private function obtenerBool(string $clave, bool $default = false): bool
    {
        $defaultStr = $default ? '1' : '0';
        $valor = strtolower(trim($this->configModel->obtener($clave, $defaultStr)));

        return in_array($valor, ['1', 'si', 'true', 'on', 'yes'], true);
    }
}

