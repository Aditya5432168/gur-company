(function () {
    const apiBase = window.GurApi.baseUrl;
    const productId = new URLSearchParams(window.location.search).get("id");
    const productStatus = document.getElementById("productStatus");
    const productView = document.getElementById("productView");
    const productImage = document.getElementById("productImage");
    const productName = document.getElementById("productName");
    const productPrice = document.getElementById("productPrice");
    const productDescription = document.getElementById("productDescription");
    const breadcrumbProduct = document.getElementById("breadcrumbProduct");
    const quantityInput = document.getElementById("productQuantity");
    const addButton = document.getElementById("addProductButton");
    const addStatus = document.getElementById("cartAddStatus");
    const wishlistButton = document.getElementById("wishlistToggle");
    const wishlistStatus = document.getElementById("wishlistStatus");
    const viewCartLink = document.getElementById("viewCartLink");
    const currency = new Intl.NumberFormat("en-IN", {
        style: "currency",
        currency: "INR",
        maximumFractionDigits: 2
    });
    let product;
    let productCanAddToCart = false;

    function updateWishlistButton() {
        if (!product) {
            return;
        }

        const saved = window.GurWishlist.has(product.id);
        wishlistButton.textContent = saved ? "♥ Saved" : "♡ Wishlist";
        wishlistButton.setAttribute("aria-pressed", String(saved));
    }

    function productImageUrl(path) {
        const baseUrl = path.startsWith("/storage/") ? apiBase : document.baseURI;
        const imageUrl = new URL(path, baseUrl);

        if (imageUrl.protocol !== "http:" && imageUrl.protocol !== "https:" && imageUrl.protocol !== "file:") {
            throw new Error("This product has an invalid image URL.");
        }

        return imageUrl.href;
    }

    function showProduct(result, canAddToCart) {
        if (
            !result ||
            String(result.id) !== String(productId) ||
            typeof result.name !== "string" ||
            !Number.isFinite(Number(result.price)) ||
            typeof result.image !== "string"
        ) {
            throw new Error("The store returned invalid product details.");
        }

        product = {
            id: Number(result.id),
            name: result.name,
            price: Number(result.price),
            image: result.image
        };
        productCanAddToCart = canAddToCart;
        productImage.src = productImageUrl(result.image);
        productImage.alt = product.name;
        productName.textContent = product.name;
        productPrice.textContent = currency.format(product.price);
        productDescription.textContent = result.description || "A carefully sourced product from The Gur Company.";
        breadcrumbProduct.textContent = product.name;
        document.title = `${product.name} - The Gur Company`;
        addButton.disabled = !canAddToCart;
        if (!canAddToCart) {
            addStatus.textContent = "The store is offline. This item cannot be added to the cart right now.";
        }
        productView.hidden = false;
        productStatus.textContent = "";
        updateWishlistButton();
    }

    async function loadProduct() {
        const fallbackProduct = window.GurFallbackProducts.find(item => String(item.id) === String(productId));

        if (fallbackProduct) {
            showProduct(fallbackProduct, true);
            return;
        }

        if (!/^[1-9]\d*$/.test(productId || "")) {
            throw new Error("This product link is invalid. Return to the collection and choose a product.");
        }

        const response = await fetch(`${apiBase}/products/${encodeURIComponent(productId)}`, {
            headers: { Accept: "application/json" }
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || "This product is unavailable.");
        }

        showProduct(result, true);
    }

    addButton.addEventListener("click", async () => {
        if (!productCanAddToCart) {
            return;
        }

        addButton.disabled = true;
        addStatus.textContent = "";
        viewCartLink.hidden = true;

        try {
            const quantity = Number(quantityInput.value);
            await window.GurCart.add(product, quantity);
            addStatus.textContent = `${quantity} ${quantity === 1 ? "item" : "items"} added to your cart.`;
            viewCartLink.hidden = false;
        } catch (error) {
            console.error("Could not add the product to the cart.", error);
            addStatus.textContent = error.message || "Could not add this product to the cart. Please try again.";
        } finally {
            addButton.disabled = false;
        }
    });

    wishlistButton.addEventListener("click", () => {
        try {
            if (window.GurWishlist.has(product.id)) {
                window.GurWishlist.remove(product.id);
                wishlistStatus.textContent = `${product.name} removed from your wishlist.`;
            } else {
                window.GurWishlist.add(product);
                wishlistStatus.textContent = `${product.name} added to your wishlist.`;
            }
        } catch (error) {
            console.error("Could not update the wishlist.", error);
            wishlistStatus.textContent = error.message || "Could not update your wishlist. Please try again.";
        }
    });

    window.addEventListener("gur-wishlist-updated", updateWishlistButton);
    loadProduct().catch(error => {
        console.error("Could not load product details.", error);
        productStatus.textContent = error.message || "Could not load this product. Please try again.";
    });
})();
