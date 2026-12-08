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
