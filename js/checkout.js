(function () {
    const apiBase = "http://127.0.0.1:8000/api";
    const form = document.getElementById("checkoutForm");
    const checkoutSummary = document.getElementById("checkoutSummary");
    const checkoutEmpty = document.getElementById("checkoutEmpty");
    const checkoutStatus = document.getElementById("checkoutStatus");
    const checkoutItems = document.getElementById("checkoutItems");
    const checkoutSubtotal = document.getElementById("checkoutSubtotal");
    const submitButton = document.getElementById("placeOrderButton");
    const currency = new Intl.NumberFormat("en-IN", {
        style: "currency",
        currency: "INR",
        maximumFractionDigits: 2
    });

    function renderSummary(items) {
        checkoutItems.replaceChildren();

        items.forEach(item => {
            const row = document.createElement("div");
            row.className = "checkout-item";

            const name = document.createElement("span");
            name.textContent = `${item.name} × ${item.quantity}`;

            const total = document.createElement("strong");
            total.textContent = currency.format(item.price * item.quantity);

            row.append(name, total);
            checkoutItems.append(row);
        });

        const total = items.reduce((sum, item) => sum + item.price * item.quantity, 0);
        checkoutSubtotal.textContent = currency.format(total);
    }

    try {
        const items = window.GurCart.getItems();

        if (items.length === 0) {
            checkoutEmpty.hidden = false;
        } else {
            form.hidden = false;
            checkoutSummary.hidden = false;
            renderSummary(items);
        }
    } catch (error) {
        checkoutEmpty.hidden = false;
        checkoutStatus.textContent = `${error.message} Return to your cart to clear it and try again.`;
    }

    if (new URLSearchParams(window.location.search).get("payment") === "cancelled") {
        checkoutStatus.textContent = "Stripe payment was cancelled. Your cart is still saved.";
    }

    form.querySelectorAll('input[name="payment_method"]').forEach(input => {
        input.addEventListener("change", () => {
            submitButton.textContent = input.value === "stripe"
                ? "Continue to Stripe"
                : "Place COD order";
        });
    });

    form.addEventListener("submit", async event => {
        event.preventDefault();
        checkoutStatus.textContent = "";
        submitButton.disabled = true;

        try {
            const items = window.GurCart.getItems();

            if (items.length === 0) {
                throw new Error("Your cart is empty. Add a product before placing an order.");
            }

            const formData = new FormData(form);
            const order = Object.fromEntries(formData.entries());
            order.items = items.map(item => ({
                product_id: item.id,
                quantity: item.quantity
            }));

            const response = await fetch(`${apiBase}/checkout/orders`, {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(order)
            });
            const result = await response.json();

            if (!response.ok) {
                const validationMessage = result.errors
                    ? Object.values(result.errors).flat()[0]
                    : null;
                throw new Error(validationMessage || result.message || "Your order could not be placed.");
            }

            if (result.checkout_url) {
                const stripeCheckout = new URL(result.checkout_url);

                if (stripeCheckout.protocol !== "https:" || stripeCheckout.hostname !== "checkout.stripe.com") {
                    throw new Error("The Stripe Checkout address was invalid. Please try again.");
                }

                window.location.assign(stripeCheckout.href);
                return;
            }

            if (result.payment_method === "cod" && result.order_number) {
                window.GurCart.clear();
                window.location.assign(
                    `order-confirmation.html?order=${encodeURIComponent(result.order_number)}`
                );
                return;
            }

            throw new Error("The server returned an unexpected checkout response.");
        } catch (error) {
            console.error("Checkout could not be completed.", error);
            checkoutStatus.textContent = error.message || "Checkout could not be completed. Please try again.";
            submitButton.disabled = false;
        }
    });
})();
