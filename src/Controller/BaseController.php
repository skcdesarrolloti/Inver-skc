<?php
declare(strict_types=1);

namespace App\Controller;

use PDO;
use RuntimeException;
use App\Infrastructure\Database;

/**
 * BaseController: render(), redirect(), CSRF y helpers comunes.
 *
 * Las clases que extienden de aquí tienen acceso a:
 *   - $this->db (PDO)
 *   - $this->render($vista, $data, $usarLayout)
 *   - $this->redirect($ruta, $params)
 *   - $this->validarPostYCsrf($rutaRetorno)
 *
 * Los controladores de controllers/ (sin namespace) la heredan mediante el
 * alias `BaseController` declarado en src/Support/class_aliases.php.
 */
abstract class BaseController
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Renderiza una vista con datos.
     *
     * @param string $vista Ruta tipo 'valuatoria/avaluo_posesion' (sin .php, sin views/).
     * @param array<string,mixed> $data Variables para la vista.
     * @param bool $usarLayout false para vistas que ya son un documento HTML completo
     *                         (imprimibles, cotizaciones): se emiten sin header/sidebar/footer.
     */
    protected function render(string $vista, array $data = [], bool $usarLayout = true): void
    {
        $archivo = __DIR__ . '/../../views/' . $vista . '.php';
        if (!is_file($archivo)) {
            throw new RuntimeException("Vista no encontrada: {$vista}.php");
        }
        if (!$usarLayout) {
            extract($data, EXTR_SKIP);
            include $archivo;
            return;
        }
        extract($data, EXTR_SKIP);
        $titulo = $data['titulo'] ?? 'InversKC';
        $rutaActiva = $data['rutaActiva'] ?? '';
        $breadcrumb = $data['breadcrumb'] ?? [];
        $modulo = $data['modulo'] ?? '';
        $layoutHeader = __DIR__ . '/../../views/layouts/header.php';
        $layoutFooter = __DIR__ . '/../../views/layouts/footer.php';
        $layoutSidebar = __DIR__ . '/../../views/layouts/sidebar.php';

        $datosCompartidos = compact('titulo', 'rutaActiva', 'breadcrumb', 'modulo', 'layoutSidebar');

        // Buffer del header
        ob_start();
        $mostrarHeaderChrome = true;
        $mostrarSidebarChrome = true;
        extract($datosCompartidos, EXTR_SKIP);
        if (is_file($layoutHeader)) {
            include $layoutHeader;
        }
        $headerHtml = (string)ob_get_clean();

        // Buffer de la vista
        ob_start();
        $flashExito = obtener_flash('exito');
        $flashError = obtener_flash('error');
        extract($data, EXTR_SKIP);
        include $archivo;
        $vistaHtml = (string)ob_get_clean();

        // Buffer del footer
        ob_start();
        if (is_file($layoutFooter)) {
            include $layoutFooter;
        }
        $footerHtml = (string)ob_get_clean();

        echo $headerHtml . $vistaHtml . $footerHtml;
    }

    protected function redirect(string $ruta, array $params = []): void
    {
        redirigir_ruta($ruta, $params);
    }

    /**
     * Helper para endpoints POST: verifica CSRF, método, sesión.
     * Si algo falla, redirige a la ruta indicada.
     */
    protected function validarPostYCsrf(string $rutaRetorno = 'login'): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect($rutaRetorno);
            return false;
        }
        if (!validar_csrf()) {
            $this->redirect($rutaRetorno);
            return false;
        }
        return true;
    }

    protected function asegurarCarpetaSubida(string $rutaRelativa): bool
    {
        $rutaAbsoluta = realpath(__DIR__ . '/../../' . $rutaRelativa);
        if ($rutaAbsoluta === false) {
            $rutaAbsoluta = __DIR__ . '/../../' . $rutaRelativa;
        }
        if (is_dir($rutaAbsoluta) && is_writable($rutaAbsoluta)) {
            return true;
        }
        if (!is_dir($rutaAbsoluta)) {
            $anterior = umask(0);
            $creado = @mkdir($rutaAbsoluta, 0775, true);
            @umask($anterior);
            if (!$creado && !is_dir($rutaAbsoluta)) {
                $rutaPadre = dirname($rutaAbsoluta);
                if (!is_dir($rutaPadre)) {
                    @mkdir($rutaPadre, 0775, true);
                }
                $creado = @mkdir($rutaAbsoluta, 0775, true);
                if (!$creado && !is_dir($rutaAbsoluta)) {
                    return false;
                }
            }
        }
        return is_dir($rutaAbsoluta) && is_writable($rutaAbsoluta);
    }
}
