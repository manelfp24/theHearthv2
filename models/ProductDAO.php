<?php
include_once("config/dataBase.php");
include_once("models/Product.php");
include_once("models/Food.php");
include_once("models/Drink.php");

class ProductDAO
{
    //función para mostrar conseguir todos los productos de la tabla productos en la bbdd
    public static function getAll()
    {
        $con = DataBase::connect();
        // Hacemos una consulta SQL para buscar los productos que están disponibles (active = 1)
        // y le añadimos JOIN para saber su categoría y saber si es bebida o comida
        $stmt = $con->prepare("
            SELECT p.*, c.name as product_type 
            FROM products p 
            INNER JOIN categories c ON p.category_id = c.id 
            WHERE p.active = 1
        ");
        $stmt->execute(); //lanzamos la consulta a la bbdd
        $result = $stmt->get_result(); //nos devuelve el resultado

        //abrimos un array vacío donde guardaremos los resultados
        $products = [];
        //devuelve arrays asociativos con el bucle y fetch_assoc() y los mete en $products
        while ($row = $result->fetch_assoc()) {
            // Evaluamos el la categoría para instanciar la clase hija correspondiente
            $categoryType = strtolower($row['product_type']);
            $className = in_array($categoryType, ['beverages', 'wines', 'spirits']) ? 'Drink' : 'Food';

            //creamos un objeto del tipo Drink/Food según $className
            $product = new $className();
            //le metemos estas propiedades al objeto que acabamos de crear con los setters
            $product->setProductId($row['id']);
            $product->setCategoryId($row['category_id']);
            $product->setName($row['name']);
            $product->setDescription($row['description']);
            $product->setBasePrice((float)$row['price']);
            $product->setProductType($row['product_type']);
            $product->setImage($row['image']);
            $product->setActive($row['active']);

            //guardamos las propiedades de $product en el array $products
            $products[] = $product;
        }

        //cerramos la sentencia sql y cerramos la conexión a la bbdd
        $stmt->close();
        $con->close();

        //devolvemos el array completo tras el bucle
        return $products;
    }

    // Método para la API del panel admin que devuelve TODOS los productos (activos e inactivos) en arrays asociativos.
    // No devolvemos objetos Food/Drink aquí porque json_encode() ignora las propiedades protected y saldrían vacíos
    public static function getAllJson(): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("
            SELECT p.id, p.category_id, c.name AS category_name, p.name, p.description, p.price, p.image, p.active
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id
            ORDER BY p.id ASC
        ");
        $stmt->execute();
        $result = $stmt->get_result();

        $products = [];
        while ($row = $result->fetch_assoc()) {
            // Convertimos los números a int/float para que el JSON salga tipado correctamente para JavaScript
            $products[] = [
                'id'            => (int) $row['id'],
                'category_id'   => (int) $row['category_id'],
                'category_name' => (string) $row['category_name'],
                'name'          => (string) $row['name'],
                'description'   => (string) ($row['description'] ?? ''),
                'price'         => round((float) $row['price'], 2),
                'image'         => (string) ($row['image'] ?? ''),
                'active'        => (int) $row['active'],
            ];
        }

        $stmt->close();
        $con->close();

        return $products;
    }

    //función para conseguir un producto específico según su ID
    public static function getById($id)
    {
        $con = DataBase::connect();
        //buscamos lo mismo que antes pero en el where buscamos el ID del producto que queremos
        $stmt = $con->prepare("
            SELECT p.*, c.name as product_type 
            FROM products p 
            INNER JOIN categories c ON p.category_id = c.id 
            WHERE p.id = ?
        ");

        $stmt->bind_param("i", $id); //bindeamos $id
        $stmt->execute(); //lanzamos la consulta a la bbdd
        $result = $stmt->get_result(); //nos devuelve el resultado

        //lo dejamos en null porque solo necesitamos uno
        $product = null;
        //como solo necesitamos 1 producto, usamos if
        if ($row = $result->fetch_assoc()) {
            $categoryType = strtolower($row['product_type']);
            $className = in_array($categoryType, ['beverages', 'wines', 'spirits']) ? 'Drink' : 'Food';

            $product = new $className();
            $product->setProductId($row['id']);
            $product->setCategoryId($row['category_id']);
            $product->setName($row['name']);
            $product->setDescription($row['description']);
            $product->setBasePrice((float)$row['price']);
            $product->setProductType($row['product_type']);
            $product->setImage($row['image']);
            $product->setActive($row['active']);
        }

        //cerramos la sentencia sql y cerramos la conexión a la bbdd
        $stmt->close();
        $con->close();

        //si hay $product lo devuelve, sino null
        return $product ?: null;
    }

    //función para guardar un nuevo producto
    public static function store($product)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("INSERT INTO products (category_id, name, description, price, image, active) VALUES (?, ?, ?, ?, ?, 1)");

        $category_id = $product->getCategoryId();
        $name = $product->getName();
        $description = $product->getDescription();
        $price = $product->getBasePrice();
        $image = $product->getImage();

        $stmt->bind_param("issds", $category_id, $name, $description, $price, $image);
        $ok = $stmt->execute();

         // Si se ejecuta bien, guardamos el nuevo ID generado en el objeto $product
        if ($ok) {
            $product->setProductId((int) $con->insert_id);
        }

        $stmt->close();
        $con->close();

        return $ok;
    }

    //funcion para borrar un producto según su ID
    public static function destroy($id)
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $stmt->close();
        $con->close();
    }

    //cambiamos el estado de un producto de active true(1) a false(0) en la base de datos ya que realmente no los borraremos
    public static function toggleActive($id)
    {

        $con = DataBase::connect();
        //IF(active = 1, 0, 1) significa IF active = 1, pasa a ser 0, sino, pasa a ser 1
        $stmt = $con->prepare("UPDATE products SET active = IF(active = 1, 0, 1) WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        // como 1 siempre cambia a 0 y 0 a 1, affected_rows > 0 confirma que el ID existía
        $changed = $stmt->affected_rows > 0;

        $stmt->close();
        $con->close();

        return $changed;
    }

    // funcion para obtener los ingredientes activos asociados a un producto concreto
    public static function getIngredientsByProductId(int $productId): array{

        // abrimos la conexión a la base de datos
        $db = DataBase::connect();

        // consulta sql de los ingredientes relacionados con el producto en product_ingredient
        //y filtramos solo los ingredientes activos (ordenamos primero los incluidos)
        $sql = "SELECT i.id, i.name, i.extra_price, pi.included
            FROM product_ingredient pi
            INNER JOIN ingredients i ON pi.ingredient_id = i.id
            WHERE pi.product_id = ? AND i.active = 1
            ORDER BY pi.included DESC, i.name ASC";

        //preparmos la consulta y vinculamos $productId como entero ("i")
        $stmt = $db->prepare($sql);
        $stmt->bind_param("i", $productId);

        //ejecutamos consulta y obtenemos los resultados
        $stmt->execute();
        $result = $stmt->get_result();

        // iniciamos el array donde guardaremos los ingredientes ya formateados
        $ingredients = [];
        // bucle para recorrer cada fila devuelta por la consulta y ponemos los tipos de dato
        while ($row = $result->fetch_assoc()) {
            $ingredients[] = [
                'id'          => (int) $row['id'],
                'name'        => (string) $row['name'],
                'extra_price' => round((float) $row['extra_price'], 2),
                'included'    => (int) $row['included'] === 1,
            ];
        }

        // cerramos la sentencia preparda y devolvemos el array de ingredientes
        $stmt->close();
        return $ingredients;
    }

    // Obtenemos un producto concreto en formato array asociativo para devolverlo como JSON en la API
    public static function getByIdJson(int $id): ?array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("
            SELECT p.id, p.category_id, c.name AS category_name, p.name, p.description, p.price, p.image, p.active
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id
            WHERE p.id = ?
            LIMIT 1
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;

        $stmt->close();
        $con->close();

        if (!$row) {
            return null;
        }

        return [
            'id'            => (int) $row['id'],
            'category_id'   => (int) $row['category_id'],
            'category_name' => (string) $row['category_name'],
            'name'          => (string) $row['name'],
            'description'   => (string) ($row['description'] ?? ''),
            'price'         => round((float) $row['price'], 2),
            'image'         => (string) ($row['image'] ?? ''),
            'active'        => (int) $row['active'],
        ];
    }

    // hacemos una lista las categorías activas para rellenar el <select> en el formulario del panel admin
    public static function getAllCategories(): array
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("SELECT id, name, description, active FROM categories WHERE active = 1 ORDER BY id ASC");
        $stmt->execute();
        $result = $stmt->get_result();

        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = [
                'id'          => (int) $row['id'],
                'name'        => (string) $row['name'],
                'description' => (string) ($row['description'] ?? ''),
                'active'      => (int) $row['active'],
            ];
        }

        $stmt->close();
        $con->close();

        return $categories;
    }

    // actualizamos los datos de un producto existente desde la API (PUT)
    public static function update(Product $product): bool
    {
        $con = DataBase::connect();
        $stmt = $con->prepare("
            UPDATE products
            SET category_id = ?, name = ?, description = ?, price = ?, image = ?, active = ?
            WHERE id = ?
        ");

        $categoryId  = (int) $product->getCategoryId();
        $name        = (string) $product->getName();
        $description = (string) $product->getDescription();
        $price       = (float) $product->getBasePrice();
        $image       = (string) $product->getImage();
        $active      = (int) $product->getActive();
        $id          = (int) $product->getProductId();

        $stmt->bind_param("issdsii", $categoryId, $name, $description, $price, $image, $active, $id);
        $ok = $stmt->execute();

        $stmt->close();
        $con->close();

        return $ok;
    }

    // Obtenemos productos activos filtrados por una lista de categorías
    public static function getByCategories(array $categoryIds, int $limit = 6): array
    {
        // Limpiamos los IDs de categoría para quedarnos solo con enteros positivos
        $cleanIds = array_values(array_filter(array_map('intval', $categoryIds), fn($id) => $id > 0));
        if (empty($cleanIds) || $limit <= 0) {
            return [];
        }

        $con = DataBase::connect();

        // Generamos tantos '?' como categorías lleguen (ej: '?,?') para usar consulta preparada segura
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $sql = "
            SELECT p.*, c.name AS product_type
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id
            WHERE p.active = 1 AND p.category_id IN ($placeholders)
            ORDER BY p.id ASC
            LIMIT ?
        ";

        $stmt = $con->prepare($sql);
        if (!$stmt) {
            $con->close();
            return [];
        }

        $types  = str_repeat('i', count($cleanIds)) . 'i';
        $params = [...$cleanIds, $limit];
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $products = [];
        while ($row = $result->fetch_assoc()) {
            $categoryType = strtolower((string) $row['product_type']);
            $className    = in_array($categoryType, ['beverages', 'wines', 'spirits'], true) ? 'Drink' : 'Food';

            $product = new $className();
            $product->setProductId($row['id']);
            $product->setCategoryId($row['category_id']);
            $product->setName($row['name']);
            $product->setDescription($row['description']);
            $product->setBasePrice((float) $row['price']);
            $product->setProductType($row['product_type']);
            $product->setImage($row['image']);
            $product->setActive($row['active']);

            $products[] = $product;
        }

        $stmt->close();
        $con->close();

        return $products;
    }
}
