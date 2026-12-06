<?php
/**
 * Vista del perfil de usuario (datos personales, último pedido e historial de pedidos)
 * @var User $user
 * @var Order|null $lastOrder
 * @var array<int, Order> $pastOrders
 * @var string|null $profileSuccess
 * @var string|null $profileError
 */

// Calculamos las iniciales del usuario para mostrarlas dentro del avatar circular
$firstInitial = mb_substr((string) $user->getName(), 0, 1, 'UTF-8');
$lastInitial  = mb_substr((string) $user->getLastName(), 0, 1, 'UTF-8');
$initials     = strtoupper($firstInitial . $lastInitial);

// Formateamos la fecha de registro de manera legible (si es válida)
$regTimestamp = strtotime((string) $user->getRegistrationDate());
$memberSince  = $regTimestamp ? date('M d, Y', $regTimestamp) : (string) $user->getRegistrationDate();

// Mapa de clases Bootstrap para colorear la insignia según el estado del pedido
$statusBadgeMap = [
    'pending'    => 'bg-warning text-dark',
    'confirmed'  => 'bg-info text-dark',
    'processing' => 'bg-primary',
    'dispatched' => 'bg-info text-dark',
    'delivered'  => 'bg-success',
    'cancelled'  => 'bg-danger',
];
?>

<div class="container py-5 cart-container">

    <?php // Cabecera del perfil con avatar de iniciales, nombre, rol y botón de cerrar sesión ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div class="d-flex flex-column flex-md-row align-items-center gap-3 text-center text-md-start">
                <div class="profile-avatar">
                    <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div>
                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2">
                        <h1 class="profile-title h3 mb-0">
                            <?= htmlspecialchars((string) $user->getName() . ' ' . $user->getLastName(), ENT_QUOTES, 'UTF-8') ?>
                        </h1>
                        <?php if ($user->getRol() === 'admin'): ?>
                            <span class="badge bg-dark text-uppercase">Admin</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted mb-1 small">
                        <?= htmlspecialchars((string) $user->getEmail(), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <span class="text-muted small">
                        Member since <?= htmlspecialchars($memberSince, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>index.php?controller=Product" class="btn btn-outline-dark btn-sm px-3 py-2 text-uppercase fw-bold">
                    Our Menu
                </a>
                <a href="<?= BASE_URL ?>index.php?controller=User&action=logout" class="btn btn-outline-red btn-sm px-3 py-2 text-uppercase fw-bold">
                    Log Out
                </a>
            </div>
        </div>
    </div>

    <?php // Mensajes flash de éxito o error enviados desde UserController::updateProfile() ?>
    <?php if (!empty($profileSuccess)): ?>
        <div class="alert alert-success mb-4" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            <?= htmlspecialchars((string) $profileSuccess, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($profileError)): ?>
        <div class="alert alert-danger mb-4" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?= htmlspecialchars((string) $profileError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <?php // COLUMNA IZQUIERDA: Formulario para editar datos personales y contraseña opcional ?>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="profile-title h4 mb-1">Personal Details</h2>
                    <p class="text-muted small mb-4">Update your contact information or change your password.</p>

                    <form action="<?= BASE_URL ?>index.php?controller=User&action=updateProfile" method="POST">
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label for="profile-name" class="form-label login-form-label">First Name</label>
                                <input type="text"
                                       id="profile-name"
                                       name="name"
                                       class="form-control login-input"
                                       value="<?= htmlspecialchars((string) $user->getName(), ENT_QUOTES, 'UTF-8') ?>"
                                       required>
                            </div>
                            <div class="col-6 mb-3">
                                <label for="profile-last-name" class="form-label login-form-label">Last Name</label>
                                <input type="text"
                                       id="profile-last-name"
                                       name="last_name"
                                       class="form-control login-input"
                                       value="<?= htmlspecialchars((string) $user->getLastName(), ENT_QUOTES, 'UTF-8') ?>"
                                       required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="profile-email" class="form-label login-form-label">Email Address</label>
                            <input type="email"
                                   id="profile-email"
                                   name="email"
                                   class="form-control login-input"
                                   value="<?= htmlspecialchars((string) $user->getEmail(), ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label for="profile-phone" class="form-label login-form-label">Phone Number</label>
                            <input type="tel"
                                   id="profile-phone"
                                   name="phone"
                                   class="form-control login-input"
                                   value="<?= htmlspecialchars((string) ($user->getPhone() ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label for="profile-address" class="form-label login-form-label">Delivery Address</label>
                            <input type="text"
                                   id="profile-address"
                                   name="address"
                                   class="form-control login-input"
                                   value="<?= htmlspecialchars((string) ($user->getAddress() ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label for="profile-dob" class="form-label login-form-label">Date of Birth</label>
                            <input type="date"
                                   id="profile-dob"
                                   name="date_of_birth"
                                   class="form-control login-input"
                                   value="<?= htmlspecialchars((string) ($user->getDateOfBirth() ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>

                        <hr class="my-4">

                        <?php // Campo opcional de contraseña: si se deja vacío se mantiene la contraseña actual ?>
                        <div class="mb-4">
                            <label for="profile-password" class="form-label login-form-label">New Password (Optional)</label>
                            <input type="password"
                                   id="profile-password"
                                   name="password"
                                   class="form-control login-input"
                                   minlength="4"
                                   placeholder="Leave blank to keep current password">
                            <div class="form-text small">Minimum 4 characters if you wish to change it.</div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn login-btn">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <?php // COLUMNA DERECHA: Último pedido destacado + Historial de pedidos anteriores ?>
        <div class="col-lg-7">

            <?php // BLOQUE 1: Último pedido realizado ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="profile-title h4 mb-0">Latest Order</h2>
                        <?php if ($lastOrder): ?>
                            <?php
                            $lastStatus      = strtolower((string) $lastOrder->getStatus());
                            $lastBadgeClass  = $statusBadgeMap[$lastStatus] ?? 'bg-secondary';
                            $lastOrderTs     = strtotime((string) $lastOrder->getOrderDate());
                            $lastOrderDate   = $lastOrderTs ? date('M d, Y · H:i', $lastOrderTs) : (string) $lastOrder->getOrderDate();
                            $lastPayStatus   = strtolower((string) $lastOrder->getPaymentStatus());
                            $lastPayLabel    = $lastPayStatus === 'payed' ? 'Paid' : ucfirst($lastPayStatus);
                            ?>
                            <span class="badge text-uppercase <?= $lastBadgeClass ?>">
                                <?= htmlspecialchars(ucfirst($lastStatus), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!$lastOrder): ?>
                        <?php // Estado vacío cuando el usuario aún no tiene ningún pedido en la bbdd ?>
                        <div class="text-center py-4">
                            <p class="text-muted mb-4">You haven't placed any orders yet.</p>
                            <a href="<?= BASE_URL ?>index.php?controller=Product" class="btn-sweep-black">
                                Explore Our Menu
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center text-muted small pb-3 mb-3 border-bottom gap-2">
                            <div>
                                <strong class="text-dark">Order #<?= (int) $lastOrder->getId() ?></strong>
                                <span class="mx-2">·</span>
                                <span><?= htmlspecialchars($lastOrderDate, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div>
                                <span>
                                    <?= $lastOrder->getPaymentMethod() === 'cash' ? 'Cash on Delivery' : 'Credit Card' ?>
                                </span>
                                <span class="mx-1">·</span>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($lastPayLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <?php // Listado de platos/bebidas del último pedido con sus ingredientes añadidos o quitados ?>
                        <ul class="list-group list-group-flush mb-3">
                            <?php foreach ($lastOrder->getItems() as $item): ?>
                                <li class="list-group-item px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <div>
                                            <div class="fw-bold">
                                                <?= (int) $item['amount'] ?>x
                                                <?= htmlspecialchars((string) $item['product_name'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <div class="text-muted small">
                                                Unit price:
                                                <span class="product-price" data-usd="<?= (float) $item['unit_price'] ?>">
                                                    $<?= number_format((float) $item['unit_price'], 2) ?>
                                                </span>
                                            </div>

                                            <?php // Ingredientes personalizados (añadidos en verde, quitados tachados en rojo) ?>
                                            <?php if (!empty($item['added']) || !empty($item['removed'])): ?>
                                                <div class="mt-2 small">
                                                    <?php foreach ($item['added'] as $extra): ?>
                                                        <div class="text-success">
                                                            + <?= htmlspecialchars((string) $extra['ingredient_name'], ENT_QUOTES, 'UTF-8') ?>
                                                            <?php if ((float) $extra['extra_price'] > 0): ?>
                                                                (<span class="product-price" data-usd="<?= (float) $extra['extra_price'] ?>">+$<?= number_format((float) $extra['extra_price'], 2) ?></span>)
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>

                                                    <?php foreach ($item['removed'] as $rem): ?>
                                                        <div class="text-danger text-decoration-line-through">
                                                            No <?= htmlspecialchars((string) $rem['ingredient_name'], ENT_QUOTES, 'UTF-8') ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="fw-bold text-nowrap product-price" data-usd="<?= (float) $item['subtotal'] ?>">
                                            $<?= number_format((float) $item['subtotal'], 2) ?>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        
                        <?php
                        // Calculamos el impuesto guardado en el pedido como diferencia entre total y (subtotal - descuento)
                        $lastOrderNet = max(0.0, (float) $lastOrder->getSubtotal() - (float) $lastOrder->getDiscount());
                        $lastOrderTax = round(max(0.0, (float) $lastOrder->getTotal() - $lastOrderNet), 2);
                        ?>
                        <?php // Resumen económico del último pedido (subtotal, descuento si existe y total) ?>
                        <div class="bg-light rounded p-3">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Subtotal</span>
                                <span class="product-price" data-usd="<?= (float) $lastOrder->getSubtotal() ?>">
                                    $<?= number_format((float) $lastOrder->getSubtotal(), 2) ?>
                                </span>
                            </div>

                            <?php if ((float) $lastOrder->getDiscount() > 0): ?>
                                <div class="d-flex justify-content-between small text-success mb-1">
                                    <span>Discount</span>
                                    <span>
                                        -<span class="product-price" data-usd="<?= (float) $lastOrder->getDiscount() ?>">$<?= number_format((float) $lastOrder->getDiscount(), 2) ?></span>
                                    </span>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Sales Tax</span>
                                <span class="product-price" data-usd="<?= $lastOrderTax ?>">
                                    $<?= number_format($lastOrderTax, 2) ?>
                                </span>
                            </div>

                            <hr class="my-2">
                            <div class="d-flex justify-content-between fw-bold fs-5">
                                <span>Total</span>
                                <span class="product-price" data-usd="<?= (float) $lastOrder->getTotal() ?>">
                                    $<?= number_format((float) $lastOrder->getTotal(), 2) ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php // BLOQUE 2: Historial de pedidos anteriores (solo se muestra si tiene más de 1 pedido) ?>
            <?php if (!empty($pastOrders)): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="profile-title h4 mb-0">Order History</h2>
                            <span class="text-muted small"><?= count($pastOrders) ?> previous</span>
                        </div>

                        <?php // Usamos <details> y <summary> nativos de HTML para desplegar cada pedido sin necesidad de JavaScript ?>
                        <?php foreach ($pastOrders as $pastOrder): ?>
                            <?php
                            $pastStatus     = strtolower((string) $pastOrder->getStatus());
                            $pastBadgeClass = $statusBadgeMap[$pastStatus] ?? 'bg-secondary';
                            $pastOrderTs    = strtotime((string) $pastOrder->getOrderDate());
                            $pastOrderDate  = $pastOrderTs ? date('M d, Y · H:i', $pastOrderTs) : (string) $pastOrder->getOrderDate();
                            $pastPayStatus  = strtolower((string) $pastOrder->getPaymentStatus());
                            $pastPayLabel   = $pastPayStatus === 'payed' ? 'Paid' : ucfirst($pastPayStatus);
                            ?>
                            <details class="border rounded p-3 mb-3">
                                <summary class="d-flex flex-wrap justify-content-between align-items-center gap-2 list-group-item-action" style="cursor: pointer;">
                                    <div>
                                        <strong>Order #<?= (int) $pastOrder->getId() ?></strong>
                                        <span class="text-muted small ms-2">
                                            <?= htmlspecialchars($pastOrderDate, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="badge text-uppercase <?= $pastBadgeClass ?>">
                                            <?= htmlspecialchars(ucfirst($pastStatus), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <span class="fw-bold product-price" data-usd="<?= (float) $pastOrder->getTotal() ?>">
                                            $<?= number_format((float) $pastOrder->getTotal(), 2) ?>
                                        </span>
                                    </div>
                                </summary>

                                <div class="mt-3 pt-3 border-top">
                                    <div class="d-flex justify-content-between text-muted small mb-2">
                                        <span>
                                            Payment: <?= $pastOrder->getPaymentMethod() === 'cash' ? 'Cash on Delivery' : 'Credit Card' ?>
                                            (<?= htmlspecialchars($pastPayLabel, ENT_QUOTES, 'UTF-8') ?>)
                                        </span>
                                        <span><?= count($pastOrder->getItems()) ?> item(s)</span>
                                    </div>

                                    <ul class="list-group list-group-flush mb-3">
                                        <?php foreach ($pastOrder->getItems() as $item): ?>
                                            <li class="list-group-item px-0 py-2">
                                                <div class="d-flex justify-content-between align-items-start gap-2">
                                                    <div>
                                                        <div class="fw-semibold small">
                                                            <?= (int) $item['amount'] ?>x
                                                            <?= htmlspecialchars((string) $item['product_name'], ENT_QUOTES, 'UTF-8') ?>
                                                        </div>

                                                        <?php if (!empty($item['added']) || !empty($item['removed'])): ?>
                                                            <div class="mt-1 small">
                                                                <?php foreach ($item['added'] as $extra): ?>
                                                                    <div class="text-success">
                                                                        + <?= htmlspecialchars((string) $extra['ingredient_name'], ENT_QUOTES, 'UTF-8') ?>
                                                                        <?php if ((float) $extra['extra_price'] > 0): ?>
                                                                            (<span class="product-price" data-usd="<?= (float) $extra['extra_price'] ?>">+$<?= number_format((float) $extra['extra_price'], 2) ?></span>)
                                                                        <?php endif; ?>
                                                                    </div>
                                                                <?php endforeach; ?>

                                                                <?php foreach ($item['removed'] as $rem): ?>
                                                                    <div class="text-danger text-decoration-line-through">
                                                                        No <?= htmlspecialchars((string) $rem['ingredient_name'], ENT_QUOTES, 'UTF-8') ?>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>

                                                    <span class="small fw-semibold text-nowrap product-price" data-usd="<?= (float) $item['subtotal'] ?>">
                                                        $<?= number_format((float) $item['subtotal'], 2) ?>
                                                    </span>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    
                                    <?php
                                    // Calculamos el impuesto histórico de este pedido para cuadrar subtotal - descuento + tax = total
                                    $pastOrderNet = max(0.0, (float) $pastOrder->getSubtotal() - (float) $pastOrder->getDiscount());
                                    $pastOrderTax = round(max(0.0, (float) $pastOrder->getTotal() - $pastOrderNet), 2);
                                    ?>
                                    <div class="bg-light rounded p-2 px-3 small">
                                        <div class="d-flex justify-content-between text-muted">
                                            <span>Subtotal</span>
                                            <span class="product-price" data-usd="<?= (float) $pastOrder->getSubtotal() ?>">
                                                $<?= number_format((float) $pastOrder->getSubtotal(), 2) ?>
                                            </span>
                                        </div>
                                        <?php if ((float) $pastOrder->getDiscount() > 0): ?>
                                            <div class="d-flex justify-content-between text-success">
                                                <span>Discount</span>
                                                <span>
                                                    -<span class="product-price" data-usd="<?= (float) $pastOrder->getDiscount() ?>">$<?= number_format((float) $pastOrder->getDiscount(), 2) ?></span>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="d-flex justify-content-between text-muted">
                                            <span>Sales Tax</span>
                                            <span class="product-price" data-usd="<?= $pastOrderTax ?>">
                                                $<?= number_format($pastOrderTax, 2) ?>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between fw-bold mt-1 pt-1 border-top">
                                            <span>Total</span>
                                            <span class="product-price" data-usd="<?= (float) $pastOrder->getTotal() ?>">
                                                $<?= number_format((float) $pastOrder->getTotal(), 2) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>