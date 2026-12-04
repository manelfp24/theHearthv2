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
        $_SESSION['user_phone'] = $user->getPhone();
        $_SESSION['user_address'] = $user->getAddress();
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
        $_SESSION['user_phone'] = $user->getPhone();
        $_SESSION['user_address'] = $user->getAddress();
        $_SESSION['user_rol'] = $user->getRol();

        header("Location: " . BASE_URL);
        exit;
    }

    // metodo para mostrar el perfil del usuario
    public function profile()
    {
        // si el usuario no ha hecho login, guardamos la ruta destino y redirigimos al login
        if (empty($_SESSION['user_id'])) {
            $_SESSION['redirect_after_login'] = 'index.php?controller=User&action=profile';
            header("Location: " . BASE_URL . "index.php?controller=User&action=login");
            exit;
        }

        $userId = (int) $_SESSION['user_id'];

        //buscamos los datos actualizados del usuario en la bbdd gracias a UserDAO
        $user = $this->userDAO->findById($userId);

        // si el usuario no está en la bbdd, limpiamos sesión y enviamos al login
        if (!$user) {
            $_SESSION = [];
            header("Location: " . BASE_URL . "index.php?controller=User&action=login");
            exit;
        }

        // consultamos el último pedido del usuario a través de OrderDAO
        $orderDAO  = new OrderDAO();
        $orders     = $orderDAO->getOrdersByUserId($userId);

        // separamos el último pedido para destacarlo arriba y el resto para el historial inferior
        $lastOrder  = $orders[0] ?? null;
        $pastOrders = count($orders) > 1 ? array_slice($orders, 1) : [];

        // recogemos posibles mensajes de éxito o error tras actualizar el perfil y los borramos de la sesión
        $profileSuccess = $_SESSION['profile_success'] ?? null;
        $profileError   = $_SESSION['profile_error'] ?? null;
        unset($_SESSION['profile_success'], $_SESSION['profile_error']);

        //caargamos la vista del perfil dentro de la plantilla principal
        $view = 'views/user/profile.php';
        require_once 'views/main.php';
    }

    // funcion para guardar los cambios realizados en los datos personales del perfil
    public function updateProfile()
    {
        // comprobamos que haya una sesión iniciada. si no, redirigimos al login
        if (empty($_SESSION['user_id'])) {
            $_SESSION['redirect_after_login'] = 'index.php?controller=User&action=profile';
            header("Location: " . BASE_URL . "index.php?controller=User&action=login");
            exit;
        }

        // si alguien accede a esta URL sin enviar el formulario por POST lo devolvemos al perfil
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . BASE_URL . "index.php?controller=User&action=profile");
            exit;
        }

        $userId = (int) $_SESSION['user_id'];

        // recogemos y limpiamos los campos enviados desde el formulario
        $name        = trim($_POST['name'] ?? '');
        $lastName    = trim($_POST['last_name'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $address     = trim($_POST['address'] ?? '');
        $dateOfBirth = trim($_POST['date_of_birth'] ?? '');
        $password    = $_POST['password'] ?? ''; // opcional: si viene vacío, conservamos la contraseña actual

        // comprobamos que ningún campo personal obligatorio esté vacío
        if ($name === '' || $lastName === '' || $email === '' || $phone === '' || $address === '' || $dateOfBirth === '') {
            $_SESSION['profile_error'] = 'All personal details fields are required.';
            header("Location: " . BASE_URL . "index.php?controller=User&action=profile");
            exit;
        }

        // comprobamos que el correo tenga un formato válido
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['profile_error'] = 'Please enter a valid email address.';
            header("Location: " . BASE_URL . "index.php?controller=User&action=profile");
            exit;
        }

        // si el usuario ha escrito una nueva contraseña, validamos que tenga al menos 4 caracteres
        if ($password !== '' && mb_strlen($password, 'UTF-8') < 4) {
            $_SESSION['profile_error'] = 'New password must be at least 4 characters long.';
            header("Location: " . BASE_URL . "index.php?controller=User&action=profile");
            exit;
        }

        // comprobamos que el correo no pertenezca ya a otro usuario diferente en la bbdd
        $existingUser = $this->userDAO->findByEmail($email);
        if ($existingUser && (int) $existingUser->getId() !== $userId) {
            $_SESSION['profile_error'] = 'This email address is already registered to another account.';
            header("Location: " . BASE_URL . "index.php?controller=User&action=profile");
            exit;
        }

        // recuperamos el objeto User actual de la bbdd para asegurarnos de que sigue existiendo
        $user = $this->userDAO->findById($userId);
        if (!$user) {
            $_SESSION = [];
            header("Location: " . BASE_URL . "index.php?controller=User&action=login");
            exit;
        }

        // actualizamos las propiedades del objeto User con los nuevos valores
        $user->setName($name);
        $user->setLastName($lastName);
        $user->setEmail($email);
        $user->setPhone($phone);
        $user->setAddress($address);
        $user->setDateOfBirth($dateOfBirth);

        // solo marcamos $updatePassword como true y hasheamos la contraseña si el usuario escribió una nueva
        $updatePassword = false;
        if ($password !== '') {
            $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
            $updatePassword = true;
        }

        // guardamos los cambios en la bbdd mediante UserDAO::update()
        $updated = $this->userDAO->update($user, $updatePassword);

        if (!$updated) {
            $_SESSION['profile_error'] = 'Could not update your profile. Please try again.';
            header("Location: " . BASE_URL . "index.php?controller=User&action=profile");
            exit;
        }

        // refrescamos también los datos guardados en $_SESSION para que el resto de la web muestre la info actualizada
        $_SESSION['user_name']      = $user->getName();
        $_SESSION['user_last_name'] = $user->getLastName();
        $_SESSION['user_email']     = $user->getEmail();
        $_SESSION['user_phone']     = $user->getPhone();
        $_SESSION['user_address']   = $user->getAddress();

        // guardamos mensaje de éxito y redirigimos de vuelta al perfil
        $_SESSION['profile_success'] = 'Your profile has been updated successfully.';
        header("Location: " . BASE_URL . "index.php?controller=User&action=profile");
        exit;
    }
}
?>