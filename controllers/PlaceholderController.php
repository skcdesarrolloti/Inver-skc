<?php
declare(strict_types=1);

class PlaceholderController extends BaseController
{
    public function mostrar(string $titulo, string $descripcion): void
    {
        requerir_autenticacion();

        $this->render('placeholders/modulo', [
            'tituloPagina' => $titulo,
            'rutaActiva' => 'placeholder',
            'tituloModulo' => $titulo,
            'descripcionModulo' => $descripcion,
        ]);
    }
}