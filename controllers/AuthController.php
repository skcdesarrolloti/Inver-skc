<?php
declare(strict_types=1);

class AuthController extends BaseController
{
    private Usuario $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new Usuario();
        $this->usuarioModel->asegurarTabla();
        $this->sembrarAdminSiVacio();
    }

    private function sembrarAdminSiVacio(): void
    {
        if ($this->usuarioModel->contarUsuarios() > 0) {
            return;
        }
        $email = (string)app_cfg('auth.admin_email', 'admin@inverskc.local');
        $nombre = (string)app_cfg('auth.admin_nombre', 'Administrador principal');
        $password = (string)app_cfg('auth.admin_password', '');
        if ($password === '') {
            // Sin clave inicial definida en config/local.php no se crea el administrador.
            return;
        }
        $this->usuarioModel->sembrarAdminPorDefecto($nombre, $email, $password);
    }

    public function mostrarLogin(): void
    {
        if (esta_autenticado()) {
            $this->redirect('dashboard');
        }

        $this->render('auth/login', [
            'tituloPagina' => 'Ingreso al sistema',
            'rutaActiva' => 'login',
        ]);
    }

    public function procesarLogin(): void
    {
        if (!$this->validarPostYCsrf('login')) {
            return;
        }

        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            establecer_flash('error', 'Debes ingresar correo y contrasena.');
            $this->redirect('login');
        }

        $usuario = $this->usuarioModel->buscarPorEmail($email);

        if (!$usuario || !password_verify($password, (string)$usuario['password_hash'])) {
            establecer_flash('error', 'Credenciales invalidas.');
            $this->redirect('login');
        }

        if ((int)$usuario['activo'] !== 1) {
            establecer_flash('error', 'El usuario no esta activo.');
            $this->redirect('login');
        }

        $_SESSION['usuario'] = [
            'id' => (int)$usuario['id'],
            'nombre' => $usuario['nombre'],
            'email' => $usuario['email'],
            'rol' => $usuario['rol'],
        ];

        $this->usuarioModel->actualizarUltimoAcceso((int)$usuario['id']);

        establecer_flash('exito', 'Bienvenido al panel de gestion inmobiliaria.');
        $this->redirect('dashboard');
    }

    public function cerrarSesion(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }

        session_destroy();
        header('Location: index.php?ruta=login');
        exit;
    }

    private function exigirAdmin(): bool
    {
        if (!esta_autenticado()) {
            redirigir_ruta('login');
            return false;
        }
        if (strtolower((string)(usuario_actual()['rol'] ?? '')) !== 'administrador') {
            http_response_code(403);
            echo '<h1>403 - Acceso restringido</h1><p>Solo administradores pueden gestionar usuarios.</p>';
            return false;
        }
        return true;
    }

    public function gestionUsuarios(): void
    {
        if (!$this->exigirAdmin()) {
            return;
        }
        $usuarios = $this->usuarioModel->listarTodos();
        $this->render('auth/gestion_usuarios', [
            'tituloPagina' => 'Gestion de usuarios',
            'rutaActiva' => 'gestion-usuarios',
            'usuarios' => $usuarios,
        ]);
    }

    public function crearUsuario(): void
    {
        if (!$this->exigirAdmin()) {
            return;
        }
        if (!$this->validarPostYCsrf('gestion-usuarios')) {
            return;
        }
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $rol = strtolower(trim((string)($_POST['rol'] ?? 'analista')));
        $password = (string)($_POST['password'] ?? '');
        $documento = trim((string)($_POST['documento'] ?? ''));
        $telefono = trim((string)($_POST['telefono'] ?? ''));
        if (!in_array($rol, ['administrador', 'analista'], true)) {
            $rol = 'analista';
        }
        if ($nombre === '' || $email === '' || $password === '') {
            establecer_flash('error', 'Nombre, correo y contrasena son obligatorios.');
            $this->redirect('gestion-usuarios');
        }
        if (strlen($password) < 6) {
            establecer_flash('error', 'La contrasena debe tener al menos 6 caracteres.');
            $this->redirect('gestion-usuarios');
        }
        $resultado = $this->usuarioModel->crearUsuario($nombre, $email, $password, $rol, $documento, $telefono);
        if (!$resultado['ok']) {
            establecer_flash('error', (string)($resultado['mensaje'] ?? 'No fue posible crear el usuario.'));
            $this->redirect('gestion-usuarios');
        }
        establecer_flash('exito', 'Usuario creado correctamente.');
        $this->redirect('gestion-usuarios');
    }

    public function actualizarUsuario(): void
    {
        if (!$this->exigirAdmin()) {
            return;
        }
        if (!$this->validarPostYCsrf('gestion-usuarios')) {
            return;
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            establecer_flash('error', 'ID de usuario invalido.');
            $this->redirect('gestion-usuarios');
        }
        $cambios = [];
        if (isset($_POST['nombre'])) {
            $cambios['nombre'] = trim((string)$_POST['nombre']);
        }
        if (isset($_POST['rol'])) {
            $rolNuevo = strtolower(trim((string)$_POST['rol']));
            if (!in_array($rolNuevo, ['administrador', 'analista'], true)) {
                $rolNuevo = 'analista';
            }
            $cambios['rol'] = $rolNuevo;
        }
        if (isset($_POST['activo'])) {
            $cambios['activo'] = ((int)$_POST['activo'] === 1) ? 1 : 0;
        }
        if (isset($_POST['documento'])) {
            $cambios['documento'] = trim((string)$_POST['documento']);
        }
        if (isset($_POST['telefono'])) {
            $cambios['telefono'] = trim((string)$_POST['telefono']);
        }
        $passwordNueva = (string)($_POST['password'] ?? '');
        if ($passwordNueva !== '') {
            if (strlen($passwordNueva) < 6) {
                establecer_flash('error', 'La contrasena debe tener al menos 6 caracteres.');
                $this->redirect('gestion-usuarios');
            }
            $cambios['password'] = $passwordNueva;
        }
        $this->usuarioModel->actualizarUsuario($id, $cambios);
        establecer_flash('exito', 'Usuario actualizado.');
        $this->redirect('gestion-usuarios');
    }

    public function eliminarUsuario(): void
    {
        if (!$this->exigirAdmin()) {
            return;
        }
        if (!$this->validarPostYCsrf('gestion-usuarios')) {
            return;
        }
        $id = (int)($_POST['id'] ?? 0);
        $actual = usuario_actual();
        if ($id <= 0 || $id === (int)($actual['id'] ?? 0)) {
            establecer_flash('error', 'No puedes eliminar tu propio usuario.');
            $this->redirect('gestion-usuarios');
        }
        $this->usuarioModel->eliminarUsuario($id);
        establecer_flash('exito', 'Usuario eliminado.');
        $this->redirect('gestion-usuarios');
    }
}
