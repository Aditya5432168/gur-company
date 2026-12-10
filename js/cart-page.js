(function () {
    const cartStatus = document.getElementById("cartStatus");
    const cartEmpty = document.getElementById("cartEmpty");
    const cartContent = document.getElementById("cartContent");
    const cartItems = document.getElementById("cartItems");
    const itemCount = document.getElementById("cartItemCount");
    const subtotal = document.getElementById("cartSubtotal");
    const clearCartButton = document.getElementById("clearCart");
    const apiUrl = `${window.GurApi.baseUrl}/products`;
    const currency = new Intl.NumberFormat("en-IN", {
        style: "currency",
        currency: "INR",
        maximumFractionDigits: 2
    });

    function imageUrl(path) {
        const baseUrl = path.startsWith("/storage/") ? apiUrl : document.baseURI;
        const resolvedUrl = new URL(path, baseUrl);

        if (!["http:", "https:", "file:"].includes(resolvedUrl.protocol)) {
            throw new Error("This cart item has an invalid image URL.");
        }

        return resolvedUrl.href;
    }

    function makeQuantityButton(label, action, productId, text, disabled) {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "cart-quantity-button";
        button.textContent = text;
        button.setAttribute("aria-label", label);
        button.dataset.cartAction = action;
        button.dataset.productId = String(productId);
        button.disabled = disabled;
        return button;
    }

    async function renderCart() {
        cartStatus.textContent = "";

        try {
            const items = await window.GurCart.getItems();
            const totalItems = items.reduce((total, item) => total + item.quantity, 0);
            const totalPrice = items.reduce((total, item) => total + item.price * item.quantity, 0);

            cartItems.replaceChildren();
            cartEmpty.hidden = items.length > 0;
            cartContent.hidden = items.length === 0;
            clearCartButton.hidden = items.length === 0;
            itemCount.textContent = `${totalItems} ${totalItems === 1 ? "item" : "items"}`;
            subtotal.textContent = currency.format(totalPrice);

            items.forEach(item => {
                const row = document.createElement("article");
                row.className = "cart-item";

                const image = document.createElement("img");
                image.className = "cart-item-image";
                image.src = imageUrl(item.image);
                image.alt = item.name;
                image.loading = "lazy";

                const details = document.createElement("div");
                details.className = "cart-item-details";

                const name = document.createElement("h3");
                name.textContent = item.name;

                const unitPrice = document.createElement("p");
                unitPrice.className = "cart-item-unit-price";
                unitPrice.textContent = `${currency.format(item.price)} each`;

                const controls = document.createElement("div");
                controls.className = "cart-item-controls";
                controls.append(
                    makeQuantityButton("Decrease quantity", "decrease", item.id, "−", item.quantity <= 1),
                    document.createTextNode(String(item.quantity)),
                    makeQuantityButton("Increase quantity", "increase", item.id, "+", false)
                );

                const removeButton = document.createElement("button");
                removeButton.type = "button";
                removeButton.className = "cart-remove-button";
                removeButton.textContent = "Remove";
                removeButton.dataset.cartAction = "remove";
                removeButton.dataset.productId = String(item.id);

                details.append(name, unitPrice, controls, removeButton);

                const lineTotal = document.createElement("p");
                lineTotal.className = "cart-item-total";
                lineTotal.textContent = currency.format(item.price * item.quantity);

                row.append(image, details, lineTotal);
                cartItems.append(row);
            });
        } catch (error) {
            console.error("Could not display the saved cart.", error);
            cartEmpty.hidden = true;
            cartContent.hidden = true;
            clearCartButton.hidden = true;
            cartStatus.textContent = error.message || "Could not load your cart. Please try again.";
        }
    }

    cartItems.addEventListener("click", async event => {
        const button = event.target.closest("button[data-cart-action]");

        if (!button) {
            return;
        }

        const productId = Number(button.dataset.productId);

        button.disabled = true;

        try {
            if (button.dataset.cartAction === "increase") {
                await window.GurCart.changeQuantity(productId, 1);
            } else if (button.dataset.cartAction === "decrease") {
                await window.GurCart.changeQuantity(productId, -1);
            } else if (button.dataset.cartAction === "remove") {
                await window.GurCart.remove(productId);
            }
        } catch (error) {
            console.error("Could not update the cart.", error);
            cartStatus.textContent = error.message || "Could not update the cart. Please try again.";
        } finally {
            button.disabled = false;
        }
    });

    clearCartButton.addEventListener("click", async () => {
        clearCartButton.disabled = true;

        try {
            await window.GurCart.clear();
        } catch (error) {
            console.error("Could not clear the cart.", error);
            cartStatus.textContent = error.message || "Could not clear the cart. Please try again.";
        } finally {
            clearCartButton.disabled = false;
        }
    });

    window.addEventListener("gur-cart-updated", renderCart);
    window.addEventListener("storage", event => {
        if (event.key === "gur-company-cart" || event.key === "gur-company-cart-token") {
            renderCart();
        }
    });

    renderCart();
})();
