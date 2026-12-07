// Use the deployed API on the live site and the local Laravel server while previewing.
window.GUR_API_ORIGIN =
    ["localhost", "127.0.0.1"].includes(window.location.hostname)
        ? "http://127.0.0.1:8000"
        : "https://gur-company-api.ethiodeploy.app";

(function () {
    const apiOrigin = window.GUR_API_ORIGIN
        || (["localhost", "127.0.0.1"].includes(window.location.hostname)
            ? "http://127.0.0.1:8000"
            : "");

    if (!apiOrigin) {
        throw new Error("Set window.GUR_API_ORIGIN in js/api-config.js to the deployed Laravel API URL.");
    }

    const parsedOrigin = new URL(apiOrigin);

    if (!["http:", "https:"].includes(parsedOrigin.protocol)) {
        throw new Error("The Laravel API URL must use HTTP or HTTPS.");
    }

    window.GurApi = Object.freeze({
        baseUrl: new URL("/api", parsedOrigin.origin).href.replace(/\/$/, "")
    });
})();
