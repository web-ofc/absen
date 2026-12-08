// Tambahkan function baru untuk handle center button
function initCenterButton() {
    const centerBtn = document.querySelector(".nav-item-center");
    if (!centerBtn) return;

    // Add special touch effect
    centerBtn.addEventListener("click", function (e) {
        // Remove animation temporarily
        this.style.animation = "none";

        // Add scale effect
        this.style.transform = "scale(0.9) translateY(-20px)";

        setTimeout(() => {
            this.style.transform = "";
            this.style.animation = "";
        }, 150);

        // Haptic feedback
        if ("vibrate" in navigator) {
            navigator.vibrate([50, 30, 50]);
        }
    });
}

// Update initMobileNavigation function
function initMobileNavigation() {
    const mobileNav = document.getElementById("mobile-bottom-nav");
    if (!mobileNav) return;

    handleMobileNavVisibility();
    initCenterButton(); // Tambahkan ini

    const navItems = mobileNav.querySelectorAll(
        ".nav-item:not(.nav-item-center)"
    );
    navItems.forEach((item) => {
        item.addEventListener("click", function (e) {
            handleNavItemClick(this, e);
        });
    });

    addTouchFeedback();
}
