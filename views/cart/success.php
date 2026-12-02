<div class="container success-container">

    <div class="success-icon-wrapper">
        ✓
    </div>

    <h1 class="section-main-title mb-3">Order Received</h1>

    <p class="section-description success-text">
        Thank you for dining with The Hearth. Your order has been sent to the kitchen and is being prepared with care.
    </p>

    <?php
        $orderIdDisplay = $_GET['order_id'] ?? ($_SESSION['last_order_id'] ?? null);
        $hasValidId = is_scalar($orderIdDisplay) && ctype_digit((string) $orderIdDisplay);
    ?>

    <div class="order-box">
        <span class="order-label">Order Number</span>
        <span class="order-number">
            #<?= $hasValidId ? htmlspecialchars((string) $orderIdDisplay, ENT_QUOTES, 'UTF-8') : '---' ?>
        </span>
    </div>

    <a href="index.php?controller=Product" class="btn-sweep-black">
        Return to Menu
    </a>

</div>