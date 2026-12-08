const CACHE_NAME = "haadhir-v1.0.1"; // Ganti version number setiap update
const urlsToCache = [
    "/",
    "/assets/media/Haadhir.png",
    // Tambahkan assets penting lainnya
];

// Install Service Worker
self.addEventListener("install", (event) => {
    console.log("Service Worker installing...");

    // Skip waiting biar langsung aktif
    self.skipWaiting();

    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            console.log("Opened cache");
            return cache.addAll(urlsToCache);
        })
    );
});

// Activate Service Worker
self.addEventListener("activate", (event) => {
    console.log("Service Worker activating...");

    event.waitUntil(
        caches
            .keys()
            .then((cacheNames) => {
                return Promise.all(
                    cacheNames.map((cacheName) => {
                        if (cacheName !== CACHE_NAME) {
                            console.log("Deleting old cache:", cacheName);
                            return caches.delete(cacheName);
                        }
                    })
                );
            })
            .then(() => {
                // Claim semua clients biar langsung pake SW baru
                return self.clients.claim();
            })
    );

    // Kirim message ke semua clients bahwa ada update
    event.waitUntil(
        self.clients.matchAll().then((clients) => {
            clients.forEach((client) => {
                client.postMessage({
                    type: "SW_UPDATED",
                    version: CACHE_NAME,
                });
            });
        })
    );
});

// Fetch - Network First Strategy (selalu ambil yang terbaru)
self.addEventListener("fetch", (event) => {
    event.respondWith(
        fetch(event.request)
            .then((response) => {
                // Jangan cache POST request atau API calls
                if (
                    event.request.method === "POST" ||
                    event.request.url.includes("/api/")
                ) {
                    return response;
                }

                // Clone response karena response cuma bisa dipake sekali
                const responseClone = response.clone();

                caches.open(CACHE_NAME).then((cache) => {
                    cache.put(event.request, responseClone);
                });

                return response;
            })
            .catch(() => {
                // Kalo offline, pake cache
                return caches.match(event.request).then((cachedResponse) => {
                    if (cachedResponse) {
                        return cachedResponse;
                    }

                    // Kalo gak ada di cache, return offline page
                    return new Response(
                        "Offline - Koneksi internet tidak tersedia",
                        {
                            status: 503,
                            statusText: "Service Unavailable",
                            headers: new Headers({
                                "Content-Type": "text/plain",
                            }),
                        }
                    );
                });
            })
    );
});

// Listen for skip waiting message
self.addEventListener("message", (event) => {
    if (event.data && event.data.type === "SKIP_WAITING") {
        self.skipWaiting();
    }
});
