 <?php
 //Controlador para la gestión de carta y productos

include_once("models/ProductDAO.php");
include_once("models/Food.php");
include_once("models/Drink.php");

class ProductController{

    //metodo que carga la vista de la carta al entrar en productos
    public function index(){

        // Usamos el método getAll de nuestro DAO
        $allProducts = ProductDAO::getAll();
        
        // Vista del listado de la carta / menú
        $view = "views/productos/listado.php";
        include_once 'views/main.php';
    }

    //API
    //lo probamos con http://localhost:8000/index.php?controller=product&action=api en echoAPI
    public function api(){

        $metodo = $_SERVER['REQUEST_METHOD'];
        if ($metodo == "GET") {
            $products = ProductDAO::getAllJson();
        }else if ($metodo == "DELETE") {
            $datos = json_decode(file_get_contents('php://input'), true);   
            ProductDAO::destroy($datos["id"]);
            http_response_code(200);
            //si me llega este echo en la consola significa que se ha borrado
            echo json_encode("eliminado");
        }
        echo json_encode("$metodo");
    }

    //metodo que carga el formulario de creación de productos para el panel admin
    public function create(){

        $view = "views/productos/create.php";
        include_once 'views/main.php';
    }

    //metodo para guardar lo enviado desde el formulario de create()
    public function store(){
        //lee lo que llega desde el formulario con POST y lo guarda en variables
        //hacemos validaciones aun teniendo required en el html por si hay cualquier tipo de problema
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 1; //int() convierte a int el dato
        $price = isset($_POST['price']) ? $_POST['price'] : '';
        $image = isset($_POST['image']) ? trim($_POST['image']) : 'img/default.webp';

        //miramos si el nombre esta vacio, si el precio falta o si es menor a 0 y si es así rechazamos
        if ($name === '' || !is_numeric($price) || $price < 0) {
            header('Location: index.php?controller=Product&action=create');
            exit;
        }

        // Definimos los IDs de las categorías que corresponden a bebidas (Beverages=4, Wines=5, Spirits=6)
        $drinkCategories = [4, 5, 6];
        //in_array comprueba si la primera posición ($category_id) se encuentra en el array de la segunda ($drinkCategories)
        $className = in_array($category_id, $drinkCategories) ? 'Drink' : 'Food';

        // Como usamos clases hijas, podemos instanciar Food o Drink según corresponda
        //instanciamos un objeto y usamos los stters para inyectarle los datos
        $product = new $className(); // asignamos dinamicamente el tipo de producto (drink o food)
        $product->setCategoryId($category_id);
        $product->setName($name);
        $product->setDescription($description);
        $product->setBasePrice((float) $price);
        $product->setImage($image);

        //le pasamos el producto ya creado a y suamos el metodo store() de productDAO para guardarlo
        ProductDAO::store($product);

        header('Location: index.php?controller=Product');
        exit;
    }

    //metodo para eliminar productos aunque probablemente no lo use y simplemente los deje inactivos
    public function destroy(){

        //comprobamos que el id exista con isset y sea un número con ctype_digit
        if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
            // si no es valido redirigimos al listado de productos
            header('Location: index.php?controller=Product');
            exit;
        }

        //llama al destroy() del ProductDAO y borra el producto de la bbdd
        ProductDAO::destroy((int) $_GET['id']);
        header('Location: index.php?controller=Product');
        exit;
    }

    //mostramos la ficha de un producto
    public function show(){

        //comprobamos si el ID existe con isset y con ctype_digit miramos si el contenido es numerico
        if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
            //si no tiene ID o no son úmeros, volvemos al listado
            header('Location: index.php?controller=Product');
            exit;
        }

        //convertimos el ID en un int
        $product = ProductDAO::getById((int) $_GET['id']);
        //si no se encuentra ese ID devuelve null y salimos
        if ($product === null) {
            header('Location: index.php?controller=Product');
            exit;
        }

        //si existe mostramos show.php para mostrar la ficha de detalle de un producto
        $view = "views/productos/show.php";
        include_once 'views/main.php';
    }

    //funcion para cambiar el estado de active de un producto en la bbdd para activarlo o desactivarlo
    public function toggleActive(){

    //comprobamos si el ID existe con isset y con ctype_digit miramos si el contenido es numerico
    if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
        //si no tiene ID o no son úmeros, volvemos al listado
        header('Location: index.php?controller=Product');
        exit;
    }

    ProductDAO::toggleActive((int) $_GET['id']);
    header('Location: index.php?controller=Product');
    exit;
}
}
?>