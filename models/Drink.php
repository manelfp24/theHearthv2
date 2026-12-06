<?php
include_once __DIR__ . '/Product.php';

class Drink extends Product
{
    // Implementación polimórfica de getDetails() específica para bebidas, vinos y licores (Drink)
    public function getDetails() {
        // Usamos las propiedades protected heredadas de Product para adaptar el detalle según la categoría
        $type = strtolower((string) ($this->product_type ?? 'beverages'));
        $desc = (string) ($this->description ?? '');

        if ($type === 'wines') {
            return "Wine Selection: " . $desc . " — Served from our curated cellar.";
        }

        if ($type === 'spirits') {
            return "Spirit Selection: " . $desc . " — Available neat or on the rocks.";
        }

        return "Beverage: " . $desc . " — Served chilled (ice customizable).";

    }
}
?>