<?php
include_once __DIR__ . '/Product.php';

class Food extends Product
{
    // Implementación polimórfica de getDetails() específica para platos y postres (Food)
    public function getDetails()
    {
        // Usamos las propiedades protected heredadas de Product según la categoría del plato
        $type = (string) ($this->product_type ?? 'Food');
        $desc = (string) ($this->description ?? '');

        if (strtolower($type) === 'desserts') {
            return "Artisan Dessert: " . $desc . " — Freshly plated with optional toppings.";
        }

        return "Kitchen Dish (" . $type . "): " . $desc . " — Prepared to order with customizable ingredients.";
    }
}
?>