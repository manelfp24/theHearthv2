<div class="container py-5 cart-container">

    <?php // cabecera de la página del carrito 
    ?>
    <div class="text-center mb-5">
        <h1 class="section-main-title">Your Selection</h1>
        <p class="section-description mx-auto">Review your chosen dishes before sending them to the kitchen.</p>
    </div>

    <?php // si el carrito está vacío mostramos mensaje, si no, la tabla 
    ?>
    <?php if (empty($cartItems)): ?>

        <div class="text-center py-5">
            <h3 class="text-muted mb-4 cart-empty-msg">Your cart is currently empty.</h3>
            <a href="index.php?controller=Product" class="btn btn-outline-dark rounded-pill px-4 py-2 text-uppercase fw-bold">
                Return to Menu
            </a>
        </div>

    <?php else: ?>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr class="cart-table-head">
                                <th scope="col" class="cart-col-product">Product</th>
                                <th scope="col" class="cart-col-desc">Description</th>
                                <th scope="col" class="text-center">Unit Price</th>
                                <th scope="col" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $itemId => $item):
                                $id        = (string) ($item['item_id'] ?? $itemId);
                                $name      = htmlspecialchars((string) ($item['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                                $desc      = htmlspecialchars((string) ($item['description'] ?? ''), ENT_QUOTES, 'UTF-8');
                                $img       = htmlspecialchars((string) ($item['image'] ?? ''), ENT_QUOTES, 'UTF-8');
                                $unitPrice = (float) ($item['unit_price'] ?? 0);
                            ?>
                                <tr id="cart-row-<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" class="cart-row">
                                    <td class="py-3">
                                        <div class="cart-img-box">
                                            <img src="<?= BASE_URL . 'public/' . $img ?>" alt="<?= $name ?>">
                                        </div>
                                    </td>

                                    <td>
                                        <h5 class="cart-product-title"><?= $name ?></h5>
                                        <small class="cart-product-desc"><?= $desc ?></small>
                                        <?php
                                        $ingData = $item['ingredients'] ?? [];
                                        $added   = $ingData['added'] ?? [];
                                        $removed = $ingData['removed'] ?? [];
                                        ?>

                                        <?php if (!empty($added) || !empty($removed)): ?>
                                            <div class="mt-2 small">
                                                <?php foreach ($added as $extra):
                                                    $extName  = htmlspecialchars((string) ($extra['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                                                    $extPrice = (float) ($extra['extra_price'] ?? 0);
                                                ?>
                                                    <div class="text-success">
                                                        + <?= $extName ?>
                                                        <?php if ($extPrice > 0): ?>
                                                            (<span class="product-price" data-usd="<?= $extPrice ?>">+$<?= number_format($extPrice, 2) ?></span>)
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>

                                                <?php foreach ($removed as $rem):
                                                    $remName = htmlspecialchars((string) ($rem['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                                                ?>
                                                    <div class="text-danger text-decoration-line-through">
                                                        No <?= $remName ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center fw-bold product-price" data-usd="<?= $unitPrice ?>">
                                        $<?= number_format($unitPrice, 2) ?>
                                    </td>

                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-2">
                                            <a href="<?= BASE_URL ?>index.php?controller=Cart&action=customize&item_id=<?= urlencode($id) ?>&return_to=cart"
                                                class="btn-custom-order text-decoration-none">
                                                Custom Order
                                            </a>
                                            <form action="index.php?controller=Cart&action=remove" method="POST" class="d-inline">
                                                <input type="hidden" name="item_id" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none">
                                                    REMOVE
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php // bloque inferior: código promocional + ofertas aplicadas a la izquierda, y totales a la derecha ?>
        <div class="row justify-content-center mt-5 mb-5">
            <div class="col-lg-10">
                <div class="row g-4 align-items-start">

                    <?php // COLUMNA IZQUIERDA: Formulario de código promocional y detalle de ofertas activas ?>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded border">
                            <label for="promo-code-input" class="form-label login-form-label mb-2">
                                Promo Code
                            </label>

                            <?php // formulario para enviar el código promocional a CartController::applyCode() ?>
                            <form action="index.php?controller=Cart&action=applyCode" method="POST" class="d-flex gap-2">
                                <input type="text"
                                       id="promo-code-input"
                                       name="promo_code"
                                       class="form-control login-input"
                                       placeholder="Enter code (e.g. THEHEARTH10)"
                                       value="<?= htmlspecialchars((string) ($appliedPromoCode ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn btn-outline-red text-uppercase fw-bold px-3">
                                    Apply
                                </button>
                            </form>

                            <?php // si hay un código guardado en sesión mostramos botón independiente para quitarlo ?>
                            <?php if (!empty($appliedPromoCode)): ?>
                                <form action="index.php?controller=Cart&action=removeCode" method="POST" class="mt-2">
                                    <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">
                                        Remove code (<?= htmlspecialchars((string) $appliedPromoCode, ENT_QUOTES, 'UTF-8') ?>)
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php // error si el usuario escribió un código inválido, caducado o vacío ?>
                            <?php if (!empty($promoError)): ?>
                                <div class="alert alert-danger py-2 px-3 mt-3 mb-0 small" role="alert">
                                    <?= htmlspecialchars((string) $promoError, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>

                            <?php // aviso automático indicando si el código se aplicó o si otra oferta da mayor descuento ?>
                            <?php if (!empty($promoNotice)): ?>
                                <?php $noticeClass = ($promoNotice['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-info'; ?>
                                <div class="alert <?= $noticeClass ?> py-2 px-3 mt-3 mb-0 small" role="alert">
                                    <?= htmlspecialchars((string) ($promoNotice['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>

                            <?php // listado de ofertas actualmente aplicadas sobre el carrito ?>
                            <?php if (!empty($appliedOffers)): ?>
                                <div class="mt-3 pt-2 border-top">
                                    <span class="cart-total-label d-block mb-2">Applied Offers</span>
                                    <?php foreach ($appliedOffers as $offer): ?>
                                        <div class="d-flex justify-content-between align-items-center small text-success fw-semibold mb-1">
                                            <span>
                                                <i class="bi bi-tag-fill me-1"></i>
                                                <?= htmlspecialchars((string) ($offer['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <span>
                                                -<span class="product-price" data-usd="<?= (float) ($offer['amount'] ?? 0) ?>">$<?= number_format((float) ($offer['amount'] ?? 0), 2) ?></span>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php // COLUMNA DERECHA: Desglose de subtotal, descuento, sales tax y total final ?>
                    <div class="col-md-6">
                        <div class="d-flex flex-column align-items-md-end align-items-center gap-3">
                            <div class="text-center text-md-end">
                                <span class="cart-total-label d-block text-muted">
                                    Subtotal: <span class="product-price" data-usd="<?= $cartSubtotal ?? 0 ?>">$<?= number_format((float) ($cartSubtotal ?? 0), 2) ?></span>
                                </span>

                                <?php if (($cartDiscount ?? 0) > 0): ?>
                                    <span class="cart-total-label d-block text-success">
                                        Discount: -<span class="product-price" data-usd="<?= $cartDiscount ?? 0 ?>">$<?= number_format((float) ($cartDiscount ?? 0), 2) ?></span>
                                    </span>
                                <?php endif; ?>

                                <span class="cart-total-label d-block text-muted small">
                                    Sales Tax: <span class="product-price" data-usd="<?= $taxAmount ?? 0 ?>">$<?= number_format((float) ($taxAmount ?? 0), 2) ?></span>
                                </span>

                                <span class="cart-total-amount d-block fs-3 fw-bold">
                                    <span id="displayTotal" class="product-price" data-usd="<?= $finalTotal ?? 0 ?>">
                                        $<?= number_format((float) ($finalTotal ?? 0), 2) ?>
                                    </span>
                                </span>
                            </div>

                            <?php // botones para proceder al checkout o volver aa la carta ?>
                            <div class="d-flex flex-wrap justify-content-md-end justify-content-center align-items-center gap-4 w-100">
                                <a href="index.php?controller=Product" class="text-decoration-none text-muted">
                                    <i class="bi bi-arrow-left"></i> Back to Menu
                                </a>

                                <a href="index.php?controller=Cart&action=checkout" class="btn-hearth-add btn-checkout-custom text-decoration-none px-5 py-3">
                                    Proceed to Checkout
                                </a>
                            </div>
                    </div>

                </div>
            </div>
        </div>

    <?php endif; ?>
</div>