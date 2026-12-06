<?php
//Controlador para la página principal / Home 

include_once 'models/ProductDAO.php';
include_once 'models/OfferDAO.php';

class HomeController
{
    public function index()
    {
        // 1. Cargamos los productos destacados desde ProductDAO (sin SQL dentro de la vista)
        $signatureCuts = ProductDAO::getByCategories([1], 6);     // Categoría 1: Meats
        $craftedDrinks = ProductDAO::getByCategories([5, 6], 6);  // Categorías 5 y 6: Wines & Spirits

        // 2. Cargamos las ofertas públicas activas (excluye automáticamente el código THEHEARTH10)
        $offerDAO     = new OfferDAO();
        $publicOffers = $offerDAO->getPublicOffers();

        // 3. Preparamos los slides del carrusel principal: el banner inicial + una diapositiva por cada oferta
        $heroSlides = [
            [
                'subheading'  => 'DISCOVER',
                'title'       => 'Where Fire Meets Flavour',
                'description' => '',
                'image'       => 'public/img/banner1.webp',
                'button_text' => 'START ORDER',
                'button_url'  => 'index.php?controller=Product',
            ],
        ];

        foreach ($publicOffers as $offer) {
            $type = strtolower((string) $offer->getType());

            // Asignamos imagen, subtítulo y sección de la carta según el tipo de oferta
            if ($type === 'discount') {
                $subheading = 'TUESDAY SPECIAL';
                $image      = 'public/img/banner2.webp';
                $buttonText = 'VIEW MEATS';
                $buttonUrl  = 'index.php?controller=Product#section-Meats';
            } elseif ($type === '2x1') {
                $subheading = 'EVERY THURSDAY · 2X1';
                $image      = 'public/img/banner3.webp';
                $buttonText = 'VIEW DESSERTS';
                $buttonUrl  = 'index.php?controller=Product#section-Desserts';
            } elseif ($type === 'combo') {
                $subheading = 'WEDNESDAY TO SUNDAY COMBO';
                $image      = 'public/img/banner4.webp';
                $buttonText = 'EXPLORE MENU';
                $buttonUrl  = 'index.php?controller=Product#section-Meats';
            } else {
                $subheading = 'SPECIAL OFFER';
                $image      = 'public/img/banner1.webp';
                $buttonText = 'VIEW MENU';
                $buttonUrl  = 'index.php?controller=Product';
            }

            $heroSlides[] = [
                'subheading'  => $subheading,
                'title'       => (string) $offer->getName(),
                'description' => (string) ($offer->getDescription() ?? ''),
                'image'       => $image,
                'button_text' => $buttonText,
                'button_url'  => $buttonUrl,
            ];
        }

        // 4. Definimos la vista y cargamos la plantilla maestra (header + vista + footer)
        $view = "views/home/index.php";
        include_once "views/main.php";
    }
}