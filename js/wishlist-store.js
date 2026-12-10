(function () {
    const storageKey = "gur-company-wishlist";

    function normalizeItem(item) {
        if (
            !item ||
            (typeof item.id !== "number" && typeof item.id !== "string") ||
            typeof item.name !== "string" ||
            !Number.isFinite(Number(item.price)) ||
            Number(item.price) < 0 ||
            typeof item.image !== "string" ||
            !item.image.trim()
        ) {
            throw new Error("Wishlist data is invalid. Remove the invalid entry and try again.");
        }

        const numericId = Number(item.id);
        const id = Number.isInteger(numericId) && numericId > 0
            ? numericId
            : String(item.id).trim();

        if (!id) {
            throw new Error("This product cannot be saved to your wishlist.");
        }

        return {
            id,
            name: item.name,
            price: Number(item.price),
            image: item.image
        };
    }

    function getItems() {
        const savedItems = localStorage.getItem(storageKey);

        if (savedItems === null) {
            return [];
        }

        let items;

        try {
            items = JSON.parse(savedItems);
        } catch (error) {
            throw new Error("Saved wishlist data is invalid. Clear your browser's wishlist data and try again.");
        }

        if (!Array.isArray(items)) {
            throw new Error("Saved wishlist data is invalid. Clear your browser's wishlist data and try again.");
        }

        return items.map(normalizeItem);
    }

    function saveItems(items) {
        localStorage.setItem(storageKey, JSON.stringify(items));
        window.dispatchEvent(new CustomEvent("gur-wishlist-updated"));
    }

    function has(productId) {
        return getItems().some(item => String(item.id) === String(productId));
    }

    function add(product) {
        const item = normalizeItem(product);
        const items = getItems();

        if (items.some(savedItem => String(savedItem.id) === String(item.id))) {
            return items;
        }

        items.push(item);
        saveItems(items);
        return items;
    }

    function remove(productId) {
        const items = getItems().filter(item => String(item.id) !== String(productId));
        saveItems(items);
        return items;
    }

    window.GurWishlist = Object.freeze({
        add,
        getItems,
        has,
        remove
    });
})();
