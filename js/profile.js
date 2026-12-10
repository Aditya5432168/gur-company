(function () {
    const apiBase = window.GurApi.baseUrl;
    const tokenKey = "gur-company-account-token";
    const form = document.getElementById("signupForm");
    const fullNameField = document.getElementById("fullNameField");
    const fullNameInput = document.getElementById("fullName");
    const emailInput = document.getElementById("email");
    const passwordInput = document.getElementById("password");
    const confirmPasswordField = document.getElementById("confirmPasswordField");
    const confirmPasswordInput = document.getElementById("confirmPassword");
    const authStatus = document.getElementById("authStatus");
    const submitButton = document.getElementById("authSubmit");
    const modeToggle = document.getElementById("authModeToggle");
    const modeNote = document.getElementById("authModeNote");
    const signedInPanel = document.getElementById("profileSignedIn");
    const signedInName = document.getElementById("signedInName");
    const signedInEmail = document.getElementById("signedInEmail");
    const logoutButton = document.getElementById("logoutButton");
    const logoutStatus = document.getElementById("logoutStatus");
    const accountHeading = document.getElementById("accountHeading");
    const accountDescription = document.getElementById("accountDescription");
    let isLoginMode = false;

    async function request(path, method, body, token) {
        const headers = { Accept: "application/json" };

        if (body) {
            headers["Content-Type"] = "application/json";
        }

        if (token) {
            headers.Authorization = `Bearer ${token}`;
        }

        let response;

        try {
            response = await fetch(`${apiBase}${path}`, {
                method,
                headers,
                body: body ? JSON.stringify(body) : undefined
            });
        } catch (error) {
            throw new Error("Could not reach the account service. Check the Laravel API URL and make sure the backend is running.");
        }

        const contentType = response.headers.get("content-type") || "";

        if (!contentType.toLowerCase().includes("application/json")) {
            throw new Error(
                `The account service returned HTTP ${response.status} instead of JSON. Check that the Laravel API is deployed and available.`
            );
        }

        let result;

        try {
            result = await response.json();
        } catch (error) {
            throw new Error("The account service returned an invalid response. Please try again.");
        }

        if (!response.ok) {
            const validationMessage = result.errors
                ? Object.values(result.errors).flat()[0]
                : null;
            const requestError = new Error(
                validationMessage || result.message || "Your request could not be completed."
            );
            requestError.status = response.status;
            throw requestError;
        }

        return result;
    }

    function setMode(loginMode) {
        isLoginMode = loginMode;
        fullNameField.hidden = loginMode;
        fullNameInput.disabled = loginMode;
        confirmPasswordField.hidden = loginMode;
        confirmPasswordInput.disabled = loginMode;
        passwordInput.autocomplete = loginMode ? "current-password" : "new-password";
        accountHeading.textContent = loginMode ? "Welcome back." : "Create your account.";
        accountDescription.textContent = loginMode
            ? "Sign in to keep your details and favourites close."
            : "Save your details and keep your favourites close.";
        submitButton.firstChild.textContent = loginMode ? "Log in " : "Sign up ";
        modeNote.firstChild.textContent = loginMode
            ? "Need an account? "
            : "Already have a profile? ";
        modeToggle.textContent = loginMode ? "Sign up" : "Log In";
        authStatus.textContent = "";
    }

    function showSignedIn(user) {
        form.hidden = true;
        signedInPanel.hidden = false;
        signedInName.textContent = user.name;
        signedInEmail.textContent = user.email;
        accountHeading.textContent = "Your account.";
        accountDescription.textContent = "Your account details are securely managed.";
        logoutStatus.textContent = "";
    }

    function showSignedOut(loginMode, message) {
        form.hidden = false;
        signedInPanel.hidden = true;
        accountHeading.textContent = "Create your account.";
        setMode(loginMode);
        authStatus.textContent = message || "";
    }

    modeToggle.addEventListener("click", () => {
        setMode(!isLoginMode);
    });

    form.addEventListener("submit", async event => {
        event.preventDefault();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        if (!isLoginMode && passwordInput.value !== confirmPasswordInput.value) {
            authStatus.textContent = "The passwords do not match.";
            confirmPasswordInput.focus();
            return;
        }

        submitButton.disabled = true;
        authStatus.textContent = "";

        try {
            const payload = {
                email: emailInput.value.trim(),
                password: passwordInput.value
            };

            if (!isLoginMode) {
                payload.name = fullNameInput.value.trim();
                payload.password_confirmation = confirmPasswordInput.value;
            }

            const endpoint = isLoginMode ? "/auth/login" : "/auth/register";
            const result = await request(endpoint, "POST", payload);
            sessionStorage.setItem(tokenKey, result.token);
            window.dispatchEvent(new CustomEvent("gur-account-logged-in", {
                detail: result.user
            }));
            showSignedIn(result.user);
            form.reset();
        } catch (error) {
            console.error("Could not authenticate the account.", error);
            authStatus.textContent = error.message || "Could not sign in. Please try again.";
        } finally {
            submitButton.disabled = false;
        }
    });

    logoutButton.addEventListener("click", async () => {
        const token = sessionStorage.getItem(tokenKey);

        if (!token) {
            showSignedOut(true, "You are already signed out.");
            return;
        }

        logoutButton.disabled = true;
        logoutStatus.textContent = "";

        try {
            await request("/auth/logout", "POST", {}, token);
            sessionStorage.removeItem(tokenKey);
            window.dispatchEvent(new CustomEvent("gur-account-logged-out"));
            showSignedOut(true, "You have been logged out.");
        } catch (error) {
            console.error("Could not log out of the account.", error);
            logoutStatus.textContent = error.message || "Could not log out. Please try again.";

            if (error.status === 401) {
                sessionStorage.removeItem(tokenKey);
                window.dispatchEvent(new CustomEvent("gur-account-logged-out"));
                showSignedOut(true, "Your session expired. Please sign in again.");
            }
        } finally {
            logoutButton.disabled = false;
        }
    });

    async function restoreSession() {
        const token = sessionStorage.getItem(tokenKey);

        if (!token) {
            return;
        }

        try {
            const result = await request("/auth/me", "GET", null, token);
            showSignedIn(result.user);
        } catch (error) {
            console.error("Could not restore the account session.", error);

            if (error.status === 401) {
                sessionStorage.removeItem(tokenKey);
                window.dispatchEvent(new CustomEvent("gur-account-logged-out"));
                showSignedOut(true, "Your session expired. Please sign in again.");
            } else {
                authStatus.textContent = error.message || "Could not check your session.";
            }
        }
    }

    setMode(false);
    window.addEventListener("gur-account-logged-out", () => {
        showSignedOut(true, "You have been logged out.");
    });
    restoreSession();
})();
