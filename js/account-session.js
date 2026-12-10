(function () {
    const tokenKey = "gur-company-account-token";
    const token = () => sessionStorage.getItem(tokenKey);
    const profileSlot = document.querySelector(".icons .profi");
    const checkoutHeader = document.querySelector(".checkout-header");
    const host = profileSlot || checkoutHeader;

    if (!host) {
        return;
    }

    const stylesheet = document.createElement("link");
    stylesheet.rel = "stylesheet";
    stylesheet.href = new URL("css/account-session.css", document.baseURI).href;
    document.head.append(stylesheet);

    const logoutButton = document.createElement("button");
    logoutButton.className = "site-logout-button";
    logoutButton.type = "button";
    logoutButton.textContent = "Log out";
    logoutButton.hidden = true;
    logoutButton.setAttribute("aria-label", "Log out of your account");

    const status = document.createElement("span");
    status.className = "account-session-status";
    status.setAttribute("role", "status");
    status.setAttribute("aria-live", "polite");

    host.append(logoutButton, status);

    function updateVisibility() {
        logoutButton.hidden = !token();
    }

    function dispatchLoggedOut() {
        sessionStorage.removeItem(tokenKey);
        logoutButton.textContent = "Log out";
        logoutButton.title = "";
        status.textContent = "";
        updateVisibility();
        window.dispatchEvent(new CustomEvent("gur-account-logged-out"));
    }

    logoutButton.addEventListener("click", async () => {
        const accessToken = token();

        if (!accessToken) {
            updateVisibility();
            return;
        }

        logoutButton.disabled = true;
        logoutButton.textContent = "Logging out...";
        status.textContent = "";

        try {
            const response = await fetch(`${window.GurApi.baseUrl}/auth/logout`, {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    Authorization: `Bearer ${accessToken}`
                }
            });
            let result = {};

            try {
                result = await response.json();
            } catch (error) {
                throw new Error("The account service returned an invalid response.");
            }

            if (!response.ok) {
                const requestError = new Error(
                    result.message || "Could not log out. Please try again."
                );
                requestError.status = response.status;
                throw requestError;
            }

            dispatchLoggedOut();
        } catch (error) {
            console.error("Could not log out of the account.", error);

            if (error.status === 401) {
                dispatchLoggedOut();
            } else {
                logoutButton.textContent = "Retry logout";
                logoutButton.title = error.message || "Could not log out. Please try again.";
                status.textContent = error.message || "Could not log out. Please try again.";
            }
        } finally {
            logoutButton.disabled = false;
        }
    });

    window.addEventListener("gur-account-logged-in", updateVisibility);
    window.addEventListener("gur-account-logged-out", updateVisibility);
    updateVisibility();
})();
