// Clases de POO en JavaScript para el panel de administración

// Clase que representa un Producto en el panel de administración
class AdminProduct {
    constructor(data) {
        this.id = Number(data.id);
        this.category_id = Number(data.category_id);
        this.category_name = String(data.category_name || '');
        this.name = String(data.name || '');
        this.description = String(data.description || '');
        this.price = Number(data.price || 0);
        this.image = String(data.image || '');
        this.active = Number(data.active) === 1 ? 1 : 0;
    }

    // comprobamos si el producto está activo en la carta
    isActive() {
        return this.active === 1;
    }

    // devolvemos el precio formateado con 2 decimales
    getFormattedPrice() {
        return `$${this.price.toFixed(2)}`;
    }

    // comprobamos si el producto cumple los filtros aplicados en el panel
    matchesFilter({ search = '', categoryId = '', status = '', maxPrice = '' }) {
        const cleanSearch = search.trim().toLowerCase();

        if (cleanSearch !== '') {
            const haystack = `${this.id} ${this.name} ${this.description} ${this.category_name}`.toLowerCase();
            if (!haystack.includes(cleanSearch)) {
                return false;
            }
        }

        if (categoryId !== '' && this.category_id !== Number(categoryId)) {
            return false;
        }

        if (status === 'active' && !this.isActive()) {
            return false;
        }

        if (status === 'inactive' && this.isActive()) {
            return false;
        }

        if (maxPrice !== '' && !Number.isNaN(Number(maxPrice)) && this.price > Number(maxPrice)) {
            return false;
        }

        return true;
    }
}

//clase para representar un Pedido en el panel de administración
class AdminOrder {
    constructor(data) {
        this.id = Number(data.id);
        this.user_id = Number(data.user_id);
        this.customer_name = String(data.customer_name || '');
        this.customer_last_name = String(data.customer_last_name || '');
        this.customer_email = String(data.customer_email || '');
        this.status = String(data.status || 'pending');
        this.order_date = String(data.order_date || '');
        this.subtotal = Number(data.subtotal || 0);
        this.discount = Number(data.discount || 0);
        this.total = Number(data.total || 0);
        this.payment_method = String(data.payment_method || 'card');
        this.payment_status = String(data.payment_status || 'pending');
        this.items = Array.isArray(data.items) ? data.items : [];
    }

    //nombre completo del cliente que realizó el pedido
    getCustomerFullName() {
        return `${this.customer_name} ${this.customer_last_name}`.trim();
    }

    // suma todas las unidades de platos del pedido usando reduce()
    getTotalUnits() {
        return this.items.reduce((acc, item) => acc + Number(item.amount || 1), 0);
    }

    // generamos un resumen en texto de los platos del pedido usando map()
    getItemNamesSummary() {
        if (this.items.length === 0) {
            return 'No items';
        }
        return this.items.map((item) => `${item.amount}x ${item.product_name}`).join(', ');
    }

    // comprobamos si el pedido cumple los filtros de búsqueda, estado o importe mínimo
    matchesFilter({ search = '', status = '', minTotal = '' }) {
        const cleanSearch = search.trim().toLowerCase();

        if (cleanSearch !== '') {
            const haystack = `${this.id} ${this.getCustomerFullName()} ${this.customer_email} ${this.getItemNamesSummary()}`.toLowerCase();
            if (!haystack.includes(cleanSearch)) {
                return false;
            }
        }

        if (status !== '' && this.status !== status) {
            return false;
        }

        if (minTotal !== '' && !Number.isNaN(Number(minTotal)) && this.total < Number(minTotal)) {
            return false;
        }

        return true;
    }
}

//Clase que representa un Usuario registrado en el panel de administración
class AdminUser {
    constructor(data) {
        this.id = Number(data.id);
        this.name = String(data.name || '');
        this.last_name = String(data.last_name || '');
        this.email = String(data.email || '');
        this.phone = String(data.phone || '');
        this.address = String(data.address || '');
        this.date_of_birth = String(data.date_of_birth || '');
        this.rol = String(data.rol || 'user');
        this.registration_date = String(data.registration_date || '');
        this.order_count = Number(data.order_count || 0);
        this.total_spent = Number(data.total_spent || 0);
    }

    // devolvemos nombre y apellidos juntos
    getFullName() {
        return `${this.name} ${this.last_name}`.trim();
    }

    // devolvemos el gasto acumulado formateado en dólares
    getFormattedSpent() {
        return `$${this.total_spent.toFixed(2)}`;
    }

    // comprobamos si el usuario coincide con la búsqueda o filtro de rol
    matchesFilter({ search = '', rol = '' }) {
        const cleanSearch = search.trim().toLowerCase();

        if (cleanSearch !== '') {
            const haystack = `${this.id} ${this.getFullName()} ${this.email}`.toLowerCase();
            if (!haystack.includes(cleanSearch)) {
                return false;
            }
        }

        if (rol !== '' && this.rol !== rol) {
            return false;
        }

        return true;
    }
}


 //1) sessionStorage: guardamos la sesión iniciada del admin y se borra al cerrar la pestaña o hacer logout
 //2) localStorage: guardamos las preferencias de trabajo del panel última vista activa y ordenación
class AdminStorage {
    static SESSION_KEY = 'hearth_admin_session';
    static PREFS_KEY = 'hearth_admin_prefs';

    // ------- SESSIONSTORAGE -------
    static saveSession(adminObj) {
        sessionStorage.setItem(this.SESSION_KEY, JSON.stringify(adminObj));
    }

    static getSession() {
        try {
            const raw = sessionStorage.getItem(this.SESSION_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (error) {
            return null;
        }
    }

    static clearSession() {
        sessionStorage.removeItem(this.SESSION_KEY);
    }

    // ------- localstorage -------
    static savePreferences(prefs) {
        const current = this.getPreferences();
        const merged = { ...current, ...prefs };
        localStorage.setItem(this.PREFS_KEY, JSON.stringify(merged));
    }

    static getPreferences() {
        const defaults = {
            lastView: 'products',
            productSort: { field: 'id', dir: 'asc' },
            orderSort: { field: 'order_date', dir: 'desc' },
        };

        try {
            const raw = localStorage.getItem(this.PREFS_KEY);
            if (!raw) {
                return defaults;
            }
            return { ...defaults, ...JSON.parse(raw) };
        } catch (error) {
            return defaults;
        }
    }
}