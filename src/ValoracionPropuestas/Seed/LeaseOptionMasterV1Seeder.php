<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Seed;

use App\ValoracionPropuestas\Service\CashFlowMasterEngine;
use App\ValoracionPropuestas\Support\CanonicalJson;
use PDO;

final class LeaseOptionMasterV1Seeder
{
    public const MODEL_CODE = 'lease_option_master_v1';

    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @return array<string,int>
     */
    public function run(): array
    {
        $modelId = $this->upsertModelVersion();
        $options = $this->seedOptions($modelId);
        $factors = $this->seedFactors($modelId);
        $applicability = $this->seedFactorApplicability($modelId);
        $academy = $this->seedAcademy($modelId);
        $rules = $this->seedIntegrityRules($modelId);

        return [
            'model_versions' => 1,
            'catalog_options' => $options,
            'factor_definitions' => $factors,
            'factor_applicability' => $applicability,
            'academy_concepts' => $academy,
            'integrity_rules' => $rules,
        ];
    }

    private function upsertModelVersion(): int
    {
        $snapshot = [
            'source' => 'Modelo maestro Excel Casa Crespo homologado',
            'runtime_dependency' => false,
            'notes' => 'Casa Crespo es fixture de validacion, no regla especial.',
            'checksum_policy' => 'cash_flow_economic_payload_v1',
        ];

        $stmt = $this->db->prepare(
            'INSERT INTO vp_modelo_versiones (
                codigo, nombre, version_semantica, version_motor, estado, vigente_desde, definicion_snapshot_json
            ) VALUES (
                :codigo, :nombre, :version_semantica, :version_motor, :estado, CURDATE(), :definicion_snapshot_json
            )
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                version_semantica = VALUES(version_semantica),
                version_motor = VALUES(version_motor),
                estado = VALUES(estado),
                definicion_snapshot_json = VALUES(definicion_snapshot_json)'
        );
        $stmt->execute([
            ':codigo' => self::MODEL_CODE,
            ':nombre' => 'Modelo maestro generico de arriendo con opcion de compra',
            ':version_semantica' => '1.0.0',
            ':version_motor' => CashFlowMasterEngine::VERSION,
            ':estado' => 'vigente',
            ':definicion_snapshot_json' => $this->json($snapshot),
        ]);

        $id = $this->db->query('SELECT id FROM vp_modelo_versiones WHERE codigo = ' . $this->db->quote(self::MODEL_CODE))->fetchColumn();
        if ($id === false) {
            throw new \RuntimeException('No fue posible recuperar lease_option_master_v1.');
        }

        return (int)$id;
    }

    private function seedOptions(int $modelId): int
    {
        $options = array_merge(
            $this->basicOptions(),
            $this->contractScenarioTemplates()
        );
        $stmt = $this->db->prepare(
            'INSERT INTO vp_catalogo_opciones (
                modelo_version_id, grupo, codigo, nombre, descripcion, orden, activo, configuracion_json
            ) VALUES (
                :modelo_version_id, :grupo, :codigo, :nombre, :descripcion, :orden, :activo, :configuracion_json
            )
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                orden = VALUES(orden),
                activo = VALUES(activo),
                configuracion_json = VALUES(configuracion_json)'
        );
        foreach ($options as $index => $option) {
            $stmt->execute([
                ':modelo_version_id' => $modelId,
                ':grupo' => $option['group'],
                ':codigo' => $option['code'],
                ':nombre' => $option['name'],
                ':descripcion' => $option['description'] ?? null,
                ':orden' => $option['order'] ?? $index,
                ':activo' => 1,
                ':configuracion_json' => $this->json($option['config'] ?? []),
            ]);
        }

        return count($options);
    }

    private function seedFactors(int $modelId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vp_definiciones_factor (
                modelo_version_id, codigo, grupo_codigo, nombre, ruta_flujo, signo_default,
                metodo_calculo_codigo, base_calculo_codigo, modo_tiempo_default,
                frecuencia_meses_default, indexador_codigo, es_servicio_deuda, es_tributario,
                academia_codigo, integridad_tags_json, metadata_json, activo
            ) VALUES (
                :modelo_version_id, :codigo, :grupo_codigo, :nombre, :ruta_flujo, :signo_default,
                :metodo_calculo_codigo, :base_calculo_codigo, :modo_tiempo_default,
                :frecuencia_meses_default, :indexador_codigo, :es_servicio_deuda, :es_tributario,
                :academia_codigo, :integridad_tags_json, :metadata_json, 1
            )
            ON DUPLICATE KEY UPDATE
                grupo_codigo = VALUES(grupo_codigo),
                nombre = VALUES(nombre),
                ruta_flujo = VALUES(ruta_flujo),
                signo_default = VALUES(signo_default),
                metodo_calculo_codigo = VALUES(metodo_calculo_codigo),
                base_calculo_codigo = VALUES(base_calculo_codigo),
                modo_tiempo_default = VALUES(modo_tiempo_default),
                frecuencia_meses_default = VALUES(frecuencia_meses_default),
                indexador_codigo = VALUES(indexador_codigo),
                es_servicio_deuda = VALUES(es_servicio_deuda),
                es_tributario = VALUES(es_tributario),
                academia_codigo = VALUES(academia_codigo),
                integridad_tags_json = VALUES(integridad_tags_json),
                metadata_json = VALUES(metadata_json),
                activo = 1'
        );

        $count = 0;
        foreach ($this->factorDefinitions() as $factor) {
            $stmt->execute([
                ':modelo_version_id' => $modelId,
                ':codigo' => $factor['code'],
                ':grupo_codigo' => $factor['group'],
                ':nombre' => $factor['name'],
                ':ruta_flujo' => $factor['route'],
                ':signo_default' => $factor['sign'],
                ':metodo_calculo_codigo' => $factor['method'],
                ':base_calculo_codigo' => $factor['base'],
                ':modo_tiempo_default' => $factor['timing'],
                ':frecuencia_meses_default' => $factor['frequency'],
                ':indexador_codigo' => $factor['indexer'],
                ':es_servicio_deuda' => $factor['route'] === 'debt' ? 1 : 0,
                ':es_tributario' => $factor['route'] === 'tax' ? 1 : 0,
                ':academia_codigo' => 'ACA_' . $factor['code'],
                ':integridad_tags_json' => $this->json([
                    'source_required' => ($factor['source_required'] ?? false),
                    'double_count_group' => $factor['double_count_group'] ?? null,
                ]),
                ':metadata_json' => $this->json([
                    'initial_model' => self::MODEL_CODE,
                    'excel_code' => $factor['code'],
                    'runtime_logic' => 'service_translation',
                ]),
            ]);
            $count++;
        }

        return $count;
    }

    private function seedFactorApplicability(int $modelId): int
    {
        $factors = $this->db->prepare(
            'SELECT id FROM vp_definiciones_factor
             WHERE modelo_version_id = :modelo_version_id
             ORDER BY codigo'
        );
        $factors->execute([':modelo_version_id' => $modelId]);
        $factorIds = $factors->fetchAll(PDO::FETCH_COLUMN);

        $stmt = $this->db->prepare(
            'INSERT INTO vp_factor_aplicabilidad (
                factor_definicion_id, dimension_tipo, dimension_codigo, aplica, condicion_json
            ) VALUES (
                :factor_definicion_id, :dimension_tipo, :dimension_codigo, 1, :condicion_json
            )
            ON DUPLICATE KEY UPDATE
                aplica = VALUES(aplica),
                condicion_json = VALUES(condicion_json)'
        );

        $count = 0;
        foreach ($factorIds as $factorId) {
            foreach (['escenario_info', 'escenario_contractual'] as $dimension) {
                $stmt->execute([
                    ':factor_definicion_id' => (int)$factorId,
                    ':dimension_tipo' => $dimension,
                    ':dimension_codigo' => '*',
                    ':condicion_json' => $this->json([
                        'default' => true,
                        'meaning' => 'Aplica por defecto; restringible con filas especificas de parametrizacion.',
                    ]),
                ]);
                $count++;
            }
        }

        return $count;
    }

    private function seedAcademy(int $modelId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vp_academia_conceptos (
                modelo_version_id, codigo, titulo, categoria, contenido_md, referencias_json, activo
            ) VALUES (
                :modelo_version_id, :codigo, :titulo, :categoria, :contenido_md, :referencias_json, 1
            )
            ON DUPLICATE KEY UPDATE
                titulo = VALUES(titulo),
                categoria = VALUES(categoria),
                contenido_md = VALUES(contenido_md),
                referencias_json = VALUES(referencias_json),
                activo = 1'
        );

        $concepts = $this->generalAcademyConcepts();
        foreach ($this->factorDefinitions() as $factor) {
            $concepts[] = [
                'code' => 'ACA_' . $factor['code'],
                'title' => $factor['name'],
                'category' => 'Factor | ' . $factor['group'],
                'body' => 'Factor parametrizable que impacta el flujo por cuanto, cuando, signo y escenario aplicable.',
            ];
        }

        foreach ($concepts as $concept) {
            $stmt->execute([
                ':modelo_version_id' => $modelId,
                ':codigo' => $concept['code'],
                ':titulo' => $concept['title'],
                ':categoria' => $concept['category'],
                ':contenido_md' => $this->academyBody($concept),
                ':referencias_json' => $this->json([
                    'model_version' => self::MODEL_CODE,
                    'where' => $concept['where'] ?? '11_Factores_Flujo',
                ]),
            ]);
        }
        $this->deleteObsoleteAcademyAliases($modelId);

        return count($concepts);
    }

    private function deleteObsoleteAcademyAliases(int $modelId): void
    {
        $aliases = [
            'ACA_VPN',
            'ACA_DELTA_VPN',
            'ACA_TIR',
            'ACA_MIRR',
            'ACA_PAYBACK',
            'ACA_DSCR',
            'ACA_INTEGRIDAD',
        ];
        $placeholders = implode(',', array_fill(0, count($aliases), '?'));
        $stmt = $this->db->prepare(
            'DELETE FROM vp_academia_conceptos
             WHERE modelo_version_id = ?
             AND codigo IN (' . $placeholders . ')'
        );
        $stmt->execute(array_merge([$modelId], $aliases));
    }

    /**
     * @param array<string,string> $concept
     */
    private function academyBody(array $concept): string
    {
        if (isset($concept['body'])) {
            return $concept['body'];
        }

        return implode("\n\n", [
            'Que es: ' . ($concept['what'] ?? ''),
            'Como entra al flujo / formula: ' . ($concept['flow'] ?? ''),
            'Como se interpreta: ' . ($concept['interpretation'] ?? ''),
            'Cuando aplica: ' . ($concept['when'] ?? ''),
            'Error comun: ' . ($concept['common_error'] ?? ''),
            'Donde se configura: ' . ($concept['where'] ?? ''),
        ]);
    }

    private function seedIntegrityRules(int $modelId): int
    {
        $rules = [
            ['factor_sin_fuente_obligatoria', 'Factor activo sin fuente obligatoria', 'advertencia', 'factor'],
            ['signo_invalido', 'Signo invalido', 'error_bloqueante', 'factor'],
            ['fecha_mes_incoherente', 'Fecha o mes incoherente', 'error_bloqueante', 'temporalidad'],
            ['inicio_mayor_fin', 'Inicio posterior al fin', 'error_bloqueante', 'temporalidad'],
            ['frecuencia_invalida', 'Frecuencia invalida', 'error_bloqueante', 'temporalidad'],
            ['base_faltante_porcentual', 'Base faltante para porcentaje', 'error_bloqueante', 'factor'],
            ['indexador_requerido_ausente', 'Indexador requerido ausente', 'error_bloqueante', 'indexador'],
            ['escenario_contractual_inexistente', 'Escenario contractual inexistente', 'error_bloqueante', 'escenario'],
            ['escenario_info_inexistente', 'Escenario de informacion inexistente', 'error_bloqueante', 'escenario'],
            ['probabilidad_fuera_rango', 'Probabilidad fuera de rango', 'error_bloqueante', 'probabilidad'],
            ['grupo_probabilistico_no_suma_100', 'Grupo probabilistico distinto de 100%', 'advertencia', 'probabilidad'],
            ['doble_contabilizacion_nucleo_evento', 'Posible doble contabilizacion nucleo/evento', 'advertencia', 'factor'],
            ['deuda_incompleta', 'Deuda activa incompleta', 'error_bloqueante', 'financiacion'],
            ['tributacion_activa_sin_parametros', 'Tributacion activa sin parametros', 'error_bloqueante', 'tributacion'],
        ];

        $stmt = $this->db->prepare(
            'INSERT INTO vp_reglas_integridad (
                modelo_version_id, codigo, nombre, severidad_default, alcance, activa, regla_json, mensaje_default
            ) VALUES (
                :modelo_version_id, :codigo, :nombre, :severidad_default, :alcance, 1, :regla_json, :mensaje_default
            )
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                severidad_default = VALUES(severidad_default),
                alcance = VALUES(alcance),
                activa = 1,
                regla_json = VALUES(regla_json),
                mensaje_default = VALUES(mensaje_default)'
        );

        foreach ($rules as $rule) {
            $stmt->execute([
                ':modelo_version_id' => $modelId,
                ':codigo' => $rule[0],
                ':nombre' => $rule[1],
                ':severidad_default' => $rule[2],
                ':alcance' => $rule[3],
                ':regla_json' => $this->json(['service' => IntegrityServiceName::className(), 'code' => $rule[0]]),
                ':mensaje_default' => $rule[1],
            ]);
        }

        return count($rules);
    }

    /**
     * @return array<int,array<string,string>>
     */
    private function generalAcademyConcepts(): array
    {
        return [
            ['code' => 'ACA001', 'category' => 'Fundamentos', 'title' => 'Flujo de caja', 'what' => 'Secuencia temporal de entradas y salidas efectivas de dinero del proyecto.', 'flow' => 'Ingresos - egresos por periodo.', 'interpretation' => 'Es la base de VPN, TIR, MIRR y liquidez.', 'when' => 'Siempre.', 'common_error' => 'Confundir utilidad contable con caja.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA002', 'category' => 'Fundamentos', 'title' => 'Costo de oportunidad del activo', 'what' => 'Valor economico que se sacrifica al comprometer un inmueble que ya se posee.', 'flow' => 'Se reconoce como salida en mes 0 por el valor comercial usado.', 'interpretation' => 'Permite comparar vender, arrendar o conservar sobre una base comun.', 'when' => 'Siempre.', 'common_error' => 'Asignar costo cero porque el inmueble ya es propio.', 'where' => '01_Supuestos / 16_Flujo_Maestro'],
            ['code' => 'ACA003', 'category' => 'Indicadores', 'title' => 'VPN / VAN', 'what' => 'Valor presente neto de todos los flujos descontados a la rentabilidad exigida.', 'flow' => 'Sumatoria FCt/(1+k)^t.', 'interpretation' => 'Mide creacion o destruccion de valor respecto del hurdle.', 'when' => 'Decision financiera.', 'common_error' => 'Interpretar VPN negativo como perdida nominal sin mirar benchmark.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA004', 'category' => 'Indicadores', 'title' => 'Delta VPN vs benchmark', 'what' => 'Diferencia entre el VPN del escenario contractual y el VPN de la alternativa de referencia.', 'flow' => 'VPN escenario - VPN benchmark.', 'interpretation' => 'Positivo significa que la propuesta supera el costo de oportunidad.', 'when' => 'Alternativas excluyentes.', 'common_error' => 'Mirar cada VPN aislado.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA005', 'category' => 'Indicadores', 'title' => 'TIR', 'what' => 'Tasa periodica que hace el VPN igual a cero.', 'flow' => 'IRR de la serie de flujos; se anualiza cuando el modelo es mensual.', 'interpretation' => 'Rentabilidad implicita del proyecto.', 'when' => 'Flujos con cambio de signo.', 'common_error' => 'Usarla como unico criterio o asumir reinversion a la propia TIR.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA006', 'category' => 'Indicadores', 'title' => 'TIR Modificada (MIRR)', 'what' => 'Rentabilidad que separa el costo de financiar flujos negativos y la tasa realista de reinvertir positivos.', 'flow' => 'MIRR(flujos, tasa financiacion, tasa reinversion).', 'interpretation' => 'Corrige una limitacion importante de la TIR tradicional.', 'when' => 'Proyectos con cobros intermedios.', 'common_error' => 'Usar tasas de financiacion/reinversion sin sustento.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA007', 'category' => 'Indicadores', 'title' => 'Tasa de financiacion MIRR', 'what' => 'Tasa utilizada para llevar los flujos negativos a una logica de financiacion.', 'flow' => 'Tasa anual convertida a mensual en el motor.', 'interpretation' => 'Una tasa mayor castiga proyectos con necesidades de caja.', 'when' => 'MIRR.', 'common_error' => 'Confundirla con tasa de descuento.', 'where' => '01_Supuestos'],
            ['code' => 'ACA008', 'category' => 'Indicadores', 'title' => 'Tasa de reinversion MIRR', 'what' => 'Tasa realista a la que pueden reinvertirse los cobros intermedios.', 'flow' => 'Tasa anual convertida a mensual.', 'interpretation' => 'Evita suponer reinversion a la TIR.', 'when' => 'MIRR.', 'common_error' => 'Poner automaticamente la TIR como tasa de reinversion.', 'where' => '01_Supuestos'],
            ['code' => 'ACA009', 'category' => 'Liquidez', 'title' => 'Payback simple', 'what' => 'Primer mes en que el flujo acumulado no descontado recupera la inversion.', 'flow' => 'Primer t donde CF acumulado >= 0.', 'interpretation' => 'Mide velocidad de recuperacion, no rentabilidad total.', 'when' => 'Filtro de liquidez.', 'common_error' => 'Preferir un proyecto solo por recuperar antes.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA010', 'category' => 'Liquidez', 'title' => 'Payback descontado', 'what' => 'Primer mes en que el flujo acumulado descontado recupera la inversion.', 'flow' => 'Primer t donde PV acumulado >= 0.', 'interpretation' => 'Es un filtro de liquidez mas exigente que el payback simple.', 'when' => 'Riesgo temporal.', 'common_error' => 'Confundirlo con VPN.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA011', 'category' => 'Indicadores', 'title' => 'Indice de rentabilidad', 'what' => 'Relacion entre valor presente de entradas y valor presente absoluto de salidas.', 'flow' => 'VP entradas / valor absoluto de VP salidas.', 'interpretation' => 'Mayor a 1 indica que el VP de entradas supera el de salidas.', 'when' => 'Comparacion complementaria.', 'common_error' => 'Ignorar escala absoluta del proyecto.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA012', 'category' => 'Indicadores', 'title' => 'Tasa de descuento / hurdle', 'what' => 'Rentabilidad minima exigida para comprometer capital en el proyecto.', 'flow' => 'Costo de oportunidad + prima de riesgo segun politica.', 'interpretation' => 'Es el umbral usado para descontar.', 'when' => 'Siempre.', 'common_error' => 'Elegirla para forzar un resultado.', 'where' => '01_Supuestos'],
            ['code' => 'ACA013', 'category' => 'Comparacion', 'title' => 'Benchmark', 'what' => 'Alternativa economica de referencia contra la cual se mide la propuesta.', 'flow' => 'Flujo de continuar arrendando/conservar bajo condiciones de mercado.', 'interpretation' => 'Hace explicito el costo de oportunidad.', 'when' => 'Siempre que exista alternativa razonable.', 'common_error' => 'Comparar la propuesta contra cero.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA014', 'category' => 'Dimensiones', 'title' => 'Escenario de informacion', 'what' => 'Conjunto coherente de supuestos economicos, de mercado y de riesgo.', 'flow' => 'Selector aplicado a variables del catalogo de informacion.', 'interpretation' => 'Cambia los supuestos, no las clausulas contractuales.', 'when' => 'Incertidumbre de datos.', 'common_error' => 'Confundirlo con el desenlace contractual.', 'where' => '10_Escenarios_Info'],
            ['code' => 'ACA015', 'category' => 'Dimensiones', 'title' => 'Estructura contractual', 'what' => 'Conjunto de canones, precio de opcion, indexadores, primas, garantias y reglas pactadas.', 'flow' => 'Define la ruta contractual que alimenta el flujo.', 'interpretation' => 'Permite comparar propuesta original, indexada, Solver o personalizada.', 'when' => 'Negociacion.', 'common_error' => 'Confundir estructura con lo que finalmente ocurre.', 'where' => '15_Escenarios_Contrato'],
            ['code' => 'ACA016', 'category' => 'Dimensiones', 'title' => 'Desenlace contractual', 'what' => 'Resultado que efectivamente ocurre: compra, no compra, licencia negada, terminacion, incumplimiento, etc.', 'flow' => 'Determina mes de salida, re-arrendamiento, valor terminal y otros eventos.', 'interpretation' => 'Cambia el comportamiento del flujo.', 'when' => 'Analisis de riesgo.', 'common_error' => 'Suponer que ejercer la opcion es seguro.', 'where' => '15_Escenarios_Contrato'],
            ['code' => 'ACA017', 'category' => 'Dimensiones', 'title' => 'Matriz de dimensiones', 'what' => 'Cruce entre escenarios de informacion y escenarios contractuales.', 'flow' => 'Combinaciones parametrizables recorridas por un solo motor.', 'interpretation' => 'Permite recorrer incertidumbre y desenlaces con un solo motor.', 'when' => 'Analisis integral.', 'common_error' => 'Duplicar modelos y terminar con formulas inconsistentes.', 'where' => '17_Matriz_Dimensiones'],
            ['code' => 'ACA018', 'category' => 'Riesgo', 'title' => 'Probabilidad condicional', 'what' => 'Probabilidad de un evento condicionada a que otro haya ocurrido.', 'flow' => 'P(A y B)=P(A)*P(B|A).', 'interpretation' => 'Evita sumar probabilidades incompatibles.', 'when' => 'Valor esperado.', 'common_error' => 'Inventar probabilidades sin sustento.', 'where' => '15_Escenarios_Contrato'],
            ['code' => 'ACA019', 'category' => 'Riesgo', 'title' => 'VPN esperado ponderado', 'what' => 'Promedio de VPN de desenlaces mutuamente excluyentes ponderado por probabilidades defendibles.', 'flow' => 'Sumatoria VPN_i * P_i.', 'interpretation' => 'Resume el efecto economico esperado de la incertidumbre.', 'when' => 'Cuando las probabilidades tienen soporte.', 'common_error' => 'Ocultar escenarios extremos detras del promedio.', 'where' => '08_Solver_Contraoferta'],
            ['code' => 'ACA020', 'category' => 'Negociacion', 'title' => 'Solver', 'what' => 'Herramienta para buscar combinaciones de variables que cumplen restricciones financieras y comerciales.', 'flow' => 'Optimiza una celda objetivo cambiando variables sujetas a limites.', 'interpretation' => 'Ayuda a encontrar contraofertas viables.', 'when' => 'Negociacion.', 'common_error' => 'Aceptar una solucion matematica que no sea comercialmente razonable.', 'where' => '08_Solver_Contraoferta'],
            ['code' => 'ACA021', 'category' => 'Negociacion', 'title' => 'Sensibilidad', 'what' => 'Medicion del efecto de modificar una variable manteniendo las demas controladas.', 'flow' => 'Cambiar una variable y observar Delta VPN, MIRR u otro indicador.', 'interpretation' => 'Identifica variables criticas.', 'when' => 'Incertidumbre.', 'common_error' => 'Cambiar varias variables a la vez y llamarlo sensibilidad.', 'where' => '09_Frontera_Simulacion'],
            ['code' => 'ACA022', 'category' => 'Renta', 'title' => 'Canon de mercado', 'what' => 'Renta razonablemente obtenible en la alternativa del propietario.', 'flow' => 'Dato de mercado o contrato vigente indexado.', 'interpretation' => 'Es el ingreso de oportunidad.', 'when' => 'Benchmark.', 'common_error' => 'Usar un canon inventado.', 'where' => '01_Supuestos'],
            ['code' => 'ACA023', 'category' => 'Renta', 'title' => 'Gracia / canon reducido', 'what' => 'Concesion temporal que disminuye el cobro frente al canon de oportunidad.', 'flow' => 'Diferencia de flujos durante el periodo de licencia/obra.', 'interpretation' => 'Tiene costo economico medible en VPN.', 'when' => 'Licenciamiento/obra.', 'common_error' => 'Mirar solo el valor nominal de la gracia.', 'where' => '02_Flujo_Mensual'],
            ['code' => 'ACA024', 'category' => 'Renta', 'title' => 'Vacancia', 'what' => 'Periodo en el que no existe ingreso de arriendo.', 'flow' => 'Meses sin canon mas costos de nueva colocacion y sostenimiento.', 'interpretation' => 'Reduce valor y afecta liquidez.', 'when' => 'Salida/re-arrendamiento.', 'common_error' => 'Usar un porcentaje arbitrario sin fechas.', 'where' => '10_Escenarios_Info / 16_Flujo_Maestro'],
            ['code' => 'ACA025', 'category' => 'Renta', 'title' => 'Re-arrendamiento', 'what' => 'Nueva renta obtenida despues de una salida, falla de licencia o terminacion.', 'flow' => 'Canon de re-arrendamiento despues del periodo de vacancia.', 'interpretation' => 'Permite modelar continuidad del activo.', 'when' => 'Escenarios donde se retiene el inmueble.', 'common_error' => 'Suponer ingreso inmediato luego de la salida.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA026', 'category' => 'Indexacion', 'title' => 'IPC', 'what' => 'Variacion general de precios utilizada como indexador nominal.', 'flow' => 'Valor base * (1+IPC)^t.', 'interpretation' => 'Protege poder adquisitivo nominal.', 'when' => 'Contratos/indexacion.', 'common_error' => 'Confundir IPC con valorizacion inmobiliaria.', 'where' => '10_Escenarios_Info'],
            ['code' => 'ACA027', 'category' => 'Activo', 'title' => 'Valorizacion del inmueble', 'what' => 'Crecimiento esperado del valor del activo inmobiliario.', 'flow' => 'Valor actual * (1+g)^t.', 'interpretation' => 'Afecta costo de vender temprano y valor terminal.', 'when' => 'Cuando se retiene o vende el activo.', 'common_error' => 'Usar IPC como sustituto automatico.', 'where' => '10_Escenarios_Info'],
            ['code' => 'ACA028', 'category' => 'Activo', 'title' => 'Valor terminal', 'what' => 'Valor del inmueble al final del horizonte si sigue en poder del propietario.', 'flow' => 'Valor de mercado proyectado + residuales - costos de salida aplicables.', 'interpretation' => 'Puede representar una parte material del VPN.', 'when' => 'Escenarios sin venta.', 'common_error' => 'Omitirlo y castigar artificialmente el proyecto.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA029', 'category' => 'Activo', 'title' => 'Valor residual de mejoras', 'what' => 'Valor economico que queda al propietario de obras utiles despues del contrato.', 'flow' => 'Valor estimado de mejoras aprovechables en la fecha de salida/horizonte.', 'interpretation' => 'Es beneficio solo si realmente permanece y tiene utilidad.', 'when' => 'No compra / terminacion segun caso.', 'common_error' => 'Igualar costo de obra con valor residual.', 'where' => '10_Escenarios_Info'],
            ['code' => 'ACA030', 'category' => 'Opcion', 'title' => 'Precio de opcion', 'what' => 'Precio pactado para ejercer el derecho de compra.', 'flow' => 'Monto en la fecha de ejercicio, fijo o indexado.', 'interpretation' => 'Debe evaluarse en valor presente y frente al valor del activo.', 'when' => 'Escenarios de compra.', 'common_error' => 'Mirar el precio nominal sin considerar tiempo y valorizacion.', 'where' => '15_Escenarios_Contrato'],
            ['code' => 'ACA031', 'category' => 'Opcion', 'title' => 'Prima de opcion', 'what' => 'Pago por obtener el derecho de comprar.', 'flow' => 'Entrada en la fecha pactada; puede ser no reembolsable o imputable al precio.', 'interpretation' => 'Compensa el derecho otorgado y puede redistribuir valor.', 'when' => 'Si se pacta.', 'common_error' => 'Confundir prima con deposito reembolsable.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA032', 'category' => 'Opcion', 'title' => 'Abono de canon al precio', 'what' => 'Porcion de los canones pagados que reduce el precio a desembolsar al ejercer.', 'flow' => 'Canon efectivo * porcentaje imputable dentro de la ventana de abono.', 'interpretation' => 'Cambia el ingreso neto de la venta.', 'when' => 'Si contrato lo contempla.', 'common_error' => 'Contar canon completo y precio completo sin descontar abonos.', 'where' => '15_Escenarios_Contrato / 16_Flujo_Maestro'],
            ['code' => 'ACA033', 'category' => 'Garantias', 'title' => 'Deposito de garantia', 'what' => 'Dinero recibido temporalmente para asegurar obligaciones.', 'flow' => 'Entrada inicial y devolucion/deduccion posterior segun desenlace.', 'interpretation' => 'No siempre es ingreso definitivo.', 'when' => 'Contratos con deposito.', 'common_error' => 'Contarlo como utilidad definitiva.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA034', 'category' => 'CAPEX', 'title' => 'CAPEX', 'what' => 'Inversion no recurrente destinada a crear, mejorar o preservar capacidad del activo.', 'flow' => 'Salida en las fechas de ejecucion.', 'interpretation' => 'Puede aumentar renta o valor futuro.', 'when' => 'Obras/reposiciones.', 'common_error' => 'Mezclar CAPEX con mantenimiento rutinario.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA035', 'category' => 'OPEX', 'title' => 'OPEX', 'what' => 'Gastos operativos recurrentes atribuibles al propietario.', 'flow' => 'Predial, seguros, mantenimiento, administracion, servicios y otros.', 'interpretation' => 'Reduce el flujo neto real.', 'when' => 'Cuando corresponda al propietario.', 'common_error' => 'Evaluar solo con canon bruto.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA036', 'category' => 'Salida', 'title' => 'Costos de venta', 'what' => 'Costos necesarios para convertir el precio de venta en caja neta para el propietario.', 'flow' => 'Precio * porcentaje de costos + costos fijos documentados.', 'interpretation' => 'Reducen el valor neto de ejercicio.', 'when' => 'Compra/venta.', 'common_error' => 'Usar precio bruto como flujo neto.', 'where' => '10_Escenarios_Info / 11_Factores_Flujo'],
            ['code' => 'ACA037', 'category' => 'Tributacion', 'title' => 'Impuestos y retenciones', 'what' => 'Efectos de caja tributarios atribuibles al proyecto.', 'flow' => 'Se modelan solo cuando son costo/anticipo/recuperacion real de caja.', 'interpretation' => 'Permiten analisis antes o despues de impuestos.', 'when' => 'Cuando existan datos confiables.', 'common_error' => 'Confundir retencion recuperable con costo definitivo.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA038', 'category' => 'Financiacion', 'title' => 'Financiacion', 'what' => 'Deuda utilizada para financiar desembolsos del proyecto.', 'flow' => 'Desembolso positivo; intereses, capital y costos como salidas.', 'interpretation' => 'Cambia flujo de caja del capital y riesgo.', 'when' => 'Si existe deuda atribuible.', 'common_error' => 'Mezclar flujo del activo con flujo apalancado sin aclararlo.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA039', 'category' => 'Financiacion', 'title' => 'DSCR', 'what' => 'Cobertura del servicio de deuda por el flujo disponible antes del servicio.', 'flow' => 'Flujo antes deuda / intereses+amortizacion.', 'interpretation' => 'Mayor a 1 indica cobertura; el umbral depende del riesgo.', 'when' => 'Cuando hay servicio de deuda.', 'common_error' => 'Calcular DSCR sin una deuda real.', 'where' => '16_Flujo_Maestro'],
            ['code' => 'ACA040', 'category' => 'Temporalidad', 'title' => 'Mes del proyecto', 'what' => 'Numero de meses desde el inicio contractual usado para ubicar un flujo.', 'flow' => 'Mes 0 es valoracion/inicio; meses posteriores son eventos.', 'interpretation' => 'Permite una escala temporal uniforme.', 'when' => 'Siempre.', 'common_error' => 'Confundir ano contractual con mes calendario.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA041', 'category' => 'Temporalidad', 'title' => 'Fecha real', 'what' => 'Fecha de calendario que puede convertirse a mes del proyecto.', 'flow' => 'Diferencia respecto a fecha de inicio / duracion media mensual.', 'interpretation' => 'Da trazabilidad y precision a eventos conocidos.', 'when' => 'Cuando existe fecha pactada o esperada.', 'common_error' => 'Escribir fechas como texto sin relacion con el flujo.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA042', 'category' => 'Temporalidad', 'title' => 'Evento contractual', 'what' => 'Modo temporal relativo al mes del desenlace seleccionado.', 'flow' => 'Mes evento efectivo + desfase configurable.', 'interpretation' => 'Hace que costos de venta, restitucion, indemnizacion, etc. se muevan con la fecha del evento.', 'when' => 'Eventos dependientes del desenlace.', 'common_error' => 'Dejar costos de salida fijos en mes 60 cuando la compra puede ocurrir antes o despues.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA043', 'category' => 'Temporalidad', 'title' => 'Frecuencia', 'what' => 'Intervalo entre ocurrencias de un flujo recurrente.', 'flow' => 'Cada N meses dentro de la ventana inicio-fin.', 'interpretation' => 'Permite mensual, trimestral, semestral, anual o evento unico.', 'when' => 'Factores recurrentes.', 'common_error' => 'Duplicar manualmente el mismo gasto en muchas filas.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA044', 'category' => 'Temporalidad', 'title' => 'Indexador de factor', 'what' => 'Regla de crecimiento del valor base de un factor.', 'flow' => 'IPC, valorizacion, escalamiento de opcion o tasa fija.', 'interpretation' => 'Evita dejar costos/ingresos congelados en contratos largos.', 'when' => 'Cuando el concepto crece en el tiempo.', 'common_error' => 'Aplicar IPC a conceptos que contractualmente son fijos.', 'where' => '11_Factores_Flujo'],
            ['code' => 'ACA045', 'category' => 'Control', 'title' => 'Fuente y trazabilidad', 'what' => 'Origen verificable de cada dato o supuesto.', 'flow' => 'Documento, contrato, cotizacion, avaluo, historico o supuesto identificado.', 'interpretation' => 'Permite auditar y actualizar.', 'when' => 'Siempre.', 'common_error' => 'Cifras sin fuente o fecha.', 'where' => '07_Fuentes / 18_Control_Integridad'],
            ['code' => 'ACA046', 'category' => 'Control', 'title' => 'Doble contabilizacion', 'what' => 'Riesgo de incluir el mismo costo o ingreso en el nucleo y nuevamente como evento.', 'flow' => 'Control cruzado entre supuestos agregados y factores detallados.', 'interpretation' => 'Evita inflar o castigar artificialmente el flujo.', 'when' => 'Al usar OPEX/costos agregados y desagregados.', 'common_error' => 'Activar predial detallado y a la vez incluirlo dentro de gastos anuales agregados.', 'where' => '18_Control_Integridad'],
            ['code' => 'ACA047', 'category' => 'Dimensiones', 'title' => 'Perspectiva economica', 'what' => 'Punto de vista desde el cual se construye el flujo: propietario, arrendatario/comprador o consolidado.', 'flow' => 'Cada perspectiva reconoce entradas y salidas diferentes.', 'interpretation' => 'Evita llamar bueno para ambas partes a un resultado visto desde un solo lado.', 'when' => 'Negociacion bilateral.', 'common_error' => 'Mezclar beneficios de comprador con flujos del propietario.', 'where' => '01_Supuestos / 06_Arrendatario'],
            ['code' => 'ACA048', 'category' => 'Control', 'title' => 'Ruta Nucleo vs Evento', 'what' => 'Clasificacion que evita duplicar conceptos ya integrados en formulas base.', 'flow' => 'Nucleo se calcula automaticamente; Evento se activa y parametriza.', 'interpretation' => 'Permite ampliar el flujo sin reescribir formulas maestras.', 'when' => 'Catalogo de factores.', 'common_error' => 'Activar como Evento algo ya contenido en Nucleo.', 'where' => '11_Factores_Flujo'],
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function basicOptions(): array
    {
        return [
            ['group' => 'scenario_type', 'code' => 'informacion', 'name' => 'Escenario de informacion'],
            ['group' => 'scenario_type', 'code' => 'contractual', 'name' => 'Escenario contractual'],
            ['group' => 'calculation_method', 'code' => 'nucleo', 'name' => 'Nucleo de flujo'],
            ['group' => 'calculation_method', 'code' => 'valor_fijo', 'name' => 'Monto fijo'],
            ['group' => 'calculation_method', 'code' => 'valor_anual_prorrateado', 'name' => 'Valor anual prorrateado'],
            ['group' => 'calculation_method', 'code' => 'porcentaje_base', 'name' => 'Porcentaje sobre base'],
            ['group' => 'indexer', 'code' => 'none', 'name' => 'Sin indexador', 'config' => ['annual_rate_required' => false]],
            ['group' => 'indexer', 'code' => 'IPC', 'name' => 'IPC', 'config' => ['annual_rate_required' => true]],
            ['group' => 'indexer', 'code' => 'Valorizacion', 'name' => 'Valorizacion inmueble', 'config' => ['annual_rate_required' => true]],
            ['group' => 'timing_mode', 'code' => 'mes_proyecto', 'name' => 'Mes del proyecto'],
            ['group' => 'timing_mode', 'code' => 'fecha_real', 'name' => 'Fecha real'],
            ['group' => 'timing_mode', 'code' => 'evento_contractual', 'name' => 'Evento contractual + desfase'],
            ['group' => 'base_calculo', 'code' => 'purchase_price', 'name' => 'Precio de compra'],
            ['group' => 'base_calculo', 'code' => 'property_value', 'name' => 'Valor del inmueble'],
            ['group' => 'base_calculo', 'code' => 'canon_effective', 'name' => 'Canon efectivo'],
            ['group' => 'base_calculo', 'code' => 'canon_benchmark', 'name' => 'Canon benchmark'],
            ['group' => 'periodicity', 'code' => 'mensual', 'name' => 'Mensual', 'config' => ['frequency_months' => 1]],
            ['group' => 'periodicity', 'code' => 'trimestral', 'name' => 'Trimestral', 'config' => ['frequency_months' => 3]],
            ['group' => 'periodicity', 'code' => 'anual', 'name' => 'Anual', 'config' => ['frequency_months' => 12]],
            ['group' => 'analysis_status', 'code' => 'borrador', 'name' => 'Borrador'],
            ['group' => 'analysis_status', 'code' => 'parametrizada', 'name' => 'Parametrizada'],
            ['group' => 'analysis_status', 'code' => 'calculada', 'name' => 'Calculada'],
            ['group' => 'analysis_status', 'code' => 'revisada', 'name' => 'Revisada'],
            ['group' => 'analysis_status', 'code' => 'aprobada', 'name' => 'Aprobada'],
            ['group' => 'integrity_severity', 'code' => 'informativo', 'name' => 'Informativo'],
            ['group' => 'integrity_severity', 'code' => 'advertencia', 'name' => 'Advertencia'],
            ['group' => 'integrity_severity', 'code' => 'error_bloqueante', 'name' => 'Error bloqueante'],
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function contractScenarioTemplates(): array
    {
        $templates = [];
        for ($i = 1; $i <= 17; $i++) {
            $code = 'S' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $templates[] = [
                'group' => 'contract_scenario_template',
                'code' => $code,
                'name' => 'Escenario contractual inicial ' . $code,
                'description' => 'Plantilla inicial homologada del Excel maestro; parametrizable desde catalogo.',
                'order' => $i,
                'config' => ['code' => $code, 'not_architectural_limit' => true],
            ];
        }

        return $templates;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function factorDefinitions(): array
    {
        $names = [
            'F001' => ['NUCLEO', 'Canon esperado propietario', 'core', 1],
            'F002' => ['NUCLEO', 'Canon propuesta cliente', 'core', 1],
            'F003' => ['NUCLEO', 'Inflacion / crecimiento canon', 'core', 1],
            'F004' => ['NUCLEO', 'Valor inmueble inicial', 'core', 1],
            'F005' => ['NUCLEO', 'Valorizacion inmueble', 'core', 1],
            'F006' => ['NUCLEO', 'Tasa minima exigida', 'core', 1],
            'F007' => ['NUCLEO', 'Deposito / garantia recibida', 'core', 1],
            'F008' => ['NUCLEO', 'Devolucion deposito / garantia', 'core', -1],
            'F009' => ['NUCLEO', 'Abono canon a precio de compra', 'core', -1],
            'F010' => ['NUCLEO', 'Precio de opcion fijo', 'core', 1],
            'F011' => ['NUCLEO', 'Precio de opcion indexado', 'core', 1],
            'F012' => ['NUCLEO', 'Venta / valor terminal', 'core', 1],
            'F013' => ['NUCLEO', 'Vacancia por desenlace', 'core', -1],
            'F014' => ['NUCLEO', 'Canon de rearriendo', 'core', 1],
            'F015' => ['NUCLEO', 'Costos propietario base', 'core', -1],
            'F016' => ['NUCLEO', 'Costos de venta', 'core', -1],
            'F017' => ['NUCLEO', 'Capex benchmark', 'core', -1],
            'F018' => ['NUCLEO', 'Valor residual mejoras', 'core', 1],
            'F019' => ['NUCLEO', 'Indemnidad por evento', 'core', 1],
            'F020' => ['NUCLEO', 'Costo por evento', 'core', -1],
            'F021' => ['NUCLEO', 'Pago contractual extraordinario', 'core', 1],
            'F022' => ['NUCLEO', 'Ruta canon benchmark', 'core', 1],
            'F023' => ['NUCLEO', 'Ruta canon propuesta', 'core', 1],
            'F024' => ['NUCLEO', 'Ruta canon equilibrado', 'core', 1],
            'F025' => ['NUCLEO', 'Ruta canon solver', 'core', 1],
            'F026' => ['NUCLEO', 'Horizonte del proyecto', 'core', 1],
            'F027' => ['NUCLEO', 'Mes de evento contractual', 'core', 1],
            'F028' => ['NUCLEO', 'Escenario benchmark', 'core', 1],
            'F029' => ['NUCLEO', 'Tasa MIRR financiacion', 'core', 1],
            'F030' => ['NUCLEO', 'Tasa MIRR reinversion', 'core', 1],
            'F031' => ['NUCLEO', 'Regla de decision', 'core', 1],
            'F032' => ['INGRESOS', 'Prima opcion no reembolsable', 'event', 1],
            'F033' => ['INGRESOS', 'Canon variable por ventas', 'event', 1],
            'F034' => ['INGRESOS', 'Ingreso por servicios asociados', 'event', 1],
            'F035' => ['INGRESOS', 'Ingreso por parqueaderos / bodegas', 'event', 1],
            'F036' => ['INGRESOS', 'Ingreso por reajuste extraordinario', 'event', 1],
            'F037' => ['INGRESOS', 'Indemnizacion por incumplimiento', 'event', 1],
            'F038' => ['INGRESOS', 'Penalidad por terminacion anticipada', 'event', 1],
            'F039' => ['INGRESOS', 'Subsidio / aporte recibido', 'event', 1],
            'F040' => ['INGRESOS', 'Otro ingreso recurrente', 'event', 1],
            'F041' => ['RENTA', 'Ajuste por vacancia adicional', 'event', -1],
            'F042' => ['RENTA', 'Costo cobranza / mora', 'event', -1],
            'F043' => ['CAPEX', 'Adecuaciones iniciales', 'event', -1],
            'F044' => ['CAPEX', 'Capex diferido', 'event', -1],
            'F045' => ['CAPEX', 'Mantenimiento mayor anual', 'event', -1],
            'F046' => ['CAPEX', 'Reposicion de equipos', 'event', -1],
            'F047' => ['OPEX', 'Mantenimiento preventivo', 'event', -1],
            'F048' => ['OPEX', 'Servicios publicos a cargo propietario', 'event', -1],
            'F049' => ['OPEX', 'Impuesto predial', 'event', -1],
            'F050' => ['OPEX', 'Valorizaciones / contribuciones', 'event', -1],
            'F051' => ['OPEX', 'Administracion ordinaria', 'event', -1],
            'F052' => ['OPEX', 'Vigilancia / aseo / operacion', 'event', -1],
            'F053' => ['OPEX', 'Seguro inmueble', 'event', -1],
            'F054' => ['OPEX', 'Honorarios administracion activo', 'event', -1],
            'F055' => ['OPEX', 'Auditoria / interventoria', 'event', -1],
            'F056' => ['LEGAL', 'Honorarios legales', 'event', -1],
            'F057' => ['LEGAL', 'Tramites licencias / permisos', 'event', -1],
            'F058' => ['LEGAL', 'Estudios tecnicos', 'event', -1],
            'F059' => ['LEGAL', 'Gastos notariales contrato', 'event', -1],
            'F060' => ['LEGAL', 'Registro / autenticaciones', 'event', -1],
            'F061' => ['VENTA', 'Comision de venta', 'event', -1],
            'F062' => ['VENTA', 'Gastos notariales / registro venta', 'event', -1],
            'F063' => ['VENTA', 'Gastos comerciales venta', 'event', -1],
            'F064' => ['VENTA', 'Impuestos de venta', 'event', -1],
            'F065' => ['VENTA', 'Descuento negociacion precio', 'event', -1],
            'F066' => ['GARANTIAS', 'Garantia adicional recibida', 'event', 1],
            'F067' => ['GARANTIAS', 'Devolucion garantia adicional', 'event', -1],
            'F068' => ['GARANTIAS', 'Garantia retenida', 'event', 1],
            'F069' => ['GARANTIAS', 'Devolucion garantia', 'event', -1],
            'F070' => ['GARANTIAS', 'Garantia contingente licencia negada', 'event', 1],
            'F071' => ['FINANCIACION', 'Desembolso de credito', 'debt', 1],
            'F072' => ['FINANCIACION', 'Intereses de deuda', 'debt', -1],
            'F073' => ['FINANCIACION', 'Amortizacion de capital', 'debt', -1],
            'F074' => ['FINANCIACION', 'Comisiones / seguros del credito', 'debt', -1],
            'F075' => ['FINANCIACION', 'Prepago / penalidad de deuda', 'debt', -1],
            'F076' => ['TRIBUTACION', 'Impuesto de renta atribuible', 'tax', -1],
            'F077' => ['TRIBUTACION', 'IVA / impuesto indirecto no recuperable', 'tax', -1],
            'F078' => ['TRIBUTACION', 'Retenciones / anticipos temporales', 'tax', -1],
            'F079' => ['TRIBUTACION', 'Recuperacion retenciones / saldos a favor', 'tax', 1],
            'F080' => ['RIESGO', 'Costo por litigio / reclamacion', 'event', -1],
            'F081' => ['RIESGO', 'Costo por demora de licencia', 'event', -1],
            'F082' => ['RIESGO', 'Costo por incumplimiento propietario', 'event', -1],
            'F083' => ['ACTIVO', 'Valor residual adicional de mejoras', 'event', 1],
            'F084' => ['ACTIVO', 'Valor de salvamento de equipos', 'event', 1],
            'F085' => ['OTROS', 'Otro ingreso extraordinario', 'event', 1],
            'F086' => ['OTROS', 'Otro egreso extraordinario', 'event', -1],
        ];

        $factors = [];
        foreach ($names as $code => [$group, $name, $route, $sign]) {
            $isCore = $group === 'NUCLEO';
            $isRecurring = in_array($code, ['F033', 'F034', 'F035', 'F036', 'F040', 'F047', 'F049', 'F051', 'F053'], true);
            $factors[] = [
                'code' => $code,
                'group' => $group,
                'name' => $name,
                'route' => $route,
                'sign' => $sign,
                'method' => $isCore ? 'nucleo' : 'valor_fijo',
                'base' => $code === 'F042' ? 'canon_effective' : null,
                'timing' => $isCore ? 'mes_proyecto' : ($isRecurring ? 'mes_proyecto' : 'evento_contractual'),
                'frequency' => $isCore ? null : ($isRecurring ? 1 : null),
                'indexer' => $isRecurring ? 'IPC' : 'none',
                'source_required' => !$isCore,
                'double_count_group' => in_array($code, ['F045', 'F047', 'F049', 'F051', 'F053'], true) ? strtolower($name) : null,
            ];
        }

        return $factors;
    }

    private function json(mixed $value): string
    {
        return CanonicalJson::encode($value);
    }
}

final class IntegrityServiceName
{
    public static function className(): string
    {
        return 'App\\ValoracionPropuestas\\Application\\IntegrityService';
    }
}
