<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;
use ZipArchive;

final class CaphReglamentoExtractor
{
    /** @var list<string> */
    public const CAMPOS_IDS = [
        'caph-nombre_copropiedad',
        'caph-fuente_documental',
        'caph-matricula_matriz',
        'caph-escritura_reforma',
        'caph-ciudad_municipio',
        'caph-direccion_referencia',
        'caph-tipo_propiedad_horizontal',
        'caph-regimen_especial',
        'caph-naturaleza_conjunto',
        'caph-uso_dominante',
        'caph-usos_complementarios',
        'caph-relacion_funcional_usos',
        'caph-etapas_copropiedad',
        'caph-numero_edificios',
        'caph-numero_unidades',
        'caph-resumen_areas_conjunto',
        'caph-desarrollos_relevantes',
        'caph-lotes_por_etapa',
        'caph-organizacion_interna',
        'caph-ubicacion_unidad',
        'caph-subdivisiones_futuras',
        'caph-porteria_administracion_vigilancia',
        'caph-cctv_control_acceso',
        'caph-vias_internas',
        'caph-red_contra_incendios',
        'caph-equipamiento_tecnico',
        'caph-apoyo_logistico_aduanero',
        'caph-muelles',
        'caph-patios_maniobra',
        'caph-circulacion_pesada',
        'caph-zonas_espera',
        'caph-reglas_cargue_descargue',
        'caph-cargue_descargue',
        'caph-usos_permitidos',
        'caph-usos_restringidos',
        'caph-reglas_constructivas',
        'caph-condiciones_normativas_operativas',
        'caph-condiciones_usuario_operador',
        'caph-coeficientes_copropiedad',
        'caph-expensas_cuotas',
        'caph-responsabilidades_bienes_comunes',
        'caph-cargas_comercializacion',
        'caph-incidencia_operacion_bodegas',
        'caph-incidencia_valor_soporte_comun',
        'caph-incidencia_restricciones_regimen',
        'caph-incidencia_comercializacion_interna',
        'caph-lectura_valuatoria',
        'caph-salvedades_reglamento',
        'caph-salvedades_visita',
        'caph-salvedades_validacion',
        'caph-observaciones_extraccion',
    ];

    /** @var array<string,string> */
    private const CAMPOS_LABELS = [
        'caph-nombre_copropiedad' => 'nombre de la copropiedad',
        'caph-fuente_documental' => 'fuente documental',
        'caph-matricula_matriz' => 'matricula matriz',
        'caph-escritura_reforma' => 'escritura o reforma',
        'caph-ciudad_municipio' => 'ciudad o municipio',
        'caph-direccion_referencia' => 'direccion o referencia',
        'caph-tipo_propiedad_horizontal' => 'tipo de propiedad horizontal',
        'caph-regimen_especial' => 'regimen especial',
        'caph-naturaleza_conjunto' => 'naturaleza del conjunto',
        'caph-uso_dominante' => 'uso dominante',
        'caph-usos_complementarios' => 'usos complementarios',
        'caph-relacion_funcional_usos' => 'relacion funcional entre usos',
        'caph-etapas_copropiedad' => 'etapas de la copropiedad',
        'caph-numero_edificios' => 'numero de bloques, torres o naves',
        'caph-numero_unidades' => 'numero de unidades privadas',
        'caph-resumen_areas_conjunto' => 'resumen de areas del conjunto',
        'caph-desarrollos_relevantes' => 'desarrollos relevantes',
        'caph-lotes_por_etapa' => 'lotes por etapa',
        'caph-organizacion_interna' => 'organizacion interna',
        'caph-ubicacion_unidad' => 'ubicacion de la unidad',
        'caph-subdivisiones_futuras' => 'subdivisiones futuras',
        'caph-porteria_administracion_vigilancia' => 'porteria, administracion y vigilancia',
        'caph-cctv_control_acceso' => 'CCTV y control de acceso',
        'caph-vias_internas' => 'vias internas',
        'caph-red_contra_incendios' => 'red contra incendios',
        'caph-equipamiento_tecnico' => 'equipamiento tecnico',
        'caph-apoyo_logistico_aduanero' => 'apoyo logistico o aduanero',
        'caph-muelles' => 'muelles',
        'caph-patios_maniobra' => 'patios de maniobra',
        'caph-circulacion_pesada' => 'circulacion pesada',
        'caph-zonas_espera' => 'zonas de espera',
        'caph-reglas_cargue_descargue' => 'reglas de cargue y descargue',
        'caph-cargue_descargue' => 'operacion de cargue y descargue',
        'caph-usos_permitidos' => 'usos permitidos',
        'caph-usos_restringidos' => 'usos restringidos',
        'caph-reglas_constructivas' => 'reglas constructivas',
        'caph-condiciones_normativas_operativas' => 'condiciones normativas y operativas',
        'caph-condiciones_usuario_operador' => 'condiciones de usuario operador',
        'caph-coeficientes_copropiedad' => 'coeficientes de copropiedad',
        'caph-expensas_cuotas' => 'expensas o cuotas',
        'caph-responsabilidades_bienes_comunes' => 'responsabilidades sobre bienes comunes',
        'caph-cargas_comercializacion' => 'cargas de comercializacion',
        'caph-incidencia_operacion_bodegas' => 'incidencia sobre operacion de bodegas',
        'caph-incidencia_valor_soporte_comun' => 'incidencia del soporte comun en el valor',
        'caph-incidencia_restricciones_regimen' => 'incidencia de restricciones del regimen',
        'caph-incidencia_comercializacion_interna' => 'incidencia en la comercializacion interna',
        'caph-lectura_valuatoria' => 'lectura valuatoria',
        'caph-salvedades_reglamento' => 'salvedades del reglamento',
        'caph-salvedades_visita' => 'salvedades de visita',
        'caph-salvedades_validacion' => 'salvedades de validacion',
        'caph-observaciones_extraccion' => 'observaciones de extraccion',
    ];

    private string $lastMethod = '';
    private int $lastPagesProcessed = 0;
    /** @var list<string> */
    private array $lastWarnings = [];

    public function extractTextFromFile(string $path, string $extension): string
    {
        $this->lastMethod = '';
        $this->lastPagesProcessed = 0;
        $this->lastWarnings = [];

        $extension = strtolower(trim($extension));
        return match ($extension) {
            'txt' => $this->extractTextFromTxt($path),
            'docx' => $this->extractTextFromDocx($path),
            'pdf' => $this->extractTextFromPdf($path),
            'jpg', 'jpeg', 'png', 'webp' => $this->extractTextFromImage($path),
            default => throw new RuntimeException('Formato no soportado para lectura automatica.'),
        };
    }

    /** @return array<string,mixed> */
    public function analyzeText(string $text, string $tipologia, string $filename): array
    {
        $tipologia = $this->normalizeTipologia($tipologia, $text);
        $fields = $this->buildFields($text, $tipologia, $filename);
        $resumen = $this->buildResumen($fields, $text, $tipologia);
        $hallazgos = $this->buildHallazgos($fields, $text, $tipologia);
        $pendientes = $this->buildPendientes($fields, $tipologia);
        $advertencias = $this->buildAdvertencias($fields, $text, $tipologia);

        $extraidos = 0;
        foreach ($fields as $value) {
            if (trim($value) !== '') {
                $extraidos++;
            }
        }

        return [
            'ok' => true,
            'archivo' => $filename,
            'tipologia' => $tipologia,
            'campos' => $fields,
            'resumen' => $resumen,
            'hallazgos' => $hallazgos,
            'pendientes' => $pendientes,
            'advertencias' => $advertencias,
            'estadisticas' => [
                'campos_total' => count(self::CAMPOS_IDS),
                'campos_extraidos' => $extraidos,
                'campos_pendientes' => count(self::CAMPOS_IDS) - $extraidos,
                'paginas_procesadas' => $this->lastPagesProcessed,
                'metodo_lectura' => $this->lastMethod !== '' ? $this->lastMethod : 'txt',
            ],
        ];
    }

    /** @return array<string,string> */
    public function buildFields(string $text, string $tipologia, string $filename = ''): array
    {
        $normalized = $this->normalizeText($text);
        $plain = $this->flattenText($normalized);
        $fields = array_fill_keys(self::CAMPOS_IDS, '');

        $fields['caph-fuente_documental'] = $filename !== '' ? 'Reglamento analizado desde ' . $filename : 'Reglamento analizado';
        $fields['caph-nombre_copropiedad'] = $this->extractNombreCopropiedad($normalized, $tipologia);
        $fields['caph-matricula_matriz'] = $this->normalizeMatricula($this->firstMatch([
            '/\b([0-9]{3}[\-\.][0-9]{5,8})\b/u',
            '/matr(?:i|í)cula(?:\s+inmobiliaria)?(?:\s+matriz|\s+base|\s+n(?:u|ú)mero)?\s*[:#]?\s*([0-9]{3}[\-\.][0-9]{5,8})/iu',
        ], $plain));
        $fields['caph-escritura_reforma'] = $this->cleanSentence($this->firstMatch([
            '/(escritura\s+p(?:u|ú)blica[^\.\n]{0,180})/iu',
            '/(reforma[^\.\n]{0,160}escritura[^\.\n]{0,160})/iu',
        ], $normalized));
        $fields['caph-ciudad_municipio'] = $this->cleanSentence($this->firstMatch([
            '/(?:municipio|ciudad)\s*[:#]?\s*([A-Za-zÁÉÍÓÚÜÑáéíóúüñ .-]{3,90})/u',
            '/(?:ubicad[oa]|localizad[oa])\s+en\s+([A-Za-zÁÉÍÓÚÜÑáéíóúüñ .-]{3,90})/u',
        ], $normalized));
        $fields['caph-direccion_referencia'] = $this->cleanSentence($this->firstMatch([
            '/(?:direcci(?:o|ó)n|ubicaci(?:o|ó)n\s+del\s+predio|inmueble\s+ubicado\s+en)\s*[:#]?\s*([^\n\r]{8,180})/iu',
            '/((?:kil[oó]metro|km)\s*[^,;\n\r]{2,120})/iu',
        ], $normalized));
        $fields['caph-tipo_propiedad_horizontal'] = $this->detectTipoPropiedadHorizontal($plain, $tipologia);
        $fields['caph-regimen_especial'] = $this->extractSnippetByKeywords($normalized, ['ley 675', 'ley 1004', 'decreto 383', 'zona franca', 'usuario operador', 'reglamento interno de operaciones'], 360);
        $fields['caph-naturaleza_conjunto'] = $this->detectNaturalezaConjunto($plain, $tipologia);
        $fields['caph-uso_dominante'] = $this->detectUsoDominante($plain, $tipologia);
        $fields['caph-usos_complementarios'] = $this->extractSnippetByKeywords($normalized, ['uso complementario', 'usos complementarios', 'uso permitido', 'usuarios comerciales', 'oficinas administrativas', 'servicios logisticos'], 320);
        $fields['caph-relacion_funcional_usos'] = $this->buildRelacionFuncionalUsos($fields, $tipologia);
        $fields['caph-etapas_copropiedad'] = $this->extractSnippetByKeywords($normalized, ['etapa', 'etapas', 'sector', 'manzana'], 260);
        $fields['caph-numero_edificios'] = $this->extractCantidadConContexto($plain, ['torres', 'bloques', 'edificios', 'naves', 'modulos']);
        $fields['caph-numero_unidades'] = $this->extractCantidadConContexto($plain, ['unidades', 'unidades privadas', 'bodegas', 'locales', 'oficinas']);
        $fields['caph-resumen_areas_conjunto'] = $this->extractAreaSummary($normalized);
        $fields['caph-desarrollos_relevantes'] = $this->extractSnippetByKeywords($normalized, ['desenglobe', 'subdivision', 'subdivisión', 'ampliacion', 'ampliación', 'reforma'], 320);
        $fields['caph-lotes_por_etapa'] = $this->extractSnippetByKeywords($normalized, ['lote matriz', 'lotes resultantes', 'lote', 'manzana'], 320);
        $fields['caph-organizacion_interna'] = $this->extractSnippetByKeywords($normalized, ['organizacion interna', 'manzana', 'sector', 'modulo', 'nave', 'bloque'], 300);
        $fields['caph-ubicacion_unidad'] = $this->extractSnippetByKeywords($normalized, ['ubicacion de la unidad', 'unidad objeto', 'lote', 'manzana', 'sector'], 260);
        $fields['caph-subdivisiones_futuras'] = $this->extractSnippetByKeywords($normalized, ['subdivision futura', 'subdivisiones futuras', 'integracion', 'integración', 'englobe'], 260);
        $fields['caph-porteria_administracion_vigilancia'] = $this->extractSnippetByKeywords($normalized, ['portería', 'porteria', 'administracion', 'vigilancia', 'seguridad privada'], 260);
        $fields['caph-cctv_control_acceso'] = $this->extractSnippetByKeywords($normalized, ['cctv', 'control de acceso', 'registro de visitantes', 'monitoreo'], 260);
        $fields['caph-vias_internas'] = $this->extractSnippetByKeywords($normalized, ['vias internas', 'vías internas', 'calzadas internas', 'calles internas', 'rondas'], 260);
        $fields['caph-red_contra_incendios'] = $this->extractSnippetByKeywords($normalized, ['red contra incendios', 'hidrantes', 'rociadores', 'reserva de agua', 'gabinetes'], 260);
        $fields['caph-equipamiento_tecnico'] = $this->extractSnippetByKeywords($normalized, ['subestacion', 'subestación', 'bascula', 'báscula', 'planta electrica', 'cuarto tecnico', 'transformador'], 300);
        $fields['caph-apoyo_logistico_aduanero'] = $this->extractSnippetByKeywords($normalized, ['aduan', 'usuario operador', 'inspeccion', 'inspección', 'zona franca', 'apoyo logistico'], 300);
        $fields['caph-muelles'] = $this->extractSnippetByKeywords($normalized, ['muelles', 'bahias', 'bahías', 'rampas', 'andenes de carga'], 260);
        $fields['caph-patios_maniobra'] = $this->extractSnippetByKeywords($normalized, ['patios de maniobra', 'patio de maniobra', 'radio de giro', 'maniobra'], 260);
        $fields['caph-circulacion_pesada'] = $this->extractSnippetByKeywords($normalized, ['tractomulas', 'camiones', 'circulacion pesada', 'circulación pesada', 'vehiculos pesados'], 260);
        $fields['caph-zonas_espera'] = $this->extractSnippetByKeywords($normalized, ['zonas de espera', 'preingreso', 'parqueo temporal', 'espera operativa'], 240);
        $fields['caph-reglas_cargue_descargue'] = $this->extractSnippetByKeywords($normalized, ['horarios de cargue', 'cargue y descargue', 'reglas de cargue', 'turnos', 'citas'], 320);
        $fields['caph-cargue_descargue'] = $this->extractSnippetByKeywords($normalized, ['cargue y descargue', 'cargue', 'descargue', 'cross docking', 'despacho de mercancias'], 320);
        $fields['caph-usos_permitidos'] = $this->extractSnippetByKeywords($normalized, ['usos permitidos', 'usos autorizados', 'usuarios industriales', 'usuarios comerciales'], 320);
        $fields['caph-usos_restringidos'] = $this->extractSnippetByKeywords($normalized, ['usos prohibidos', 'usos restringidos', 'prohibido', 'restriccion de uso', 'restricción de uso'], 320);
        $fields['caph-reglas_constructivas'] = $this->extractSnippetByKeywords($normalized, ['cerramiento', 'altura maxima', 'altura máxima', 'aislamiento', 'licencia', 'reglas constructivas'], 320);
        $fields['caph-condiciones_normativas_operativas'] = $this->extractSnippetByKeywords($normalized, ['residuos', 'vertimientos', 'emisiones', 'aislamiento', 'licencias', 'operativas'], 320);
        $fields['caph-condiciones_usuario_operador'] = $this->extractSnippetByKeywords($normalized, ['usuario operador', 'operador', 'reglamento interno de operaciones', 'zona franca'], 280);
        $fields['caph-coeficientes_copropiedad'] = $this->extractSnippetByKeywords($normalized, ['coeficiente', 'coeficientes de copropiedad', 'coeficiente de copropiedad'], 260);
        $fields['caph-expensas_cuotas'] = $this->extractSnippetByKeywords($normalized, ['expensas', 'cuotas comunes', 'cuota de administracion', 'cuota de administración'], 260);
        $fields['caph-responsabilidades_bienes_comunes'] = $this->extractSnippetByKeywords($normalized, ['bienes comunes', 'mantenimiento', 'responsabilidad', 'conservacion'], 300);
        $fields['caph-cargas_comercializacion'] = $this->extractSnippetByKeywords($normalized, ['gravamen', 'restriccion', 'comercializacion', 'enajenacion', 'arrendamiento'], 280);
        $fields['caph-incidencia_operacion_bodegas'] = $this->buildIncidenciaOperacion($fields, $tipologia);
        $fields['caph-incidencia_valor_soporte_comun'] = $this->buildIncidenciaSoporteComun($fields);
        $fields['caph-incidencia_restricciones_regimen'] = $this->buildIncidenciaRestricciones($fields);
        $fields['caph-incidencia_comercializacion_interna'] = $this->buildIncidenciaComercializacion($fields);
        $fields['caph-lectura_valuatoria'] = $this->buildLecturaValuatoria($fields, $tipologia);
        $fields['caph-salvedades_reglamento'] = $this->buildSalvedadesReglamento($fields);
        $fields['caph-salvedades_visita'] = $this->buildSalvedadesVisita($fields, $tipologia);
        $fields['caph-salvedades_validacion'] = $this->buildSalvedadesValidacion($fields);
        $fields['caph-observaciones_extraccion'] = $this->buildObservacionesExtraccion($fields);

        return $fields;
    }

    /** @param array<string,string> $fields @return list<string> */
    public function buildResumen(array $fields, string $text, string $tipologia): array
    {
        $summary = array_values(array_filter([
            $fields['caph-nombre_copropiedad'] ?? '',
            $fields['caph-naturaleza_conjunto'] ?? '',
            $fields['caph-regimen_especial'] ?? '',
        ], static fn(string $item): bool => trim($item) !== ''));

        if ($summary === []) {
            $summary[] = 'No fue posible consolidar un resumen suficientemente confiable a partir del texto extraido.';
        }

        return array_slice($summary, 0, 3);
    }

    /** @param array<string,string> $fields @return list<string> */
    public function buildHallazgos(array $fields, string $text, string $tipologia): array
    {
        $plain = mb_strtolower($this->flattenText($text), 'UTF-8');
        $hallazgos = [];

        $map = [
            'propiedad horizontal' => 'Se identifica sometimiento a propiedad horizontal.',
            'zona franca' => 'Se identifica regimen de zona franca.',
            'usuario operador' => 'Se identifica referencia a usuario operador.',
            'coeficiente' => 'Se identifican coeficientes de copropiedad o reparto de cargas comunes.',
            'expensas' => 'Se identifican expensas o cuotas comunes.',
            'muelles' => 'Se identifican muelles, bahias o rampas operativas.',
            'maniobra' => 'Se identifican patios o condiciones de maniobra.',
            'red contra incendios' => 'Se identifican bienes comunes o soporte operativo contra incendios.',
        ];

        foreach ($map as $needle => $message) {
            if (str_contains($plain, $needle)) {
                $hallazgos[] = $message;
            }
        }

        if (($fields['caph-porteria_administracion_vigilancia'] ?? '') !== '' || ($fields['caph-vias_internas'] ?? '') !== '') {
            $hallazgos[] = 'Se identifican bienes comunes o soporte operativo del conjunto.';
        }

        return array_values(array_unique($hallazgos));
    }

    public function getLastMethod(): string
    {
        return $this->lastMethod;
    }

    public function getLastPagesProcessed(): int
    {
        return $this->lastPagesProcessed;
    }

    /** @return list<string> */
    public function getLastWarnings(): array
    {
        return $this->lastWarnings;
    }

    private function extractTextFromTxt(string $path): string
    {
        $raw = @file_get_contents($path);
        if (!is_string($raw) || trim($raw) === '') {
            throw new RuntimeException('No fue posible leer el archivo TXT recibido.');
        }
        $this->lastMethod = 'txt';
        $this->lastPagesProcessed = 1;
        return $this->normalizeText($raw);
    }

    private function extractTextFromDocx(string $path): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('El servidor no tiene ZipArchive habilitado para extraer DOCX.');
        }

        $zip = new ZipArchive();
        $status = @$zip->open($path);
        if ($status !== true) {
            throw new RuntimeException('No fue posible abrir el archivo DOCX recibido.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (!is_string($xml) || trim($xml) === '') {
            throw new RuntimeException('El DOCX no contiene texto util en word/document.xml.');
        }

        $xml = str_replace(["\r\n", "\r"], "\n", $xml);
        $xml = preg_replace('/<\/w:p>/i', "\n", $xml) ?? $xml;
        $xml = preg_replace('/<\/w:tr>/i', "\n", $xml) ?? $xml;
        $xml = preg_replace('/<w:tab[^>]*\/>/i', "\t", $xml) ?? $xml;
        $xml = preg_replace('/<w:br[^>]*\/>/i', "\n", $xml) ?? $xml;
        $text = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $text = $this->normalizeText((string) $text);
        if ($text === '') {
            throw new RuntimeException('No fue posible extraer texto util del DOCX.');
        }

        $this->lastMethod = 'docx';
        $this->lastPagesProcessed = 1;
        return $text;
    }

    private function extractTextFromPdf(string $path): string
    {
        $native = $this->normalizeText($this->extractTextFromPdfNative($path));
        $this->lastPagesProcessed = max(1, $this->estimatePdfPages($path));

        if ($this->hasEnoughText($native)) {
            $this->lastMethod = 'texto_pdf';
            return $native;
        }

        $ocr = $this->normalizeText($this->extractTextFromPdfOcr($path));
        if ($this->hasEnoughText($ocr)) {
            $this->lastMethod = 'ocr';
            $this->lastWarnings[] = 'Algunos datos provienen de OCR y deben validarse contra el PDF original.';
            return $ocr;
        }

        if ($native !== '') {
            $this->lastMethod = 'texto_pdf';
            $this->lastWarnings[] = 'La extraccion nativa del PDF fue limitada; varios campos pueden requerir validacion manual.';
            return $native;
        }

        throw new RuntimeException('No se pudo extraer texto util del PDF. Si es un PDF escaneado, el servidor requiere un motor OCR local y una herramienta de conversion de paginas.');
    }

    private function extractTextFromImage(string $path): string
    {
        $text = $this->normalizeText($this->extractTextFromImageOcr($path));
        if ($text === '') {
            throw new RuntimeException('No se pudo aplicar OCR local sobre la imagen recibida. Verifica que el servidor tenga Tesseract o el motor OCR local disponible.');
        }

        $this->lastMethod = 'imagen';
        $this->lastPagesProcessed = 1;
        $this->lastWarnings[] = 'Algunos datos provienen de OCR y deben validarse contra la imagen original.';
        return $text;
    }

    private function extractTextFromPdfNative(string $path): string
    {
        $pdftotext = $this->findCommand('pdftotext');
        if ($pdftotext !== null) {
            $output = $this->runCommand($pdftotext . ' -layout -enc UTF-8 ' . escapeshellarg($path) . ' -');
            if ($output !== '') {
                return $output;
            }
        }

        $raw = @file_get_contents($path, false, null, 0, (8 * 1024 * 1024) + 1);
        if (!is_string($raw) || $raw === '') {
            return '';
        }

        $parts = [];
        if (preg_match_all('/\((.*?)\)\s*Tj/s', $raw, $matches)) {
            foreach ($matches[1] as $chunk) {
                $parts[] = $this->decodePdfLiteral((string) $chunk);
            }
        }
        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $raw, $matches)) {
            foreach ($matches[1] as $chunk) {
                if (preg_match_all('/\((.*?)\)/s', (string) $chunk, $inner)) {
                    foreach ($inner[1] as $value) {
                        $parts[] = $this->decodePdfLiteral((string) $value);
                    }
                }
            }
        }

        $text = trim(implode("\n", array_filter($parts, static fn(string $item): bool => trim($item) !== '')));
        if ($text !== '') {
            return $text;
        }

        $fallback = preg_replace('/[^\PC\s]/u', ' ', $raw);
        return is_string($fallback) ? $fallback : '';
    }

    private function extractTextFromPdfOcr(string $path): string
    {
        $tempDir = $this->createTempDir('caph_pdf_ocr_');
        $maxPages = min(15, max(1, $this->estimatePdfPages($path)));
        $images = [];

        try {
            $images = $this->convertPdfToImages($path, $tempDir, $maxPages);
            if ($images === []) {
                return '';
            }

            $textParts = [];
            foreach ($images as $image) {
                $pageText = $this->extractTextFromImageOcr($image);
                if (trim($pageText) !== '') {
                    $textParts[] = $pageText;
                }
            }

            $this->lastPagesProcessed = count($images);
            return trim(implode("\n\n", $textParts));
        } finally {
            $this->deleteDir($tempDir);
        }
    }

    private function extractTextFromImageOcr(string $path): string
    {
        $tesseract = $this->findCommand('tesseract');
        if ($tesseract !== null) {
            $cmd = $tesseract . ' ' . escapeshellarg($path) . ' stdout -l spa+eng --psm 6 2>NUL';
            $output = $this->runCommand($cmd);
            if ($output !== '') {
                return $output;
            }

            $cmd = $tesseract . ' ' . escapeshellarg($path) . ' stdout --psm 6 2>NUL';
            $output = $this->runCommand($cmd);
            if ($output !== '') {
                return $output;
            }
        }

        return $this->extractTextFromImageWindows($path);
    }

    /** @return list<string> */
    private function convertPdfToImages(string $path, string $tempDir, int $maxPages): array
    {
        $outPrefix = $tempDir . DIRECTORY_SEPARATOR . 'page';
        $pdftoppm = $this->findCommand('pdftoppm');
        if ($pdftoppm !== null) {
            $cmd = $pdftoppm . ' -png -f 1 -l ' . $maxPages . ' ' . escapeshellarg($path) . ' ' . escapeshellarg($outPrefix);
            $this->runCommand($cmd);
            $files = glob($outPrefix . '-*.png') ?: [];
            sort($files);
            if ($files !== []) {
                return array_values(array_map('strval', $files));
            }
        }

        $magick = $this->findCommand('magick');
        if ($magick !== null) {
            $cmd = $magick . ' -density 200 ' . escapeshellarg($path . '[0-' . ($maxPages - 1) . ']') . ' ' . escapeshellarg($outPrefix . '-%03d.png');
            $this->runCommand($cmd);
            $files = glob($outPrefix . '-*.png') ?: [];
            sort($files);
            if ($files !== []) {
                return array_values(array_map('strval', $files));
            }
        }

        $gs = $this->findCommand('gswin64c') ?? $this->findCommand('gswin32c') ?? $this->findCommand('gs');
        if ($gs !== null) {
            $cmd = $gs
                . ' -dSAFER -dBATCH -dNOPAUSE -sDEVICE=png16m -r200'
                . ' -dFirstPage=1 -dLastPage=' . $maxPages
                . ' -sOutputFile=' . escapeshellarg($outPrefix . '-%03d.png')
                . ' ' . escapeshellarg($path);
            $this->runCommand($cmd);
            $files = glob($outPrefix . '-*.png') ?: [];
            sort($files);
            if ($files !== []) {
                return array_values(array_map('strval', $files));
            }
        }

        $this->lastWarnings[] = 'No se encontro convertidor local de PDF a imagen para OCR (pdftoppm, magick o Ghostscript).';
        return [];
    }

    private function extractTextFromImageWindows(string $path): string
    {
        if (!is_file($path)) {
            return '';
        }

        $script = <<<'PS'
param([string]$ImagePath)
try {
    Add-Type -AssemblyName System.Runtime.WindowsRuntime | Out-Null
    $null = [Windows.Storage.StorageFile, Windows.Storage, ContentType=WindowsRuntime]
    $null = [Windows.Graphics.Imaging.BitmapDecoder, Windows.Graphics.Imaging, ContentType=WindowsRuntime]
    $null = [Windows.Media.Ocr.OcrEngine, Windows.Media.Ocr, ContentType=WindowsRuntime]
    $null = [Windows.Globalization.Language, Windows.Globalization, ContentType=WindowsRuntime]

    $asTaskGeneric = ([System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
        $_.Name -eq 'AsTask' -and $_.IsGenericMethod -and $_.GetParameters().Count -eq 1
    } | Select-Object -First 1)

    function AwaitResult($asyncOp, $resultType, $asTaskGenericMethod) {
        $method = $asTaskGenericMethod.MakeGenericMethod(@($resultType))
        $task = $method.Invoke($null, @($asyncOp))
        $task.Wait()
        return $task.Result
    }

    $file = AwaitResult ([Windows.Storage.StorageFile]::GetFileFromPathAsync($ImagePath)) ([Windows.Storage.StorageFile]) $asTaskGeneric
    $stream = AwaitResult ($file.OpenAsync([Windows.Storage.FileAccessMode]::Read)) ([Windows.Storage.Streams.IRandomAccessStream]) $asTaskGeneric
    $decoder = AwaitResult ([Windows.Graphics.Imaging.BitmapDecoder]::CreateAsync($stream)) ([Windows.Graphics.Imaging.BitmapDecoder]) $asTaskGeneric
    $bitmap = AwaitResult ($decoder.GetSoftwareBitmapAsync()) ([Windows.Graphics.Imaging.SoftwareBitmap]) $asTaskGeneric
    $engine = [Windows.Media.Ocr.OcrEngine]::TryCreateFromUserProfileLanguages()
    if ($null -eq $engine) { return }
    $ocr = AwaitResult ($engine.RecognizeAsync($bitmap)) ([Windows.Media.Ocr.OcrResult]) $asTaskGeneric
    [Console]::OutputEncoding = [System.Text.Encoding]::UTF8
    Write-Output ($ocr.Text -replace "`r", "")
} catch {
}
PS;

        $tmpBase = tempnam(sys_get_temp_dir(), 'caph_ocr_');
        if ($tmpBase === false) {
            return '';
        }
        $scriptPath = $tmpBase . '.ps1';
        @rename($tmpBase, $scriptPath);
        @file_put_contents($scriptPath, $script);

        $command = 'powershell -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($path);
        $output = $this->runCommand($command);
        @unlink($scriptPath);
        return $output;
    }

    private function normalizeText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;
        $text = preg_replace('/[|]{2,}/u', '|', $text) ?? $text;
        $text = preg_replace('/(?:\n\s*){2,}(?=P(?:á|a)gina\s+\d+)/iu', "\n", $text) ?? $text;
        $text = preg_replace('/\b0CR\b/u', 'OCR', $text) ?? $text;
        $text = preg_replace('/\bmatncula\b/iu', 'matricula', $text) ?? $text;
        return trim($text);
    }

    private function flattenText(string $text): string
    {
        $flat = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($flat);
    }

    private function hasEnoughText(string $text): bool
    {
        $plain = $this->flattenText($text);
        return mb_strlen($plain, 'UTF-8') >= 180 && preg_match_all('/\p{L}{3,}/u', $plain) >= 20;
    }

    private function normalizeTipologia(string $tipologia, string $text): string
    {
        $tipologia = trim(mb_strtolower($tipologia, 'UTF-8'));
        if (in_array($tipologia, ['residencial', 'oficinas', 'comercio', 'bodegas', 'mixto'], true)) {
            return $tipologia;
        }

        $plain = mb_strtolower($this->flattenText($text), 'UTF-8');
        if (str_contains($plain, 'bodega') || str_contains($plain, 'parque industrial') || str_contains($plain, 'centro logistico') || str_contains($plain, 'zona franca')) {
            return 'bodegas';
        }
        if (str_contains($plain, 'oficina') || str_contains($plain, 'consultorio')) {
            return 'oficinas';
        }
        if (str_contains($plain, 'local comercial') || str_contains($plain, 'centro comercial')) {
            return 'comercio';
        }
        if (str_contains($plain, 'apartamento') || str_contains($plain, 'vivienda') || str_contains($plain, 'conjunto residencial')) {
            return 'residencial';
        }
        return 'mixto';
    }

    /** @param list<string> $patterns */
    private function firstMatch(array $patterns, string $text): string
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                return trim((string) ($matches[1] ?? $matches[0] ?? ''));
            }
        }
        return '';
    }

    private function normalizeMatricula(string $value): string
    {
        $value = trim(str_replace('.', '-', $value));
        return preg_replace('/\s+/u', '', $value) ?? $value;
    }

    private function extractNombreCopropiedad(string $text, string $tipologia): string
    {
        $patterns = [
            '/((?:copropiedad|conjunto|edificio|parque industrial|parque empresarial|centro logistico|zona franca)[^\n\r\.;]{3,140})/iu',
            '/nombre\s+(?:de\s+la\s+)?copropiedad\s*[:#]?\s*([^\n\r]{4,140})/iu',
        ];
        $name = $this->cleanSentence($this->firstMatch($patterns, $text));
        if ($name !== '') {
            return $name;
        }

        return match ($tipologia) {
            'bodegas' => '',
            'residencial' => '',
            'oficinas' => '',
            'comercio' => '',
            default => '',
        };
    }

    private function detectTipoPropiedadHorizontal(string $plain, string $tipologia): string
    {
        $parts = [];
        if (str_contains(mb_strtolower($plain, 'UTF-8'), 'propiedad horizontal')) {
            $parts[] = 'Propiedad horizontal';
        }

        $parts[] = match ($tipologia) {
            'bodegas' => 'de uso industrial y logistico',
            'residencial' => 'de uso residencial',
            'oficinas' => 'de uso corporativo',
            'comercio' => 'de uso comercial',
            'mixto' => 'de uso mixto',
            default => '',
        };

        $parts = array_values(array_filter($parts, static fn(string $item): bool => $item !== ''));
        return trim(implode(' ', $parts));
    }

    private function detectNaturalezaConjunto(string $plain, string $tipologia): string
    {
        $plain = mb_strtolower($plain, 'UTF-8');
        if ($tipologia === 'bodegas') {
            if (str_contains($plain, 'zona franca')) {
                return 'Copropiedad industrial-logistica asociada a zona franca o esquema de operacion especial.';
            }
            if (str_contains($plain, 'parque industrial') || str_contains($plain, 'centro logistico')) {
                return 'Parque industrial o centro logistico sometido a propiedad horizontal.';
            }
            if (str_contains($plain, 'bodega')) {
                return 'Complejo de bodegas o parque logistico sometido a propiedad horizontal.';
            }
        }

        return match ($tipologia) {
            'residencial' => 'Conjunto o edificio residencial sometido a propiedad horizontal.',
            'oficinas' => 'Edificio o complejo corporativo sometido a propiedad horizontal.',
            'comercio' => 'Copropiedad comercial sometida a propiedad horizontal.',
            'mixto' => 'Copropiedad de usos combinados sometida a propiedad horizontal.',
            default => '',
        };
    }

    private function detectUsoDominante(string $plain, string $tipologia): string
    {
        $plain = mb_strtolower($plain, 'UTF-8');
        if ($tipologia === 'bodegas') {
            if (str_contains($plain, 'produccion') || str_contains($plain, 'producción')) {
                return 'Uso industrial y logistico con componentes de produccion, almacenamiento y distribucion.';
            }
            return 'Uso industrial y logistico orientado a almacenamiento, distribucion, cargue y descargue.';
        }

        return match ($tipologia) {
            'residencial' => 'Uso habitacional.',
            'oficinas' => 'Uso administrativo y corporativo.',
            'comercio' => 'Uso comercial.',
            'mixto' => 'Uso mixto con coexistencia de varios submercados inmobiliarios.',
            default => '',
        };
    }

    private function buildRelacionFuncionalUsos(array $fields, string $tipologia): string
    {
        $dominante = trim($fields['caph-uso_dominante'] ?? '');
        $complementarios = trim($fields['caph-usos_complementarios'] ?? '');
        if ($dominante !== '' && $complementarios !== '') {
            return 'Los usos complementarios operan como soporte del uso dominante y comparten infraestructura, control y bienes comunes del conjunto.';
        }
        if ($tipologia === 'bodegas') {
            return 'La operacion del conjunto se articula entre almacenamiento, distribucion, circulacion interna y soporte comun especializado.';
        }
        return '';
    }

    private function extractCantidadConContexto(string $text, array $contexts): string
    {
        foreach ($contexts as $context) {
            $patternA = '/([0-9]{1,4})\s+' . preg_quote($context, '/') . '\b/iu';
            if (preg_match($patternA, $text, $matches)) {
                return trim((string) $matches[1]);
            }

            $patternB = '/' . preg_quote($context, '/') . '\s*[:#]?\s*([0-9]{1,4})/iu';
            if (preg_match($patternB, $text, $matches)) {
                return trim((string) $matches[1]);
            }
        }
        return '';
    }

    private function extractAreaSummary(string $text): string
    {
        $snippets = [];
        foreach (['area privada', 'área privada', 'area comun', 'área comun', 'area total', 'área total', 'zonas verdes', 'vias internas'] as $keyword) {
            $snippet = $this->extractSnippetByKeywords($text, [$keyword], 140);
            if ($snippet !== '') {
                $snippets[] = $snippet;
            }
        }

        $snippets = array_values(array_unique($snippets));
        return trim(implode(' ', array_slice($snippets, 0, 3)));
    }

    /** @param list<string> $keywords */
    private function extractSnippetByKeywords(string $text, array $keywords, int $maxLength): string
    {
        $lines = preg_split('/\R/u', $text) ?: [];
        $hits = [];

        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '') {
                continue;
            }

            foreach ($keywords as $keyword) {
                if (mb_stripos($line, $keyword, 0, 'UTF-8') !== false) {
                    $hits[] = $line;
                    break;
                }
            }

            if (count($hits) >= 3) {
                break;
            }
        }

        $text = trim(implode(' ', array_unique($hits)));
        $text = $this->cleanSentence($text);
        if (mb_strlen($text, 'UTF-8') > $maxLength) {
            $text = trim(mb_substr($text, 0, $maxLength - 1, 'UTF-8')) . '…';
        }
        return $text;
    }

    private function buildIncidenciaOperacion(array $fields, string $tipologia): string
    {
        if ($tipologia !== 'bodegas') {
            return '';
        }

        $parts = [];
        if (($fields['caph-muelles'] ?? '') !== '' || ($fields['caph-cargue_descargue'] ?? '') !== '') {
            $parts[] = 'El reglamento evidencia infraestructura o reglas de cargue y descargue con incidencia directa en la funcionalidad operativa de las bodegas.';
        }
        if (($fields['caph-patios_maniobra'] ?? '') !== '' || ($fields['caph-circulacion_pesada'] ?? '') !== '') {
            $parts[] = 'La presencia de patios de maniobra y circulacion pesada mejora la aptitud del conjunto para operaciones logisticas.';
        }
        return trim(implode(' ', $parts));
    }

    private function buildIncidenciaSoporteComun(array $fields): string
    {
        $parts = [];
        if (($fields['caph-porteria_administracion_vigilancia'] ?? '') !== '' || ($fields['caph-cctv_control_acceso'] ?? '') !== '') {
            $parts[] = 'El control de acceso y la vigilancia aportan soporte funcional y reducen fricciones operativas del conjunto.';
        }
        if (($fields['caph-vias_internas'] ?? '') !== '' || ($fields['caph-red_contra_incendios'] ?? '') !== '') {
            $parts[] = 'Las vias internas y la infraestructura comun especializada agregan valor operativo a las unidades privadas.';
        }
        return trim(implode(' ', $parts));
    }

    private function buildIncidenciaRestricciones(array $fields): string
    {
        if (($fields['caph-regimen_especial'] ?? '') === '' && ($fields['caph-condiciones_usuario_operador'] ?? '') === '' && ($fields['caph-usos_restringidos'] ?? '') === '') {
            return '';
        }

        return 'El regimen especial y las restricciones del reglamento pueden condicionar el espectro de uso, la operacion y la comercializacion de las unidades privadas.';
    }

    private function buildIncidenciaComercializacion(array $fields): string
    {
        if (($fields['caph-organizacion_interna'] ?? '') === '' && ($fields['caph-lotes_por_etapa'] ?? '') === '' && ($fields['caph-cargas_comercializacion'] ?? '') === '') {
            return '';
        }

        return 'La organizacion interna por lotes, etapas o sectores puede incidir en la lectura comercial y en la comercializacion individual de las unidades.';
    }

    private function buildLecturaValuatoria(array $fields, string $tipologia): string
    {
        $parts = [];
        foreach (['caph-incidencia_operacion_bodegas', 'caph-incidencia_valor_soporte_comun', 'caph-incidencia_restricciones_regimen', 'caph-incidencia_comercializacion_interna'] as $fieldId) {
            $value = trim($fields[$fieldId] ?? '');
            if ($value !== '') {
                $parts[] = rtrim($value, '. ') . '.';
            }
        }

        if ($parts !== []) {
            return trim(implode(' ', $parts));
        }

        if ($tipologia === 'bodegas' && (($fields['caph-muelles'] ?? '') !== '' || ($fields['caph-vias_internas'] ?? '') !== '')) {
            return 'La lectura preliminar sugiere una copropiedad con soporte comun y condiciones operativas relevantes para el desempeno logistico y la valoracion del inmueble.';
        }

        return '';
    }

    private function buildSalvedadesReglamento(array $fields): string
    {
        $parts = [];
        foreach (['caph-escritura_reforma', 'caph-matricula_matriz', 'caph-regimen_especial', 'caph-coeficientes_copropiedad'] as $fieldId) {
            $value = trim($fields[$fieldId] ?? '');
            if ($value !== '') {
                $parts[] = $value;
            }
        }
        return trim(implode(' ', array_slice($parts, 0, 3)));
    }

    private function buildSalvedadesVisita(array $fields, string $tipologia): string
    {
        $items = [];
        if (($fields['caph-vias_internas'] ?? '') === '') {
            $items[] = 'Verificar en visita el estado y dimensionamiento de las vias internas.';
        }
        if ($tipologia === 'bodegas' && ($fields['caph-patios_maniobra'] ?? '') === '') {
            $items[] = 'Confirmar en visita patios de maniobra, radios de giro y operacion de vehiculos pesados.';
        }
        if (($fields['caph-red_contra_incendios'] ?? '') === '') {
            $items[] = 'Validar fisicamente la infraestructura de proteccion contra incendios.';
        }
        return trim(implode(' ', $items));
    }

    private function buildSalvedadesValidacion(array $fields): string
    {
        $items = [];
        if (($fields['caph-matricula_matriz'] ?? '') === '') {
            $items[] = 'Confirmar matricula matriz con certificado de libertad y tradicion vigente.';
        }
        if (($fields['caph-escritura_reforma'] ?? '') === '') {
            $items[] = 'Validar la escritura de constitucion o reforma contra el soporte protocolizado.';
        }
        if (($fields['caph-coeficientes_copropiedad'] ?? '') === '') {
            $items[] = 'Revisar coeficientes y cuadros anexos del reglamento.';
        }
        return trim(implode(' ', $items));
    }

    private function buildObservacionesExtraccion(array $fields): string
    {
        $items = $this->lastWarnings;
        if (($fields['caph-nombre_copropiedad'] ?? '') === '' || ($fields['caph-numero_unidades'] ?? '') === '') {
            $items[] = 'Existen datos estructurales que no fueron identificados con suficiente seguridad y deben validarse manualmente.';
        }
        $items = array_values(array_unique(array_filter(array_map('trim', $items), static fn(string $item): bool => $item !== '')));
        return trim(implode(' ', $items));
    }

    /** @param array<string,string> $fields @return list<string> */
    private function buildPendientes(array $fields, string $tipologia): array
    {
        $required = [
            'caph-nombre_copropiedad',
            'caph-matricula_matriz',
            'caph-escritura_reforma',
            'caph-ciudad_municipio',
            'caph-numero_edificios',
            'caph-numero_unidades',
            'caph-usos_permitidos',
        ];
        if ($tipologia === 'bodegas') {
            $required = array_merge($required, [
                'caph-muelles',
                'caph-patios_maniobra',
                'caph-circulacion_pesada',
                'caph-condiciones_usuario_operador',
            ]);
        }

        $pending = [];
        foreach ($required as $fieldId) {
            if (trim($fields[$fieldId] ?? '') === '') {
                $label = self::CAMPOS_LABELS[$fieldId] ?? $fieldId;
                $pending[] = 'No se identifico con suficiente seguridad ' . $label . '.';
            }
        }
        return $pending;
    }

    /** @param array<string,string> $fields @return list<string> */
    private function buildAdvertencias(array $fields, string $text, string $tipologia): array
    {
        $warnings = $this->lastWarnings;
        if (($fields['caph-regimen_especial'] ?? '') === '' && $tipologia === 'bodegas') {
            $warnings[] = 'No fue posible confirmar desde el texto si existe regimen especial de zona franca, usuario operador u otra condicion equivalente.';
        }
        if (($fields['caph-resumen_areas_conjunto'] ?? '') === '') {
            $warnings[] = 'No se consolidaron areas del conjunto con suficiente seguridad en esta lectura automatica.';
        }
        return array_values(array_unique(array_filter(array_map('trim', $warnings), static fn(string $item): bool => $item !== '')));
    }

    private function estimatePdfPages(string $path): int
    {
        $raw = @file_get_contents($path, false, null, 0, 1024 * 1024);
        if (!is_string($raw) || $raw === '') {
            return 1;
        }
        $count = preg_match_all('/\/Type\s*\/Page\b/', $raw);
        return max(1, is_int($count) ? $count : 1);
    }

    private function decodePdfLiteral(string $value): string
    {
        $value = str_replace(['\\(', '\\)', '\\n', '\\r', '\\t'], ['(', ')', "\n", "\n", "\t"], $value);
        return preg_replace('/\\\\/u', '\\', $value) ?? $value;
    }

    private function cleanSentence(string $value): string
    {
        $value = trim($value, " \t\n\r\0\x0B:;,.|-");
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        return trim($value);
    }

    private function createTempDir(string $prefix): string
    {
        $base = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $prefix . bin2hex(random_bytes(6));
        if (!@mkdir($base, 0777, true) && !is_dir($base)) {
            throw new RuntimeException('No fue posible crear directorio temporal para OCR.');
        }
        return $base;
    }

    private function deleteDir(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }
        $items = scandir($path);
        if (!is_array($items)) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = $path . DIRECTORY_SEPARATOR . $item;
            if (is_dir($full)) {
                $this->deleteDir($full);
                continue;
            }
            @unlink($full);
        }
        @rmdir($path);
    }

    private function findCommand(string $command): ?string
    {
        $known = $this->findKnownCommandPath($command);
        if ($known !== null) {
            return $known;
        }

        if (!function_exists('shell_exec')) {
            return null;
        }

        $isWindows = DIRECTORY_SEPARATOR === '\\';
        $probe = $isWindows
            ? 'where ' . escapeshellarg($command) . ' 2>NUL'
            : 'command -v ' . escapeshellarg($command) . ' 2>/dev/null';

        $output = trim((string) @\shell_exec($probe));
        if ($output === '') {
            return null;
        }

        $line = preg_split('/\R/u', $output);
        $resolved = trim((string) ($line[0] ?? ''));
        return $resolved !== '' ? $resolved : null;
    }

    private function findKnownCommandPath(string $command): ?string
    {
        $command = strtolower(trim($command));
        if ($command !== 'tesseract') {
            return null;
        }

        $candidates = [
            getcwd() . DIRECTORY_SEPARATOR . '.tools' . DIRECTORY_SEPARATOR . 'tesseract' . DIRECTORY_SEPARATOR . 'tesseract.exe',
            'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
            'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
            (string) getenv('LOCALAPPDATA') . '\\Programs\\Tesseract-OCR\\tesseract.exe',
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function runCommand(string $command): string
    {
        if (!function_exists('shell_exec')) {
            return '';
        }

        $output = @\shell_exec($command);
        return is_string($output) ? trim($output) : '';
    }
}
