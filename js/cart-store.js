(function () {
    const storageKey = "gur-company-cart";
    const tokenKey = "gur-company-cart-token";

    function getCartToken() {
        const savedToken = localStorage.getItem(tokenKey);

        if (savedToken && /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(savedToken)) {
            return savedToken;
        }

        if (!window.crypto || typeof window.crypto.getRandomValues !== "function") {
            throw new Error("This browser cannot create a secure cart session. Please use a modern browser.");
        }

        const bytes = window.crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, "0")).join("");
        const token = `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;

        localStorage.setItem(tokenKey, token);
        return token;
    }

    function cacheItems(items, dispatchUpdate) {
        localStorage.setItem(storageKey, JSON.stringify(items));

        if (dispatchUpdate) {
            window.dispatchEvent(new CustomEvent("gur-cart-updated"));
        }
    }

    function validateItems(items) {
        if (!Array.isArray(items)) {
            throw new Error("The server returned invalid cart data.");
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
                throw new Error("The server returned invalid cart data.");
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

    async function requestCart(path, method, body, dispatchUpdate) {
        if (!window.GurApi || !window.GurApi.baseUrl) {
            throw new Error("The store API is not configured. Please try again later.");
        }

        const headers = {
            Accept: "application/json",
            "X-Cart-Token": getCartToken()
        };
        const options = { method, headers };

        if (body) {
            headers["Content-Type"] = "application/json";
            options.body = JSON.stringify(body);
        }

        let response;

        try {
            response = await fetch(`${window.GurApi.baseUrl}${path}`, options);
        } catch (error) {
            throw new Error("Could not reach the store API. Check the Laravel backend and try again.");
        }

        const contentType = response.headers.get("content-type") || "";

        if (!contentType.toLowerCase().includes("application/json")) {
            throw new Error(
                `The store API returned HTTP ${response.status} instead of JSON. Check that the Laravel API is deployed and available.`
            );
        }

        let result;

        try {
            result = await response.json();
        } catch (error) {
            throw new Error("The store returned an invalid response. Please try again.");
        }

        if (!response.ok) {
            const validationMessage = result.errors
                ? Object.values(result.errors).flat()[0]
                : null;
            throw new Error(validationMessage || result.message || "The cart could not be updated. Please try again.");
        }

        const items = validateItems(result.items);
        cacheItems(items, dispatchUpdate);
        return items;
    }

    async function getItems() {
        try {
            return await requestCart("/cart", "GET", null, false);
        } catch (error) {
            const savedItems = localStorage.getItem(storageKey);
            if (savedItems === null) {
                return [];
            }

            try {
                return validateItems(JSON.parse(savedItems));
            } catch (cacheError) {
                throw new Error("Saved cart data is invalid. Clear your browser's cart data and try again.");
            }
        }
    }

    async function add(product, quantity) {
        const itemQuantity = quantity === undefined ? 1 : Number(quantity);

        if (!product || !Number.isInteger(Number(product.id)) || Number(product.id) < 1) {
            throw new Error("This product is unavailable. Reconnect to the store and try again.");
        }

        if (!Number.isInteger(itemQuantity) || itemQuantity < 1 || itemQuantity > 99) {
            throw new Error("Choose a quantity between 1 and 99.");
        }

        try {
            return await requestCart("/cart/items", "POST", {
                product_id: Number(product.id),
                quantity: itemQuantity
            }, true);
        } catch (error) {
            const items = await getItems();
            const existing = items.find(item => item.id === Number(product.id));

            if (existing && existing.quantity + itemQuantity > 99) {
                throw new Error("A product cannot exceed 99 items in the cart.");
            }

            const nextItems = existing
                ? items.map(item => item.id === Number(product.id)
                    ? { ...item, quantity: item.quantity + itemQuantity }
                    : item)
                : [...items, {
                    id: Number(product.id),
                    name: product.name,
                    price: Number(product.price),
                    image: product.image,
                    quantity: itemQuantity
                }];

            cacheItems(validateItems(nextItems), true);
            return nextItems;
        }
    }

    async function changeQuantity(productId, amount) {
        const items = await getItems();
        const item = items.find(product => product.id === Number(productId));

        if (!item) {
            throw new Error("This product is no longer in the cart.");
        }

        const quantity = Math.max(1, item.quantity + amount);
        try {
            return await requestCart(`/cart/items/${Number(productId)}/quantity`, "POST", { quantity }, true);
        } catch (error) {
            const nextItems = items.map(savedItem => savedItem.id === Number(productId)
                ? { ...savedItem, quantity }
                : savedItem);
            cacheItems(validateItems(nextItems), true);
            return nextItems;
        }
    }

    async function remove(productId) {
        try {
            return await requestCart(`/cart/items/${Number(productId)}/remove`, "POST", {}, true);
        } catch (error) {
            const items = await getItems();
            const nextItems = items.filter(item => item.id !== Number(productId));
            cacheItems(validateItems(nextItems), true);
            return nextItems;
        }
    }

    async function clear() {
        try {
            return await requestCart("/cart/clear", "POST", {}, true);
        } catch (error) {
            cacheItems([], true);
            return [];
        }
    }

    window.GurCart = Object.freeze({
        add,
        changeQuantity,
        clear,
        getItems,
        remove
    });
})();
