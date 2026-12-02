 <?php
// Controlador para registro, login y perfil de usuario
class UserController{
    
    // creamos una instancia de UserDAO para poder usarlo en el controlador
    private $userDAO;

    public function __construct()
    {
        //comprobamos el estado de la sesión con session_status() y si no está iniciada
        //la iniciamos con seesion_start() para poder usar $_SESSION
        //lo dejo comentado porque ya inicio sesión en index.php
        // if (session_status() === PHP_SESSION_NONE) {
        //     session_start();
        // }

        //preparamos el DAO
        $this->userDAO = new UserDAO();
    }

    //cargamos la vista del login
    public function login(){
        $view = 'views/user/login.php';
        require_once 'views/main.php';
    } 

    //metodo para comprobar si el usuario que intenta iniciar sesión existe y si la contraseña coincide
    public function authenticate(){

        //si algun usuario intenta entrar a la ruta de autentización sin haber rellenado el formulario
        //se le redirige de vuelta a la vista de login
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->login();
            return;
        }

        //leemos y limpiamos los datos de POST 
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        //Si falta alguno preparamos error y volvemos a redirigir a login.php
        if ($email === '' || $password === '') {
            $error = 'Debes introducir el correo y la contraseña.';
            $view = 'views/user/login.php';
            require_once 'views/main.php';
            return;
        }

        //buscamos si existe el correo con el metodo findByEmail del DAO
        $user = $this->userDAO->findByEmail($email);

        //si no se ha encontrado el usuario (findByEmail == false) o si password_verify == false
        //devolvemos error y devolvemos a login
        if (!$user || !password_verify($password, $user->getPassword())) {
            $error = 'Credenciales incorrectas.';
            $view = 'views/user/login.php';
            require_once 'views/main.php';
            return;
        }

        //si se inicia sesión, guardamos los datos básicos del ususario en $_SESSION para que el resto de la app
        //tenga la info.
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['user_name'] = $user->getName();
        $_SESSION['user_last_name'] = $user->getLastName();
        $_SESSION['user_email'] = $user->getEmail();
        $_SESSION['user_rol'] = $user->getRol();

        //una vez iniciada sesión, redirigimos a la pagina principal
        //usamos la BASE_URL definida en config/parameters.php
        header("Location: " . BASE_URL);
        exit;
    }

    //cerramos la sesión del usuario
    public function logout(){

        //borramos los datos de $_SESSION
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        //destruimos los datos de sesión almacenados en el servidor
        session_destroy();

        //rederigimos a la pagina principal
        header("Location: " . BASE_URL);
        exit;
    }

    //función para cargar la vista del registro
    public function register()
    {
        $view = 'views/user/register.php';
        require_once 'views/main.php';
    }

    //función para registrar un usuario
    public function store(){

        //si alguien intenta acceder a store por la URL sin haber enviado el formulario 
        //devolvemos a la vista de registro
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->register();
            return;
        }

        //recogemos los datos del formulario y los limpiamos los datos con trim()
        $name = trim($_POST['name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $dateOfBirth = trim($_POST['date_of_birth'] ?? '');

        //si algun dato no ha sido completado da error
        if ($name === '' || $lastName === '' || $email === '' || $phone === '' || $password === '' || $address === '' || $dateOfBirth === '') {
            $error = 'Todos los campos son obligatorios y deben estar completos.';
            $view = 'views/user/register.php';
            require_once 'views/main.php';
            return;
        }

        //comprobamos que el formato del correo tenga formato valido
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'El formato del correo electrónico no es válido.';
            $view = 'views/user/register.php';
            require_once 'views/main.php';
            return;
        }

        //comprobamos si la contraseña tiene menos de 4 caracteres (strlen = STRing LENght)
        if (mb_strlen($password, 'UTF-8') < 4) {
            $error = 'La contraseña debe tener al menos 4 caracteres.';
            $view = 'views/user/register.php';
            require_once 'views/main.php';
            return;
        }

        //comprobamos si el correo ya está registrado
        if ($this->userDAO->findByEmail($email)) {
            $error = 'Ya existe una cuenta registrada con ese correo electrónico.';
            $view = 'views/user/register.php';
            require_once 'views/main.php';
            return;
        }

        //creamos un objeto User vacío y lo rellenamos con setters y los datos obtenidos del formulario 
        $user = new User();
        $user->setName($name);
        $user->setLastName($lastName);
        $user->setEmail($email);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT)); //transforma la contraseña en un hash seguro
        $user->setPhone($phone);
        $user->setAddress($address);
        $user->setDateOfBirth($dateOfBirth);
        $user->setRol('user'); //se guarda como "user" de forma predterminada

        //guardamos en la bbdd con userDAO que ejecuta el INSERT en la bbdd
        $created = $this->userDAO->create($user);

        //si $created no funciona (false) mostramos error y volvemos a la vista del registro
        if (!$created) {
            $error = 'No se ha podido completar el registro. Inténtalo de nuevo.';
            $view = 'views/user/register.php';
            require_once 'views/main.php';
            return;
        }

        //regeneramos aleatoriamente el id de la sesión por seguridad con session_regenerate_id()
        //y guardamos en $_SESSION los datos del usuario
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['user_name'] = $user->getName();
        $_SESSION['user_last_name'] = $user->getLastName();
        $_SESSION['user_email'] = $user->getEmail();
        $_SESSION['user_rol'] = $user->getRol();

        header("Location: " . BASE_URL);
        exit;
    }
}
?>