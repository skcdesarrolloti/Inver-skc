<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PosesionReportAssetsTest extends TestCase
{
    public function testNumeralSixStartsWithTheCaseAndKeepsTheActorsTogether(): void
    {
        $view = (string)file_get_contents(__DIR__ . '/../../views/valuatoria/avaluo_posesion.php');

        self::assertStringContainsString('6.1 Apertura del avaluo', $view);
        self::assertStringContainsString('6.2 Consultores', $view);
        self::assertStringContainsString('6.3 Perito firmante', $view);
        self::assertStringContainsString('avp_encargo_posesion_host', $view);
        self::assertStringContainsString("host.appendChild(gestor)", $view);
    }

    public function testFinalReportContainsOneDownloadableStatementPerConsultant(): void
    {
        $script = (string)file_get_contents(__DIR__ . '/../../assets/js/avaluo-posesion-v2.js');

        self::assertStringContainsString('Constancia individual de consulta técnica y valoración AHP', $script);
        self::assertStringContainsString('libre, consciente, voluntaria, autónoma e independiente', $script);
        self::assertStringContainsString('data-pahp-download-consultant', $script);
        self::assertStringContainsString('Firma del consultor', $script);
        self::assertStringContainsString('No constituye por sí sola un avalúo monetario individual', $script);
        self::assertStringContainsString('escala fundamental de Saaty de 1 a 9', $script);
        self::assertStringContainsString('considero que los factores y subfactores', $script);
        self::assertStringContainsString('data-pahp-preliminary-download-consultant', $script);
        self::assertStringContainsString('data-pahp-preliminary-print-consultant', $script);
        self::assertStringContainsString('factor_matrix', (string)file_get_contents(__DIR__ . '/../../controllers/ValuatoriaController.php'));
        self::assertStringContainsString('width:210mm', $script);
        self::assertStringContainsString('desactive Encabezados y pies de pagina', $script);
        self::assertStringContainsString('Anexo C. Referencias procesales para finalidad de remate', $script);
        self::assertStringContainsString('Factores sometidos a consulta', $script);
        self::assertStringContainsString('Subfactores sometidos a consulta', $script);
        self::assertStringContainsString('Definición y evidencia considerada', $script);
        self::assertStringContainsString('Calificación individual complementaria de incidencia en el caso', $script);
        self::assertStringNotContainsString('No depende del valor urbano ni del cierre del numeral 9', $script);
        self::assertStringNotContainsString('calificación probatoria del numeral 9', $script);
        self::assertStringNotContainsString('guardados individualmente en los numerales 7 y 8', $script);
        self::assertStringNotContainsString('localStorage', $script);
    }

    public function testPreliminaryReportProtectsFiguresAndShowsAnnexesBeforeClosingNine(): void
    {
        $view = (string)file_get_contents(__DIR__ . '/../../views/valuatoria/valoracion_cualitativa.php');
        $script = (string)file_get_contents(__DIR__ . '/../../assets/js/avaluo-posesion-v2.js');

        self::assertStringContainsString("'individualEvaluations'", $view);
        self::assertStringContainsString("'appBaseUrl'", $view);
        self::assertStringContainsString('BORRADOR DE ESTRUCTURA - NO ES INFORME FINAL NI CONTIENE CIFRAS PROVISIONALES', $script);
        self::assertStringContainsString('renderPreliminaryReport(legacyMessage)', $script);
        self::assertStringContainsString('Anexo A. Trazabilidad documental', $script);
        self::assertStringContainsString('consultantStatements(snapshot, responsibleNames, caseKey, [], true)', $script);
        self::assertStringContainsString('No se calcula ni se muestra un coeficiente provisional', $script);
        self::assertStringContainsString('Las constancias individuales de los consultores ya pueden descargarse o imprimirse', $script);
        self::assertStringContainsString('Generar PDF de prueba con anexos', $script);
        self::assertStringContainsString('Refrescar vista preliminar', $script);
    }

    public function testReportMaterializesDossierFilesAndShowsResponsibleExpertSignature(): void
    {
        $script = (string)file_get_contents(__DIR__ . '/../../assets/js/avaluo-posesion-v2.js');

        self::assertStringContainsString('materializeChecklistAnnexes', $script);
        self::assertStringContainsString('printReportWithAnnexes', $script);
        self::assertStringContainsString('Relación de documentos incorporados materialmente', $script);
        self::assertStringContainsString('Huella SHA-256', $script);
        self::assertStringContainsString('Firma del perito responsable que suscribe y presenta el dictamen', $script);
        self::assertStringContainsString('14. Suscripción y responsabilidad profesional', $script);
        self::assertStringContainsString('Imprimir / guardar PDF completo con anexos', $script);
        self::assertStringContainsString('sin modificar los archivos originales', $script);
        self::assertStringContainsString('pdf.min.js', $script);
        self::assertStringContainsString('Agregar/cargar otro documento (numeral 6.4)', $script);
        self::assertStringContainsString('goToDossierDocuments', $script);
        self::assertStringContainsString('Archivo digital asociado al expediente', $script);
    }

    public function testDossierAllowsAdditionalCustomDocuments(): void
    {
        $view = (string)file_get_contents(__DIR__ . '/../../views/valuatoria/avaluo_posesion.php');

        self::assertStringContainsString('Agregar otro documento al expediente', $view);
        self::assertStringContainsString('data-vc-checklist-file', $view);
        self::assertStringContainsString('data-vc-checklist-upload', $view);
        self::assertStringContainsString("custom_' + vcChecklistSlug", $view);
        self::assertStringContainsString('Nueva fila creada. Seleccione el archivo y pulse Subir', $view);
    }

    public function testVisualFixtureFreezesAnIndividualEvaluation(): void
    {
        $fixture = (string)file_get_contents(__DIR__ . '/../fixtures/posesion-v2-visual.php');

        self::assertStringContainsString("'individual_evaluations'", $fixture);
        self::assertStringContainsString("'individual_global_priority'", $fixture);
        self::assertStringContainsString("'complete' => true", $fixture);
    }

    public function testActiveAphpInterfaceUsesOnlyDirectNeutralMatrices(): void
    {
        $view = (string)file_get_contents(__DIR__ . '/../../views/valuatoria/valoracion_cualitativa.php');

        self::assertStringContainsString('<option value="N" selected>Neutral (N) — unico escenario</option>', $view);
        self::assertStringNotContainsString('<option value="P">Propietario', $view);
        self::assertStringNotContainsString('<option value="PO">Poseedor', $view);
        self::assertStringContainsString('media geometrica de las prioridades individuales', $view);
        self::assertStringContainsString('No se generan valores desde escenarios alternos ni promedios sustitutos', $view);
        self::assertStringNotContainsString('Neutral (N) local = promedio simple por perito', $view);
    }

    public function testNumeralsNineAndTenLoadTheirPublishedEngine(): void
    {
        $view = (string)file_get_contents(__DIR__ . '/../../views/valuatoria/valoracion_cualitativa.php');
        $script = (string)file_get_contents(__DIR__ . '/../../assets/js/avaluo-posesion-v2.js');

        self::assertStringContainsString("asset_url('assets/js/avaluo-posesion-v2.js')", $view);
        self::assertStringContainsString('renderScale(); renderRatings(); renderResult(); renderReport();', $script);
        self::assertStringContainsString('10. Informes', $script);
        self::assertStringContainsString('9.1 Base de ponderacion Neutral', $script);
        self::assertStringContainsString('9.2 Calificación pericial por factor', $script);
        self::assertStringContainsString('Tablero inmediato del cierre pericial', $script);
        self::assertStringContainsString('Aporte inmediato de este subfactor al coeficiente', $script);
        self::assertStringContainsString('9.3 Resultado técnico y afectación final', $script);
        self::assertStringContainsString('pahp-factor-tabs', $script);
        self::assertStringContainsString('9.2 CALIFICACION PERICIAL', $view);
        self::assertStringContainsString('9.3 RESULTADO TECNICO Y AFECTACION FINAL', $view);
        self::assertStringContainsString('promedio aritmético de las incidencias de todos los consultores y del perito responsable', $script);
        self::assertStringContainsString('pahp-consensus pending', $script);
        self::assertStringContainsString('control pendiente', $script);
        self::assertStringContainsString("'VERDE'", $script);
        self::assertStringContainsString("'AMARILLO'", $script);
        self::assertStringContainsString("'ROJO'", $script);
        self::assertStringContainsString('divergence_justification', $script);
        self::assertStringContainsString('Riesgo u oposición observada — exclusivo del perito', $script);
        self::assertStringContainsString('D favorable = 1 - riesgo/oposición observada', $script);
        self::assertStringNotContainsString('Falta calibrar la escala absoluta AHP', $script);
    }

    public function testFinalCoefficientSeparatesNeutralPotentialFromEffectiveResult(): void
    {
        $script = (string)file_get_contents(__DIR__ . '/../../assets/js/avaluo-posesion-v2.js');

        self::assertStringContainsString('Control de lectura del coeficiente', $script);
        self::assertStringContainsString('Potencial Neutral ponderado', $script);
        self::assertStringContainsString('Incidencia promedio ponderada', $script);
        self::assertStringContainsString('D favorable ponderado por subfactor', $script);
        self::assertStringContainsString('Coeficiente efectivo C = Σ(G × D)', $script);
        self::assertStringContainsString('Diferencia frente al potencial Neutral', $script);
    }

    public function testLegacyAHPViewsUseTheAuthoritativeGeometricConsistencyFormula(): void
    {
        $views = (string)file_get_contents(__DIR__ . '/../../views/valuatoria/avaluo_posesion.php')
            . "\n" . (string)file_get_contents(__DIR__ . '/../../views/valuatoria/valoracion_cualitativa.php');

        self::assertStringContainsString('geometricRows', $views);
        self::assertStringContainsString('4: 0.90', $views);
        self::assertStringNotContainsString('promedio de columnas', $views);
        self::assertStringNotContainsString('metodo que usa tu Excel', $views);
        self::assertStringNotContainsString('4: 0.89', $views);
    }

    public function testLoadingAnotherCaseRefreshesNumeralNineWithoutDiscardingMatrices(): void
    {
        $view = (string)file_get_contents(__DIR__ . '/../../views/valuatoria/valoracion_cualitativa.php');
        $script = (string)file_get_contents(__DIR__ . '/../../assets/js/avaluo-posesion-v2.js');
        $controller = (string)file_get_contents(__DIR__ . '/../../controllers/ValuatoriaController.php');

        self::assertStringContainsString("doc.getElementById('posesion_v2_config_json')", $view);
        self::assertStringContainsString('window.PosesionAHPV2Refresh(posesionV2FreshConfig)', $view);
        self::assertStringContainsString('window.PosesionAHPV2Refresh = function (nextConfig)', $script);
        self::assertStringContainsString('if (!state.weights.length) state.weights = recoverNeutralWeights(cfg);', $script);
        self::assertStringContainsString('ponderada solo incluye los factores calificados por todo el panel', $controller);
        self::assertStringContainsString('ordenarVariablesPosesionParaMatriz', $controller);
        self::assertStringContainsString('orden_importancia', $script);
        self::assertStringContainsString('subfactor_favorable_degree_by_nature_v3', $script);
        self::assertStringNotContainsString('Aplicar intensidades recuperadas', $script);
        self::assertStringNotContainsString('recoveredIntensityByFactor', $script);
        self::assertStringContainsString('array_diff($panelIds, array_keys($participantes)) === []', $controller);
    }
}
