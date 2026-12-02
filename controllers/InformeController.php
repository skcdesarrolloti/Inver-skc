<?php
declare(strict_types=1);

class InformeController extends BaseController
{
    private InformeGRI $informeModel;

    public function __construct()
    {
        $this->informeModel = new InformeGRI();
    }

    public function index(): void
    {
        requerir_autenticacion();

        $id = (int)($_GET['id'] ?? 0);
        $informe = $id > 0
            ? $this->informeModel->obtenerPorId($id)
            : $this->informeModel->obtenerUltimo();

        if (!$informe) {
            $informe = [
                'id' => 0,
                'titulo' => 'Informe de Gestion Anual con Enfoque GRI',
                'anio_informe' => (int)date('Y'),
                'estado' => 'borrador',
                'secciones' => $this->informeModel->seccionesPlantilla(),
            ];
        }

        $this->render('informe/index', [
            'tituloPagina' => 'Informe GRI y asamblea',
            'rutaActiva' => 'informe-gri',
            'informe' => $informe,
        ]);
    }

    public function guardar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('informe-gri')) {
            return;
        }

        $datosInforme = [
            'id' => (int)($_POST['id'] ?? 0),
            'titulo' => trim((string)($_POST['titulo'] ?? 'Informe de Gestion Anual con Enfoque GRI')),
            'anio_informe' => (int)($_POST['anio_informe'] ?? date('Y')),
            'estado' => (($_POST['estado'] ?? 'borrador') === 'final') ? 'final' : 'borrador',
        ];

        $secciones = [];
        foreach ($this->informeModel->seccionesPlantilla() as $clave => $_definicion) {
            $secciones[$clave] = trim((string)($_POST[$clave] ?? ''));
        }

        $idInforme = $this->informeModel->guardar($datosInforme, $secciones, (int)usuario_actual()['id']);

        establecer_flash('exito', 'Borrador del informe guardado correctamente.');
        $this->redirect('informe-gri', ['id' => $idInforme]);
    }

    public function preview(): void
    {
        requerir_autenticacion();

        $id = (int)($_GET['id'] ?? 0);
        $informe = $id > 0
            ? $this->informeModel->obtenerPorId($id)
            : $this->informeModel->obtenerUltimo();

        if (!$informe) {
            establecer_flash('error', 'No existe un informe para visualizar.');
            $this->redirect('informe-gri');
        }

        $this->render('informe/preview', [
            'tituloPagina' => 'Vista previa del informe',
            'rutaActiva' => 'informe-gri',
            'informe' => $informe,
        ]);
    }

    public function imprimir(): void
    {
        requerir_autenticacion();

        $id = (int)($_GET['id'] ?? 0);
        $informe = $id > 0
            ? $this->informeModel->obtenerPorId($id)
            : $this->informeModel->obtenerUltimo();

        if (!$informe) {
            establecer_flash('error', 'No existe un informe para imprimir.');
            $this->redirect('informe-gri');
        }

        $this->render('informe/print', [
            'informe' => $informe,
        ], false);
    }
}