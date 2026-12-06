<?php
// Vista SPA del Panel de Administración (gestionada dinámicamente con JS y la API PHP)
?>

<div id="admin-spa-root" class="container py-5 cart-container">

    <?php // BARRA SUPERIOR DEL PANEL (oculta mientras estamos en la vista de login) ?>
    <header id="admin-topbar" class="card border-0 shadow-sm mb-4 d-none">
        <div class="card-body p-4 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <h1 class="profile-title h3 mb-1">Admin Dashboard</h1>
                <p id="admin-welcome-name" class="text-muted small mb-0"></p>
            </div>

            <nav aria-label="Admin sections" class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-dark btn-sm text-uppercase fw-bold px-3" data-admin-tab="products">
                    Products
                </button>
                <button type="button" class="btn btn-outline-dark btn-sm text-uppercase fw-bold px-3" data-admin-tab="orders">
                    Orders
                </button>
                <button type="button" class="btn btn-outline-dark btn-sm text-uppercase fw-bold px-3" data-admin-tab="users">
                    Users
                </button>
                <button type="button" id="admin-logout-btn" class="btn btn-outline-red btn-sm text-uppercase fw-bold px-3 ms-lg-2">
                    Log Out
                </button>
            </nav>
        </div>
    </header>

    <?php // BANNER GLOBAL DE NOTIFICACIONES (éxito / error) ?>
    <div id="admin-alert-box" class="alert d-none mb-4" role="alert" aria-live="polite"></div>

    <?php // =====================================================================
          // VISTA 1: INICIO DE SESIÓN DEL ADMINISTRADOR (vía API + sessionStorage)
          // ===================================================================== ?>
    <section data-admin-view="login" aria-labelledby="admin-login-heading">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card login-card">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <h1 id="admin-login-heading" class="login-title h2">Admin Access</h1>
                            <p class="text-muted small mb-0">Sign in with an administrator account to manage The Hearth.</p>
                        </div>

                        <div id="admin-login-error" class="alert alert-danger d-none" role="alert"></div>

                        <form id="admin-login-form">
                            <div class="mb-3">
                                <label for="admin-login-email" class="form-label login-form-label">Admin Email</label>
                                <input type="email" id="admin-login-email" class="form-control login-input" required autocomplete="username">
                            </div>

                            <div class="mb-4">
                                <label for="admin-login-password" class="form-label login-form-label">Password</label>
                                <input type="password" id="admin-login-password" class="form-control login-input" required autocomplete="current-password">
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn login-btn">Enter Dashboard</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php // =====================================================================
          // VISTA 2: GESTIÓN DE PRODUCTOS (listar, filtrar, ordenar, crear, editar, activar/desactivar)
          // ===================================================================== ?>
    <section data-admin-view="products" class="d-none" aria-labelledby="admin-products-heading">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <h2 id="admin-products-heading" class="profile-title h4 mb-1">Products Management</h2>
                        <div class="small text-muted">
                            <span id="products-stat-total">0 product(s) shown</span>
                            <span class="mx-2">·</span>
                            <span id="products-stat-active" class="text-success fw-semibold">0 active</span>
                        </div>
                    </div>

                    <button type="button" id="btn-new-product" class="btn btn-dark btn-sm text-uppercase fw-bold px-3 py-2">
                        + New Product
                    </button>
                </div>

                <?php // Barra de filtros en tiempo real para productos ?>
                <div class="row g-2 mb-4 bg-light p-3 rounded border">
                    <div class="col-md-4">
                        <label for="filter-product-search" class="form-label small fw-bold mb-1">Search (Name, ID, Description)</label>
                        <input type="text" id="filter-product-search" class="form-control form-control-sm" placeholder="e.g. Tomahawk or 1">
                    </div>
                    <div class="col-md-3">
                        <label for="filter-product-category" class="form-label small fw-bold mb-1">Category</label>
                        <select id="filter-product-category" class="form-select form-select-sm"></select>
                    </div>
                    <div class="col-md-2">
                        <label for="filter-product-status" class="form-label small fw-bold mb-1">Status</label>
                        <select id="filter-product-status" class="form-select form-select-sm">
                            <option value="">All</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filter-product-max-price" class="form-label small fw-bold mb-1">Max Price ($)</label>
                        <input type="number" id="filter-product-max-price" class="form-control form-control-sm" min="0" step="0.01" placeholder="Any">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" id="btn-clear-product-filters" class="btn btn-outline-secondary btn-sm w-100">Reset</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="admin-products-table" class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="sortable" data-sort-table="products" data-sort-field="id">ID</th>
                                <th scope="col" class="sortable" data-sort-table="products" data-sort-field="name">Name</th>
                                <th scope="col" class="sortable" data-sort-table="products" data-sort-field="category_name">Category</th>
                                <th scope="col" class="sortable" data-sort-table="products" data-sort-field="price">Price</th>
                                <th scope="col" class="sortable" data-sort-table="products" data-sort-field="active">Status</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="admin-products-tbody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <?php // =====================================================================
          // VISTA 3: GESTIÓN DE PEDIDOS (listar, filtrar, ordenar, añadir/quitar platos, cambiar total)
          // ===================================================================== ?>
    <section data-admin-view="orders" class="d-none" aria-labelledby="admin-orders-heading">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <h2 id="admin-orders-heading" class="profile-title h4 mb-1">Orders Management</h2>
                        <div class="small text-muted">
                            <span id="orders-stat-count">0 order(s) shown</span>
                            <span class="mx-2">·</span>
                            <span id="orders-stat-revenue" class="fw-semibold text-dark">Revenue: $0.00</span>
                            <span class="mx-2">·</span>
                            <span id="orders-stat-pending" class="text-warning fw-semibold">0 pending</span>
                        </div>
                    </div>
                </div>

                <?php // Barra de filtros en tiempo real para pedidos ?>
                <div class="row g-2 mb-4 bg-light p-3 rounded border">
                    <div class="col-md-5">
                        <label for="filter-order-search" class="form-label small fw-bold mb-1">Search (Order ID, Customer, Dish)</label>
                        <input type="text" id="filter-order-search" class="form-control form-control-sm" placeholder="e.g. Manel, 15, Wagyu">
                    </div>
                    <div class="col-md-3">
                        <label for="filter-order-status" class="form-label small fw-bold mb-1">Order Status</label>
                        <select id="filter-order-status" class="form-select form-select-sm">
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="processing">Processing</option>
                            <option value="dispatched">Dispatched</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="filter-order-min-total" class="form-label small fw-bold mb-1">Min Total ($)</label>
                        <input type="number" id="filter-order-min-total" class="form-control form-control-sm" min="0" step="0.01" placeholder="0.00">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" id="btn-clear-order-filters" class="btn btn-outline-secondary btn-sm w-100">Reset</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="admin-orders-table" class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="sortable" data-sort-table="orders" data-sort-field="id">Order #</th>
                                <th scope="col" class="sortable" data-sort-table="orders" data-sort-field="customer_name">Customer</th>
                                <th scope="col" class="sortable" data-sort-table="orders" data-sort-field="order_date">Date</th>
                                <th scope="col">Items</th>
                                <th scope="col" class="sortable" data-sort-table="orders" data-sort-field="status">Status</th>
                                <th scope="col" class="sortable" data-sort-table="orders" data-sort-field="total">Total</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="admin-orders-tbody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <?php // =====================================================================
          // VISTA 4: LISTADO DE USUARIOS Y CONSULTA DE SU HISTORIAL DE PEDIDOS
          // ===================================================================== ?>
    <section data-admin-view="users" class="d-none" aria-labelledby="admin-users-heading">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 id="admin-users-heading" class="profile-title h4 mb-3">Registered Users</h2>

                <div class="row g-2 mb-4 bg-light p-3 rounded border">
                    <div class="col-md-7">
                        <label for="filter-user-search" class="form-label small fw-bold mb-1">Search (ID, Name, Email)</label>
                        <input type="text" id="filter-user-search" class="form-control form-control-sm" placeholder="e.g. manelcustomer@gmail.com">
                    </div>
                    <div class="col-md-4">
                        <label for="filter-user-rol" class="form-label small fw-bold mb-1">Role</label>
                        <select id="filter-user-rol" class="form-select form-select-sm">
                            <option value="">All roles</option>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" id="btn-clear-user-filters" class="btn btn-outline-secondary btn-sm w-100">Reset</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="admin-users-table" class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Name</th>
                                <th scope="col">Email</th>
                                <th scope="col">Phone</th>
                                <th scope="col">Role</th>
                                <th scope="col">Orders</th>
                                <th scope="col">Total Spent</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="admin-users-tbody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php // Panel desplegable para ver el historial de pedidos del usuario seleccionado ?>
        <div id="user-orders-panel" class="card border-0 shadow-sm d-none">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 id="user-orders-title" class="profile-title h5 mb-0">Order History</h3>
                    <button type="button" id="btn-close-user-orders" class="btn btn-sm btn-outline-secondary">Close</button>
                </div>
                <div id="user-orders-list"></div>
            </div>
        </div>
    </section>

</div>

<?php // =====================================================================
      // MODAL 1: CREAR / EDITAR PRODUCTO
      // ===================================================================== ?>
<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="product-modal-title" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="product-form">
                <div class="modal-header">
                    <h2 id="product-modal-title" class="modal-title h5">Product</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="product-id">

                    <div class="mb-3">
                        <label for="product-name" class="form-label fw-bold small">Product Name</label>
                        <input type="text" id="product-name" class="form-control" required>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="product-category" class="form-label fw-bold small">Category</label>
                            <select id="product-category" class="form-select" required></select>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="product-price" class="form-label fw-bold small">Price ($)</label>
                            <input type="number" id="product-price" class="form-control" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="product-image" class="form-label fw-bold small">Image Path</label>
                        <input type="text" id="product-image" class="form-control" placeholder="img/tomahawk.webp">
                    </div>

                    <div class="mb-3">
                        <label for="product-description" class="form-label fw-bold small">Description</label>
                        <textarea id="product-description" class="form-control" rows="3"></textarea>
                    </div>

                    <div id="product-active-wrap" class="form-check d-none">
                        <input type="checkbox" id="product-active" class="form-check-input">
                        <label for="product-active" class="form-check-label">Active on Menu</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark">Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php // =====================================================================
      // MODAL 2: GESTIONAR PEDIDO (estado, precio final y añadir/quitar platos)
      // ===================================================================== ?>
<div class="modal fade" id="orderModal" tabindex="-1" aria-labelledby="order-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="order-modal-title" class="modal-title h5">Manage Order</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <?php // Bloque A: Estado, estado del pago y modificación de precio final ?>
                <form id="order-header-form" class="mb-4 pb-3 border-bottom">
                    <input type="hidden" id="order-edit-id">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="order-edit-status" class="form-label fw-bold small">Order Status</label>
                            <select id="order-edit-status" class="form-select">
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="processing">Processing</option>
                                <option value="dispatched">Dispatched</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="order-edit-payment-status" class="form-label fw-bold small">Payment Status</label>
                            <select id="order-edit-payment-status" class="form-select">
                                <option value="pending">Pending</option>
                                <option value="payed">Payed</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="order-edit-subtotal" class="form-label fw-bold small">Subtotal</label>
                            <input type="text" id="order-edit-subtotal" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-md-4">
                            <label for="order-edit-discount" class="form-label fw-bold small">Discount ($)</label>
                            <input type="number" id="order-edit-discount" class="form-control" min="0" step="0.01" required>
                        </div>
                        <div class="col-md-4">
                            <label for="order-edit-total" class="form-label fw-bold small">Final Total ($)</label>
                            <input type="number" id="order-edit-total" class="form-control" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-dark btn-sm px-3">Save Status &amp; Final Price</button>
                    </div>
                </form>

                <?php // Bloque B: Platos actuales del pedido (con botón para eliminar líneas) ?>
                <h3 class="h6 fw-bold mb-2">Order Items</h3>
                <div id="order-edit-items-list" class="mb-4"></div>

                <?php // Bloque C: Añadir un nuevo plato al pedido recalculando automáticamente ?>
                <form id="order-add-item-form" class="bg-light p-3 rounded border">
                    <h3 class="h6 fw-bold mb-2">Add Product to Order</h3>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-7">
                            <label for="order-add-product-select" class="form-label small fw-bold mb-1">Product</label>
                            <select id="order-add-product-select" class="form-select form-select-sm" required></select>
                        </div>
                        <div class="col-md-2">
                            <label for="order-add-product-amount" class="form-label small fw-bold mb-1">Qty</label>
                            <input type="number" id="order-add-product-amount" class="form-control form-control-sm" min="1" value="1" required>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-outline-dark btn-sm w-100 fw-bold">+ Add Item</button>
                        </div>
                    </div>
                </form>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php // Cargamos los 3 scripts del panel en orden con defer (para asegurar que window.BASE_URL y Bootstrap ya existan) ?>
<script src="<?= BASE_URL ?>public/js/admin_classes.js" defer></script>
<script src="<?= BASE_URL ?>public/js/admin_API.js" defer></script>
<script src="<?= BASE_URL ?>public/js/admin_view.js" defer></script>