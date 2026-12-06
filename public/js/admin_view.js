//Clase para gestionar todas las vistas del Panel de Administración
class AdminViewManager {
    constructor(api) {
        this.api = api;

        // estado en memoria del panel (datos traídos de la API)
        this.admin = AdminStorage.getSession();
        this.categories = [];
        this.products = [];
        this.orders = [];
        this.users = [];
        this.selectedUserIdForHistory = null;

        // recuperamos las preferencias guardadas en localStorage (última vista y ordenación)
        const prefs = AdminStorage.getPreferences();
        this.currentView = prefs.lastView || 'products';
        this.productSort = prefs.productSort || { field: 'id', dir: 'asc' };
        this.orderSort = prefs.orderSort || { field: 'order_date', dir: 'desc' };

        // referencias del DOM
        this.topbar = document.getElementById('admin-topbar');
        this.welcomeName = document.getElementById('admin-welcome-name');
        this.alertBox = document.getElementById('admin-alert-box');
        this.views = document.querySelectorAll('[data-admin-view]');
        this.tabButtons = document.querySelectorAll('[data-admin-tab]');
    }

    // inicializamos eventos y decidimos si mostramos el login o cargar los datos del panel
    async init() {
        this.bindEvents();

        if (!this.admin) {
            this.switchView('login', false);
            return;
        }

        this.updateAdminHeader();
        const initialView = ['products', 'orders', 'users'].includes(this.currentView)
            ? this.currentView
            : 'products';

        this.switchView(initialView, false);
        await this.loadInitialData();
    }

    // Conecta todos los listeners de formularios, pestañas, filtros y cabeceras ordenables
    bindEvents() {
        // Login del administrador
        const loginForm = document.getElementById('admin-login-form');
        loginForm.addEventListener('submit', (e) => this.handleLogin(e));

        // Logout del administrador
        const logoutBtn = document.getElementById('admin-logout-btn');
        logoutBtn.addEventListener('click', () => this.handleLogout());

        // Cambio de pestañas entre Productos, Pedidos y Usuarios sin recargar
        this.tabButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetView = btn.dataset.adminTab;
                this.switchView(targetView, true);
            });
        });

        // Filtros de Productos
        ['filter-product-search', 'filter-product-max-price'].forEach((id) => {
            document.getElementById(id).addEventListener('input', () => this.renderProducts());
        });
        ['filter-product-category', 'filter-product-status'].forEach((id) => {
            document.getElementById(id).addEventListener('change', () => this.renderProducts());
        });
        document.getElementById('btn-clear-product-filters').addEventListener('click', () => {
            document.getElementById('filter-product-search').value = '';
            document.getElementById('filter-product-category').value = '';
            document.getElementById('filter-product-status').value = '';
            document.getElementById('filter-product-max-price').value = '';
            this.renderProducts();
        });

        // Filtros de Pedidos
        ['filter-order-search', 'filter-order-min-total'].forEach((id) => {
            document.getElementById(id).addEventListener('input', () => this.renderOrders());
        });
        document.getElementById('filter-order-status').addEventListener('change', () => this.renderOrders());
        document.getElementById('btn-clear-order-filters').addEventListener('click', () => {
            document.getElementById('filter-order-search').value = '';
            document.getElementById('filter-order-status').value = '';
            document.getElementById('filter-order-min-total').value = '';
            this.renderOrders();
        });

        // Filtros de Usuarios
        document.getElementById('filter-user-search').addEventListener('input', () => this.renderUsers());
        document.getElementById('filter-user-rol').addEventListener('change', () => this.renderUsers());
        document.getElementById('btn-clear-user-filters').addEventListener('click', () => {
            document.getElementById('filter-user-search').value = '';
            document.getElementById('filter-user-rol').value = '';
            this.renderUsers();
        });

        // Cerrar el panel lateral/inferior del historial de pedidos de un usuario
        document.getElementById('btn-close-user-orders').addEventListener('click', () => {
            this.selectedUserIdForHistory = null;
            document.getElementById('user-orders-panel').classList.add('d-none');
        });

        // Cabeceras de tabla ordenables (.sortable) para Productos y Pedidos
        document.querySelectorAll('.sortable[data-sort-table]').forEach((th) => {
            th.addEventListener('click', () => {
                const table = th.dataset.sortTable;
                const field = th.dataset.sortField;
                this.toggleSort(table, field);
            });
        });

        // Botón "Nuevo Producto" y envío del formulario del modal de producto
        document.getElementById('btn-new-product').addEventListener('click', () => this.openProductModal(null));
        document.getElementById('product-form').addEventListener('submit', (e) => this.handleProductSubmit(e));

        // Formularios del modal de pedido (actualizar estado/precio y añadir producto)
        document.getElementById('order-header-form').addEventListener('submit', (e) => this.handleOrderHeaderSubmit(e));
        document.getElementById('order-add-item-form').addEventListener('submit', (e) => this.handleAddOrderItem(e));

        // Cuando el empleado cambia manualmente el descuento, precalculamos el Total con el 8.875% de impuesto
        document.getElementById('order-edit-discount').addEventListener('input', (e) => {
            const orderId = Number(document.getElementById('order-edit-id').value);
            const order = this.orders.find((o) => o.id === orderId);
            if (!order) return;

            const discountVal = Math.max(0, Number(e.target.value || 0));
            const taxable = Math.max(0, order.subtotal - discountVal);
            const previewTotal = taxable * 1.08875;
            document.getElementById('order-edit-total').value = previewTotal.toFixed(2);
        });
    }

    // Cambia la vista activa ocultando las demás secciones sin recargar la página
    switchView(viewName, savePref = true) {
        const isLogin = viewName === 'login';
        this.topbar.classList.toggle('d-none', isLogin);

        this.views.forEach((section) => {
            const matches = section.dataset.adminView === viewName;
            section.classList.toggle('d-none', !matches);
        });

        // Resaltamos el botón de la pestaña activa
        this.tabButtons.forEach((btn) => {
            const active = btn.dataset.adminTab === viewName;
            btn.classList.toggle('btn-dark', active);
            btn.classList.toggle('btn-outline-dark', !active);
        });

        if (!isLogin) {
            this.currentView = viewName;
            if (savePref) {
                // Guardamos la última pestaña visitada en localStorage
                AdminStorage.savePreferences({ lastView: viewName });
            }
        }
    }

    // Muestra un mensaje global de éxito o error en la parte superior del panel
    showAlert(message, type = 'success') {
        this.alertBox.textContent = message;
        this.alertBox.className = `alert alert-${type} mb-4`;
        this.alertBox.classList.remove('d-none');

        clearTimeout(this.alertTimer);
        this.alertTimer = setTimeout(() => {
            this.alertBox.classList.add('d-none');
        }, 4000);
    }

    // Gestiona errores de red o de sesión caducada (401)
    handleError(error) {
        if (error && error.isUnauthorized) {
            this.admin = null;
            this.switchView('login', false);
            const loginErr = document.getElementById('admin-login-error');
            loginErr.textContent = error.message || 'Session expired. Please log in again.';
            loginErr.classList.remove('d-none');
            return;
        }
        this.showAlert(error.message || 'An unexpected error occurred.', 'danger');
    }

    // Actualiza el nombre del administrador en la barra superior
    updateAdminHeader() {
        if (!this.admin) return;
        this.welcomeName.textContent = `${this.admin.name} ${this.admin.last_name} (${this.admin.email})`;
    }

    // --- LOGIN / LOGOUT ---

    async handleLogin(event) {
        event.preventDefault();
        const email = document.getElementById('admin-login-email').value.trim();
        const password = document.getElementById('admin-login-password').value;
        const errorBox = document.getElementById('admin-login-error');
        errorBox.classList.add('d-none');

        try {
            const adminData = await this.api.login(email, password);
            this.admin = adminData;
            AdminStorage.saveSession(adminData);
            this.updateAdminHeader();

            // Limpiamos contraseña del formulario
            document.getElementById('admin-login-password').value = '';

            // Volvemos a la última vista guardada en localStorage (o products por defecto)
            const prefs = AdminStorage.getPreferences();
            const target = ['products', 'orders', 'users'].includes(prefs.lastView) ? prefs.lastView : 'products';
            this.switchView(target, false);

            await this.loadInitialData();
            this.showAlert(`Welcome back, ${adminData.name}!`, 'success');
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.classList.remove('d-none');
        }
    }

    async handleLogout() {
        try {
            await this.api.logout();
        } catch (error) {
            // Aunque falle la red, limpiamos igualmente el cliente
        } finally {
            AdminStorage.clearSession();
            this.admin = null;
            this.products = [];
            this.orders = [];
            this.users = [];
            this.alertBox.classList.add('d-none');
            this.switchView('login', false);
        }
    }

    // Carga asíncrona inicial de categorías, productos, pedidos y usuarios en paralelo
    async loadInitialData() {
        try {
            const [categories, products, orders, users] = await Promise.all([
                this.api.getCategories(),
                this.api.getProducts(),
                this.api.getOrders(),
                this.api.getUsers(),
            ]);

            this.categories = categories;
            this.products = products;
            this.orders = orders;
            this.users = users;

            this.populateCategorySelects();
            this.populateOrderProductSelect();
            this.renderProducts();
            this.renderOrders();
            this.renderUsers();
        } catch (error) {
            this.handleError(error);
        }
    }

    // Rellena los <select> de categorías (en el filtro y en el modal de producto)
    populateCategorySelects() {
        const filterSelect = document.getElementById('filter-product-category');
        const modalSelect = document.getElementById('product-category');

        filterSelect.replaceChildren();
        const allOpt = document.createElement('option');
        allOpt.value = '';
        allOpt.textContent = 'All categories';
        filterSelect.appendChild(allOpt);

        modalSelect.replaceChildren();

        this.categories.forEach((cat) => {
            const opt1 = document.createElement('option');
            opt1.value = cat.id;
            opt1.textContent = cat.name;
            filterSelect.appendChild(opt1);

            const opt2 = document.createElement('option');
            opt2.value = cat.id;
            opt2.textContent = cat.name;
            modalSelect.appendChild(opt2);
        });
    }

    // Rellena el desplegable de productos activos para poder añadir platos a un pedido existente
    populateOrderProductSelect() {
        const select = document.getElementById('order-add-product-select');
        select.replaceChildren();

        // Filtramos solo productos activos usando filter()
        const activeProducts = this.products.filter((prod) => prod.isActive());

        activeProducts.forEach((prod) => {
            const opt = document.createElement('option');
            opt.value = prod.id;
            opt.textContent = `${prod.name} (${prod.getFormattedPrice()})`;
            select.appendChild(opt);
        });
    }

    // --- ORDENACIÓN DE TABLAS ---

    toggleSort(table, field) {
        const sortState = table === 'products' ? this.productSort : this.orderSort;
        if (sortState.field === field) {
            sortState.dir = sortState.dir === 'asc' ? 'desc' : 'asc';
        } else {
            sortState.field = field;
            sortState.dir = 'asc';
        }

        // Guardamos el criterio de ordenación en localStorage
        if (table === 'products') {
            AdminStorage.savePreferences({ productSort: sortState });
            this.renderProducts();
        } else {
            AdminStorage.savePreferences({ orderSort: sortState });
            this.renderOrders();
        }
    }

    sortCollection(list, { field, dir }, valueGetter) {
        const factor = dir === 'asc' ? 1 : -1;
        // Copiamos con [...list] para no mutar el array original y aplicamos sort()
        return [...list].sort((a, b) => {
            const valA = valueGetter(a, field);
            const valB = valueGetter(b, field);

            if (typeof valA === 'number' && typeof valB === 'number') {
                return (valA - valB) * factor;
            }
            return String(valA).localeCompare(String(valB)) * factor;
        });
    }

    // --- RENDER Y ACCIONES DE PRODUCTOS ---

    renderProducts() {
        const filters = {
            search: document.getElementById('filter-product-search').value,
            categoryId: document.getElementById('filter-product-category').value,
            status: document.getElementById('filter-product-status').value,
            maxPrice: document.getElementById('filter-product-max-price').value,
        };

        // Filtramos con filter() y luego ordenamos con sort()
        const filtered = this.products.filter((prod) => prod.matchesFilter(filters));
        const sorted = this.sortCollection(filtered, this.productSort, (prod, field) => {
            if (field === 'id' || field === 'price' || field === 'active') {
                return Number(prod[field]);
            }
            return prod[field] || '';
        });

        // Estadísticas rápidas usando filter()
        const activeCount = filtered.filter((p) => p.isActive()).length;
        document.getElementById('products-stat-total').textContent = `${filtered.length} product(s) shown`;
        document.getElementById('products-stat-active').textContent = `${activeCount} active`;

        const tbody = document.getElementById('admin-products-tbody');
        tbody.replaceChildren();

        if (sorted.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6;
            td.className = 'text-center text-muted py-4';
            td.textContent = 'No products match the current filters.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        sorted.forEach((product) => {
            const tr = document.createElement('tr');

            const tdId = document.createElement('td');
            tdId.textContent = `#${product.id}`;

            const tdName = document.createElement('td');
            const strongName = document.createElement('strong');
            strongName.textContent = product.name;
            const smallDesc = document.createElement('div');
            smallDesc.className = 'small text-muted';
            smallDesc.textContent = product.description;
            tdName.append(strongName, smallDesc);

            const tdCat = document.createElement('td');
            tdCat.textContent = product.category_name;

            const tdPrice = document.createElement('td');
            tdPrice.className = 'fw-semibold';
            tdPrice.textContent = product.getFormattedPrice();

            const tdStatus = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = `badge ${product.isActive() ? 'bg-success' : 'bg-secondary'}`;
            badge.textContent = product.isActive() ? 'Active' : 'Inactive';
            tdStatus.appendChild(badge);

            const tdActions = document.createElement('td');
            tdActions.className = 'text-nowrap';

            const btnEdit = document.createElement('button');
            btnEdit.type = 'button';
            btnEdit.className = 'btn btn-sm btn-outline-dark me-2';
            btnEdit.textContent = 'Edit';
            btnEdit.addEventListener('click', () => this.openProductModal(product));

            const btnToggle = document.createElement('button');
            btnToggle.type = 'button';
            btnToggle.className = `btn btn-sm ${product.isActive() ? 'btn-outline-danger' : 'btn-outline-success'}`;
            btnToggle.textContent = product.isActive() ? 'Deactivate' : 'Activate';
            btnToggle.addEventListener('click', () => this.handleToggleProduct(product.id));

            tdActions.append(btnEdit, btnToggle);
            tr.append(tdId, tdName, tdCat, tdPrice, tdStatus, tdActions);
            tbody.appendChild(tr);
        });
    }

    openProductModal(product = null) {
        const modalEl = document.getElementById('productModal');
        const titleEl = document.getElementById('product-modal-title');
        const activeWrap = document.getElementById('product-active-wrap');

        if (product) {
            titleEl.textContent = `Edit Product #${product.id}`;
            document.getElementById('product-id').value = product.id;
            document.getElementById('product-name').value = product.name;
            document.getElementById('product-category').value = product.category_id;
            document.getElementById('product-price').value = product.price.toFixed(2);
            document.getElementById('product-image').value = product.image;
            document.getElementById('product-description').value = product.description;
            document.getElementById('product-active').checked = product.isActive();
            activeWrap.classList.remove('d-none');
        } else {
            titleEl.textContent = 'New Product';
            document.getElementById('product-form').reset();
            document.getElementById('product-id').value = '';
            document.getElementById('product-active').checked = true;
            activeWrap.classList.add('d-none');
        }

        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    async handleProductSubmit(event) {
        event.preventDefault();
        const idVal = document.getElementById('product-id').value.trim();
        const payload = {
            name: document.getElementById('product-name').value.trim(),
            category_id: Number(document.getElementById('product-category').value),
            price: Number(document.getElementById('product-price').value),
            image: document.getElementById('product-image').value.trim(),
            description: document.getElementById('product-description').value.trim(),
        };

        try {
            if (idVal !== '') {
                payload.id = Number(idVal);
                payload.active = document.getElementById('product-active').checked ? 1 : 0;
                const updated = await this.api.updateProduct(payload);
                // Actualizamos el producto en el array usando map()
                this.products = this.products.map((p) => (p.id === updated.id ? updated : p));
                this.showAlert(`Product "${updated.name}" updated.`, 'success');
            } else {
                const created = await this.api.createProduct(payload);
                this.products.push(created);
                this.showAlert(`Product "${created.name}" created.`, 'success');
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('productModal')).hide();
            this.populateOrderProductSelect();
            this.renderProducts();
        } catch (error) {
            this.handleError(error);
        }
    }

    async handleToggleProduct(productId) {
        try {
            const updated = await this.api.toggleProductActive(productId);
            this.products = this.products.map((p) => (p.id === updated.id ? updated : p));
            this.populateOrderProductSelect();
            this.renderProducts();
            const label = updated.isActive() ? 'activated' : 'deactivated';
            this.showAlert(`Product "${updated.name}" ${label}.`, 'success');
        } catch (error) {
            this.handleError(error);
        }
    }

    // --- RENDER Y ACCIONES DE PEDIDOS ---

    getStatusBadgeClass(status) {
        const map = {
            pending: 'bg-warning text-dark',
            confirmed: 'bg-info text-dark',
            processing: 'bg-primary',
            dispatched: 'bg-info text-dark',
            delivered: 'bg-success',
            cancelled: 'bg-danger',
        };
        return map[status] || 'bg-secondary';
    }

    renderOrders() {
        const filters = {
            search: document.getElementById('filter-order-search').value,
            status: document.getElementById('filter-order-status').value,
            minTotal: document.getElementById('filter-order-min-total').value,
        };

        // Filtramos con filter() y ordenamos con sort()
        const filtered = this.orders.filter((order) => order.matchesFilter(filters));
        const sorted = this.sortCollection(filtered, this.orderSort, (order, field) => {
            if (field === 'id' || field === 'total') {
                return Number(order[field]);
            }
            if (field === 'customer_name') {
                return order.getCustomerFullName();
            }
            return order[field] || '';
        });

        // Calculamos ingresos totales de los pedidos filtrados usando reduce()
        const revenue = filtered.reduce((acc, ord) => acc + ord.total, 0);
        const pendingCount = filtered.filter((ord) => ord.status === 'pending').length;
        document.getElementById('orders-stat-count').textContent = `${filtered.length} order(s) shown`;
        document.getElementById('orders-stat-revenue').textContent = `Revenue: $${revenue.toFixed(2)}`;
        document.getElementById('orders-stat-pending').textContent = `${pendingCount} pending`;

        const tbody = document.getElementById('admin-orders-tbody');
        tbody.replaceChildren();

        if (sorted.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 7;
            td.className = 'text-center text-muted py-4';
            td.textContent = 'No orders match the current filters.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        sorted.forEach((order) => {
            const tr = document.createElement('tr');

            const tdId = document.createElement('td');
            tdId.className = 'fw-bold';
            tdId.textContent = `#${order.id}`;

            const tdCustomer = document.createElement('td');
            const custName = document.createElement('div');
            custName.className = 'fw-semibold';
            custName.textContent = order.getCustomerFullName();
            const custMail = document.createElement('div');
            custMail.className = 'small text-muted';
            custMail.textContent = order.customer_email;
            tdCustomer.append(custName, custMail);

            const tdDate = document.createElement('td');
            tdDate.className = 'small';
            tdDate.textContent = order.order_date;

            const tdItems = document.createElement('td');
            tdItems.className = 'small';
            const unitsBadge = document.createElement('div');
            unitsBadge.className = 'fw-semibold';
            unitsBadge.textContent = `${order.getTotalUnits()} item(s)`;
            const summaryTxt = document.createElement('div');
            summaryTxt.className = 'text-muted';
            summaryTxt.textContent = order.getItemNamesSummary();
            tdItems.append(unitsBadge, summaryTxt);

            const tdStatus = document.createElement('td');
            const statusBadge = document.createElement('span');
            statusBadge.className = `badge text-uppercase ${this.getStatusBadgeClass(order.status)}`;
            statusBadge.textContent = order.status;
            const payInfo = document.createElement('div');
            payInfo.className = 'small text-muted mt-1';
            payInfo.textContent = `${order.payment_method} (${order.payment_status})`;
            tdStatus.append(statusBadge, payInfo);

            const tdTotal = document.createElement('td');
            tdTotal.className = 'fw-bold text-nowrap';
            tdTotal.textContent = `$${order.total.toFixed(2)}`;

            const tdActions = document.createElement('td');
            const btnManage = document.createElement('button');
            btnManage.type = 'button';
            btnManage.className = 'btn btn-sm btn-outline-dark';
            btnManage.textContent = 'Manage';
            btnManage.addEventListener('click', () => this.openOrderModal(order.id));
            tdActions.appendChild(btnManage);

            tr.append(tdId, tdCustomer, tdDate, tdItems, tdStatus, tdTotal, tdActions);
            tbody.appendChild(tr);
        });
    }

    openOrderModal(orderId) {
        // Buscamos el pedido actualizado en memoria usando find()
        const order = this.orders.find((o) => o.id === Number(orderId));
        if (!order) return;

        document.getElementById('order-modal-title').textContent = `Manage Order #${order.id} — ${order.getCustomerFullName()}`;
        document.getElementById('order-edit-id').value = order.id;
        document.getElementById('order-edit-status').value = order.status;
        document.getElementById('order-edit-payment-status').value = order.payment_status;
        document.getElementById('order-edit-subtotal').value = `$${order.subtotal.toFixed(2)}`;
        document.getElementById('order-edit-discount').value = order.discount.toFixed(2);
        document.getElementById('order-edit-total').value = order.total.toFixed(2);
        document.getElementById('order-add-product-amount').value = 1;

        this.renderOrderModalItems(order);

        bootstrap.Modal.getOrCreateInstance(document.getElementById('orderModal')).show();
    }

    // Dibuja las líneas de productos del pedido dentro del modal, permitiendo eliminarlas dinámicamente
    renderOrderModalItems(order) {
        const container = document.getElementById('order-edit-items-list');
        container.replaceChildren();

        if (order.items.length === 0) {
            const p = document.createElement('p');
            p.className = 'text-muted small mb-0';
            p.textContent = 'This order has no items.';
            container.appendChild(p);
            return;
        }

        order.items.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'd-flex justify-content-between align-items-center border-bottom py-2 gap-2';

            const left = document.createElement('div');
            const title = document.createElement('div');
            title.className = 'fw-semibold small';
            title.textContent = `${item.amount}x ${item.product_name} ($${Number(item.subtotal).toFixed(2)})`;
            left.appendChild(title);

            // Mostramos si tenía ingredientes extra o quitados
            if (Array.isArray(item.added) && item.added.length > 0) {
                const addedDiv = document.createElement('div');
                addedDiv.className = 'small text-success';
                addedDiv.textContent = `+ ${item.added.map((a) => a.ingredient_name).join(', ')}`;
                left.appendChild(addedDiv);
            }
            if (Array.isArray(item.removed) && item.removed.length > 0) {
                const remDiv = document.createElement('div');
                remDiv.className = 'small text-danger';
                remDiv.textContent = `No ${item.removed.map((r) => r.ingredient_name).join(', ')}`;
                left.appendChild(remDiv);
            }

            const btnRemove = document.createElement('button');
            btnRemove.type = 'button';
            btnRemove.className = 'btn btn-sm btn-outline-danger';
            btnRemove.textContent = 'Remove';
            btnRemove.addEventListener('click', () => this.handleRemoveOrderItem(order.id, item.detail_id));

            row.append(left, btnRemove);
            container.appendChild(row);
        });
    }

    syncUpdatedOrder(updatedOrder) {
        this.orders = this.orders.map((o) => (o.id === updatedOrder.id ? updatedOrder : o));
        this.renderOrders();

        // Refrescamos también la lista de usuarios por si cambió el total gastado
        this.api.getUsers().then((users) => {
            this.users = users;
            this.renderUsers();
        }).catch(() => {});

        // Si tenemos abierto el historial del cliente afectado, lo actualizamos
        if (this.selectedUserIdForHistory === updatedOrder.user_id) {
            this.loadUserOrdersHistory(updatedOrder.user_id);
        }
    }

    async handleOrderHeaderSubmit(event) {
        event.preventDefault();
        const orderId = Number(document.getElementById('order-edit-id').value);
        const status = document.getElementById('order-edit-status').value;
        const payment_status = document.getElementById('order-edit-payment-status').value;
        const discount = document.getElementById('order-edit-discount').value;
        const total = document.getElementById('order-edit-total').value;

        try {
            const updatedOrder = await this.api.updateOrderHeader(orderId, { status, payment_status, discount, total });
            this.syncUpdatedOrder(updatedOrder);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('orderModal')).hide();
            this.showAlert(`Order #${updatedOrder.id} updated.`, 'success');
        } catch (error) {
            this.handleError(error);
        }
    }

    async handleAddOrderItem(event) {
        event.preventDefault();
        const orderId = Number(document.getElementById('order-edit-id').value);
        const productId = Number(document.getElementById('order-add-product-select').value);
        const amount = Number(document.getElementById('order-add-product-amount').value || 1);

        try {
            const updatedOrder = await this.api.addProductToOrder(orderId, productId, amount);
            this.syncUpdatedOrder(updatedOrder);
            this.openOrderModal(updatedOrder.id);
            this.showAlert(`Product added to order #${updatedOrder.id}. Total recalculated.`, 'success');
        } catch (error) {
            this.handleError(error);
        }
    }

    async handleRemoveOrderItem(orderId, orderDetailId) {
        try {
            const updatedOrder = await this.api.removeProductFromOrder(orderId, orderDetailId);
            this.syncUpdatedOrder(updatedOrder);
            this.openOrderModal(updatedOrder.id);
            this.showAlert(`Item removed from order #${updatedOrder.id}. Total recalculated.`, 'success');
        } catch (error) {
            this.handleError(error);
        }
    }

    // --- RENDER DE USUARIOS E HISTORIAL DE PEDIDOS ---

    renderUsers() {
        const filters = {
            search: document.getElementById('filter-user-search').value,
            rol: document.getElementById('filter-user-rol').value,
        };

        const filtered = this.users.filter((user) => user.matchesFilter(filters));

        const tbody = document.getElementById('admin-users-tbody');
        tbody.replaceChildren();

        if (filtered.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 8;
            td.className = 'text-center text-muted py-4';
            td.textContent = 'No users match the current filters.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        filtered.forEach((user) => {
            const tr = document.createElement('tr');

            const tdId = document.createElement('td');
            tdId.textContent = `#${user.id}`;

            const tdName = document.createElement('td');
            tdName.className = 'fw-semibold';
            tdName.textContent = user.getFullName();

            const tdEmail = document.createElement('td');
            tdEmail.textContent = user.email;

            const tdPhone = document.createElement('td');
            tdPhone.textContent = user.phone || '—';

            const tdRol = document.createElement('td');
            const rolBadge = document.createElement('span');
            rolBadge.className = `badge text-uppercase ${user.rol === 'admin' ? 'bg-dark' : 'bg-secondary'}`;
            rolBadge.textContent = user.rol;
            tdRol.appendChild(rolBadge);

            const tdOrders = document.createElement('td');
            tdOrders.textContent = String(user.order_count);

            const tdSpent = document.createElement('td');
            tdSpent.className = 'fw-semibold';
            tdSpent.textContent = user.getFormattedSpent();

            const tdActions = document.createElement('td');
            tdActions.className = 'text-nowrap';

            const btnHistory = document.createElement('button');
            btnHistory.type = 'button';
            btnHistory.className = 'btn btn-sm btn-outline-dark me-2';
            btnHistory.textContent = 'View Orders';
            btnHistory.addEventListener('click', () => this.loadUserOrdersHistory(user.id));
            tdActions.appendChild(btnHistory);

            // Impedimos cambiar el rol de la sesión actual; al resto sí les mostramos el botón Make Admin / Make User
            if (this.admin && user.id === this.admin.id) {
                const selfBadge = document.createElement('span');
                selfBadge.className = 'small text-muted fst-italic';
                selfBadge.textContent = 'Current session';
                tdActions.appendChild(selfBadge);
            } else {
                const nextRol = user.rol === 'admin' ? 'user' : 'admin';
                const btnRole = document.createElement('button');
                btnRole.type = 'button';
                btnRole.className = `btn btn-sm ${user.rol === 'admin' ? 'btn-outline-danger' : 'btn-outline-primary'}`;
                btnRole.textContent = user.rol === 'admin' ? 'Make User' : 'Make Admin';
                btnRole.addEventListener('click', () => this.handleToggleUserRole(user.id, nextRol));
                tdActions.appendChild(btnRole);
            }

            tr.append(tdId, tdName, tdEmail, tdPhone, tdRol, tdOrders, tdSpent, tdActions);
            tbody.appendChild(tr);
        });
    }

    // Cambia el rol de un usuario en la BBDD y actualiza el listado con map()
    async handleToggleUserRole(userId, newRol) {
        try {
            const updatedUser = await this.api.updateUserRole(userId, newRol);
            this.users = this.users.map((u) => (u.id === updatedUser.id ? updatedUser : u));
            this.renderUsers();
            this.showAlert(`Role updated: ${updatedUser.getFullName()} is now ${updatedUser.rol}.`, 'success');
        } catch (error) {
            this.handleError(error);
        }
    }

    async loadUserOrdersHistory(userId) {
        try {
            const { user, orders } = await this.api.getUserOrders(userId);
            this.selectedUserIdForHistory = userId;

            const panel = document.getElementById('user-orders-panel');
            const title = document.getElementById('user-orders-title');
            const listContainer = document.getElementById('user-orders-list');

            title.textContent = user
                ? `Order History — ${user.getFullName()} (${user.email})`
                : `Order History — User #${userId}`;

            listContainer.replaceChildren();

            if (orders.length === 0) {
                const p = document.createElement('p');
                p.className = 'text-muted mb-0';
                p.textContent = 'This user has not placed any orders yet.';
                listContainer.appendChild(p);
            } else {
                orders.forEach((order) => {
                    const card = document.createElement('div');
                    card.className = 'border rounded p-3 mb-2 bg-light';

                    const top = document.createElement('div');
                    top.className = 'd-flex flex-wrap justify-content-between align-items-center gap-2 mb-1';

                    const left = document.createElement('strong');
                    left.textContent = `Order #${order.id} · ${order.order_date}`;

                    const right = document.createElement('div');
                    right.className = 'd-flex align-items-center gap-2';

                    const badge = document.createElement('span');
                    badge.className = `badge text-uppercase ${this.getStatusBadgeClass(order.status)}`;
                    badge.textContent = order.status;

                    const totalSpan = document.createElement('span');
                    totalSpan.className = 'fw-bold';
                    totalSpan.textContent = `$${order.total.toFixed(2)}`;

                    right.append(badge, totalSpan);
                    top.append(left, right);

                    const itemsP = document.createElement('div');
                    itemsP.className = 'small text-muted';
                    itemsP.textContent = order.getItemNamesSummary();

                    card.append(top, itemsP);
                    listContainer.appendChild(card);
                });
            }

            panel.classList.remove('d-none');
        } catch (error) {
            this.handleError(error);
        }
    }
}

// Arranque automático de la SPA al cargar el DOM en la vista del panel admin
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('admin-spa-root')) {
        const api = new AdminAPI(window.BASE_URL || '');
        const manager = new AdminViewManager(api);
        manager.init();
    }
});