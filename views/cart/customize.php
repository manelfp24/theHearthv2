<?php
/**
 * añado el tipo de variable para que no salga error
 * @var string $itemId
 * @var string $returnTo
 * @var array<int, array<string, mixed>> $cartItem
 * @var array<int, array<string, mixed>> $productIngredients
 * @var array<int, int> $removedIds
 * @var array<int, int> $addedIds
 */
?>

<div class="container py-5 cart-container">
    <div class="text-center mb-5">
        <h1 class="section-main-title">Customize Dish</h1>
        <p class="section-description mx-auto">
            Adjust included ingredients or add extras for <strong><?= htmlspecialchars((string) ($cartItem['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>.
        </p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-4">
                <div class="d-flex align-items-center gap-4 mb-4 pb-3 border-bottom">
                    <div class="cart-img-box">
                        <img src="<?= BASE_URL . 'public/' . htmlspecialchars((string) ($cartItem['image'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars((string) ($cartItem['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div>
                        <h4 class="cart-product-title mb-1"><?= htmlspecialchars((string) ($cartItem['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h4>
                        <small class="cart-product-desc"><?= htmlspecialchars((string) ($cartItem['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small>
                        <div class="mt-2 fw-bold">
                            Base Price: <span class="product-price" data-usd="<?= (float) ($cartItem['base_price'] ?? 0) ?>">$<?= number_format((float) ($cartItem['base_price'] ?? 0), 2) ?></span>
                        </div>
                    </div>
                </div>

                <form action="<?= BASE_URL ?>index.php?controller=Cart&action=saveCustom" method="POST">
                    <input type="hidden" name="item_id" value="<?= htmlspecialchars($itemId, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>">

                    <?php
                    $baseIngs  = array_filter($productIngredients, fn($i) => $i['included']);
                    $extraIngs = array_filter($productIngredients, fn($i) => !$i['included']);
                    ?>

                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Included Ingredients (uncheck to remove)</h5>
                        <?php if (empty($baseIngs)): ?>
                            <p class="text-muted small">No included ingredients for this item.</p>
                        <?php else: ?>
                            <?php foreach ($baseIngs as $ing):
                                $ingId   = (int) $ing['id'];
                                $checked = !in_array($ingId, $removedIds, true);
                            ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox"
                                           name="included_ids[]"
                                           value="<?= $ingId ?>"
                                           id="inc-<?= $ingId ?>"
                                           <?= $checked ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="inc-<?= $ingId ?>">
                                        <?= htmlspecialchars($ing['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Optional Extras</h5>
                        <?php if (empty($extraIngs)): ?>
                            <p class="text-muted small">No extra ingredients available for this item.</p>
                        <?php else: ?>
                            <?php foreach ($extraIngs as $ing):
                                $ingId     = (int) $ing['id'];
                                $checked   = in_array($ingId, $addedIds, true);
                                $extraVal  = (float) $ing['extra_price'];
                            ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox"
                                           name="added_ids[]"
                                           value="<?= $ingId ?>"
                                           id="ext-<?= $ingId ?>"
                                           <?= $checked ? 'checked' : '' ?>>
                                    <label class="form-check-label d-flex justify-content-between" for="ext-<?= $ingId ?>">
                                        <span><?= htmlspecialchars($ing['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="ms-3 fw-semibold product-price" data-usd="<?= $extraVal ?>">
                                            +$<?= number_format($extraVal, 2) ?>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <?php
                        $cancelUrl = $returnTo === 'cart'
                            ? BASE_URL . 'index.php?controller=Cart'
                            : BASE_URL . 'index.php?controller=Product';
                        ?>
                        <a href="<?= $cancelUrl ?>" class="btn btn-outline-dark rounded-pill px-4 py-2">
                            Cancel
                        </a>

                        <button type="submit" class="btn btn-sm btn-hearth-add px-4 py-2">
                            Save to Cart
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>