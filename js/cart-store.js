(function () {
    const storageKey = "gur-company-cart";

    function readItems() {
        const savedCart = localStorage.getItem(storageKey);

        if (savedCart === null) {
            return [];
        }

        let items;
        try {
            items = JSON.parse(savedCart);
        } catch (error) {
            throw new Error("Saved cart data is invalid. Clear the cart and try again.");
        }

        if (!Array.isArray(items)) {
            throw new Error("Saved cart data is invalid. Clear the cart and try again.");
        }

        return items.map(item => {
            if (
                !item ||
                !Number.isInteger(Number(item.id)) ||
                typeof item.name !== "string" ||
                !Number.isFinite(Number(item.price)) ||
                Number(item.price) < 0 ||
                typeof item.image !== "string" ||
                !Number.isInteger(Number(item.quantity)) ||
                Number(item.quantity) < 1
            ) {
                throw new Error("Saved cart data is invalid. Clear the cart and try again.");
            }

            return {
                id: Number(item.id),
                name: item.name,
                price: Number(item.price),
                image: item.image,
                quantity: Number(item.quantity)
            };
        });
    }

    function saveItems(items) {
        localStorage.setItem(storageKey, JSON.stringify(items));
        window.dispatchEvent(new CustomEvent("gur-cart-updated"));
    }

    function add(product) {
        if (
            !product ||
            !Number.isInteger(Number(product.id)) ||
            typeof product.name !== "string" ||
            !Number.isFinite(Number(product.price)) ||
            Number(product.price) < 0 ||
            typeof product.image !== "string"
        ) {
            throw new Error("This product cannot be added to the cart.");
        }

        const items = readItems();
        const existingItem = items.find(item => item.id === Number(product.id));

        if (existingItem) {
            existingItem.quantity += 1;
            existingItem.name = product.name;
            existingItem.price = Number(product.price);
            existingItem.image = product.image;
        } else {
            items.push({
                id: Number(product.id),
                name: product.name,
                price: Number(product.price),
                image: product.image,
                quantity: 1
            });
        }

        saveItems(items);
    }

    function changeQuantity(productId, amount) {
        const items = readItems();
        const item = items.find(product => product.id === Number(productId));

        if (!item) {
            throw new Error("This product is no longer in the cart.");
        }

        item.quantity = Math.max(1, item.quantity + amount);
        saveItems(items);
    }

    function remove(productId) {
        const items = readItems().filter(item => item.id !== Number(productId));
        saveItems(items);
    }

    function clear() {
        localStorage.removeItem(storageKey);
        window.dispatchEvent(new CustomEvent("gur-cart-updated"));
    }

    window.GurCart = Object.freeze({
        add,
        changeQuantity,
        clear,
        getItems: readItems,
        remove
    });
})();
