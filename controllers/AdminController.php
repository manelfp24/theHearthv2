<?php
// Controlador del Panel de Administración y de todos los endpoints JSON de la API

include_once 'models/ProductDAO.php';
include_once 'models/Food.php';
include_once 'models/Drink.php';

class AdminController
{
    // cargamos la vista del panel de administración
    public function index()
    {
        $view = "views/admin/admin.php";
        include_once 'views/main.php';
    }

    // enviamos una respuesta JSON con su código HTTP y cortamos la ejecución
    private function sendJson(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    // leemos el JSON que envia JS/EchoAPI en el body (php://input) y lo convertimos a array
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        $decoded = json_decode((string) $raw, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        // Si por alguna prueba llega como formulario normal en $_POST, lo aprovechamos
        return is_array($_POST) ? $_POST : [];
    }

    // Protegemos los endpoints privados comprobando que exista sesión iniciada con rol 'admin'
    private function requireAdminApi(): void
    {
        if (empty($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') !== 'admin') {
            $this->sendJson([
                'ok'    => false,
                'error' => 'Unauthorized. Administrator login required.',
            ], 401);
        }
    }

    // =========================================================================
    // ENDPOINTS DE AUTENTICACIÓN DEL ADMINISTRADOR
    // =========================================================================

    // POST index.php?controller=Admin&action=apiLogin
    public function apiLogin()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendJson(['ok' => false, 'error' => 'Method not allowed. Use POST.'], 405);
        }

        $data     = $this->readJsonBody();
        $email    = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($email === '' || $password === '') {
            $this->sendJson(['ok' => false, 'error' => 'Email and password are required.'], 400);
        }

        $userDAO = new UserDAO();
        $user    = $userDAO->findByEmail($email);

        // Comprobamos usuario y contraseña cifrada con password_verify()
        if (!$user || !password_verify($password, (string) $user->getPassword())) {
            $this->sendJson(['ok' => false, 'error' => 'Invalid email or password.'], 401);
        }

        // Verificamos explícitamente que el usuario tenga rol 'admin'
        if ($user->getRol() !== 'admin') {
            $this->sendJson(['ok' => false, 'error' => 'Access denied. Administrator role required.'], 403);
        }

        // Guardamos la sesión en el servidor para autorizar las siguientes peticiones fetch()
        session_regenerate_id(true);
        $_SESSION['user_id']        = $user->getId();
        $_SESSION['user_name']      = $user->getName();
        $_SESSION['user_last_name'] = $user->getLastName();
        $_SESSION['user_email']     = $user->getEmail();
        $_SESSION['user_phone']     = $user->getPhone();
        $_SESSION['user_address']   = $user->getAddress();
        $_SESSION['user_rol']       = $user->getRol();

        // Devolvemos los datos básicos del admin (sin password) para guardarlos en sessionStorage/localStorage
        $this->sendJson([
            'ok'    => true,
            'admin' => [
                'id'        => (int) $user->getId(),
                'name'      => (string) $user->getName(),
                'last_name' => (string) $user->getLastName(),
                'email'     => (string) $user->getEmail(),
                'rol'       => (string) $user->getRol(),
            ],
        ], 200);
    }

    // POST index.php?controller=Admin&action=apiLogout
    public function apiLogout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendJson(['ok' => false, 'error' => 'Method not allowed. Use POST.'], 405);
        }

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
        session_destroy();

        $this->sendJson(['ok' => true, 'message' => 'Admin session closed.'], 200);
    }

    // =========================================================================
    // ENDPOINT DE CATEGORÍAS (para desplegables del formulario de productos)
    // =========================================================================

    // GET index.php?controller=Admin&action=apiCategories
    public function apiCategories()
    {
        $this->requireAdminApi();

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->sendJson(['ok' => false, 'error' => 'Method not allowed. Use GET.'], 405);
        }

        $this->sendJson([
            'ok'         => true,
            'categories' => ProductDAO::getAllCategories(),
        ], 200);
    }

    // =========================================================================
    // ENDPOINT CRUD DE PRODUCTOS (GET, POST, PUT, DELETE)
    // =========================================================================

    // index.php?controller=Admin&action=apiProducts
    public function apiProducts()
    {
        $this->requireAdminApi();
        $method = $_SERVER['REQUEST_METHOD'];

        // GET: listar todos los productos (o uno concreto si llega &id=X)
        if ($method === 'GET') {
            if (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
                $product = ProductDAO::getByIdJson((int) $_GET['id']);
                if (!$product) {
                    $this->sendJson(['ok' => false, 'error' => 'Product not found.'], 404);
                }
                $this->sendJson(['ok' => true, 'product' => $product], 200);
            }

            $this->sendJson([
                'ok'       => true,
                'products' => ProductDAO::getAllJson(),
            ], 200);
        }

        // POST: crear un nuevo producto en la BBDD
        if ($method === 'POST') {
            $data        = $this->readJsonBody();
            $name        = trim((string) ($data['name'] ?? ''));
            $description = trim((string) ($data['description'] ?? ''));
            $categoryId  = isset($data['category_id']) ? (int) $data['category_id'] : 0;
            $price       = $data['price'] ?? null;
            $image       = trim((string) ($data['image'] ?? ''));

            if ($image === '') {
                $image = 'img/default.webp';
            }

            if ($name === '' || $categoryId <= 0 || !is_numeric($price) || (float) $price < 0) {
                $this->sendJson([
                    'ok'    => false,
                    'error' => 'Valid name, category_id and non-negative price are required.',
                ], 400);
            }

            // Instanciamos Food o Drink según si la categoría pertenece a bebidas (4, 5, 6)
            $className = in_array($categoryId, [4, 5, 6], true) ? 'Drink' : 'Food';
            $product   = new $className();
            $product->setCategoryId($categoryId);
            $product->setName($name);
            $product->setDescription($description);
            $product->setBasePrice(round((float) $price, 2));
            $product->setImage($image);

            $ok = ProductDAO::store($product);
            if (!$ok) {
                $this->sendJson(['ok' => false, 'error' => 'Could not create product.'], 500);
            }

            $created = ProductDAO::getByIdJson((int) $product->getProductId());
            $this->sendJson(['ok' => true, 'product' => $created], 201);
        }

        // PUT: modificar un producto existente o alternar su estado activo/inactivo (action: 'toggle')
        if ($method === 'PUT') {
            $data = $this->readJsonBody();
            $id   = isset($data['id']) ? (int) $data['id'] : 0;

            if ($id <= 0) {
                $this->sendJson(['ok' => false, 'error' => 'Valid product id is required.'], 400);
            }

            // Si solo queremos activar/desactivar el producto rápidamente
            if (($data['action'] ?? '') === 'toggle') {
                $changed = ProductDAO::toggleActive($id);
                if (!$changed) {
                    $this->sendJson(['ok' => false, 'error' => 'Product not found.'], 404);
                }
                $this->sendJson([
                    'ok'      => true,
                    'product' => ProductDAO::getByIdJson($id),
                ], 200);
            }

            $existing = ProductDAO::getById($id);
            if (!$existing) {
                $this->sendJson(['ok' => false, 'error' => 'Product not found.'], 404);
            }

            $name        = isset($data['name']) ? trim((string) $data['name']) : (string) $existing->getName();
            $description = isset($data['description']) ? trim((string) $data['description']) : (string) $existing->getDescription();
            $categoryId  = isset($data['category_id']) ? (int) $data['category_id'] : (int) $existing->getCategoryId();
            $price       = isset($data['price']) ? $data['price'] : $existing->getBasePrice();
            $image       = isset($data['image']) ? trim((string) $data['image']) : (string) $existing->getImage();
            $active      = isset($data['active']) ? ((int) $data['active'] ? 1 : 0) : (int) $existing->getActive();

            if ($name === '' || $categoryId <= 0 || !is_numeric($price) || (float) $price < 0) {
                $this->sendJson([
                    'ok'    => false,
                    'error' => 'Valid name, category_id and non-negative price are required.',
                ], 400);
            }

            $existing->setCategoryId($categoryId);
            $existing->setName($name);
            $existing->setDescription($description);
            $existing->setBasePrice(round((float) $price, 2));
            $existing->setImage($image !== '' ? $image : 'img/default.webp');
            $existing->setActive($active);

            $ok = ProductDAO::update($existing);
            if (!$ok) {
                $this->sendJson(['ok' => false, 'error' => 'Could not update product.'], 500);
            }

            $this->sendJson([
                'ok'      => true,
                'product' => ProductDAO::getByIdJson($id),
            ], 200);
        }

        // DELETE: según indicación del profesor, no borramos de la BBDD sino que alternamos su estado activo/inactivo
        if ($method === 'DELETE') {
            $data = $this->readJsonBody();
            $id   = isset($data['id']) ? (int) $data['id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);

            if ($id <= 0) {
                $this->sendJson(['ok' => false, 'error' => 'Valid product id is required.'], 400);
            }

            $changed = ProductDAO::toggleActive($id);
            if (!$changed) {
                $this->sendJson(['ok' => false, 'error' => 'Product not found.'], 404);
            }

            $this->sendJson([
                'ok'      => true,
                'product' => ProductDAO::getByIdJson($id),
            ], 200);
        }

        $this->sendJson(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }

    // =========================================================================
    // ENDPOINT DE PEDIDOS (GET, PUT: estado, precio final, añadir/quitar platos)
    // =========================================================================

    // index.php?controller=Admin&action=apiOrders
    public function apiOrders()
    {
        $this->requireAdminApi();
        $method   = $_SERVER['REQUEST_METHOD'];
        $orderDAO = new OrderDAO();

        // GET: listar todos los pedidos, uno concreto (&id=X) o los de un usuario (&user_id=X)
        if ($method === 'GET') {
            if (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
                $order = $orderDAO->getOrderByIdJson((int) $_GET['id']);
                if (!$order) {
                    $this->sendJson(['ok' => false, 'error' => 'Order not found.'], 404);
                }
                $this->sendJson(['ok' => true, 'order' => $order], 200);
            }

            $userId = (isset($_GET['user_id']) && ctype_digit((string) $_GET['user_id']))
                ? (int) $_GET['user_id']
                : null;

            $this->sendJson([
                'ok'     => true,
                'orders' => $orderDAO->getAllOrdersJson($userId),
            ], 200);
        }

        // PUT: modificar estado/total del pedido, añadir un producto o eliminar una línea de producto
        if ($method === 'PUT') {
            $data    = $this->readJsonBody();
            $orderId = isset($data['id']) ? (int) $data['id'] : (isset($data['order_id']) ? (int) $data['order_id'] : 0);

            if ($orderId <= 0) {
                $this->sendJson(['ok' => false, 'error' => 'Valid order id is required.'], 400);
            }

            $existingOrder = $orderDAO->getOrderByIdJson($orderId);
            if (!$existingOrder) {
                $this->sendJson(['ok' => false, 'error' => 'Order not found.'], 404);
            }

            $operation = (string) ($data['operation'] ?? 'update_header');

            // 1) Añadir un producto al pedido y recalcular el precio final
            if ($operation === 'add_product') {
                $productId = isset($data['product_id']) ? (int) $data['product_id'] : 0;
                $amount    = isset($data['amount']) ? (int) $data['amount'] : 1;

                if ($productId <= 0 || $amount <= 0) {
                    $this->sendJson(['ok' => false, 'error' => 'Valid product_id and amount are required.'], 400);
                }

                $ok = $orderDAO->addProductToOrder($orderId, $productId, $amount);
                if (!$ok) {
                    $this->sendJson(['ok' => false, 'error' => 'Could not add product to order.'], 400);
                }

                $this->sendJson([
                    'ok'    => true,
                    'order' => $orderDAO->getOrderByIdJson($orderId),
                ], 200);
            }

            // 2) Eliminar una línea de producto del pedido y recalcular el precio final
            if ($operation === 'remove_product') {
                $orderDetailId = isset($data['order_detail_id']) ? (int) $data['order_detail_id'] : 0;

                if ($orderDetailId <= 0) {
                    $this->sendJson(['ok' => false, 'error' => 'Valid order_detail_id is required.'], 400);
                }

                $ok = $orderDAO->removeDetailFromOrder($orderId, $orderDetailId);
                if (!$ok) {
                    $this->sendJson(['ok' => false, 'error' => 'Could not remove product from order.'], 400);
                }

                $this->sendJson([
                    'ok'    => true,
                    'order' => $orderDAO->getOrderByIdJson($orderId),
                ], 200);
            }

            // 3) Actualizar estado del pedido, estado del pago y/o precio final manual
            $allowedStatuses    = ['pending', 'confirmed', 'processing', 'dispatched', 'delivered', 'cancelled'];
            $allowedPayStatuses = ['pending', 'payed', 'failed'];

            $status        = isset($data['status']) ? trim((string) $data['status']) : $existingOrder['status'];
            $paymentStatus = isset($data['payment_status']) ? trim((string) $data['payment_status']) : $existingOrder['payment_status'];

            if (!in_array($status, $allowedStatuses, true) || !in_array($paymentStatus, $allowedPayStatuses, true)) {
                $this->sendJson(['ok' => false, 'error' => 'Invalid status or payment_status value.'], 400);
            }

            $customTotal = null;
            if (array_key_exists('total', $data) && $data['total'] !== '' && $data['total'] !== null) {
                if (!is_numeric($data['total']) || (float) $data['total'] < 0) {
                    $this->sendJson(['ok' => false, 'error' => 'Total must be a non-negative number.'], 400);
                }
                $customTotal = (float) $data['total'];
            }

            // Validamos también el descuento manual si el empleado lo modificó en el modal
            $customDiscount = null;
            if (array_key_exists('discount', $data) && $data['discount'] !== '' && $data['discount'] !== null) {
                if (!is_numeric($data['discount']) || (float) $data['discount'] < 0) {
                    $this->sendJson(['ok' => false, 'error' => 'Discount must be a non-negative number.'], 400);
                }
                $customDiscount = (float) $data['discount'];
            }

            $ok = $orderDAO->updateOrderHeader($orderId, $status, $paymentStatus, $customTotal, $customDiscount);
            if (!$ok) {
                $this->sendJson(['ok' => false, 'error' => 'Could not update order.'], 500);
            }

            $this->sendJson([
                'ok'    => true,
                'order' => $orderDAO->getOrderByIdJson($orderId),
            ], 200);
        }

        $this->sendJson(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }

    // =========================================================================
    // ENDPOINT DE USUARIOS Y SU HISTORIAL DE PEDIDOS (GET)
    // =========================================================================

    // index.php?controller=Admin&action=apiUsers
    public function apiUsers()
    {
        $this->requireAdminApi();

        $method  = $_SERVER['REQUEST_METHOD'];
        $userDAO = new UserDAO();

        // PUT: cambiar el rol de otro usuario ('user' <-> 'admin')
        if ($method === 'PUT') {
            $data     = $this->readJsonBody();
            $targetId = isset($data['id']) ? (int) $data['id'] : 0;
            $newRol   = trim((string) ($data['rol'] ?? ''));

            if ($targetId <= 0 || !in_array($newRol, ['user', 'admin'], true)) {
                $this->sendJson(['ok' => false, 'error' => 'Valid user id and rol (user/admin) are required.'], 400);
            }

            // Seguridad: impedimos que el admin logueado se quite su propio rol por accidente
            if ($targetId === (int) $_SESSION['user_id']) {
                $this->sendJson(['ok' => false, 'error' => 'You cannot change your own role while logged in.'], 400);
            }

            $targetUser = $userDAO->findById($targetId);
            if (!$targetUser) {
                $this->sendJson(['ok' => false, 'error' => 'User not found.'], 404);
            }

            $ok = $userDAO->updateRole($targetId, $newRol);
            if (!$ok) {
                $this->sendJson(['ok' => false, 'error' => 'Could not update user role.'], 500);
            }

            $this->sendJson([
                'ok'   => true,
                'user' => $userDAO->getUserByIdJson($targetId),
            ], 200);
        }

        if ($method !== 'GET') {
            $this->sendJson(['ok' => false, 'error' => 'Method not allowed. Use GET or PUT.'], 405);
        }

        // Si nos piden ?id=X, devolvemos el historial de pedidos de ese usuario concreto
        if (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
            $userId   = (int) $_GET['id'];
            $user     = $userDAO->findById($userId);
            if (!$user) {
                $this->sendJson(['ok' => false, 'error' => 'User not found.'], 404);
            }

            $orderDAO = new OrderDAO();
            $this->sendJson([
                'ok'     => true,
                'user'   => [
                    'id'        => (int) $user->getId(),
                    'name'      => (string) $user->getName(),
                    'last_name' => (string) $user->getLastName(),
                    'email'     => (string) $user->getEmail(),
                    'rol'       => (string) $user->getRol(),
                ],
                'orders' => $orderDAO->getAllOrdersJson($userId),
            ], 200);
        }

        $this->sendJson([
            'ok'    => true,
            'users' => $userDAO->getAllUsersJson(),
        ], 200);
    }
}
?>