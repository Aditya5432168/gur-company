(function () {
    const itemsElement = document.getElementById("wishlistItems");
    const emptyElement = document.getElementById("wishlistEmpty");
    const statusElement = document.getElementById("wishlistStatus");
    const apiBase = window.GurApi.baseUrl;
    const currency = new Intl.NumberFormat("en-IN", {
        style: "currency",
        currency: "INR",
        maximumFractionDigits: 2
    });

    function imageUrl(path) {
        const baseUrl = path.startsWith("/storage/") ? apiBase : document.baseURI;
        const resolvedUrl = new URL(path, baseUrl);

        if (!["http:", "https:", "file:"].includes(resolvedUrl.protocol)) {
            throw new Error("This wishlist item has an invalid image URL.");
        }

        return resolvedUrl.href;
    }

    function canOpenProduct(item) {
        return Number.isInteger(Number(item.id)) && Number(item.id) > 0;
    }

    function renderWishlist() {
        statusElement.textContent = "";
        itemsElement.replaceChildren();

        try {
            const items = window.GurWishlist.getItems();
            emptyElement.hidden = items.length > 0;
            itemsElement.hidden = items.length === 0;

            items.forEach(item => {
                const card = document.createElement("article");
                card.className = "wishlist-card";
                card.dataset.productId = String(item.id);

                const image = document.createElement("img");
                image.className = "wishlist-card-image";
                image.src = imageUrl(item.image);
                image.alt = item.name;
                image.loading = "lazy";

                const name = document.createElement("h3");
                name.className = "wishlist-card-name";
                name.textContent = item.name;

                const detailContainer = document.createElement(canOpenProduct(item) ? "a" : "div");
                detailContainer.className = "wishlist-card-detail";
                if (canOpenProduct(item)) {
                    detailContainer.href = `product.html?id=${encodeURIComponent(item.id)}`;
                }
                detailContainer.append(image, name);

                const price = document.createElement("p");
                price.className = "wishlist-card-price";
                price.textContent = currency.format(item.price);

                const actions = document.createElement("div");
                actions.className = "wishlist-card-actions";

                const addToCartButton = document.createElement("button");
                addToCartButton.className = "wishlist-cart-button";
                addToCartButton.type = "button";
                addToCartButton.textContent = "Add to Cart";
                addToCartButton.disabled = !canOpenProduct(item);
                addToCartButton.title = canOpenProduct(item)
                    ? "Add this product to your cart"
                    : "This product is unavailable while the store is offline";
                addToCartButton.dataset.wishlistAction = "cart";

                const removeButton = document.createElement("button");
                removeButton.className = "wishlist-remove-button";
                removeButton.type = "button";
                removeButton.textContent = "Remove";
                removeButton.dataset.wishlistAction = "remove";
                removeButton.setAttribute("aria-label", `Remove ${item.name} from wishlist`);

                actions.append(addToCartButton, removeButton);
                card.append(detailContainer, price, actions);
                itemsElement.append(card);
            });
        } catch (error) {
            console.error("Could not display the wishlist.", error);
            emptyElement.hidden = true;
            itemsElement.hidden = true;
            statusElement.textContent = error.message || "Could not load your wishlist. Please try again.";
        }
    }

    itemsElement.addEventListener("click", async event => {
        const button = event.target.closest("button[data-wishlist-action]");

        if (!button) {
            return;
        }

        const card = button.closest(".wishlist-card");
        const productId = card.dataset.productId;
        let item;

        try {
            item = window.GurWishlist.getItems().find(savedItem => String(savedItem.id) === productId);

            if (!item) {
                throw new Error("This wishlist item is no longer available.");
            }

            if (button.dataset.wishlistAction === "remove") {
                window.GurWishlist.remove(item.id);
                return;
            }

            button.disabled = true;
            await window.GurCart.add(item);
            statusElement.textContent = `${item.name} added to your cart.`;
        } catch (error) {
            console.error("Could not update the wishlist item.", error);
            statusElement.textContent = error.message || "Could not update this item. Please try again.";
        } finally {
            if (button.dataset.wishlistAction === "cart") {
                button.disabled = false;
            }
        }
    });

    window.addEventListener("gur-wishlist-updated", renderWishlist);
    window.addEventListener("storage", event => {
        if (event.key === "gur-company-wishlist") {
            renderWishlist();
        }
    });

    renderWishlist();
})();
