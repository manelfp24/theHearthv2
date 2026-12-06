<?php
// DAO para gestionar las consultas de pedidos en la bbdd
include_once 'config/dataBase.php';
include_once 'models/Order.php';

class OrderDAO
{

    // guardamos la conexión con la bbdd en una propiedad para reutilizarla en el DAO
    private $db;

    public function __construct()
    {
        $this->db = DataBase::connect();
    }

    // buscamos el ultimo pedido de un usuario y devuelve un objeto Order o null si no tiene pedidos
    public function getLastOrderByUserId(int $userId): ?Order
    {
        // Consultamos el pedido más reciente del usuario ordenando por fecha y por ID
        $sqlOrder = "SELECT id, user_id, status, order_date, subtotal, discount, total, payment_method, payment_status
                     FROM orders
                     WHERE user_id = ?
                     ORDER BY order_date DESC, id DESC
                     LIMIT 1";

        $stmtOrder = $this->db->prepare($sqlOrder);
        // si prepare() falla por algún error de consulta o conexión devolvemos null
        if (!$stmtOrder) {
            return null;
        }

        // vinculamos el ID del usuario como integer, ejecutamos y obtenemos el resultado
        $stmtOrder->bind_param("i", $userId);
        $stmtOrder->execute();
        $resultOrder = $stmtOrder->get_result();

        // guardamos la fila como array asociativo si existe, o null si no existe
        $orderRow = $resultOrder ? $resultOrder->fetch_assoc() : null;
        $stmtOrder->close();

        // si el usuario aún no ha realizado ningún pedido, devolvemos null
        if (!$orderRow) {
            return null;
        }

        // obtenemos las líneas de producto e ingredientes personalizados de este pedido
        $items = $this->getOrderItems((int) $orderRow['id']);

        // construimos y devolvemos la instancia de Order rellena con los datos del pedido y sus items
        return $this->buildOrder($orderRow, $items);
    }

    // buscamos todos los pedidos de un usuario (del más reciente al más antiguo) para el historial del perfil
    public function getOrdersByUserId(int $userId): array
    {
        $sqlOrders = "SELECT id, user_id, status, order_date, subtotal, discount, total, payment_method, payment_status
                      FROM orders
                      WHERE user_id = ?
                      ORDER BY order_date DESC, id DESC";

        $stmtOrders = $this->db->prepare($sqlOrders);
        // si prepare() falla devolvemos un array vacío
        if (!$stmtOrders) {
            return [];
        }

        // vinculamos el ID del usuario, ejecutamos y volcamos todas las filas antes de cerrar la consulta
        $stmtOrders->bind_param("i", $userId);
        $stmtOrders->execute();
        $resultOrders = $stmtOrders->get_result();
        //volcamos todas las filas en un array de golpec on fetch_all para poder cerrar $stmtOrders
        // antes de entraral foreach para que MySQLi no dé error al enviar nuevas consultas como getOrderItems 
        //mientras esta consulta sigue abierta.
        $orderRows = $resultOrders ? $resultOrders->fetch_all(MYSQLI_ASSOC) : [];
        $stmtOrders->close();

        $orders = [];

        // recorremos cada pedido para cargar sus productos e ingredientes y construir el objeto Order
        foreach ($orderRows as $orderRow) {
            $items = $this->getOrderItems((int) $orderRow['id']);
            $orders[] = $this->buildOrder($orderRow, $items);
        }

        return $orders;
    }

    // método auxiliar privado para obtener los productos y modificaciones de ingredientes de un pedido concreto
    private function getOrderItems(int $orderId): array
    {
        // sacamos las líneas de producto asociadas a este pedido en order_detail
        $sqlDetails = "SELECT id, order_id, product_id, product_name, unit_price, amount, subtotal
                       FROM order_detail
                       WHERE order_id = ?
                       ORDER BY id ASC";

        $stmtDetails = $this->db->prepare($sqlDetails);
        if (!$stmtDetails) {
            return [];
        }

        // vinculamos el ID del pedido ("i"), ejecutamos y guardamos todas las filas en memoria
        $stmtDetails->bind_param("i", $orderId);
        $stmtDetails->execute();
        $resultDetails = $stmtDetails->get_result();

        // guardamos todas las filas en memoria con fetch_all y cerramos $stmtDetails antes del foreach
        // para poder ejecutar la consulta de ingredientes dentro del bucle sin solapar consultas en MySQLi.
        $detailRows = $resultDetails ? $resultDetails->fetch_all(MYSQLI_ASSOC) : [];
        $stmtDetails->close();

        // si el pedido no tiene líneas de detalle devolvemos array vacío directamente
        if (empty($detailRows)) {
            return [];
        }

        // consultamos para obtener los ingredientes añadidos o quitados por línea de pedido
        $sqlIngredients = "SELECT id, order_detail_id, ingredient_id, ingredient_name, extra_price, action
                           FROM order_detail_ingredient
                           WHERE order_detail_id = ? AND action IN ('added', 'removed')
                           ORDER BY id ASC";

        $stmtIngredients = $this->db->prepare($sqlIngredients);
        if (!$stmtIngredients) {
            return [];
        }

        // Array donde guardamos cada producto del pedido con sus listas 'added' y 'removed'
        $items = [];

        foreach ($detailRows as $detailRow) {
            $detailId = (int) $detailRow['id'];

            // Consultamos los ingredientes personalizados de esta línea concreta
            $stmtIngredients->bind_param("i", $detailId);
            $stmtIngredients->execute();
            $resultIngredients = $stmtIngredients->get_result();

            $added   = [];
            $removed = [];

            if ($resultIngredients) {
                while ($ingRow = $resultIngredients->fetch_assoc()) {
                    $ingData = [
                        'ingredient_id'   => isset($ingRow['ingredient_id']) ? (int) $ingRow['ingredient_id'] : null,
                        'ingredient_name' => (string) $ingRow['ingredient_name'],
                        'extra_price'     => round((float) $ingRow['extra_price'], 2),
                        'action'          => (string) $ingRow['action'],
                    ];

                    // Clasificamos según el tipo de modificación para mostrarlo claro en la vista
                    if ($ingData['action'] === 'added') {
                        $added[] = $ingData;
                    } elseif ($ingData['action'] === 'removed') {
                        $removed[] = $ingData;
                    }
                }
            }

            $items[] = [
                'detail_id'    => $detailId,
                'product_id'   => isset($detailRow['product_id']) ? (int) $detailRow['product_id'] : null,
                'product_name' => (string) $detailRow['product_name'],
                'unit_price'   => round((float) $detailRow['unit_price'], 2),
                'amount'       => (int) $detailRow['amount'],
                'subtotal'     => round((float) $detailRow['subtotal'], 2),
                'added'        => $added,
                'removed'      => $removed,
            ];
        }

        // cerramos la consulta de ingredientes
        $stmtIngredients->close();

        return $items;
    }

    // convertimos la fila asociativa de orders y el array de ítems en una instancia de Order
    private function buildOrder(array $row, array $items): Order
    {
        $order = new Order();
        $order->setId((int) $row['id']);
        $order->setUserId((int) $row['user_id']);
        $order->setStatus((string) $row['status']);
        $order->setOrderDate((string) $row['order_date']);
        $order->setSubtotal(round((float) $row['subtotal'], 2));
        $order->setDiscount(round((float) $row['discount'], 2));
        $order->setTotal(round((float) $row['total'], 2));
        $order->setPaymentMethod((string) $row['payment_method']);
        $order->setPaymentStatus((string) $row['payment_status']);
        $order->setItems($items);

        return $order;
    }

    // Listamos todos los pedidos (o los de un user_id concreto) en formato array asociativo para el JSON del panel admin
    public function getAllOrdersJson(?int $userId = null): array
    {
        $sql = "SELECT o.id, o.user_id, o.status, o.order_date, o.subtotal, o.discount, o.total,
                       o.payment_method, o.payment_status,
                       u.name AS customer_name, u.last_name AS customer_last_name, u.email AS customer_email
                FROM orders o
                INNER JOIN users u ON o.user_id = u.id";

        // Si nos pasan un userId (ej: historial de pedidos desde la pestaña de usuarios), filtramos por ese cliente
        if ($userId !== null && $userId > 0) {
            $sql .= " WHERE o.user_id = ?";
        }

        $sql .= " ORDER BY o.order_date DESC, o.id DESC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($userId !== null && $userId > 0) {
            $stmt->bind_param("i", $userId);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        // Volcamos todas las filas en memoria y cerramos $stmt antes del foreach para no solapar consultas SQL
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        $orders = [];
        foreach ($rows as $row) {
            $orderId  = (int) $row['id'];
            $items    = $this->getOrderItems($orderId);
            $orders[] = $this->formatOrderJson($row, $items);
        }

        return $orders;
    }

    // Obtenemos un único pedido por ID en formato array asociativo (para devolverlo actualizado tras un PUT)
    public function getOrderByIdJson(int $orderId): ?array
    {
        $sql = "SELECT o.id, o.user_id, o.status, o.order_date, o.subtotal, o.discount, o.total,
                       o.payment_method, o.payment_status,
                       u.name AS customer_name, u.last_name AS customer_last_name, u.email AS customer_email
                FROM orders o
                INNER JOIN users u ON o.user_id = u.id
                WHERE o.id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $orderId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row    = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            return null;
        }

        $items = $this->getOrderItems($orderId);
        return $this->formatOrderJson($row, $items);
    }

    // actualizamos estado, estado de pago, el descuento y/o el precio final manual
    public function updateOrderHeader(
        int $orderId,
        string $status,
        string $paymentStatus,
        ?float $customTotal = null,
        ?float $discount = null
    ): bool {
        // preparamos de forma dinamica las columnas a actualizar según si llegan discount y/o total
        $fields = ["status = ?", "payment_status = ?"];
        $types  = "ss";
        $params = [$status, $paymentStatus];

        if ($discount !== null) {
            $fields[] = "discount = ?";
            $types   .= "d";
            $params[] = round(max(0.0, $discount), 2);
        }

        if ($customTotal !== null) {
            $fields[] = "total = ?";
            $types   .= "d";
            $params[] = round(max(0.0, $customTotal), 2);
        }

        $types   .= "i";
        $params[] = $orderId;

        $sql  = "UPDATE orders SET " . implode(", ", $fields) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        // El operador "..." desempaqueta el array $params como argumentos individuales para bind_param()
        $stmt->bind_param($types, ...$params);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    // Añadimos un producto a un pedido existente desde el panel admin y recalculamos subtotal y total
    public function addProductToOrder(int $orderId, int $productId, int $amount = 1): bool
    {
        if ($amount <= 0) {
            $amount = 1;
        }

        // Comprobamos que el producto exista en la BBDD para coger su nombre y precio oficial
        $stmtProd = $this->db->prepare("SELECT id, name, price FROM products WHERE id = ? LIMIT 1");
        if (!$stmtProd) {
            return false;
        }
        $stmtProd->bind_param("i", $productId);
        $stmtProd->execute();
        $prodRow = $stmtProd->get_result()->fetch_assoc();
        $stmtProd->close();

        if (!$prodRow) {
            return false;
        }

        $this->db->begin_transaction();

        try {
            $prodName     = (string) $prodRow['name'];
            $unitPrice    = round((float) $prodRow['price'], 2);
            $lineSubtotal = round($unitPrice * $amount, 2);

            // Insertamos la nueva línea en order_detail
            $stmtInsert = $this->db->prepare(
                "INSERT INTO order_detail (order_id, product_id, product_name, unit_price, amount, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmtInsert->bind_param("iisdid", $orderId, $productId, $prodName, $unitPrice, $amount, $lineSubtotal);
            $stmtInsert->execute();
            $stmtInsert->close();

            // Recalculamos el subtotal y total del pedido en `orders`
            $this->recalculateOrderTotals($orderId);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollback(); //si algo falla, rollback hace que la bbdd vuela a estar como antes
            return false;
        }
    }

    // Eliminamos una línea de producto de un pedido existente y recalculamos el precio final
    public function removeDetailFromOrder(int $orderId, int $orderDetailId): bool
    {
        // Verificamos primero que esa línea de detalle pertenezca realmente a este pedido
        $stmtCheck = $this->db->prepare(
            "SELECT id FROM order_detail WHERE id = ? AND order_id = ? LIMIT 1"
        );
        if (!$stmtCheck) {
            return false;
        }
        $stmtCheck->bind_param("ii", $orderDetailId, $orderId);
        $stmtCheck->execute();
        $exists = $stmtCheck->get_result()->fetch_assoc();
        $stmtCheck->close();

        if (!$exists) {
            return false;
        }

        $this->db->begin_transaction();

        try {
            // PRIMERO borramos sus ingredientes en order_detail_ingredient porque
            // la foreign key de la bbdd no tiene ON DELETE CASCADE y daría error si borrásemos directo.
            $stmtDelIng = $this->db->prepare("DELETE FROM order_detail_ingredient WHERE order_detail_id = ?");
            $stmtDelIng->bind_param("i", $orderDetailId);
            $stmtDelIng->execute();
            $stmtDelIng->close();

            // una vez hecho eso ya podemos borrar la línea de producto en order_detail
            $stmtDelDet = $this->db->prepare("DELETE FROM order_detail WHERE id = ? AND order_id = ?");
            $stmtDelDet->bind_param("ii", $orderDetailId, $orderId);
            $stmtDelDet->execute();
            $stmtDelDet->close();

            // ahora recalculamos el subtotal y el total final en `orders`
            $this->recalculateOrderTotals($orderId);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollback(); //si algo falla, rollback hace que la bbdd vuela a estar como antes
            return false;
        }
    }

    // Método auxiliar privado para recalcular subtotal, descuento (sin pasarse del subtotal) y total con impuestos
    private function recalculateOrderTotals(int $orderId): void
    {
        // Sumamos todas las líneas actuales de order_detail para este pedido
        $stmtSum = $this->db->prepare("SELECT COALESCE(SUM(subtotal), 0) AS new_subtotal FROM order_detail WHERE order_id = ?");
        $stmtSum->bind_param("i", $orderId);
        $stmtSum->execute();
        $sumRow      = $stmtSum->get_result()->fetch_assoc();
        $newSubtotal = round((float) ($sumRow['new_subtotal'] ?? 0), 2);
        $stmtSum->close();

        // Leemos el descuento actual del pedido para mantenerlo (limitado al nuevo subtotal)
        $stmtOrd = $this->db->prepare("SELECT discount FROM orders WHERE id = ? LIMIT 1");
        $stmtOrd->bind_param("i", $orderId);
        $stmtOrd->execute();
        $ordRow   = $stmtOrd->get_result()->fetch_assoc();
        $discount = round((float) ($ordRow['discount'] ?? 0), 2);
        $stmtOrd->close();

        $effectiveDiscount = min($discount, $newSubtotal);
        $taxableSubtotal   = round(max(0.0, $newSubtotal - $effectiveDiscount), 2);
        $taxRate           = defined('SALES_TAX_RATE') ? (float) SALES_TAX_RATE : 0.08875;
        $taxAmount         = round($taxableSubtotal * $taxRate, 2);
        $newTotal          = round($taxableSubtotal + $taxAmount, 2);

        $stmtUpd = $this->db->prepare("UPDATE orders SET subtotal = ?, discount = ?, total = ? WHERE id = ?");
        $stmtUpd->bind_param("dddi", $newSubtotal, $effectiveDiscount, $newTotal, $orderId);
        $stmtUpd->execute();
        $stmtUpd->close();
    }

    // Formateamos un pedido y sus líneas en un array asociativo tipado listo para json_encode()
    private function formatOrderJson(array $row, array $items): array
    {
        return [
            'id'                 => (int) $row['id'],
            'user_id'            => (int) $row['user_id'],
            'customer_name'      => (string) ($row['customer_name'] ?? ''),
            'customer_last_name' => (string) ($row['customer_last_name'] ?? ''),
            'customer_email'     => (string) ($row['customer_email'] ?? ''),
            'status'             => (string) $row['status'],
            'order_date'         => (string) $row['order_date'],
            'subtotal'           => round((float) $row['subtotal'], 2),
            'discount'           => round((float) $row['discount'], 2),
            'total'              => round((float) $row['total'], 2),
            'payment_method'     => (string) $row['payment_method'],
            'payment_status'     => (string) $row['payment_status'],
            'items'              => $items,
        ];
    }
}
