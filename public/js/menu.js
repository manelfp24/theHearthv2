function updateQty(productId, delta) {
    const qtyEl = document.getElementById(`qty-${productId}`);
    if (!qtyEl) return;

    const currentQty = parseInt(qtyEl.textContent, 10) || 0;
    const nextQty = Math.max(0, Math.min(50, currentQty + delta));
    qtyEl.textContent = nextQty;
}

function addToCart(productId) {
    const qtyEl = document.getElementById(`qty-${productId}`);
    const qty = qtyEl ? (parseInt(qtyEl.textContent, 10) || 0) : 1;

    // Si el contador está en 0, añadimos 1 unidad por comodidad
    const finalQty = qty > 0 ? qty : 1;

    const baseUrl = window.BASE_URL || '';
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `${baseUrl}index.php?controller=Cart&action=add`;

    const inputId = document.createElement('input');
    inputId.type = 'hidden';
    inputId.name = 'id';
    inputId.value = productId;

    const inputQty = document.createElement('input');
    inputQty.type = 'hidden';
    inputQty.name = 'qty';
    inputQty.value = finalQty;

    form.appendChild(inputId);
    form.appendChild(inputQty);
    document.body.appendChild(form);
    form.submit();
}

// Conectamos los botones '-', '+' y 'ADD' de la carta
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.qty-btn[data-product-id]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const productId = Number(btn.dataset.productId);
            const delta = Number(btn.dataset.delta);
            updateQty(productId, delta);
        });
    });

    document.querySelectorAll('.btn-hearth-add[data-product-id]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const productId = Number(btn.dataset.productId);
            addToCart(productId);
        });
    });
});