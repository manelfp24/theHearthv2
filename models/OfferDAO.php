<?php
// DAO para gestionar las consultas y el cálculo de ofertas en la BBDD
include_once 'config/dataBase.php';
include_once 'models/Offer.php';

class OfferDAO
{
    // guardamos la conexión con la BBDD para reutilizarla en las consultas del DAO
    private $db;

    public function __construct()
    {
        $this->db = DataBase::connect();
    }

    // obtenemos todas las ofertas activas que aplican en diferentes días de la semana (1 = lunes - 7 = domingo)
    public function getActiveOffersForDay(?int $dayOfWeek = null): array
    {
        // si no se pasa un día concreto, usamos el día actual según el servidor (date('N'))
        //realmente no le pasamos nunca un día pero no podía ponerlo en el () de la función
        $today = $dayOfWeek ?? (int) date('N');

        // consultamos las ofertas activas cuya fecha actual esté entre start_date y end_date
        $sql = "SELECT id, name, description, type, value, code, days_of_week, stackable, start_date, end_date, active
                FROM offers
                WHERE active = 1
                  AND start_date <= NOW()
                  AND end_date >= NOW()
                ORDER BY id ASC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->execute();
        $result = $stmt->get_result();

        // Volcamos todas las filas en memoria (fetch_all) y cerramos $stmt antes de entrar al foreach
        // para poder consultar la tabla `offer_product` en cada oferta sin solapar consultas en MySQLi.
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        $offers = [];

        foreach ($rows as $row) {
            // comprobamos si el día de hoy está incluido en la lista "days_of_week" (ej: "1,2" o "3,4,5,6,7")
            if (!$this->isDayAllowed((string) ($row['days_of_week'] ?? ''), $today)) {
                continue;
            }

            // cargamos los IDs de productos vinculados a esta oferta desde "offer_product"
            $productIds = $this->getOfferProductIds((int) $row['id']);
            $offers[]   = $this->buildOffer($row, $productIds);
        }

        return $offers;
    }

    // Obtenemos todas las ofertas públicas activas (excluyendo las de tipo 'code' como THEHEARTH10)
    // para mostrarlas en el carrusel de la Home independientemente del día de la semana que sea hoy
    public function getPublicOffers(): array
    {
        $sql = "SELECT id, name, description, type, value, code, days_of_week, stackable, start_date, end_date, active
                FROM offers
                WHERE active = 1
                  AND type <> 'code'
                  AND start_date <= NOW()
                  AND end_date >= NOW()
                ORDER BY id ASC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->execute();
        $result = $stmt->get_result();

        // Guardamos todas las filas y cerramos $stmt antes de consultar offer_product en el bucle
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        $offers = [];
        foreach ($rows as $row) {
            $productIds = $this->getOfferProductIds((int) $row['id']);
            $offers[]   = $this->buildOffer($row, $productIds);
        }

        return $offers;
    }

    // buscamos una oferta de tipo "code" activa hoy que coincida con el código introducido por el cliente
    public function findActiveCodeOffer(string $code, ?int $dayOfWeek = null): ?Offer
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            return null;
        }

        $today = $dayOfWeek ?? (int) date('N');

        // comparamos en mayúsculas para aceptar el código aunque el usuario lo escriba en minúsculas
        $sql = "SELECT id, name, description, type, value, code, days_of_week, stackable, start_date, end_date, active
                FROM offers
                WHERE active = 1
                  AND type = 'code'
                  AND UPPER(code) = ?
                  AND start_date <= NOW()
                  AND end_date >= NOW()
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("s", $cleanCode);
        $stmt->execute();
        $result = $stmt->get_result();
        $row    = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        // si no existe o no está permitida en el día actual devolvemos null
        if (!$row || !$this->isDayAllowed((string) ($row['days_of_week'] ?? ''), $today)) {
            return null;
        }

        $productIds = $this->getOfferProductIds((int) $row['id']);
        return $this->buildOffer($row, $productIds);
    }

    // calculamos el mejor descuento posible para el carrito respetando ofertas acumulables (stackable = 1) y no acumulables (0)
    public function calculateCartDiscounts(array $cartItems, ?string $promoCode = null, ?int $dayOfWeek = null): array
    {
        if (empty($cartItems)) {
            return [
                'discount'       => 0.00,
                'applied_offers' => [],
                'promo_notice'   => null,
            ];
        }

        $today         = $dayOfWeek ?? (int) date('N');
        $activeOffers  = $this->getActiveOffersForDay($today);
        $cleanCode     = $promoCode !== null ? strtoupper(trim($promoCode)) : '';

        $stackableApplied       = [];
        $stackableTotal         = 0.0;
        $nonStackableCandidates = [];
        $enteredCodeOffer       = null;

        // evaluamos cada oferta activa del día y calculamos cuánto descuento aporta sobre el carrito actual
        foreach ($activeOffers as $offer) {
            $type = strtolower((string) $offer->getType());

            // si la oferta requiere código promocional, solo participa si coincide con el código introducido
            if ($type === 'code') {
                $offerCode = strtoupper(trim((string) $offer->getCode()));
                if ($cleanCode === '' || $cleanCode !== $offerCode) {
                    continue;
                }
                $enteredCodeOffer = $offer;
            }

            // calculamos el importe de descuento según el tipo de oferta (usando siempre el base_price)
            $amount = $this->calculateSingleOfferDiscount($offer, $cartItems);
            if ($amount <= 0) {
                continue;
            }

            $offerEntry = [
                'id'     => (int) $offer->getId(),
                'name'   => (string) $offer->getName(),
                'type'   => $type,
                'code'   => $offer->getCode(),
                'amount' => $amount,
            ];

            // separamos las ofertas acumulables (se suman entre sí) de las no acumulables (compiten individualmente)
            if ((int) $offer->getStackable() === 1) {
                $stackableApplied[] = $offerEntry;
                $stackableTotal     = round($stackableTotal + $amount, 2);
            } else {
                $nonStackableCandidates[] = $offerEntry;
            }
        }

        // buscamos cuál es la mejor oferta individual no acumulable (entre las automáticas y el código)
        $bestNonStackable = null;
        foreach ($nonStackableCandidates as $candidate) {
            if ($bestNonStackable === null || $candidate['amount'] > $bestNonStackable['amount']) {
                $bestNonStackable = $candidate;
            }
        }

        $bestNonStackableAmount = $bestNonStackable !== null ? $bestNonStackable['amount'] : 0.0;

        // comparamos el total de las acumulables frente a la mejor no acumulable y aplicamos la opción más beneficiosa
        if ($bestNonStackable !== null && $bestNonStackableAmount > $stackableTotal) {
            $appliedOffers = [$bestNonStackable];
            $totalDiscount = $bestNonStackableAmount;
        } else {
            $appliedOffers = $stackableApplied;
            $totalDiscount = $stackableTotal;
        }

        // si el usuario tiene un código promocional activo, preparamos un aviso claro indicando si se aplicó o si 
        // otra oferta fue mejor
        $promoNotice = null;
        if ($enteredCodeOffer !== null) {
            $codeApplied = false;
            foreach ($appliedOffers as $applied) {
                if ((int) $applied['id'] === (int) $enteredCodeOffer->getId()) {
                    $codeApplied = true;
                    break;
                }
            }

            $displayCode = strtoupper(trim((string) $enteredCodeOffer->getCode()));
            if ($codeApplied) {
                $promoNotice = [
                    'type' => 'success',
                    'text' => 'Promo code ' . $displayCode . ' applied (-$' . number_format($totalDiscount, 2) . ').',
                ];
            } else {
                $promoNotice = [
                    'type' => 'info',
                    'text' => 'Code ' . $displayCode . ' was not applied because your current automatic offer(s) give a larger discount.',
                ];
            }
        }

        return [
            'discount'       => round($totalDiscount, 2),
            'applied_offers' => $appliedOffers,
            'promo_notice'   => $promoNotice,
        ];
    }

    // calculamos el descuento concreto de una sola oferta sobre las unidades del carrito (siempre usando base_price)
    private function calculateSingleOfferDiscount(Offer $offer, array $cartItems): float
    {
        $type       = strtolower((string) $offer->getType());
        $value      = (float) ($offer->getValue() ?? 0);
        $productIds = array_map('intval', $offer->getProductIds());

        // TIPO 1: "discount" -> porcentaje de descuento sobre productos vinculados en "offer_product" (ej: 15% en Tomahawk)
        if ($type === 'discount') {
            if (empty($productIds)) {
                return 0.0;
            }

            $eligibleBaseSum = 0.0;
            foreach ($cartItems as $item) {
                $prodId = (int) ($item['product_id'] ?? 0);
                if (in_array($prodId, $productIds, true)) {
                    $eligibleBaseSum += (float) ($item['base_price'] ?? 0);
                }
            }

            return round($eligibleBaseSum * ($value / 100), 2);
        }

        // TIPO 2: "2x1" -> aplica a todos los postres (categoría 7). por cada 2 postres, 1 sale gratis
        if ($type === '2x1') {
            $dessertPrices = [];
            foreach ($cartItems as $item) {
                $catId  = (int) ($item['category_id'] ?? 0);
                $prodId = (int) ($item['product_id'] ?? 0);

                // si hay productos concretos en offer_product los usamos; si no, aplicamos a toda la categoría 7 (Desserts)
                $matches = !empty($productIds) ? in_array($prodId, $productIds, true) : ($catId === 7);
                if ($matches) {
                    $dessertPrices[] = (float) ($item['base_price'] ?? 0);
                }
            }

            if (count($dessertPrices) < 2) {
                return 0.0;
            }

            // ordenamos de menor a mayor precio y descontamos la mitad entera
            sort($dessertPrices, SORT_NUMERIC);
            $freeCount = intdiv(count($dessertPrices), 2);

            $discount = 0.0;
            for ($i = 0; $i < $freeCount; $i++) {
                $discount += $dessertPrices[$i];
            }

            return round($discount, 2);
        }

        // TIPO 3: "combo" -> pareja de Tomahawk (product_id en offer_product) + Vino (categoría 5) por $135.00 (vino a $10)
        if ($type === 'combo') {
            if (empty($productIds)) {
                return 0.0;
            }

            $meatPrices = [];
            $winePrices = [];

            foreach ($cartItems as $item) {
                $prodId    = (int) ($item['product_id'] ?? 0);
                $catId     = (int) ($item['category_id'] ?? 0);
                $basePrice = (float) ($item['base_price'] ?? 0);

                if (in_array($prodId, $productIds, true)) {
                    $meatPrices[] = $basePrice;
                } elseif ($catId === 5) { // categoría 5 = Wines
                    $winePrices[] = $basePrice;
                }
            }

            // el combo solo se aplica si hay al menos 1 Tomahawk y 1 vino
            if (empty($meatPrices) || empty($winePrices)) {
                return 0.0;
            }

            // ordenamos ambos de menor a mayor para coger primero el vino más barato si sobran vinos
            sort($meatPrices, SORT_NUMERIC);
            sort($winePrices, SORT_NUMERIC);

            $pairCount = min(count($meatPrices), count($winePrices));
            $discount  = 0.0;

            for ($i = 0; $i < $pairCount; $i++) {
                $pairNormalPrice = $meatPrices[$i] + $winePrices[$i];
                // si la suma normal supera el precio combo ($135), la diferencia es el descuento del combo
                if ($pairNormalPrice > $value) {
                    $discount += ($pairNormalPrice - $value);
                }
            }

            return round($discount, 2);
        }

        // TIPO 4: "code -> porcentaje general sobre la suma de precios base del carrito (THEHEARTH10 -> 10%)
        if ($type === 'code') {
            $baseTotal = 0.0;
            foreach ($cartItems as $item) {
                $baseTotal += (float) ($item['base_price'] ?? 0);
            }

            return round($baseTotal * ($value / 100), 2);
        }

        return 0.0;
    }

    //funcion para obtener los product_id de "offer_product"
    private function getOfferProductIds(int $offerId): array
    {
        $sql = "SELECT product_id
                FROM offer_product
                WHERE offer_id = ?";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("i", $offerId);
        $stmt->execute();
        $result = $stmt->get_result();

        $productIds = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $productIds[] = (int) $row['product_id'];
            }
        }

        $stmt->close();
        return $productIds;
    }

    // comprobamos si el día numérico (1..7) está dentro de la cadena "days_of_week" 
    private function isDayAllowed(string $daysOfWeek, int $dayOfWeek): bool
    {
        if (trim($daysOfWeek) === '') {
            return false;
        }

        $allowedDays = array_map('intval', array_map('trim', explode(',', $daysOfWeek)));
        return in_array($dayOfWeek, $allowedDays, true);
    }

    // convertimos la fila asociativa de `offers` y sus `product_ids` en una instancia de Offer
    private function buildOffer(array $row, array $productIds): Offer
    {
        $offer = new Offer();
        $offer->setId((int) $row['id']);
        $offer->setName((string) $row['name']);
        $offer->setDescription($row['description'] ?? null);
        $offer->setType((string) $row['type']);
        $offer->setValue(isset($row['value']) ? (float) $row['value'] : null);
        $offer->setCode($row['code'] ?? null);
        $offer->setDaysOfWeek((string) ($row['days_of_week'] ?? '1,2,3,4,5,6,7'));
        $offer->setStackable((int) $row['stackable']);
        $offer->setStartDate((string) $row['start_date']);
        $offer->setEndDate((string) $row['end_date']);
        $offer->setActive((int) $row['active']);
        $offer->setProductIds($productIds);

        return $offer;
    }
}