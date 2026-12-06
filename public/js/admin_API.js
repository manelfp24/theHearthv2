// Peticiones asíncronas (fetch) contra los endpoints de la API en PHP


//Clase encargada de la comunicación asíncrona entre el panel admin y AdminController.php
class AdminAPI {
    constructor(baseUrl = '') {
        // nos aseguramos de que la URL base termine en '/' si no viene vacía
        this.baseUrl = baseUrl && !baseUrl.endsWith('/') ? `${baseUrl}/` : baseUrl;
    }

    // construimos la URL completa del endpoint de AdminController
    buildUrl(action, extraParams = '') {
        const suffix = extraParams ? `&${extraParams}` : '';
        return `${this.baseUrl}index.php?controller=Admin&action=${action}${suffix}`;
    }

    // Método genérico para lanzar fetch(), validar respuesta JSON y gestionar errores HTTP
    async request(action, { method = 'GET', body = null, query = '', isLogin = false } = {}) {
        const options = {
            method,
            credentials: 'same-origin', // envía la cookie PHPSESSID de la sesión actual
            headers: {},
        };

        if (body !== null) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(this.buildUrl(action, query), options);
        const data = await response.json();

        //si el servidor devuelve 401 fuera del login, la sesión PHP ha caducado o no es válida
        if (response.status === 401 && !isLogin) {
            AdminStorage.clearSession();
            const authError = new Error(data.error || 'Session expired. Please log in again.');
            authError.isUnauthorized = true;
            throw authError;
        }

        if (!response.ok || data.ok === false) {
            throw new Error(data.error || `Request failed (${response.status})`);
        }

        return data;
    }

    // ------ AUTENTICACIÓN ------

    async login(email, password) {
        const data = await this.request('apiLogin', {
            method: 'POST',
            body: { email, password },
            isLogin: true,
        });
        return data.admin;
    }

    async logout() {
        return this.request('apiLogout', { method: 'POST' });
    }

    // ------ CATEGORÍAS ------

    async getCategories() {
        const data = await this.request('apiCategories');
        return Array.isArray(data.categories) ? data.categories : [];
    }

    // ------ PRODUCTOS ------

    async getProducts() {
        const data = await this.request('apiProducts');
        const list = Array.isArray(data.products) ? data.products : [];
        // transformamos cada objeto Json en una instancia de AdminProduct usando map()
        return list.map((item) => new AdminProduct(item));
    }

    async createProduct(productPayload) {
        const data = await this.request('apiProducts', {
            method: 'POST',
            body: productPayload,
        });
        return new AdminProduct(data.product);
    }

    async updateProduct(productPayload) {
        const data = await this.request('apiProducts', {
            method: 'PUT',
            body: productPayload,
        });
        return new AdminProduct(data.product);
    }

    async toggleProductActive(productId) {
        // Usamos DELETE para alternar entre activo (1) e inactivo (0)
        const data = await this.request('apiProducts', {
            method: 'DELETE',
            body: { id: Number(productId) },
        });
        return new AdminProduct(data.product);
    }

    // ------ PEDIDOS ------

    async getOrders(userId = null) {
        const query = userId ? `user_id=${Number(userId)}` : '';
        const data = await this.request('apiOrders', { query });
        const list = Array.isArray(data.orders) ? data.orders : [];
        // convertimos cada pedido JSOn en una instancia de AdminOrder usando map()
        return list.map((item) => new AdminOrder(item));
    }

    async updateOrderHeader(orderId, { status, payment_status, discount, total }) {
        const payload = {
            id: Number(orderId),
            operation: 'update_header',
            status,
            payment_status,
        };

        if (discount !== '' && discount !== null && discount !== undefined) {
            payload.discount = Number(discount);
        }

        if (total !== '' && total !== null && total !== undefined) {
            payload.total = Number(total);
        }

        const data = await this.request('apiOrders', {
            method: 'PUT',
            body: payload,
        });
        return new AdminOrder(data.order);
    }

    async addProductToOrder(orderId, productId, amount = 1) {
        const data = await this.request('apiOrders', {
            method: 'PUT',
            body: {
                id: Number(orderId),
                operation: 'add_product',
                product_id: Number(productId),
                amount: Number(amount),
            },
        });
        return new AdminOrder(data.order);
    }

    async removeProductFromOrder(orderId, orderDetailId) {
        const data = await this.request('apiOrders', {
            method: 'PUT',
            body: {
                id: Number(orderId),
                operation: 'remove_product',
                order_detail_id: Number(orderDetailId),
            },
        });
        return new AdminOrder(data.order);
    }

    // ------ USUARIOS ------

    async getUsers() {
        const data = await this.request('apiUsers');
        const list = Array.isArray(data.users) ? data.users : [];
        //cnvertimos cada usuario JSON en una instancia de AdminUser usando map()
        return list.map((item) => new AdminUser(item));
    }

    async getUserOrders(userId) {
        const data = await this.request('apiUsers', {
            query: `id=${Number(userId)}`,
        });
        const list = Array.isArray(data.orders) ? data.orders : [];
        return {
            user: data.user ? new AdminUser(data.user) : null,
            orders: list.map((item) => new AdminOrder(item)),
        };
    }

    async updateUserRole(userId, rol) {
        const data = await this.request('apiUsers', {
            method: 'PUT',
            body: {
                id: Number(userId),
                rol: String(rol),
            },
        });
        return new AdminUser(data.user);
    }
}