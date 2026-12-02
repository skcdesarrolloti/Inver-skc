<?php
declare(strict_types=1);

class ProyectoCatalogo
{
    private PDO $pdo;
    private array $cacheTablas = [];

    private const TABLA_CATALOGOS = 'proyecto_catalogos';
    private const TABLA_OPCIONES = 'proyecto_catalogo_opciones';

    private const DEFAULT_CATALOGOS = [
        ['codigo' => 'tipo_proyecto', 'nombre' => 'Tipo de ficha base', 'descripcion' => 'Clasificacion del activo o expediente base. La decision del negocio se define en la operacion.', 'permite_multiples' => 0],
        ['codigo' => 'uso_principal', 'nombre' => 'Uso principal', 'descripcion' => 'Uso principal del proyecto dentro del modelo de negocio.', 'permite_multiples' => 0],
        ['codigo' => 'estado_proyecto', 'nombre' => 'Estado del proyecto', 'descripcion' => 'Estado operativo del proyecto durante su ciclo de vida.', 'permite_multiples' => 0],
        ['codigo' => 'escenario_proyecto', 'nombre' => 'Escenario del proyecto', 'descripcion' => 'Escenarios minimos para analisis de riesgo.', 'permite_multiples' => 0],
        ['codigo' => 'clasificacion_suelo', 'nombre' => 'Clasificacion del suelo', 'descripcion' => 'Basado en Ley 388 de 1997.', 'permite_multiples' => 0],
        ['codigo' => 'uso_permitido', 'nombre' => 'Uso permitido', 'descripcion' => 'Usos urbanisticos comunes segun POT.', 'permite_multiples' => 0],
        ['codigo' => 'tipo_licencia', 'nombre' => 'Tipo de licencia', 'descripcion' => 'Licenciamiento urbanistico (Decreto 1077).', 'permite_multiples' => 0],
        ['codigo' => 'estado_juridico', 'nombre' => 'Estado juridico', 'descripcion' => 'Estado legal del activo inmobiliario.', 'permite_multiples' => 0],
        ['codigo' => 'topografia', 'nombre' => 'Topografia', 'descripcion' => 'Clasificacion por pendiente.', 'permite_multiples' => 0],
        ['codigo' => 'fuente_valor_terreno', 'nombre' => 'Fuente valor terreno', 'descripcion' => 'Origen del valor base del suelo.', 'permite_multiples' => 0],
        ['codigo' => 'tipo_gravamen', 'nombre' => 'Tipos de gravamen', 'descripcion' => 'Cargas juridicas del inmueble.', 'permite_multiples' => 1],
        ['codigo' => 'tipo_saneamiento', 'nombre' => 'Tipos de saneamiento', 'descripcion' => 'Acciones de saneamiento juridico y registral.', 'permite_multiples' => 1],
        ['codigo' => 'amenidades', 'nombre' => 'Amenidades', 'descripcion' => 'Amenidades del proyecto.', 'permite_multiples' => 1],
        ['codigo' => 'tipologia_unidad', 'nombre' => 'Tipologias de unidad', 'descripcion' => 'Tipologias vendibles/rentables.', 'permite_multiples' => 1],
        ['codigo' => 'costo_directo', 'nombre' => 'Catalogo costos directos', 'descripcion' => 'Rubros directos de obra.', 'permite_multiples' => 1],
        ['codigo' => 'costo_indirecto', 'nombre' => 'Catalogo costos indirectos', 'descripcion' => 'Rubros indirectos de gestion.', 'permite_multiples' => 1],
        ['codigo' => 'costo_financiero', 'nombre' => 'Catalogo costos financieros', 'descripcion' => 'Rubros financieros del proyecto.', 'permite_multiples' => 1],
        ['codigo' => 'otro_costo', 'nombre' => 'Catalogo otros costos', 'descripcion' => 'Rubros tributarios, ambientales, sociales y postventa.', 'permite_multiples' => 1],
    ];

    private const DEFAULT_OPCIONES = [
        'tipo_proyecto' => [
            ['codigo' => 'inmueble_para_renta', 'etiqueta' => 'Inmueble existente'],
            ['codigo' => 'edificio_renta', 'etiqueta' => 'Edificio o activo de renta'],
            ['codigo' => 'adecuacion_para_operador', 'etiqueta' => 'Activo para mejora / adecuacion'],
            ['codigo' => 'lote_urbanizacion', 'etiqueta' => 'Lote / terreno'],
            ['codigo' => 'construccion_para_operador', 'etiqueta' => 'Construccion para operador especializado'],
            ['codigo' => 'desarrollo_residencial', 'etiqueta' => 'Desarrollo residencial'],
            ['codigo' => 'desarrollo_comercial', 'etiqueta' => 'Desarrollo comercial'],
            ['codigo' => 'proyecto_institucional', 'etiqueta' => 'Institucional / dotacional'],
            ['codigo' => 'proyecto_mixto', 'etiqueta' => 'Activo mixto'],
            ['codigo' => 'otro', 'etiqueta' => 'Otro'],
        ],
        'uso_principal' => [
            ['codigo' => 'residencial', 'etiqueta' => 'Residencial'],
            ['codigo' => 'comercial', 'etiqueta' => 'Comercial'],
            ['codigo' => 'mixto', 'etiqueta' => 'Mixto'],
            ['codigo' => 'oficinas', 'etiqueta' => 'Oficinas'],
            ['codigo' => 'industrial_liviano', 'etiqueta' => 'Industrial liviano'],
            ['codigo' => 'logistico', 'etiqueta' => 'Logistico'],
            ['codigo' => 'institucional', 'etiqueta' => 'Institucional'],
            ['codigo' => 'hotelero_turistico', 'etiqueta' => 'Hotelero / turistico'],
            ['codigo' => 'dotacional', 'etiqueta' => 'Dotacional'],
            ['codigo' => 'renta', 'etiqueta' => 'Renta'],
        ],
        'estado_proyecto' => [
            ['codigo' => 'borrador', 'etiqueta' => 'Borrador'],
            ['codigo' => 'analisis', 'etiqueta' => 'Analisis'],
            ['codigo' => 'prefactibilidad', 'etiqueta' => 'Prefactibilidad'],
            ['codigo' => 'factibilidad', 'etiqueta' => 'Factibilidad'],
            ['codigo' => 'estructuracion', 'etiqueta' => 'Estructuracion'],
            ['codigo' => 'licenciamiento', 'etiqueta' => 'Licenciamiento'],
            ['codigo' => 'construccion', 'etiqueta' => 'Construccion'],
            ['codigo' => 'comercializacion', 'etiqueta' => 'Comercializacion'],
            ['codigo' => 'cerrado', 'etiqueta' => 'Cerrado'],
            ['codigo' => 'descartado', 'etiqueta' => 'Descartado'],
        ],
        'escenario_proyecto' => [
            ['codigo' => 'conservador', 'etiqueta' => 'Conservador'],
            ['codigo' => 'esperado', 'etiqueta' => 'Esperado'],
            ['codigo' => 'optimista', 'etiqueta' => 'Optimista'],
        ],
        'clasificacion_suelo' => [
            ['codigo' => 'urbano', 'etiqueta' => 'Urbano'],
            ['codigo' => 'expansion_urbana', 'etiqueta' => 'Expansion urbana'],
            ['codigo' => 'rural', 'etiqueta' => 'Rural'],
            ['codigo' => 'suburbano', 'etiqueta' => 'Suburbano'],
            ['codigo' => 'proteccion', 'etiqueta' => 'Proteccion'],
        ],
        'uso_permitido' => [
            ['codigo' => 'residencial', 'etiqueta' => 'Residencial'],
            ['codigo' => 'comercial', 'etiqueta' => 'Comercial'],
            ['codigo' => 'oficinas', 'etiqueta' => 'Oficinas'],
            ['codigo' => 'industrial', 'etiqueta' => 'Industrial'],
            ['codigo' => 'dotacional', 'etiqueta' => 'Dotacional'],
            ['codigo' => 'mixto', 'etiqueta' => 'Mixto'],
        ],
        'tipo_licencia' => [
            ['codigo' => 'urbanizacion', 'etiqueta' => 'Urbanizacion'],
            ['codigo' => 'construccion', 'etiqueta' => 'Construccion'],
            ['codigo' => 'parcelacion', 'etiqueta' => 'Parcelacion'],
            ['codigo' => 'subdivision', 'etiqueta' => 'Subdivision'],
            ['codigo' => 'intervencion_ocupacion_espacio_publico', 'etiqueta' => 'Intervencion y ocupacion espacio publico'],
        ],
        'estado_juridico' => [
            ['codigo' => 'pleno_dominio', 'etiqueta' => 'Pleno dominio'],
            ['codigo' => 'proindiviso', 'etiqueta' => 'Proindiviso'],
            ['codigo' => 'usufructo', 'etiqueta' => 'Usufructo'],
            ['codigo' => 'posesion_sin_titulo', 'etiqueta' => 'Posesion sin titulo'],
        ],
        'topografia' => [
            ['codigo' => 'plana', 'etiqueta' => 'Plana (0-7%)'],
            ['codigo' => 'inclinada', 'etiqueta' => 'Inclinada (7-14%)'],
            ['codigo' => 'empinada', 'etiqueta' => 'Empinada (>14%)'],
        ],
        'fuente_valor_terreno' => [
            ['codigo' => 'avaluo_comercial', 'etiqueta' => 'Avaluo comercial'],
            ['codigo' => 'avaluo_catastral', 'etiqueta' => 'Avaluo catastral'],
            ['codigo' => 'oferta_propietario', 'etiqueta' => 'Oferta propietario'],
            ['codigo' => 'estudio_mercado', 'etiqueta' => 'Estudio de mercado'],
            ['codigo' => 'comparables', 'etiqueta' => 'Transacciones comparables'],
        ],
        'tipo_gravamen' => [
            ['codigo' => 'hipoteca', 'etiqueta' => 'Hipoteca'],
            ['codigo' => 'embargo', 'etiqueta' => 'Embargo'],
            ['codigo' => 'servidumbre', 'etiqueta' => 'Servidumbre'],
            ['codigo' => 'usufructo', 'etiqueta' => 'Usufructo'],
            ['codigo' => 'patrimonio_familia', 'etiqueta' => 'Patrimonio de familia'],
            ['codigo' => 'afectacion_vivienda_familiar', 'etiqueta' => 'Afectacion a vivienda familiar'],
        ],
        'tipo_saneamiento' => [
            ['codigo' => 'levantamiento_gravamen', 'etiqueta' => 'Levantamiento de gravamen'],
            ['codigo' => 'sucesion_y_particion', 'etiqueta' => 'Sucesion y particion'],
            ['codigo' => 'aclaracion_linderos_area', 'etiqueta' => 'Aclaracion linderos y area'],
            ['codigo' => 'desenglobe_reenglobe', 'etiqueta' => 'Desenglobe / reenglobe'],
            ['codigo' => 'formalizacion_titulo', 'etiqueta' => 'Formalizacion de titulo'],
        ],
        'amenidades' => [
            ['codigo' => 'piscina', 'etiqueta' => 'Piscina'],
            ['codigo' => 'gimnasio', 'etiqueta' => 'Gimnasio'],
            ['codigo' => 'coworking', 'etiqueta' => 'Coworking'],
            ['codigo' => 'salon_social', 'etiqueta' => 'Salon social'],
            ['codigo' => 'zona_juegos', 'etiqueta' => 'Zona de juegos'],
            ['codigo' => 'terraza_bbq', 'etiqueta' => 'Terraza BBQ'],
            ['codigo' => 'pet_park', 'etiqueta' => 'Pet park'],
        ],
        'tipologia_unidad' => [
            ['codigo' => 'apartaestudio', 'etiqueta' => 'Apartaestudio'],
            ['codigo' => 'apartamento_1h', 'etiqueta' => 'Apartamento 1 habitacion'],
            ['codigo' => 'apartamento_2h', 'etiqueta' => 'Apartamento 2 habitaciones'],
            ['codigo' => 'apartamento_3h', 'etiqueta' => 'Apartamento 3 habitaciones'],
            ['codigo' => 'local_comercial', 'etiqueta' => 'Local comercial'],
            ['codigo' => 'oficina', 'etiqueta' => 'Oficina'],
            ['codigo' => 'parqueadero', 'etiqueta' => 'Parqueadero'],
            ['codigo' => 'deposito', 'etiqueta' => 'Deposito'],
        ],
        'costo_directo' => [
            ['codigo' => 'preliminares', 'etiqueta' => 'Preliminares'],
            ['codigo' => 'cimentacion', 'etiqueta' => 'Cimentacion'],
            ['codigo' => 'estructura', 'etiqueta' => 'Estructura'],
            ['codigo' => 'mamposteria', 'etiqueta' => 'Mamposteria'],
            ['codigo' => 'cubiertas', 'etiqueta' => 'Cubiertas'],
            ['codigo' => 'redes_hidraulicas', 'etiqueta' => 'Redes hidraulicas'],
            ['codigo' => 'redes_sanitarias', 'etiqueta' => 'Redes sanitarias'],
            ['codigo' => 'redes_electricas', 'etiqueta' => 'Redes electricas'],
            ['codigo' => 'acabados', 'etiqueta' => 'Acabados'],
            ['codigo' => 'carpinteria', 'etiqueta' => 'Carpinteria'],
            ['codigo' => 'ventaneria', 'etiqueta' => 'Ventaneria'],
            ['codigo' => 'urbanismo_interno', 'etiqueta' => 'Urbanismo interno'],
            ['codigo' => 'equipos_especiales', 'etiqueta' => 'Equipos especiales'],
            ['codigo' => 'ascensores', 'etiqueta' => 'Ascensores'],
            ['codigo' => 'sistema_contra_incendio', 'etiqueta' => 'Sistema contra incendio'],
            ['codigo' => 'dotacion_tecnica', 'etiqueta' => 'Dotacion tecnica'],
            ['codigo' => 'imprevistos_obra', 'etiqueta' => 'Imprevistos de obra'],
            ['codigo' => 'contingencia_tecnica', 'etiqueta' => 'Contingencia tecnica'],
        ],
        'costo_indirecto' => [
            ['codigo' => 'disenos_estudios', 'etiqueta' => 'Disenos y estudios'],
            ['codigo' => 'gerencia_proyecto', 'etiqueta' => 'Gerencia proyecto'],
            ['codigo' => 'interventoria', 'etiqueta' => 'Interventoria'],
            ['codigo' => 'licencias_curaduria', 'etiqueta' => 'Licencias y curaduria'],
            ['codigo' => 'polizas', 'etiqueta' => 'Polizas'],
            ['codigo' => 'honorarios_legales', 'etiqueta' => 'Honorarios legales'],
            ['codigo' => 'gastos_notariales_registrales', 'etiqueta' => 'Gastos notariales/registrales'],
            ['codigo' => 'comercializacion_publicidad', 'etiqueta' => 'Comercializacion y publicidad'],
            ['codigo' => 'sala_ventas', 'etiqueta' => 'Sala de ventas'],
            ['codigo' => 'gastos_administrativos', 'etiqueta' => 'Gastos administrativos'],
            ['codigo' => 'tecnologia_comercial', 'etiqueta' => 'Tecnologia/material comercial'],
        ],
        'costo_financiero' => [
            ['codigo' => 'intereses_construccion', 'etiqueta' => 'Intereses construccion'],
            ['codigo' => 'intereses_comercializacion', 'etiqueta' => 'Intereses comercializacion'],
            ['codigo' => 'comision_apertura', 'etiqueta' => 'Comision apertura'],
            ['codigo' => 'gastos_bancarios', 'etiqueta' => 'Gastos bancarios'],
            ['codigo' => 'gastos_fiduciarios', 'etiqueta' => 'Gastos fiduciarios'],
            ['codigo' => 'seguros_financieros', 'etiqueta' => 'Seguros financieros'],
            ['codigo' => 'costo_garantias', 'etiqueta' => 'Costo garantias'],
            ['codigo' => 'gastos_desembolso', 'etiqueta' => 'Gastos desembolso'],
        ],
        'otro_costo' => [
            ['codigo' => 'impuestos_proyecto', 'etiqueta' => 'Impuestos proyecto'],
            ['codigo' => 'contribuciones', 'etiqueta' => 'Contribuciones'],
            ['codigo' => 'conexiones_servicios_publicos', 'etiqueta' => 'Conexiones servicios publicos'],
            ['codigo' => 'reposiciones_urbanas', 'etiqueta' => 'Reposiciones urbanas'],
            ['codigo' => 'compensaciones', 'etiqueta' => 'Compensaciones'],
            ['codigo' => 'costos_ambientales', 'etiqueta' => 'Costos ambientales'],
            ['codigo' => 'costos_sociales', 'etiqueta' => 'Costos sociales'],
            ['codigo' => 'escrituracion', 'etiqueta' => 'Escrituracion'],
            ['codigo' => 'postventa', 'etiqueta' => 'Postventa'],
            ['codigo' => 'contingencias_generales', 'etiqueta' => 'Contingencias generales'],
        ],
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function estructuraLista(): bool
    {
        return $this->tablaExiste(self::TABLA_CATALOGOS) && $this->tablaExiste(self::TABLA_OPCIONES);
    }

    public function sincronizarDefaults(): void
    {
        if (!$this->estructuraLista()) {
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $sqlCatalogo = "INSERT INTO " . self::TABLA_CATALOGOS . " (codigo, nombre, descripcion, permite_multiples, activo)
                            VALUES (:codigo, :nombre, :descripcion, :permite_multiples, 1)
                            ON DUPLICATE KEY UPDATE
                                nombre = VALUES(nombre),
                                descripcion = VALUES(descripcion),
                                permite_multiples = VALUES(permite_multiples),
                                activo = 1";
            $stmtCatalogo = $this->pdo->prepare($sqlCatalogo);
            foreach (self::DEFAULT_CATALOGOS as $catalogo) {
                $stmtCatalogo->execute([
                    ':codigo' => (string)$catalogo['codigo'],
                    ':nombre' => (string)$catalogo['nombre'],
                    ':descripcion' => $catalogo['descripcion'] ?? null,
                    ':permite_multiples' => (int)($catalogo['permite_multiples'] ?? 0),
                ]);
            }

            $sqlCatalogos = "SELECT id, codigo FROM " . self::TABLA_CATALOGOS;
            $catalogosDb = $this->pdo->query($sqlCatalogos)->fetchAll(PDO::FETCH_ASSOC);
            $mapaCatalogos = [];
            foreach ($catalogosDb as $fila) {
                $mapaCatalogos[(string)$fila['codigo']] = (int)$fila['id'];
            }

            $sqlOpcion = "INSERT INTO " . self::TABLA_OPCIONES . " (catalogo_id, codigo, etiqueta, descripcion, orden, activo)
                          VALUES (:catalogo_id, :codigo, :etiqueta, :descripcion, :orden, 1)
                          ON DUPLICATE KEY UPDATE
                              etiqueta = VALUES(etiqueta),
                              descripcion = VALUES(descripcion),
                              orden = VALUES(orden),
                              activo = 1";
            $stmtOpcion = $this->pdo->prepare($sqlOpcion);
            foreach (self::DEFAULT_OPCIONES as $codigoCatalogo => $opciones) {
                $catalogoId = $mapaCatalogos[$codigoCatalogo] ?? 0;
                if ($catalogoId <= 0) {
                    continue;
                }
                foreach ($opciones as $orden => $opcion) {
                    $stmtOpcion->execute([
                        ':catalogo_id' => $catalogoId,
                        ':codigo' => (string)$opcion['codigo'],
                        ':etiqueta' => (string)$opcion['etiqueta'],
                        ':descripcion' => $opcion['descripcion'] ?? null,
                        ':orden' => (($orden + 1) * 10),
                    ]);
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function listarCatalogos(bool $soloActivos = true): array
    {
        if (!$this->estructuraLista()) {
            return [];
        }
        $this->sincronizarDefaults();

        $sql = "SELECT * FROM " . self::TABLA_CATALOGOS;
        if ($soloActivos) {
            $sql .= " WHERE activo = 1";
        }
        $sql .= " ORDER BY nombre ASC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarOpcionesPorCatalogo(string $codigoCatalogo, bool $soloActivas = true): array
    {
        if (!$this->estructuraLista()) {
            return [];
        }
        $this->sincronizarDefaults();

        $sql = "SELECT o.*, c.codigo AS catalogo_codigo, c.nombre AS catalogo_nombre
                FROM " . self::TABLA_OPCIONES . " o
                INNER JOIN " . self::TABLA_CATALOGOS . " c ON c.id = o.catalogo_id
                WHERE c.codigo = :codigo_catalogo";
        if ($soloActivas) {
            $sql .= " AND o.activo = 1";
        }
        $sql .= " ORDER BY o.orden ASC, o.id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':codigo_catalogo' => trim($codigoCatalogo)]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerCatalogosConOpciones(bool $soloActivas = true): array
    {
        $catalogos = $this->listarCatalogos($soloActivas);
        $resultado = [];
        foreach ($catalogos as $catalogo) {
            $codigo = (string)($catalogo['codigo'] ?? '');
            if ($codigo === '') {
                continue;
            }
            $resultado[$codigo] = [
                'catalogo' => $catalogo,
                'opciones' => $this->listarOpcionesPorCatalogo($codigo, $soloActivas),
            ];
        }
        return $resultado;
    }

    public function findOpcion(int $id): ?array
    {
        if (!$this->estructuraLista()) {
            return null;
        }

        $sql = "SELECT o.*, c.codigo AS catalogo_codigo, c.nombre AS catalogo_nombre
                FROM " . self::TABLA_OPCIONES . " o
                INNER JOIN " . self::TABLA_CATALOGOS . " c ON c.id = o.catalogo_id
                WHERE o.id = :id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila === false ? null : $fila;
    }

    public function guardarOpcion(array $data): int
    {
        if (!$this->estructuraLista()) {
            throw new RuntimeException('No existe la estructura de catalogos. Ejecuta la migracion correspondiente.');
        }
        $this->sincronizarDefaults();

        $catalogoCodigo = trim((string)($data['catalogo_codigo'] ?? ''));
        $catalogoId = $this->obtenerCatalogoIdPorCodigo($catalogoCodigo);
        if ($catalogoId <= 0) {
            throw new InvalidArgumentException('Catalogo invalido.');
        }

        $id = max(0, (int)($data['id'] ?? 0));
        $codigo = $this->normalizarCodigo((string)($data['codigo'] ?? ''));
        $etiqueta = trim((string)($data['etiqueta'] ?? ''));
        $descripcion = trim((string)($data['descripcion'] ?? ''));
        $orden = max(0, (int)($data['orden'] ?? 100));
        $activo = isset($data['activo']) && (int)$data['activo'] === 0 ? 0 : 1;

        if ($etiqueta === '') {
            throw new InvalidArgumentException('La etiqueta de la opcion es obligatoria.');
        }
        if ($codigo === '') {
            $codigo = $this->normalizarCodigo($etiqueta);
        }
        if ($codigo === '') {
            throw new InvalidArgumentException('No fue posible generar el codigo de la opcion.');
        }

        if ($id > 0) {
            $sql = "UPDATE " . self::TABLA_OPCIONES . "
                    SET codigo = :codigo, etiqueta = :etiqueta, descripcion = :descripcion, orden = :orden, activo = :activo
                    WHERE id = :id AND catalogo_id = :catalogo_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':codigo' => $codigo,
                ':etiqueta' => $etiqueta,
                ':descripcion' => $descripcion === '' ? null : $descripcion,
                ':orden' => $orden,
                ':activo' => $activo,
                ':id' => $id,
                ':catalogo_id' => $catalogoId,
            ]);
            return $id;
        }

        $sql = "INSERT INTO " . self::TABLA_OPCIONES . " (catalogo_id, codigo, etiqueta, descripcion, orden, activo)
                VALUES (:catalogo_id, :codigo, :etiqueta, :descripcion, :orden, :activo)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':catalogo_id' => $catalogoId,
            ':codigo' => $codigo,
            ':etiqueta' => $etiqueta,
            ':descripcion' => $descripcion === '' ? null : $descripcion,
            ':orden' => $orden,
            ':activo' => $activo,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function eliminarOpcion(int $id): bool
    {
        if (!$this->estructuraLista()) {
            return false;
        }
        $stmt = $this->pdo->prepare("DELETE FROM " . self::TABLA_OPCIONES . " WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function obtenerCatalogoIdPorCodigo(string $codigo): int
    {
        $stmt = $this->pdo->prepare("SELECT id FROM " . self::TABLA_CATALOGOS . " WHERE codigo = :codigo LIMIT 1");
        $stmt->execute([':codigo' => $codigo]);
        $id = $stmt->fetchColumn();
        return $id === false ? 0 : (int)$id;
    }

    private function normalizarCodigo(string $valor): string
    {
        $valor = strtolower(trim($valor));
        if ($valor === '') {
            return '';
        }
        $valor = preg_replace('/[^a-z0-9]+/', '_', $valor);
        $valor = trim((string)$valor, '_');
        return $valor;
    }

    private function tablaExiste(string $tabla): bool
    {
        if (array_key_exists($tabla, $this->cacheTablas)) {
            return $this->cacheTablas[$tabla];
        }
        try {
            $db = (string)$this->pdo->query('SELECT DATABASE()')->fetchColumn();
            if ($db === '') {
                $this->cacheTablas[$tabla] = false;
                return false;
            }

            $sql = "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :tabla LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':schema' => $db, ':tabla' => $tabla]);
            $existe = $stmt->fetchColumn() !== false;
        } catch (Throwable) {
            $existe = false;
        }
        $this->cacheTablas[$tabla] = $existe;
        return $existe;
    }
}
