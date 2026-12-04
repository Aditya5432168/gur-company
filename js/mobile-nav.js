const menuToggle = document.querySelector(".mobile-menu-toggle");
const primaryNavigation = document.getElementById("primaryNavigation");

if (menuToggle && primaryNavigation) {
    const setMenuOpen = isOpen => {
        menuToggle.setAttribute("aria-expanded", String(isOpen));
        menuToggle.setAttribute("aria-label", isOpen ? "Close menu" : "Open menu");
        menuToggle.closest(".header").classList.toggle("menu-open", isOpen);
    };

    menuToggle.addEventListener("click", () => {
        setMenuOpen(menuToggle.getAttribute("aria-expanded") !== "true");
    });

    primaryNavigation.addEventListener("click", event => {
        const link = event.target.closest("a");

        if (link && !(link.matches(".nav-dropdown > a") && link.getAttribute("href") === "#")) {
            setMenuOpen(false);
        }
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape" && menuToggle.getAttribute("aria-expanded") === "true") {
            setMenuOpen(false);
            menuToggle.focus();
        }
    });
}
