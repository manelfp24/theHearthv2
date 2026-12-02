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
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php // desglose de subtotal, sales tax y total final 
        ?>
        <div class="row justify-content-center mt-5 mb-5">
            <div class="col-lg-10">
                <div class="d-flex flex-column flex-md-row justify-content-end align-items-center gap-4">

                    <div class="text-end">
                        <span class="cart-total-label d-block text-muted">
                            Subtotal: <span class="product-price" data-usd="<?= $cartSubtotal ?? 0 ?>">$<?= number_format((float) ($cartSubtotal ?? 0), 2) ?></span>
                        </span>

                        <span class="cart-total-label d-block text-muted small">
                            Sales Tax: <span class="product-price" data-usd="<?= $taxAmount ?? 0 ?>">$<?= number_format((float) ($taxAmount ?? 0), 2) ?></span>
                        </span>

                        <span class="cart-total-amount d-block fs-3 fw-bold">
                            <span id="displayTotal" class="product-price" data-usd="<?= $finalTotal ?? 0 ?>">
                                $<?= number_format((float) ($finalTotal ?? 0), 2) ?>
                            </span>
                        </span>
                    </div>

                    <?php // botón para proceder al checkout 
                    ?>
                    <a href="index.php?controller=Cart&action=checkout" class="btn-hearth-add btn-checkout-custom text-decoration-none px-5 py-3">
                        Proceed to Checkout
                    </a>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>