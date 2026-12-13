export const toastStore = {
    items: [],

    show(mensaje, tipo = 'success') {
        const id = Date.now() + Math.random();
        this.items.push({ id, mensaje, tipo });

        setTimeout(() => this.cerrar(id), 4000);
    },

    cerrar(id) {
        this.items = this.items.filter((item) => item.id !== id);
    },

    success(mensaje) {
        this.show(mensaje, 'success');
    },

    error(mensaje) {
        this.show(mensaje, 'error');
    },
};
