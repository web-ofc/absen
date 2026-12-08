(function () {
    'use strict';

    var cfg = window.__HAADHIR_REALTIME__;
    if (!cfg || !cfg.enabled || !cfg.appKey || !Array.isArray(cfg.channels) || cfg.channels.length === 0) {
        return;
    }

    var ws = null;
    var socketId = null;
    var pingTimer = null;
    var reconnectTimer = null;
    var retryDelay = 1500;
    var maxRetryDelay = 30000;
    var tableReloadTimer = null;

    function buildWsUrl() {
        if (cfg.wsUrl) {
            return cfg.wsUrl.replace(/\/+$/, '') + '/app/' + encodeURIComponent(cfg.appKey) +
                '?protocol=7&client=js&version=8.4.0&flash=false';
        }
        var proto = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        var path = (cfg.wsPath || '/ws').replace(/\/+$/, '');
        return proto + '//' + window.location.host + path + '/app/' + encodeURIComponent(cfg.appKey) +
            '?protocol=7&client=js&version=8.4.0&flash=false';
    }

    function sendJson(obj) {
        if (ws && ws.readyState === WebSocket.OPEN) {
            ws.send(JSON.stringify(obj));
        }
    }

    function subscribeChannel(channelName) {
        if (!socketId) return;

        if (channelName.indexOf('private-') !== 0 && channelName.indexOf('presence-') !== 0) {
            sendJson({
                event: 'pusher:subscribe',
                data: { channel: channelName }
            });
            return;
        }

        fetch(cfg.authEndpoint || '/broadcasting/auth', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrfToken || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                socket_id: socketId,
                channel_name: channelName
            })
        })
            .then(function (res) {
                if (!res.ok) throw new Error('Auth failed: ' + res.status);
                return res.json();
            })
            .then(function (authData) {
                if (authData && authData.auth) {
                    sendJson({
                        event: 'pusher:subscribe',
                        data: {
                            channel: channelName,
                            auth: authData.auth,
                            channel_data: authData.channel_data
                        }
                    });
                }
            })
            .catch(function () {
                // Silent fail on auth error (misal sesi habis / tidak berhak)
            });
    }

    function reloadVisibleDataTables() {
        if (typeof window.jQuery === 'undefined' || !window.jQuery.fn || !window.jQuery.fn.DataTable) {
            return;
        }
        clearTimeout(tableReloadTimer);
        tableReloadTimer = setTimeout(function () {
            try {
                var api = window.jQuery.fn.DataTable.tables({ visible: true, api: true });
                if (api && typeof api.ajax === 'object' && typeof api.ajax.reload === 'function') {
                    api.ajax.reload(null, false);
                }
            } catch (e) {
                // Abaikan DataTable non-AJAX (client-side)
            }
        }, 800);
    }

    var liveTimer = null;

    // Ganti isi bagian bertanda data-rt-live, tanpa mengganggu elemen yang punya state sendiri
    function patchRegion(live, fresh) {
        if (live.querySelector('.modal.show')) return;

        live.querySelectorAll('[data-rt-keep], .modal[id]').forEach(function (node) {
            var twin = node.id ? fresh.querySelector('#' + CSS.escape(node.id)) : null;
            if (twin) twin.replaceWith(node.cloneNode(false));
        });
        var keep = {};
        live.querySelectorAll('[data-rt-keep][id], .modal[id]').forEach(function (node) {
            keep[node.id] = node;
        });
        live.querySelectorAll('[data-rt-keep-style][id]').forEach(function (node) {
            var twin = fresh.querySelector('#' + CSS.escape(node.id));
            if (twin) twin.setAttribute('style', node.getAttribute('style') || '');
        });

        var nodes = Array.prototype.slice.call(fresh.childNodes);
        live.replaceChildren.apply(live, nodes.map(function (n) { return document.importNode(n, true); }));

        Object.keys(keep).forEach(function (id) {
            var placeholder = live.querySelector('#' + CSS.escape(id));
            if (placeholder) placeholder.replaceWith(keep[id]);
        });

        // Angka beranimasi diisi dari nilai terbaru
        live.querySelectorAll('[data-kt-countup-value]').forEach(function (el) {
            el.textContent = el.getAttribute('data-kt-countup-value');
        });
    }

    function linkKey(el) {
        var title = el.querySelector('.menu-title, .t-lbl');
        return (el.getAttribute('href') || '') + '|' +
            (title ? title.textContent : el.textContent.replace(/[0-9]+/g, '')).trim();
    }

    function patchBadges(doc) {
        var fresh = {};
        doc.querySelectorAll('#kt_app_sidebar .menu-link').forEach(function (el) {
            fresh[linkKey(el)] = el;
        });
        document.querySelectorAll('#kt_app_sidebar .menu-link').forEach(function (el) {
            var next = fresh[linkKey(el)];
            if (!next) return;
            var now = el.querySelector(':scope > .menu-badge');
            var later = next.querySelector(':scope > .menu-badge');
            if (now && later) {
                now.innerHTML = later.innerHTML;
            } else if (now) {
                now.remove();
            } else if (later) {
                var arrow = el.querySelector(':scope > .menu-arrow');
                el.insertBefore(document.importNode(later, true), arrow);
            }
        });

        var tiles = {};
        doc.querySelectorAll('.fnav-tile').forEach(function (el) { tiles[linkKey(el)] = el; });
        document.querySelectorAll('.fnav-tile').forEach(function (el) {
            var next = tiles[linkKey(el)];
            if (next) el.innerHTML = next.innerHTML;
        });
    }

    function refreshLiveParts() {
        clearTimeout(liveTimer);
        liveTimer = setTimeout(function () {
            fetch(window.location.href, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
                .then(function (res) {
                    if (!res.ok || res.redirected) throw new Error('skip');
                    return res.text();
                })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    document.querySelectorAll('[data-rt-live]').forEach(function (live) {
                        var name = live.getAttribute('data-rt-live');
                        var next = doc.querySelector('[data-rt-live="' + name + '"]');
                        if (next) patchRegion(live, next);
                    });
                    patchBadges(doc);
                    patchBottomBar(doc);
                })
                .catch(function () {});
        }, 1200);
    }

    // Tombol bar bawah: angka di "Cuti"/"Menu" dan tanda di tombol Absen
    function patchBottomBar(doc) {
        var bar = document.getElementById('floating-bottom-nav');
        var next = doc.getElementById('floating-bottom-nav');
        if (!bar || !next) return;

        var key = function (el) { return el.id || el.getAttribute('href') || ''; };
        var items = {};
        next.querySelectorAll('.fnav-item').forEach(function (el) { items[key(el)] = el; });
        bar.querySelectorAll('.fnav-item').forEach(function (el) {
            var twin = items[key(el)];
            if (!twin) return;
            var now = el.querySelector('.fnav-dot');
            var later = twin.querySelector('.fnav-dot');
            if (now && later) {
                now.textContent = later.textContent;
            } else if (now) {
                now.remove();
            } else if (later) {
                var icon = el.querySelector('.fnav-ico');
                el.insertBefore(document.importNode(later, true), icon ? icon.nextSibling : null);
            }
        });

        var fab = bar.querySelector('.fnav-fab');
        var nextFab = next.querySelector('.fnav-fab');
        if (fab && nextFab) {
            fab.setAttribute('href', nextFab.getAttribute('href'));
            fab.innerHTML = nextFab.innerHTML;
        }
    }

    window.HaadhirRefresh = refreshLiveParts;

    function handleMessage(raw) {
        var msg;
        try {
            msg = JSON.parse(raw);
        } catch (e) {
            return;
        }

        var eventName = msg.event || '';
        var payload = msg.data;
        if (typeof payload === 'string') {
            try {
                payload = JSON.parse(payload);
            } catch (e) {
                // Biarkan sebagai string
            }
        }

        if (eventName === 'pusher:connection_established') {
            socketId = payload && payload.socket_id ? payload.socket_id : null;
            retryDelay = 1500;
            cfg.channels.forEach(subscribeChannel);
            return;
        }

        if (eventName === 'pusher:ping') {
            sendJson({ event: 'pusher:pong', data: {} });
            return;
        }

        if (eventName.indexOf('pusher:') === 0 || eventName.indexOf('pusher_internal:') === 0) {
            return;
        }

        // Emit custom DOM event agar halaman mana pun bisa subscribe dengan mudah
        window.dispatchEvent(new CustomEvent('haadhir:realtime', {
            detail: {
                event: eventName,
                channel: msg.channel || null,
                payload: payload || {}
            }
        }));

        // Refresh DataTable server-side yang sedang terbuka tanpa reload halaman
        reloadVisibleDataTables();
        refreshLiveParts();
    }

    function startPing() {
        stopPing();
        pingTimer = setInterval(function () {
            sendJson({ event: 'pusher:ping', data: {} });
        }, 30000);
    }

    function stopPing() {
        if (pingTimer) {
            clearInterval(pingTimer);
            pingTimer = null;
        }
    }

    function scheduleReconnect() {
        if (reconnectTimer) return;
        reconnectTimer = setTimeout(function () {
            reconnectTimer = null;
            connect();
        }, retryDelay);
        retryDelay = Math.min(retryDelay * 2, maxRetryDelay);
    }

    function connect() {
        if (ws && (ws.readyState === WebSocket.OPEN || ws.readyState === WebSocket.CONNECTING)) {
            return;
        }
        try {
            ws = new WebSocket(buildWsUrl());
        } catch (e) {
            scheduleReconnect();
            return;
        }

        ws.onopen = function () {
            startPing();
        };

        ws.onmessage = function (evt) {
            handleMessage(evt.data);
        };

        ws.onclose = function () {
            socketId = null;
            stopPing();
            if (document.visibilityState !== 'hidden') {
                scheduleReconnect();
            }
        };

        ws.onerror = function () {
            try {
                ws.close();
            } catch (e) {}
        };
    }

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible' && (!ws || ws.readyState === WebSocket.CLOSED)) {
            retryDelay = 1500;
            connect();
        }
    });

    window.HaadhirRealtime = {
        reconnect: connect,
        isConnected: function () {
            return !!(ws && ws.readyState === WebSocket.OPEN);
        }
    };

    connect();
})();
