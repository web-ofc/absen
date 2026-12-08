// PWA Install & Update Manager
let deferredPrompt;
let installShown = localStorage.getItem("pwa-install-shown");
let newWorker;

// ============================================
// INSTALL PROMPT HANDLER
// ============================================

// Deteksi event beforeinstallprompt
window.addEventListener("beforeinstallprompt", (e) => {
    e.preventDefault();
    deferredPrompt = e;

    if (!installShown) {
        setTimeout(() => {
            showInstallPromotion();
        }, 2000);
    }
});

function showInstallPromotion() {
    const popup = document.createElement("div");
    popup.id = "pwaInstallPopup";
    popup.innerHTML = `
        <div style="
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: linear-gradient(135deg, #009ef7 0%, #0077b6 100%);
            color: white;
            padding: 20px 25px;
            border-radius: 15px;
            box-shadow: 0 8px 24px rgba(0, 158, 247, 0.4);
            z-index: 9999;
            max-width: 350px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            animation: slideInUp 0.4s ease-out;
        ">
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="/assets/media/Haadhir.png" style="width: 50px; height: 50px; border-radius: 10px; background: white; padding: 5px;">
                <div style="flex: 1;">
                    <h4 style="margin: 0 0 5px 0; font-size: 16px; font-weight: 600;">
                        📱 Install Haadhir
                    </h4>
                    <p style="margin: 0; font-size: 13px; opacity: 0.95;">
                        Akses lebih cepat seperti aplikasi native!
                    </p>
                </div>
                <button id="closeInstallPopup" style="
                    background: rgba(255,255,255,0.2);
                    border: none;
                    color: white;
                    width: 28px;
                    height: 28px;
                    border-radius: 50%;
                    cursor: pointer;
                    font-size: 18px;
                    line-height: 1;
                    padding: 0;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    transition: all 0.2s;
                " onmouseover="this.style.background='rgba(255,255,255,0.3)'" 
                   onmouseout="this.style.background='rgba(255,255,255,0.2)'">
                    ×
                </button>
            </div>
            <div style="margin-top: 15px; display: flex; gap: 10px;">
                <button id="installPwaBtn" style="
                    background: white;
                    color: #009ef7;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 8px;
                    font-weight: 600;
                    cursor: pointer;
                    flex: 1;
                    font-size: 14px;
                    transition: all 0.2s;
                " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.2)'" 
                   onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                    ⚡ Install Sekarang
                </button>
                <button id="laterInstallBtn" style="
                    background: rgba(255,255,255,0.15);
                    color: white;
                    border: 1px solid rgba(255,255,255,0.3);
                    padding: 10px 15px;
                    border-radius: 8px;
                    font-weight: 500;
                    cursor: pointer;
                    font-size: 14px;
                    transition: all 0.2s;
                " onmouseover="this.style.background='rgba(255,255,255,0.25)'" 
                   onmouseout="this.style.background='rgba(255,255,255,0.15)'">
                    Nanti
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(popup);

    document
        .getElementById("installPwaBtn")
        .addEventListener("click", async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                console.log(`User response: ${outcome}`);
                deferredPrompt = null;
                closePopup("pwaInstallPopup");
                localStorage.setItem("pwa-install-shown", "true");
            }
        });

    document.getElementById("laterInstallBtn").addEventListener("click", () => {
        closePopup("pwaInstallPopup");
        localStorage.setItem("pwa-install-shown", "session");
    });

    document
        .getElementById("closeInstallPopup")
        .addEventListener("click", () => {
            closePopup("pwaInstallPopup");
            localStorage.setItem("pwa-install-shown", "session");
        });
}

// ============================================
// UPDATE NOTIFICATION HANDLER
// ============================================

function showUpdateNotification() {
    // Hapus notifikasi lama kalo ada
    const oldNotif = document.getElementById("pwaUpdateNotification");
    if (oldNotif) oldNotif.remove();

    const notification = document.createElement("div");
    notification.id = "pwaUpdateNotification";
    notification.innerHTML = `
        <div style="
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 20px 25px;
            border-radius: 15px;
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.4);
            z-index: 10000;
            max-width: 380px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            animation: slideInDown 0.4s ease-out;
        ">
            <div style="display: flex; align-items: center; gap: 15px;">
                <div style="
                    background: rgba(255,255,255,0.2);
                    width: 50px;
                    height: 50px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 24px;
                ">
                    🔄
                </div>
                <div style="flex: 1;">
                    <h4 style="margin: 0 0 5px 0; font-size: 16px; font-weight: 600;">
                        Pembaruan Tersedia!
                    </h4>
                    <p style="margin: 0; font-size: 13px; opacity: 0.95;">
                        Versi baru Haadhir siap digunakan
                    </p>
                </div>
            </div>
            <div style="margin-top: 15px; display: flex; gap: 10px;">
                <button id="updateNowBtn" style="
                    background: white;
                    color: #10b981;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 8px;
                    font-weight: 600;
                    cursor: pointer;
                    flex: 1;
                    font-size: 14px;
                    transition: all 0.2s;
                " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.2)'" 
                   onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                    ⚡ Update Sekarang
                </button>
                <button id="updateLaterBtn" style="
                    background: rgba(255,255,255,0.15);
                    color: white;
                    border: 1px solid rgba(255,255,255,0.3);
                    padding: 10px 15px;
                    border-radius: 8px;
                    font-weight: 500;
                    cursor: pointer;
                    font-size: 14px;
                    transition: all 0.2s;
                " onmouseover="this.style.background='rgba(255,255,255,0.25)'" 
                   onmouseout="this.style.background='rgba(255,255,255,0.15)'">
                    Nanti
                </button>
            </div>
        </div>
        
        <style>
            @keyframes slideInDown {
                from {
                    transform: translateY(-100px);
                    opacity: 0;
                }
                to {
                    transform: translateY(0);
                    opacity: 1;
                }
            }
            
            @keyframes slideOutUp {
                from {
                    transform: translateY(0);
                    opacity: 1;
                }
                to {
                    transform: translateY(-100px);
                    opacity: 0;
                }
            }
            
            @media (max-width: 480px) {
                #pwaUpdateNotification > div {
                    top: 0 !important;
                    right: 0 !important;
                    left: 0 !important;
                    margin: 0 !important;
                    border-radius: 0 0 15px 15px !important;
                    max-width: 100% !important;
                }
            }
        </style>
    `;

    document.body.appendChild(notification);

    // Update Now button
    document.getElementById("updateNowBtn").addEventListener("click", () => {
        // Tampilkan loading state
        const btn = document.getElementById("updateNowBtn");
        btn.innerHTML =
            '<span style="display: inline-block; animation: spin 1s linear infinite;">⟳</span> Memperbarui...';
        btn.disabled = true;

        // Trigger service worker update
        if (newWorker) {
            newWorker.postMessage({ type: "SKIP_WAITING" });
        }

        // Reload page setelah 1 detik
        setTimeout(() => {
            window.location.reload();
        }, 1000);
    });

    // Update Later button
    document.getElementById("updateLaterBtn").addEventListener("click", () => {
        closePopup("pwaUpdateNotification");
    });
}

// ============================================
// SERVICE WORKER REGISTRATION & UPDATE CHECK
// ============================================

if ("serviceWorker" in navigator) {
    window.addEventListener("load", () => {
        navigator.serviceWorker
            .register("/service-worker.js")
            .then((registration) => {
                console.log("✅ Service Worker registered:", registration);

                // Check for updates setiap 60 detik
                setInterval(() => {
                    registration.update();
                }, 60000);

                // Deteksi ada service worker baru menunggu
                registration.addEventListener("updatefound", () => {
                    newWorker = registration.installing;

                    newWorker.addEventListener("statechange", () => {
                        if (
                            newWorker.state === "installed" &&
                            navigator.serviceWorker.controller
                        ) {
                            // Ada update tersedia!
                            console.log("🔄 Update tersedia!");
                            showUpdateNotification();
                        }
                    });
                });
            })
            .catch((error) => {
                console.log("❌ Service Worker registration failed:", error);
            });

        // Listen untuk message dari service worker
        navigator.serviceWorker.addEventListener("message", (event) => {
            if (event.data && event.data.type === "SW_UPDATED") {
                console.log(
                    "📦 Service Worker updated to version:",
                    event.data.version
                );
            }
        });

        // Deteksi kalo controller berubah (update aktif)
        let refreshing = false;
        navigator.serviceWorker.addEventListener("controllerchange", () => {
            if (!refreshing) {
                refreshing = true;
                window.location.reload();
            }
        });
    });
}

// ============================================
// APP INSTALLED HANDLER
// ============================================

window.addEventListener("appinstalled", () => {
    console.log("✅ PWA installed successfully!");
    localStorage.setItem("pwa-install-shown", "true");
    showSuccessToast("App berhasil diinstall! 🎉");
});

// ============================================
// HELPER FUNCTIONS
// ============================================

function closePopup(popupId) {
    const popup = document.getElementById(popupId);
    if (popup) {
        const isUpdateNotif = popupId === "pwaUpdateNotification";
        popup.firstElementChild.style.animation = isUpdateNotif
            ? "slideOutUp 0.3s ease-in"
            : "slideOutDown 0.3s ease-in";
        setTimeout(() => {
            popup.remove();
        }, 300);
    }
}

function showSuccessToast(message) {
    const toast = document.createElement("div");
    toast.innerHTML = `
        <div style="
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: #10b981;
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
            z-index: 10001;
            animation: fadeInUp 0.3s ease-out;
            text-align: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        ">
            <strong>${message}</strong>
        </div>
        <style>
            @keyframes fadeInUp {
                from { transform: translateX(-50%) translateY(20px); opacity: 0; }
                to { transform: translateX(-50%) translateY(0); opacity: 1; }
            }
            @keyframes spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
        </style>
    `;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = "fadeInUp 0.3s ease-out reverse";
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// ============================================
// ONLINE/OFFLINE STATUS
// ============================================

window.addEventListener("online", () => {
    showSuccessToast("🌐 Koneksi kembali!");
    // Check for updates ketika online lagi
    if ("serviceWorker" in navigator && navigator.serviceWorker.controller) {
        navigator.serviceWorker.ready.then((registration) => {
            registration.update();
        });
    }
});

window.addEventListener("offline", () => {
    showSuccessToast("📵 Mode offline");
});
