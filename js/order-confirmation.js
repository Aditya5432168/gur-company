(function () {
    const apiBase = window.GurApi.baseUrl;
    const title = document.getElementById("confirmationTitle");
    const reference = document.getElementById("orderReference");
    const result = document.getElementById("paymentResult");
    const params = new URLSearchParams(window.location.search);
    const orderNumber = params.get("order");
    const sessionId = params.get("session_id");
    const currency = new Intl.NumberFormat("en-IN", {
        style: "currency",
        currency: "INR",
        maximumFractionDigits: 2
    });

    async function loadOrder() {
        if (!orderNumber && !sessionId) {
            throw new Error("No order reference was provided.");
        }

        const endpoint = orderNumber
            ? `${apiBase}/checkout/orders/${encodeURIComponent(orderNumber)}`
            : `${apiBase}/checkout/stripe-sessions/${encodeURIComponent(sessionId)}`;
        const response = await fetch(endpoint, { headers: { Accept: "application/json" } });
        const order = await response.json();

        if (!response.ok) {
            throw new Error(order.message || "We could not find this order.");
        }

        reference.hidden = false;
        reference.textContent = `Order ${order.order_number} · ${currency.format(Number(order.subtotal))}`;

        if (order.payment_status === "paid") {
            title.textContent = "Payment received";
            result.textContent = "Your Stripe payment is confirmed. Thank you for your order.";
            try {
                await window.GurCart.clear();
            } catch (error) {
                console.error("Could not clear the confirmed order from the cart.", error);
                result.textContent += " Your cart could not be cleared automatically; please clear it before ordering again.";
            }
            return;
        }

        if (order.payment_method === "cod" && order.status === "confirmed") {
            title.textContent = "Your order is confirmed";
            result.textContent = "Payment is due in cash when your order is delivered.";
            return;
        }

        if (order.payment_status === "failed") {
            title.textContent = "Payment not completed";
            result.textContent = "The payment did not complete. Your cart is still saved so you can try again.";
            return;
        }

        title.textContent = "Payment is being confirmed";
        result.textContent = "Stripe is still confirming your payment. Refresh this page in a few seconds; your cart has been kept.";
    }

    loadOrder().catch(error => {
        console.error("Could not load the order confirmation.", error);
        title.textContent = "We could not confirm this order";
        result.textContent = error.message || "Please contact support with your order details.";
    });
})();
