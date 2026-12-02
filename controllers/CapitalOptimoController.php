<?php
declare(strict_types=1);

class CapitalOptimoController extends BaseController
{
    public function index(): void
    {
        requerir_autenticacion();

        $this->render('capital_optimo/index', [
            'tituloPagina' => 'Capital Optimo',
            'rutaActiva' => 'capital-optimo',
            'modulo' => 'Capital',
        ]);
    }
}

