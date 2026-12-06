<?php
/**
 * Variables enviadas desde CartController::checkout()
 * @var float $cartSubtotal
 * @var float $cartDiscount
 * @var float $taxAmount
 * @var float $finalTotal
 * @var array<int, array<string, mixed>> $appliedOffers
 */
?>

<div class="container py-5 cart-container">
    <?php // encabezado de la sección de pago ?>
    <div class="text-center mb-5">
        <h1 class="section-main-title">Checkout</h1>
        <p class="section-description mx-auto">Where should we send your delicious food?</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">

            <?php if (!empty($_SESSION['checkout_error'])): ?>
                <div class="alert alert-danger mb-4">
                    <?= htmlspecialchars((string) $_SESSION['checkout_error'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['checkout_error']); ?>
            <?php endif; ?>

            <?php // formulario que envía los datos a confirm() para guardar el pedido ?>
            <form action="index.php?controller=Cart&action=confirm" method="POST" class="needs-validation">

                <?php // bloque de información para la dirección de envío ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h4 class="mb-3 fw-bold">Delivery Address</h4>

                        <?php
                            $defaultName    = htmlspecialchars((string) ($_SESSION['user_name'] ?? ''), ENT_QUOTES, 'UTF-8');
                            $defaultAddress = htmlspecialchars((string) ($_SESSION['user_address'] ?? ''), ENT_QUOTES, 'UTF-8');
                            $defaultPhone   = htmlspecialchars((string) ($_SESSION['user_phone'] ?? ''), ENT_QUOTES, 'UTF-8');
                        ?>

                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="customer_name" class="form-control" value="<?= $defaultName ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control" value="<?= $defaultAddress ?>" required placeholder="Street, number, floor...">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" value="<?= $defaultPhone ?>" required>
                        </div>
                    </div>
                </div>

                <?php // resumen de importes antes de confirmar (incluyendo descuentos y ofertas aplicadas) ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h4 class="mb-3 fw-bold">Order Summary</h4>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span class="product-price" data-usd="<?= (float) ($cartSubtotal ?? 0) ?>">
                                $<?= number_format((float) ($cartSubtotal ?? 0), 2) ?>
                            </span>
                        </div>

                        <?php // mostramos el descuento y las ofertas aplicadas si el ahorro es mayor que 0 ?>
                        <?php if (($cartDiscount ?? 0) > 0): ?>
                            <div class="d-flex justify-content-between text-success fw-semibold mb-1">
                                <span>Discount</span>
                                <span>
                                    -<span class="product-price" data-usd="<?= (float) ($cartDiscount ?? 0) ?>">$<?= number_format((float) ($cartDiscount ?? 0), 2) ?></span>
                                </span>
                            </div>
                            <?php if (!empty($appliedOffers)): ?>
                                <div class="small text-muted mb-2">
                                    <?php foreach ($appliedOffers as $offer): ?>
                                        <div>
                                            <i class="bi bi-tag-fill text-success me-1"></i>
                                            <?= htmlspecialchars((string) ($offer['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                            (-$<?= number_format((float) ($offer['amount'] ?? 0), 2) ?>)
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Sales Tax</span>
                            <span class="product-price" data-usd="<?= (float) ($taxAmount ?? 0) ?>">
                                $<?= number_format((float) ($taxAmount ?? 0), 2) ?>
                            </span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total</span>
                            <span class="product-price" data-usd="<?= (float) ($finalTotal ?? 0) ?>">
                                $<?= number_format((float) ($finalTotal ?? 0), 2) ?>
                            </span>
                        </div>
                    </div>
                </div>

                <?php // bloque para elegir el método de pago (valores esperados por confirm(): card o cash) ?>
                <div class="card border-0 shadow-sm mb-5">
                    <div class="card-body p-4">
                        <h4 class="mb-3 fw-bold">Payment Method</h4>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_method" id="payCard" value="card" checked>
                            <label class="form-check-label" for="payCard">
                                <i class="bi bi-credit-card me-2"></i>Credit Card (Pay Online)
                            </label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="payCash" value="cash">
                            <label class="form-check-label" for="payCash">
                                <i class="bi bi-cash-coin me-2"></i>Cash on Delivery
                            </label>
                        </div>
                    </div>
                </div>

                <?php // botones de acción: volver atrás o confirmar la compra ?>
                <div class="d-flex justify-content-between align-items-center">
                    <a href="index.php?controller=Cart" class="text-decoration-none text-muted">
                        <i class="bi bi-arrow-left"></i> Back to Cart
                    </a>

                    <button type="submit" class="btn-hearth-add btn-checkout-custom px-5 py-3 border-0">
                        Confirm Order
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>