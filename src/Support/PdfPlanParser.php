<?php
declare(strict_types=1);

namespace App\Support;

use Smalot\PdfParser\Parser;
use Smalot\PdfParser\Document;

/**
 * Servicio para extraer areas y partidas sugeridas desde un PDF de planos.
 */
final class PdfPlanParser
{
    private const AREA_PATTERNS = [
        '/(\d{1,3}(?:[.,]\d{3})+(?:[.,]\d+)?\s*m\s*2)/iu',
        '/(\d{1,3}(?:[.,]\d+)?\s*metros?\s*cuadrados?)/iu',
    ];

    private const PLANT_TYPE_KEYWORDS = [
        'planta' => ['planta', 'piso', 'nivel'],
        'arquitectonico' => ['arquitectonic', 'planta arquitectonic', 'layouts'],
        'parqueadero' => ['parqueader', 'garaje', 'estacionamient'],
        'cubierta' => ['cubierta', 'azotea'],
        'fachada' => ['fachada', 'alzad', 'elevation'],
        'corte' => ['corte', 'seccion', 'section'],
        'urbanismo' => ['urbanism', 'exterior', 'jardin', 'parqu'],
        'demolicion' => ['demolicion', 'demoler', 'escombro', 'retiro'],
        'redes' => ['red', 'instalacion', 'electric', 'sanitari', 'gas'],
    ];

    private const PARTIDAS_KEYWORDS = [
        'Local' => ['local', 'locales'],
        'Apartamento' => ['apartamento', 'apartamentos', 'apto', 'aptos', 'vivienda'],
        'Parqueaderos' => ['parqueader', 'garaje', 'estacionamient'],
        'Cuarto tecnico / condensadoras' => ['condensador', 'cuarto tecnic', 'maquina', 'equipo'],
        'Terraza transitable' => ['terraza', 'terraza transitable'],
        'Cubierta' => ['cubierta'],
        'Fachada y envolvente' => ['fachada', 'alzad', 'elevation'],
        'Corte / estructura' => ['corte', 'seccion', 'section', 'estructur'],
        'Demolicion y escombros' => ['demolicion', 'demoler', 'escombro', 'retiro'],
        'Andén / conexión urbana' => ['anden', 'aceras', 'andenes'],
        'Zonas comunes' => ['zona comun', 'comun', 'social', 'salon'],
    ];

    /**
     * Analiza un PDF de planos y devuelve un resumen con areas, laminas y partidas sugeridas.
     */
    public function analizarPdf(string $rutaPdf, string $contextoTipo = 'arquitectonico_general'): array
    {
        if (!is_file($rutaPdf)) {
            throw new \RuntimeException('No se encontro el archivo PDF.');
        }
        if (!class_exists(Parser::class)) {
            throw new \RuntimeException('El plugin smalot/pdfparser no esta disponible.');
        }

        $parser = new Parser();
        $documento = $parser->parseFile($rutaPdf);
        $paginas = $documento->getPages();

        $textoCompleto = '';
        $laminas = [];
        foreach ($paginas as $index => $pagina) {
            $textoPagina = trim($pagina->getText());
            $textoCompleto .= "\n" . $textoPagina;
            $laminas[] = [
                'numero' => $index + 1,
                'escala' => $this->extraerEscala($textoPagina),
                'layout' => $this->extraerLayoutId($textoPagina),
                'drawingName' => $this->extraerDrawingName($textoPagina),
                'resumen' => $this->resumenPagina($textoPagina),
            ];
        }

        $areasDetectadas = $this->extraerAreas($textoCompleto);
        $codigos = $this->extraerCodigos($textoCompleto);
        $palabrasClave = $this->extraerPalabrasClave($textoCompleto);
        $tiposDetectados = $this->detectarTipos($palabrasClave, $contextoTipo);
        $partidasSugeridas = $this->sugerirPartidas($palabrasClave, $areasDetectadas);

        return [
            'paginas' => count($paginas),
            'texto_crudo' => $textoCompleto,
            'laminas' => $laminas,
            'areas' => $areasDetectadas,
            'codigos' => $codigos,
            'palabras_clave' => $palabrasClave,
            'tipos_detectados' => $tiposDetectados,
            'partidas_sugeridas' => $partidasSugeridas,
        ];
    }

    /**
     * @return array<int,string>
     */
    private function extraerAreas(string $texto): array
    {
        $encontradas = [];
        foreach (self::AREA_PATTERNS as $patron) {
            if (preg_match_all($patron, $texto, $matches)) {
                foreach ($matches[1] as $area) {
                    $normalizada = trim($area);
                    if ($normalizada !== '' && !in_array($normalizada, $encontradas, true)) {
                        $encontradas[] = $normalizada;
                    }
                }
            }
        }
        return $encontradas;
    }

    /**
     * @return array<int,string>
     */
    private function extraerCodigos(string $texto): array
    {
        $codigos = [];
        if (preg_match_all('/(?:[A-Z]{2,4}\s*-?\s*\d{2,4}|[A-Z]\.\d{2,4}\.\d{1,2})/u', $texto, $matches)) {
            foreach ($matches[0] as $codigo) {
                $codigoLimpio = trim($codigo);
                if ($codigoLimpio !== '' && !in_array($codigoLimpio, $codigos, true)) {
                    $codigos[] = $codigoLimpio;
                }
            }
        }
        return array_slice($codigos, 0, 25);
    }

    /**
     * @return array<int,string>
     */
    private function extraerPalabrasClave(string $texto): array
    {
        $texto = mb_strtolower($texto, 'UTF-8');
        $palabras = preg_split('/[\s,.;:\(\)\[\]\{\}\|\/\-\_\n\r\t]+/u', $texto) ?: [];
        $validas = [];
        foreach ($palabras as $palabra) {
            $palabra = trim($palabra);
            if (mb_strlen($palabra, 'UTF-8') < 4) {
                continue;
            }
            if (in_array($palabra, $validas, true)) {
                continue;
            }
            $validas[] = $palabra;
        }
        return $validas;
    }

    /**
     * @param array<int,string> $palabras
     */
    private function detectarTipos(array $palabras, string $contextoTipo): array
    {
        $tipos = [];
        $textoUnido = implode(' ', $palabras);
        foreach (self::PLANT_TYPE_KEYWORDS as $tipo => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($textoUnido, $keyword) !== false) {
                    if (!in_array($tipo, $tipos, true)) {
                        $tipos[] = $tipo;
                    }
                    break;
                }
            }
        }
        if ($tipos === [] && $contextoTipo !== '') {
            $tipos[] = $contextoTipo;
        }
        return $tipos;
    }

    /**
     * @param array<int,string> $palabras
     * @param array<int,string> $areas
     */
    private function sugerirPartidas(array $palabras, array $areas): array
    {
        $textoUnido = implode(' ', $palabras);
        $sugeridas = [];
        foreach (self::PARTIDAS_KEYWORDS as $partida => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($textoUnido, $keyword) !== false) {
                    $sugeridas[] = $partida;
                    break;
                }
            }
        }
        if ($sugeridas === []) {
            $sugeridas = [
                'Area privada vendible',
                'Areas comunes construidas',
                'Punto fijo',
                'Circulaciones peatonales',
                'Areas tecnicas',
                'Cubierta',
                'Estructura / muros',
            ];
        }
        if ($areas !== []) {
            $sugeridas[] = 'Validar areas contra cuadro del proyecto (' . count($areas) . ' areas detectadas)';
        }
        return array_values(array_unique($sugeridas));
    }

    private function extraerEscala(string $texto): string
    {
        if (preg_match('/1\s*:\s*\d{1,4}/u', $texto, $matches)) {
            return $matches[0];
        }
        return '';
    }

    private function extraerLayoutId(string $texto): string
    {
        if (preg_match('/Layout\s*ID\s*\n?([A-Z0-9\.\-_]+)/iu', $texto, $matches)) {
            return trim($matches[1]);
        }
        return '';
    }

    private function extraerDrawingName(string $texto): string
    {
        if (preg_match('/Drawing\s*Name\s*\n?([^\n]+)/iu', $texto, $matches)) {
            return trim($matches[1]);
        }
        return '';
    }

    private function resumenPagina(string $texto): string
    {
        $limpio = preg_replace('/\s+/u', ' ', $texto);
        $limpio = trim($limpio);
        if ($limpio === '') {
            return '';
        }
        return mb_substr($limpio, 0, 220);
    }
}