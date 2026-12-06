<?php

include_once 'models/ProductDAO.php';
include_once 'models/Food.php';
include_once 'models/Drink.php';
include_once 'models/OfferDAO.php';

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

    // calculamos el subtotal, descuentos por ofertas activas, sales tax (8.875%) y total final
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

        // consultamos las ofertas aplicables y el posible código promocional guardado en sesión
        $offerDAO    = new OfferDAO();
        $promoCode   = $_SESSION['promo_code'] ?? null;
        $offerResult = $offerDAO->calculateCartDiscounts($_SESSION['cart'], $promoCode);

        // limitamos el descuento como máximo al subtotal del carrito para evitar importes negativos
        $discount        = min($subtotal, round((float) ($offerResult['discount'] ?? 0.0), 2));
        $taxableSubtotal = round(max(0.0, $subtotal - $discount), 2);

        $taxRate    = defined('SALES_TAX_RATE') ? (float) SALES_TAX_RATE : 0.08875; //ponemos condicional por si la constante no va
        $taxAmount  = round($taxableSubtotal * $taxRate, 2); //calculamos los impuestos sobre el subtotal ya descontado
        $finalTotal = round($taxableSubtotal + $taxAmount, 2); //sumamos los impuestos para obtener el total final

        //devolvemos un array asociativo con subtotal, descuento, impuestos, total y detalle de ofertas
        return [
            'subtotal'       => $subtotal,
            'discount'       => $discount,
            'tax_amount'     => $taxAmount,
            'final_total'    => $finalTotal,
            'applied_offers' => $offerResult['applied_offers'] ?? [],
            'promo_notice'   => $offerResult['promo_notice'] ?? null,
        ];
    }

    // mostramos la vista del carrito con los ítems y el desglose de precios e impuestos
    public function index()
    {

        //guardamos $_SESSION['cart'] en $cartItems para tenerlos disponible en la vista
        $cartItems = $_SESSION['cart'];
        $totals = $this->calculateTotals(); //usamos la funcion anterior para calcular los totales

        //preparamos las variables para la vista e incluimos descuentos, ofertas aplicadas y avisos del código
        $cartSubtotal = $totals['subtotal'];
        $cartDiscount     = $totals['discount'];
        $taxAmount = $totals['tax_amount'];
        $finalTotal = $totals['final_total'];
        $appliedOffers    = $totals['applied_offers'];
        $promoNotice      = $totals['promo_notice'];
        $appliedPromoCode = $_SESSION['promo_code'] ?? '';
        $promoError       = $_SESSION['cart_promo_error'] ?? null;
        unset($_SESSION['cart_promo_error']);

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

        //dejamos creadas las variables para la vista incluyendo el descuento y las ofertas aplicadas
        $cartSubtotal = $totals['subtotal'];
        $cartDiscount  = $totals['discount'];
        $taxAmount = $totals['tax_amount'];
        $finalTotal = $totals['final_total'];
        $appliedOffers = $totals['applied_offers'];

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
        $discount = $totals['discount'];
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
                        $ingId = (isset($ing['id']) && ctype_digit((string) $ing['id']) && (int) $ing['id'] > 0)
                            ? (int) $ing['id']
                            : null;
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

            // limpiamos el carrito y el posible código promocional usado en este pedido
            unset($_SESSION['cart'], $_SESSION['promo_code'], $_SESSION['cart_promo_error']);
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
    public function success()
    {

        $view = 'views/cart/success.php';
        require_once 'views/main.php';
    }

    // función para abrir la vista para editar/personalizar los ingredientes de un producto (desde la carta o desde el carrito)
    public function customize(){

        // recogemos el ID de un ítem ya existente en el carrito
        $itemId    = trim((string) ($_REQUEST['item_id'] ?? ''));
        // Recogemos el ID de producto, si no es numérico válido, le ponemos 0
        $productId = (isset($_REQUEST['product_id']) && ctype_digit((string) $_REQUEST['product_id']))
            ? (int) $_REQUEST['product_id']
            : 0;
        // indicamos donde volvemos después guardar/cancelar la edición de un producto ('cart' o 'menu')
        $returnTo  = ($_REQUEST['return_to'] ?? '') === 'cart' ? 'cart' : 'menu';

        // OPCIÓN 1: Venimos desde el carrito a editar una unidad existente
        //si itedId ya existe
        if ($itemId !== '' && isset($_SESSION['cart'][$itemId])) {
            // Recuperamos los datos actuales de esa unidad concreta del carrito
            $cartItem  = $_SESSION['cart'][$itemId];
            // obtenemos el ID del producto para consultar luego sus ingredientes disponibles
            $productId = (int) ($cartItem['product_id'] ?? 0);
            // Marcamos que al terminar debe volver a la vista del carrito
            $returnTo  = 'cart';
        } else {
            // OPCIÓN 2: Venimos desde la carta con "Custom Order"

            //si el productid es 0 por algun error devolvemos a la carta
            if ($productId <= 0) {
                header('Location: ' . BASE_URL . 'index.php?controller=Product');
                exit;
            }

            //Comprobamos que el producto exista en BBDD y esté activo antes de permitir personalizarlo
            $product = ProductDAO::getById($productId);
            if ($product === null || (int) $product->getActive() !== 1) {
                header('Location: ' . BASE_URL . 'index.php?controller=Product');
                exit;
            }

            // obtenemos el precio base y generamos un ID único para esta unidad individual en el carrito
            $basePrice = (float) $product->getBasePrice();
            $itemId    = uniqid('cart_', true);

            // Preparamos los ingredientes incluidos por defecto según la tabla product_ingredient
            $defaultIncluded = [];
            foreach (ProductDAO::getIngredientsByProductId($productId) as $ing) {
                if ($ing['included']) {
                    $defaultIncluded[] = [
                        'id'          => $ing['id'],
                        'name'        => $ing['name'],
                        'extra_price' => 0.00,
                    ];
                }
            }
            
            // creamos la unidad en $_SESSION['cart'] para poder editarla y guardarla en saveCustom()
            $_SESSION['cart'][$itemId] = [
                'item_id'      => $itemId,
                'product_id'   => (int) $product->getProductId(),
                'name'         => $product->getName(),
                'description'  => $product->getDescription(),
                'image'        => $product->getImage(),
                'category_id'  => (int) $product->getCategoryId(),
                'product_type' => $product->getProductType(),
                'base_price'   => $basePrice,
                'extras_total' => 0.0,
                'unit_price'   => $basePrice,
                'ingredients'  => [
                    'included' => $defaultIncluded,
                    'added'    => [],
                    'removed'  => [],
                ],
            ];

            // guardamos referencia del ítem y marcamos que al terminar debe llevarnos a la carta
            $cartItem = $_SESSION['cart'][$itemId];
            $returnTo = 'menu';
        }

        // Consultamos todos los ingredientes asociados a este producto (incluidos por defecto y extras)
        $productIngredients = ProductDAO::getIngredientsByProductId($productId);

        // cogemos los ingredientes ya guardados en la unidad para reflejar su estado actual en la vista
        $currentIng = $cartItem['ingredients'] ?? ['included' => [], 'added' => [], 'removed' => []];

        // sacamos solo los IDs de added y removed para saber que checkboxes marcar o desmarcar
        $removedIds = array_map(fn($x) => (int) ($x['id'] ?? 0), $currentIng['removed'] ?? []);
        $addedIds   = array_map(fn($x) => (int) ($x['id'] ?? 0), $currentIng['added'] ?? []);

        // cargamos la vista de personalización
        $view = 'views/cart/customize.php';
        require_once 'views/main.php';
    }

    // función para guardar la personalización de ingredientes y 
    //luego redirige a la carta o al carrito según el origen
    public function saveCustom(){

        // solo aceptamos envios por POST para guardar cambios en la sesión
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'index.php?controller=Product');
            exit;
        }

        //recogemos el ID de la unidad en el carrito y el destino de vuelta ('cart' o 'menu')
        $itemId   = trim((string) ($_POST['item_id'] ?? ''));
        $returnTo = ($_POST['return_to'] ?? 'menu') === 'cart' ? 'cart' : 'menu';

        // Si no hay item_id válido o la unidad ya no existe en el carrito, redirigimos de forma segura
        if ($itemId === '' || !isset($_SESSION['cart'][$itemId])) {
            $fallback = $returnTo === 'cart'
                ? BASE_URL . 'index.php?controller=Cart'
                : BASE_URL . 'index.php?controller=Product';
            header('Location: ' . $fallback);
            exit;
        }

        // guardamos los datos actuales de la unidad y el ID del producto al que pertenece
        $cartItem  = $_SESSION['cart'][$itemId];
        $productId = (int) ($cartItem['product_id'] ?? 0);

        // miramos los ingredientes en la bbdd para validar los IDs, nombres y precios extra
        $productIngredient   = ProductDAO::getIngredientsByProductId($productId);

        //convertimos a numero los IDs de ingredientes incluidos que siguen marcados y los extras marcados
        $keptIncludedIds = array_map('intval', $_POST['included_ids'] ?? []);
        $addedExtraIds   = array_map('intval', $_POST['added_ids'] ?? []);

        //iniciamos las listas finales de ingredientes y el acumulado del coste de extras
        $includedList = [];
        $removedList  = [];
        $addedList    = [];
        $extrasTotal  = 0.0;

        //recorremos el catálogo oficial del producto para clasificar cada ingrediente según lo elegido
        foreach ($productIngredient as $ing) {
            $ingId    = (int) $ing['id'];
            $ingName  = (string) $ing['name'];
            $ingExtra = round((float) $ing['extra_price'], 2);

            if ($ing['included']) {
                //ingrediente base del plato -> si está marcado se queda en included, si se desmarca pasa a removed
                if (in_array($ingId, $keptIncludedIds, true)) {
                    $includedList[] = [
                        'id'          => $ingId,
                        'name'        => $ingName,
                        'extra_price' => 0.00,
                    ];
                } else {
                    $removedList[] = [
                        'id'          => $ingId,
                        'name'        => $ingName,
                        'extra_price' => 0.00,
                    ];
                }
            } else {
                //ingrediente extra -> si se marcó, se añade a added y se suma su precio extra al acumulado
                if (in_array($ingId, $addedExtraIds, true)) {
                    $addedList[] = [
                        'id'          => $ingId,
                        'name'        => $ingName,
                        'extra_price' => $ingExtra,
                    ];
                    $extrasTotal += $ingExtra;
                }
            }
        }

        ///redondeamos el total de extras y recuperamos el precio base de la unidad
        $extrasTotal = round($extrasTotal, 2);
        $basePrice   = round((float) ($cartItem['base_price'] ?? 0), 2);

        //nos guardamos la configuración final de ingredientes y recalculamos precios de la unidad
        $_SESSION['cart'][$itemId]['ingredients'] = [
            'included' => $includedList,
            'added'    => $addedList,
            'removed'  => $removedList,
        ];
        $_SESSION['cart'][$itemId]['extras_total'] = $extrasTotal;
        $_SESSION['cart'][$itemId]['unit_price']   = round($basePrice + $extrasTotal, 2);

        //una vez añadido redirigimos al carrito o a la carta según desde donde habíamos
        //accedido a la personalización del producto
        if ($returnTo === 'cart') {
            header('Location: ' . BASE_URL . 'index.php?controller=Cart');
        } else {
            $section = trim((string) ($cartItem['product_type'] ?? ''));
            $allowedSections = ['Meats', 'Seafood', 'Sides', 'Beverages', 'Wines', 'Spirits', 'Desserts'];
            $anchor = in_array($section, $allowedSections, true) ? '#section-' . $section : '';
            header('Location: ' . BASE_URL . 'index.php?controller=Product' . $anchor);
        }
        exit;
    }

    // función para validar y guardar un código promocional en la sesión del carrito
    public function applyCode()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'index.php?controller=Cart');
            exit;
        }

        // si el carrito está vacío redirigimos directamente
        if (empty($_SESSION['cart'])) {
            header('Location: ' . BASE_URL . 'index.php?controller=Cart');
            exit;
        }

        $code = strtoupper(trim((string) ($_POST['promo_code'] ?? '')));

        // si el usuario envía el campo vacío, borramos cualquier código anterior y mostramos error
        if ($code === '') {
            unset($_SESSION['promo_code']);
            $_SESSION['cart_promo_error'] = 'Please enter a promo code.';
            header('Location: ' . BASE_URL . 'index.php?controller=Cart');
            exit;
        }

        // comprobamos en bbdd si el código existe, está activo y es válido para hoy
        $offerDAO  = new OfferDAO();
        $codeOffer = $offerDAO->findActiveCodeOffer($code);

        if (!$codeOffer) {
            unset($_SESSION['promo_code']);
            $_SESSION['cart_promo_error'] = 'Invalid or expired promo code.';
            header('Location: ' . BASE_URL . 'index.php?controller=Cart');
            exit;
        }

        // guardamos el código en sesión; calculateTotals() decidirá automáticamente si mejora las ofertas actuales
        $_SESSION['promo_code'] = strtoupper(trim((string) $codeOffer->getCode()));
        unset($_SESSION['cart_promo_error']);

        header('Location: ' . BASE_URL . 'index.php?controller=Cart');
        exit;
    }

    // método para quitar manualmente un código promocional guardado en la sesión
    public function removeCode()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            unset($_SESSION['promo_code'], $_SESSION['cart_promo_error']);
        }

        header('Location: ' . BASE_URL . 'index.php?controller=Cart');
        exit;
    }
}
