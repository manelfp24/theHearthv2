<?php
// Controlador para la gestión de la carta pública del restaurante
include_once("models/ProductDAO.php");

class ProductController
{
    // Método que carga la vista de la carta al entrar en productos (index.php?controller=Product)
    public function index()
    {
        // Obtenemos todos los productos activos como objetos Food / Drink mediante ProductDAO
        $allProducts = ProductDAO::getAll();

        // Cargamos la vista de la carta dentro de la plantilla principal
        $view = "views/productos/listado.php";
        include_once 'views/main.php';
    }
}
?>