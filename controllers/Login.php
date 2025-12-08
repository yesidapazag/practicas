<?php
require_once("./libraries/core/controllers.php");
require_once("./config/secretinfo.php");

class Login extends Controllers
{
    public function __construct()
    {
        session_start();
        session_regenerate_id();
        if (isset($_SESSION['login'])) {
            header('location:' . server_url . 'dashboard');
        }
        parent::__construct();
    }

    public function login()
    {
        if (empty($_SESSION['token'])) {
            $_SESSION['token'] = bin2hex(random_bytes(32));
            $_SESSION['token-expire'] = time() + 30 * 60;
        }
        $token = $_SESSION['token'];
        $data["page_id"] = 4;
        $data["tag_pag"] = "Login";
        $data["page_title"] = "Login - Iniciar sesión";
        $data["page_name"] = "login";
        $data["page"] = "login";
        $data["csrf"] = $token;
        $this->views->getView($this, "login", $data);
    }

   public function loginUser()
{
    if ($_POST) {

        // Limpieza básica de campos
        $email    = isset($_POST['email']) ? strclean($_POST['email']) : '';
        $password = isset($_POST['password']) ? strclean($_POST['password']) : '';

        // Validación simple de campos vacíos
        if ($email === '' || $password === '') {
            $data = array(
                'status' => false,
                'formErrors' => array(
                    'email'    => 'El campo email es obligatorio',
                    'password' => 'El campo contraseña es obligatoria'
                )
            );
            echo json_encode($data, JSON_UNESCAPED_UNICODE);
            die();
        }

        // Validación de token CSRF
        if (empty($_POST['csrf']) || empty($_SESSION['token']) || !hash_equals($_SESSION['token'], $_POST['csrf'])) {
            $data = array(
                'status' => false,
                'msg'    => 'Oops, hubo un error de seguridad. Recargue la página e inténtelo nuevamente.',
                'formErrors' => array()
            );
            echo json_encode($data, JSON_UNESCAPED_UNICODE);
            die();
        }

        // Verificar expiración de token
        if (time() >= ($_SESSION['token-expire'] ?? 0)) {
            unset($_SESSION['token']);
            unset($_SESSION['token-expire']);

            $data = array(
                'status' => false,
                'msg'    => 'La sesión de login ha expirado. Recargue la página e inténtelo nuevamente.',
                'formErrors' => array()
            );
            echo json_encode($data, JSON_UNESCAPED_UNICODE);
            die();
        }

        // Recordar credenciales (opcional)
        if (isset($_POST['remember']) && strclean($_POST['remember']) == 1) {
            setcookie('unemail', $email, time() + 30 * 60, "/");
            setcookie('upass', $password, time() + 30 * 60, "/");
        }

      // Normalizamos email y password
        $str_email    = strtolower($email);
        $str_password = $password;

        // Buscar usuario
        $request_user = $this->model->login_user($str_email);

        if (empty($request_user)) {
            // Usuario no encontrado
            $data = array(
                'status' => false,
                'msg'    => 'Las credenciales ingresadas no son válidas',
                'formErrors' => array()
            );
        } else {

            $user = $request_user; // para claridad

            // Verificar estado del usuario
            if ((int)$user['estado'] !== 1) {
                $data = array(
                    'status' => false,
                    'msg'    => 'El usuario se encuentra inactivo o bloqueado. Comuníquese con el administrador.',
                    'formErrors' => array()
                );
            }
            // Verificar contraseña
            elseif (!password_verify($str_password, $user['password'])) {
                $data = array(
                    'status' => false,
                    'formErrors' => array(
                        'password' => 'La contraseña es incorrecta'
                    )
                );
            }
            // Todo correcto: iniciar sesión
            else {

                $_SESSION['id_usuario'] = $user['id_usuario'];
                $_SESSION['id_rol']     = $user['id_rol'];
                $_SESSION['login']      = true;

                $arrResponse = $this->model->sessionLogin($_SESSION['id_usuario'], $_SESSION['id_rol']);
                $_SESSION['user_data'] = $arrResponse;

                // Limpiar CSRF una vez que se usó correctamente
                unset($_SESSION['token']);
                unset($_SESSION['token-expire']);

                $data = array(
                    'status' => true,
                    'msg'    => 'Ha iniciado sesión correctamente',
                    'url'    => server_url . "dashboard"
                );
            }
        }

        // Pequeño delay (si lo deseas mantener)
        sleep(1);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    die();
}

}
