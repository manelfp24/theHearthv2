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
}
