<?php
// Iniciamos sesión para todo el flujo de la aplicación web (mantenemos la sesión del usuario activa,
//nos ayuda a gestionar el carrito de compras guardandolo en la sesion, nos permite comprobar el acceso
//según rol...)
session_start();

// Incluimos los parámetros globales y la configuración de la base de datos si es necesario
include_once("config/parameters.php");
include_once("config/dataBase.php");
include_once("models/User.php");
include_once("models/UserDAO.php");
include_once("models/Order.php");
include_once("models/OrderDAO.php");
include_once("models/Offer.php");
include_once("models/OfferDAO.php");

// API = si la action empieza por "api" (ej: api, apiLogin, apiProducts...) respondemos en formato JSON
//strpos() ["string position"] busca la action en "$_GET["action"]" (convertida en string por (string)
// y busca que contenga "api" en la posición 0, sino aparece devuelve false.
$isApiRequest = isset($_GET["action"]) && strpos((string) $_GET["action"], "api") === 0;
if ($isApiRequest) {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
    header("Content-Type: application/json; charset=utf-8");

    // Si el navegador envía una petición previa OPTIONS (preflight), respondemos 200 y salimos
    if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
        http_response_code(200);
        exit;
    }
}

//función para gestionar errores
function showError($code, $message)
{
    // Traemos $isApiRequest con "global" porque fue creada fuera de esta función    
    global $isApiRequest;
    http_response_code($code); // nos da el código de estado HTTP (ej: 404, 500)

    // Si el fallo ocurre en una ruta de la API como action=api*, no podemos cargar views/error.php
    // porque devolvería HTML y JavaScript fallaría al intentar hacer response.json()
    // si devolvemos el error en JSON limpio evitamos ese fallo y el panel admin puede leer el mensaje
    if (!empty($isApiRequest)) {
        echo json_encode([
            "ok"    => false,
            "error" => $message,
        ]);
        exit;
    }

    // variables auxiliares que podrían ser usadas por la vista de error ->
    $errorCode = $code;
    $errorMessage = $message;
    $view = "views/error.php";
    include_once "views/main.php";
    exit;
}


// Si no se pasa un controlador por URL, redirigimos al controlador por defecto
if (!isset($_GET['controller'])) {
    header("Location: " . BASE_URL . "?controller=" . DEFAULT_CONTROLLER);
    exit;
}

// Capturamos el controlador que pide el usuario por la URL
$controllerParam = $_GET['controller'];
// Transformamos el texto (ej: "product" -> "ProductController") asegurando 
//la primera letra en mayúscula con ucfirst()
$nombre_controller = ucfirst($controllerParam) . "Controller";
$controllerFile = "controllers/" . $nombre_controller . ".php";

// Verificamos si el archivo físico del controlador realmente existe en la carpeta
if (!file_exists($controllerFile)) {
    //si no existem mostramos error
    showError(404, "No existe el controller " . $nombre_controller);
}

// Si finalmente existe, incluimos el archivo del controlador
include_once $controllerFile;

// Comprobamos si la clase dentro del archivo existe realmente
if (!class_exists($nombre_controller)) {
    //si no existe, mostramos errer
    showError(500, "El fichero existe pero no contiene la clase " . $nombre_controller);
}

// Instanciamos dinámicamente el controlador (Creamos el objeto, ej: new ProductController())
$controller = new $nombre_controller();

// Determinamos qué método (action) se debe ejecutar dentro del controlador.
// Si no se especifica ninguna por URL, cogemos la acción por defecto ('index') definida en parameters.php.
$action = DEFAULT_ACTION;
if (isset($_GET['action']) && $_GET['action'] !== '') {
    $action = $_GET['action'];
}

// Verificamos si el método existe y es ejecutable dentro de ese controlador
if (!is_callable([$controller, $action])) {
    showError(404, "No existe la action \"" . $action . "\" en " . $nombre_controller);
}

// Ejecutamos el método correspondiente del controlador
$controller->$action();
