<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Signage Live Admin</title>
    <style>
        body { font-family: system-ui; background: #090d16; color: #f8fafc; margin: 0; }
        main { max-width: 1100px; margin: auto; padding: 2rem; display: flex; flex-direction: column; gap: 1.5rem; }
        h1 { color: #60a5fa; margin: 0; }
        .muted { color: #94a3b8; margin: 0; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; align-items: stretch; }
        .card { background: #121826; border: 1px solid #334155; border-radius: 12px; padding: 1.25rem; }
        .grid .card { display: flex; flex-direction: column; }
        .grid h2 { margin-top: 0; }
        .grid button { margin-top: auto; }
        input, button { box-sizing: border-box; padding: .7rem; border-radius: 7px; border: 1px solid #475569; margin: .3rem 0; width: 100%; }
        button { background: #2563eb; color: #fff; cursor: pointer; }
        .table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table { width: 100%; min-width: 760px; border-collapse: collapse; }
        td, th { padding: .75rem; border-bottom: 1px solid #334155; text-align: left; font-size: .9rem; }
        .danger { background: #b91c1c; }
        .connection-status { display: inline-block; border-radius: 999px; padding: .2rem .55rem; font-size: .8rem; font-weight: 600; }
        .connection-status.online { background: #14532d; color: #bbf7d0; }
        .connection-status.offline { background: #7f1d1d; color: #fecaca; }
        .connection-status.pending { background: #3f3f46; color: #d4d4d8; }
        .screen-selector { width: auto; margin: 0; accent-color: #2563eb; }
        .screen-selection-note { min-height: 1.25rem; }
        @media (max-width: 640px) {
            main { padding: 1rem; gap: 1rem; }
            h1 { font-size: 1.5rem; }
            .grid { grid-template-columns: 1fr; gap: 1rem; }
            .card { padding: 1rem; }
            input, button { min-height: 44px; font-size: 16px; }
            td, th { padding: .65rem; }
        }
    </style>
</head>
<body>
    <main>
        <h1>Signage Live Command Center</h1>
        <p class="muted"><a href="/admin/clusters" style="color:#93c5fd">Manage screen clusters →</a></p>
        <p class="muted">Auto-refreshes every 3 seconds. An active screen is online when it checked in within the last 15 seconds.</p>

        <section class="grid">
            <form class="card" id="activate">
                <h2>Activate screen</h2>
                <input name="code" placeholder="6-digit screen code" required>
                <button>Activate</button>
            </form>

            <form class="card" id="publish">
                <h2>Publish content</h2>
                <p class="muted screen-selection-note" id="screen-selection">Select one or more active screens below.</p>
                <input name="content_url" type="url" placeholder="YouTube, Facebook, Instagram, or video URL" required>
                <button>Publish</button>
            </form>
        </section>

        <section class="card">
            <h2>Connected screens (<span id="count">0</span>)</h2>
            <div id="message"></div>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th><input class="screen-selector" id="select-all-screens" type="checkbox" aria-label="Select all active screens"></th>
                            <th>Device</th>
                            <th>Activation</th>
                            <th>Connection</th>
                            <th>Code</th>
                            <th>Content source</th>
                            <th>Last seen</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="devices"></tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        const msg = document.querySelector('#message');
        const activate = document.querySelector('#activate');
        const publish = document.querySelector('#publish');
        const count = document.querySelector('#count');
        const devices = document.querySelector('#devices');
        const screenSelection = document.querySelector('#screen-selection');
        const selectAllScreens = document.querySelector('#select-all-screens');
        const selectedScreenIds = new Set();
        const esc = value => String(value ?? '').replace(/[&<>'"]/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#39;',
            '"': '&quot;',
        }[character]));

        async function api(path, data) {
            const response = await fetch('/admin/api/' + path, {
                method: data ? 'POST' : 'GET',
                headers: data ? { 'Content-Type': 'application/json' } : {},
                body: data ? JSON.stringify(data) : null,
            });
            const result = await response.json();

            if (!response.ok) {
                throw Error(result.error || result.message);
            }

            return result;
        }

        function connectionStatus(device) {
            if (!device.activated) {
                return '<span class="connection-status pending">Pending</span>';
            }

            if (device.seconds_since_seen !== null && device.seconds_since_seen <= 15) {
                return '<span class="connection-status online">Online</span>';
            }

            return '<span class="connection-status offline">Offline</span>';
        }

        async function load() {
            try {
                const deviceList = await api('devices');
                const activeDeviceIds = new Set(deviceList.filter(device => device.activated).map(device => device.device_id));
                selectedScreenIds.forEach(deviceId => {
                    if (!activeDeviceIds.has(deviceId)) {
                        selectedScreenIds.delete(deviceId);
                    }
                });
                count.textContent = deviceList.length;
                devices.innerHTML = deviceList.map(device => `
                    <tr>
                        <td><input class="screen-selector screen-checkbox" type="checkbox" value="${esc(device.device_id)}" ${device.activated && selectedScreenIds.has(device.device_id) ? 'checked' : ''} ${device.activated ? '' : 'disabled'} aria-label="Select ${esc(device.device_id)}"></td>
                        <td>${esc(device.device_id)}</td>
                        <td>${device.activated ? 'Activated' : 'Pending'}</td>
                        <td>${connectionStatus(device)}</td>
                        <td>${esc(device.code || '-')}</td>
                        <td>${esc(device.content_source || device.content_type || '-')}</td>
                        <td>${esc(device.last_seen_at || 'Never')}</td>
                        <td>
                            <button data-action="select" data-device-id="${esc(device.device_id)}">Select</button>
                            ${device.activated
                                ? `<button class="danger" data-action="deactivate" data-device-id="${esc(device.device_id)}">Deactivate</button>`
                                : `<button data-action="activate" data-device-id="${esc(device.device_id)}">Activate</button>`}
                        </td>
                    </tr>
                `).join('') || '<tr><td colspan="8">No devices found.</td></tr>';
                updateSelectedScreens();
            } catch (error) {
                msg.textContent = error.message;
            }
        }

        function selectedDeviceIds() {
            return [...document.querySelectorAll('.screen-checkbox:checked')].map(checkbox => checkbox.value);
        }

        function updateSelectedScreens() {
            const selectedIds = selectedDeviceIds();
            selectedScreenIds.clear();
            selectedIds.forEach(deviceId => selectedScreenIds.add(deviceId));
            const selectedCount = selectedIds.length;
            screenSelection.textContent = selectedCount === 0
                ? 'Select one or more active screens below.'
                : `${selectedCount} screen${selectedCount === 1 ? '' : 's'} selected.`;
            selectAllScreens.checked = document.querySelectorAll('.screen-checkbox:not(:checked)').length === 0 && document.querySelectorAll('.screen-checkbox').length > 0;
        }

        function selectDevice(deviceId) {
            const checkbox = [...document.querySelectorAll('.screen-checkbox')].find(item => item.value === deviceId);
            if (checkbox) {
                checkbox.checked = true;
            }
            updateSelectedScreens();
            publish.content_url.focus();
        }

        async function activateDevice(deviceId) {
            try {
                msg.textContent = (await api('activate', { device_id: deviceId })).message;
                load();
            } catch (error) {
                msg.textContent = error.message;
            }
        }

        async function deactivateDevice(deviceId) {
            if (!confirm('Deactivate ' + deviceId + '?')) {
                return;
            }

            try {
                msg.textContent = (await api('deactivate', { device_id: deviceId })).message;
                load();
            } catch (error) {
                msg.textContent = error.message;
            }
        }

        activate.onsubmit = async event => {
            event.preventDefault();

            try {
                msg.textContent = (await api('activate', Object.fromEntries(new FormData(activate)))).message;
                activate.reset();
                load();
            } catch (error) {
                msg.textContent = error.message;
            }
        };

        publish.onsubmit = async event => {
            event.preventDefault();

            const deviceIds = selectedDeviceIds();
            if (deviceIds.length === 0) {
                msg.textContent = 'Select at least one active screen.';

                return;
            }

            try {
                msg.textContent = (await api('content', {
                    content_url: publish.content_url.value,
                    device_ids: deviceIds,
                })).message;
                load();
            } catch (error) {
                msg.textContent = error.message;
            }
        };

        devices.addEventListener('change', event => {
            if (event.target.matches('.screen-checkbox')) {
                updateSelectedScreens();
            }
        });

        selectAllScreens.addEventListener('change', event => {
            document.querySelectorAll('.screen-checkbox').forEach(checkbox => {
                checkbox.checked = event.target.checked;
            });
            updateSelectedScreens();
        });

        devices.addEventListener('click', event => {
            const button = event.target.closest('button[data-action]');
            if (!button) {
                return;
            }

            const { action, deviceId } = button.dataset;
            if (action === 'select') {
                selectDevice(deviceId);
            }
            if (action === 'activate') {
                activateDevice(deviceId);
            }
            if (action === 'deactivate') {
                deactivateDevice(deviceId);
            }
        });

        load();
        setInterval(load, 3000);
    </script>
</body>
</html>
