<?php

include_once 'models/ProductDAO.php';
include_once 'models/Food.php';
include_once 'models/Drink.php';

class CartController
{

    // 
    public function __construct()
    {

        //comprobamos si existe un array car, si ni existe creamos uno vacío
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    // calculamos el subtotal, sales tax (8.875%) y total de las unidades actuales del carrito
    private function calculateTotals(): array
    {

        //iniciamos la variable subtotal a 0
        $subtotal = 0.0;

        //recorremos el array del carrito y sumamos los datos de la clave unit_price en float
        foreach ($_SESSION['cart'] as $item) {
            $subtotal += (float) ($item['unit_price'] ?? 0);
        }

        //redondeamos el float de $subtotal a 2 decimales
        $subtotal = round($subtotal, 2);
        $taxRate = defined('SALES_TAX_RATE') ? (float) SALES_TAX_RATE : 0.08875; //ponemos condicional por si la constante no va
        $taxAmount = round($subtotal * $taxRate, 2); //calculamos los impuestos
        $finalTotal = round($subtotal + $taxAmount, 2); //le sumamos los impuestos al subtotal para obtener el precio final

        //devolvemos un array asociativo con el precio, impuestos y su suma
        return [
            'subtotal'    => $subtotal,
            'tax_amount'  => $taxAmount,
            'final_total' => $finalTotal,
        ];
    }

    // mostramos la vista del carrito con los ítems y el desglose de precios e impuestos
    public function index()
    {

        //guardamos $_SESSION['cart'] en $cartItems para tenerlos disponible en la vista
        $cartItems = $_SESSION['cart'];
        $totals = $this->calculateTotals(); //usamos la funcion anterior para calcular los totales

        //preparamos las variables para la vista
        $cartSubtotal = $totals['subtotal'];
        $taxAmount = $totals['tax_amount'];
        $finalTotal = $totals['final_total'];

        //cargamos la vista
        $view = 'views/cart/index.php';
        require_once 'views/main.php';
    }

    // añadimos 1 o varias unidades separadas al carrito según la cantidad indicada
    public function add()
    {

        //buscamos que haya id y que este sea numérico, sino asignamos un 0
        $productId = (isset($_POST['id']) && ctype_digit((string) $_POST['id'])) ? (int) $_POST['id'] : 0;

        //comprobamos que la cantidad sea 1, si de algún modo es más de 1, la ponemos a 1
        $rawQty = $_POST['qty'] ?? 1;
        $quantity = filter_var($rawQty, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50]]);
        if ($quantity === false) {
            $quantity = 1;
        }

        //si el product ID es 0 o menos, volvemos a productos y cortamos la ejecución
        if ($productId <= 0) {
            header('Location: ' . BASE_URL . 'index.php?controller=Product');
            exit;
        }

        //Comprobamos si el producto existe y si está activo
        $product = ProductDAO::getById($productId);
        if ($product === null || (int) $product->getActive() !== 1) {
            //si no es así, devolvemos a la carta y cortamos el codigo
            header('Location: ' . BASE_URL . 'index.php?controller=Product');
            exit;
        }

        //leemos el precio base desde la bbdd y lo convertimos en float
        $basePrice = (float) $product->getBasePrice();
        $extras_total = 0.0;

        // hacemos un bucle para crear cada unidad por separado y poder editar ingredientes individualmente
        //Ejemplo: que aparezcan dos unidades de Hamburguesa por 10€ cada una en vez de "Hamburguesa x2 -> 20€"
        for ($i = 0; $i < $quantity; $i++) {

            //en cada entrada del bucle se crea un ID unico para ese item especifico
            $itemId = uniqid('cart_', true);

            $_SESSION['cart'][$itemId] = [
                'item_id'      => $itemId,
                'product_id'   => (int) $product->getProductId(),
                'name'         => $product->getName(),
                'description'  => $product->getDescription(),
                'image'        => $product->getImage(),
                'category_id'  => (int) $product->getCategoryId(),
                'product_type' => $product->getProductType(),
                'base_price'   => $basePrice,
                'extras_total' => $extras_total,
                'unit_price'   => $basePrice + $extras_total, //igual a base price hasta que se le añadan extras
                'ingredients'  => [
                    'included' => [],
                    'added'    => [],
                    'removed'  => [],
                ],
            ];
        }

        // obtenemos el tipo/categoría del producto para volver a su sección en la carta
        $section = trim((string) ($product->getProductType() ?? ''));
        $allowedSections = ['Meats', 'Seafood', 'Sides', 'Beverages', 'Wines', 'Spirits', 'Desserts'];
        $anchor = in_array($section, $allowedSections, true) ? '#section-' . $section : '';

        header('Location: ' . BASE_URL . 'index.php?controller=Product' . $anchor);
        exit;
    }

    // Elimina una unidad concreta del carrito usando su item_id único
    public function remove()
    {

        //buscamos el el ID de se producto especifico
        $itemId = $_POST['item_id'] ?? '';

        //si se encuentra lo borramos
        if ($itemId !== '' && isset($_SESSION['cart'][$itemId])) {
            unset($_SESSION['cart'][$itemId]);
        }

        //redirigimos al carrito para que se recargue
        header('Location: ' . BASE_URL . 'index.php?controller=Cart');
        exit;
    }

    public function checkout()
    {

        //evitamos entrar al carrito si este está vacío
        if (empty($_SESSION['cart'])) {
            header('Location: ' . BASE_URL . 'index.php?controller=Cart');
            exit;
        }

        //si no está registrado con sesión iniciada evitamos que vaya al checkout y redirigimos al login
        if (empty($_SESSION['user_id'])) {
            $_SESSION['redirect_after_login'] = 'index.php?controller=Cart&action=checkout';
            header('Location: ' . BASE_URL . 'index.php?controller=User&action=login');
            exit;
        }

        $cartItems = $_SESSION['cart']; //recogemos los productos
        $totals = $this->calculateTotals(); //calculamos los totales

        //dejamos creadas las variables para la vista
        $cartSubtotal = $totals['subtotal'];
        $taxAmount = $totals['tax_amount'];
        $finalTotal = $totals['final_total'];

        //cargamos la vista
        $view = 'views/cart/checkout.php';
        require_once 'views/main.php';
    }

    public function confirm()
    {

        //
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'index.php?controller=Cart&action=checkout');
            exit;
        }

        //miramos que el carrito no esté vacío
        if (empty($_SESSION['cart'])) {
            header('Location: ' . BASE_URL . 'index.php?controller=Cart');
            exit;
        }

        //comprueba que la sesión esté iniciada
        if (empty($_SESSION['user_id'])) {
            $_SESSION['redirect_after_login'] = 'index.php?controller=Cart&action=checkout';
            header('Location: ' . BASE_URL . 'index.php?controller=User&action=login');
            exit;
        }

        //conseguimos el ID del usuario que ha iniciado sesion
        $userId = (int) $_SESSION['user_id'];
        //nos aseguramos que el metodo de pago sea card o cash, siendo card el predeterminado
        $paymentMethod = $_POST['payment_method'] ?? 'card';
        if (!in_array($paymentMethod, ['card', 'cash'], true)) {
            $paymentMethod = 'card';
        }

        //preparamos los totales, subtotales, etc
        $totals = $this->calculateTotals();
        $subtotal = $totals['subtotal'];
        $discount = 0.00; // Por ahora 0.00 hasta integrar ofertas/cupones en la confirmación
        $finalTotalWithTax = $totals['final_total'];

        $db = DataBase::connect(); //nos conectamos a la bbdd
        $db->begin_transaction();  //iniciamos transaccion para poder commit o rollback

        try {

            //insertamos el pedido en la bbdd
            $stmtOrder = $db->prepare(
                "INSERT INTO orders (user_id, status, subtotal, discount, total, payment_method, payment_status)
            VALUES (?, 'pending', ?, ?, ?, ?, 'pending')"
            );

            //vinculamos tipo de variable
            $stmtOrder->bind_param(
                "iddds",
                $userId,
                $subtotal,
                $discount,
                $finalTotalWithTax,
                $paymentMethod
            );
            $stmtOrder->execute();

            //obtenemos el ID de autoincremento que mysql le ha dado a esta fila de la tabla orders
            $orderId = (int) $db->insert_id;
            $stmtOrder->close();

            //insertamos en la tabla order_detail una fila por cada unidad del carrito (amount siempre 1)
            $stmtDetail = $db->prepare(
                "INSERT INTO order_detail (order_id, product_id, product_name, unit_price, amount, subtotal)
            VALUES (?, ?, ?, ?, 1, ?)"
            );

            //recorre cada unidad del carrito
            foreach ($_SESSION['cart'] as $item) {
                $productId   = (int) ($item['product_id'] ?? 0); //coge el product id 
                $productName = (string) ($item['name'] ?? ''); //product name
                $unitPrice   = round((float) ($item['unit_price'] ?? 0), 2); //precio unitario en float redondeado a 0
                $subtotalLine = $unitPrice; //el subtotal va ligado al precio unitario

                $stmtDetail->bind_param(
                    "iisdd",
                    $orderId,
                    $productId,
                    $productName,
                    $unitPrice,
                    $subtotalLine
                );
                $stmtDetail->execute(); //ejecuta

                $orderDetailId = (int) $db->insert_id; //obtenemos el id generado por autoincremnto

                $stmtIng = $db->prepare(
                    "INSERT INTO order_detail_ingredient (order_detail_id, ingredient_id, ingredient_name, extra_price, action)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $ingredientsByAction = $item['ingredients'] ?? [];

                //recorre las tres acciones disponibles 
                foreach (['included', 'added', 'removed'] as $action) {
                    //se salta las que puedan venir vacias
                    if (empty($ingredientsByAction[$action]) || !is_array($ingredientsByAction[$action])) {
                        continue;
                    }

                    foreach ($ingredientsByAction[$action] as $ing) {
                        $ingId      = (isset($ing['id']) && ctype_digit((string) $ing['id'])) ? (int) $ing['id'] : 0;
                        $ingName    = (string) ($ing['name'] ?? '');
                        $rawExtra   = (float) ($ing['extra_price'] ?? 0.00); //convierte el precio extra a float
                        $extraPrice = ($action === 'added') ? round($rawExtra, 2) : 0.00; //si la action == added, lo cuenta, sino = 0

                        if ($ingName === '') {
                            continue;
                        }

                        $stmtIng->bind_param(
                            "iisds",
                            $orderDetailId,
                            $ingId,
                            $ingName,
                            $extraPrice,
                            $action
                        );
                        $stmtIng->execute();
                    }
                }
            }
            $stmtDetail->close();
            if (isset($stmtIng)) {
                $stmtIng->close();
            }

            $db->commit();

            unset($_SESSION['cart']);
            $_SESSION['last_order_id'] = $orderId;

            header('Location: ' . BASE_URL . 'index.php?controller=Cart&action=success&order_id=' . $orderId);
            exit;
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof mysqli) {
                $db->rollback();
            }
            $_SESSION['checkout_error'] = 'No se ha podido procesar el pedido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . 'index.php?controller=Cart&action=checkout');
            exit;
        }
    }

    //muestra la vitsa de success.php
    public function success(){

        $view = 'views/cart/success.php';
        require_once 'views/main.php';
    }
}
