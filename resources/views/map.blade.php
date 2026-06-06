<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Карта Озёрска</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body, html { height:100%; }
        #map { height:100vh; width:100vw; }
        #panel {
            position:absolute; bottom:10px; left:10px; z-index:9999;
            background:white; padding:10px 15px; border-radius:8px;
            box-shadow:0 2px 10px rgba(0,0,0,0.3);
            display:flex; flex-wrap:wrap; align-items:center; gap:8px;
            max-width:calc(100vw - 20px);
        }
        #panel button, #panel a.btn-primary {
            padding:8px 14px; border:none; border-radius:5px; cursor:pointer; font-size:14px; white-space:nowrap;
            text-decoration:none; color:white; display:inline-block;
        }
        .btn-primary { background:#2563eb; color:white; } .btn-primary:hover { background:#1d4ed8; }
        .btn-danger { background:#dc2626; color:white; } .btn-danger:hover { background:#b91c1c; }
        .btn-warning { background:#d97706; color:white; } .btn-warning:hover { background:#b45309; }
        .btn-success { background:#16a34a; color:white; } .btn-success:hover { background:#15803d; }
        #resources { font-weight:bold; min-width:240px; }
        #buildControls { display:none; gap:5px; align-items:center; }
        #cancelBuildModeBtn { display:none; }
        .production-input { width:60px; margin:0 5px; }
        .error-message { color:red; margin-left:10px; }
    </style>
</head>
<body>
<div id="map"></div>

<div id="panel">
    <span id="resources">Ресурсы: 0</span>
    <button id="upgradeHqBtn" class="btn-warning" style="display:none;">⬆ Улучшить штаб</button>

    <button id="enterBuildMode" class="btn-primary" style="display:none;">⛏ Построить шахту</button>
    <span id="buildControls">
        <button class="btn-primary" id="buildIronMine">🏭 Жел. рудник (100 зол)</button>
        <button class="btn-success" id="buildClayPit">🧱 Глин. карьер (100 жел)</button>
        <button class="btn-danger" id="cancelBuild">Отмена</button>
    </span>

    <button id="cancelBuildModeBtn" class="btn-danger" style="display:none;">❌ Отменить строительство</button>

    <button id="miningBtn" class="btn-primary" style="display:none;">📊 Добыча</button>
    <a href="{{ route('factory') }}" class="btn-primary" id="factoryBtn" style="display:none;">🏭 Производство</a>
    <a href="{{ route('storage') }}" class="btn-primary" id="storageBtn" style="display:none;">📦 Склад</a>

    <form method="POST" action="{{ route('logout') }}" style="display:inline;">
        @csrf
        <button type="submit" class="btn-danger">🚪 Выйти</button>
    </form>
    <span id="debugMsg" class="error-message"></span>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    window.onerror = function(msg, url, line) {
        document.getElementById('debugMsg').textContent = 'Ошибка скрипта: ' + msg + ' (строка ' + line + ')';
    };

    const BUILDING_RADIUS = {{ config('game.construction_building_radius', 5) }};
    const MIN_DIST_BETWEEN = {{ config('game.construction_min_distance_between', 2 * config('game.construction_building_radius', 5)) }};

    const GAME = {
        mineTypes: @json(config('game.mine_types')),
        sellPrices: @json(config('game.sell_prices')),
        upgradeCost: {{ config('game.headquarters_upgrade_cost', 1000) }},
        radiusFromHq: {{ config('game.construction_radius_from_hq', 200) }},
        buildingRadius: BUILDING_RADIUS,
        minDistBetween: MIN_DIST_BETWEEN,
        mineImages: {
            'iron_mine': '/images/resources/gelezryd.png',
            'clay_pit': '/images/resources/glina.png'
        }
    };

    const map = L.map('map').setView([55.7556, 60.7028], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    const hqLayer = L.layerGroup().addTo(map);
    const minesLayer = L.layerGroup().addTo(map);
    const mineImagesLayer = L.layerGroup().addTo(map);

    let myHeadquarters = null;
    let resourceInterval = null;
    let currentBuildType = null;
    let radiusCircle = null;
    let ghostCircle = null;
    let allMinesCoords = [];

    function haversine(lat1,lng1,lat2,lng2) {
        const R = 6371000;
        const dLat = (lat2-lat1)*Math.PI/180;
        const dLng = (lng2-lng1)*Math.PI/180;
        const a = Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLng/2)**2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    }

    function loadHeadquarters() {
        fetch('/api/headquarters', { headers: { 'Accept': 'application/json' } })
            .then(async r => {
                if (!r.ok) {
                    let errorMsg = 'Сервер вернул ошибку (' + r.status + ')';
                    try { const errData = await r.json(); errorMsg += ': ' + (errData.message || JSON.stringify(errData)); }
                    catch(e) { errorMsg += ': ' + (await r.text()); }
                    throw new Error(errorMsg);
                }
                const data = await r.json();
                if (!Array.isArray(data)) throw new Error('Неверный формат ответа (ожидался массив)');
                return data;
            })
            .then(data => {
                hqLayer.clearLayers();
                minesLayer.clearLayers();
                mineImagesLayer.clearLayers();
                allMinesCoords = [];

                data.forEach(hq => {
                    const isMine = hq.user_id === {{ auth()->id() }};
                    const icon = isMine ? createPlayerHqIcon(hq.user.nickname, hq.level) : createEnemyHqIcon(hq.user.nickname, hq.level);
                    const marker = L.marker([hq.latitude, hq.longitude], {icon})
                        .bindPopup(`<b>${hq.user.nickname}</b><br>Штаб ур.${hq.level}`);
                    hqLayer.addLayer(marker);

                    if (isMine) {
                        myHeadquarters = hq;
                        document.getElementById('upgradeHqBtn').style.display='inline-block';
                        document.getElementById('enterBuildMode').style.display='inline-block';
                        document.getElementById('miningBtn').style.display='inline-block';
                        document.getElementById('factoryBtn').style.display='inline-block';
                        document.getElementById('storageBtn').style.display='inline-block';
                        updateUpgradeButton();

                        if (hq.mines) {
                            hq.mines.forEach(mine => {
                                const color = mine.type === 'iron_mine' ? '#6b7280' : '#8B4513';
                                const circle = L.circle([mine.latitude, mine.longitude], {
                                    radius: GAME.buildingRadius,
                                    color, fillColor: color, fillOpacity: 0.6
                                }).bindPopup(() => {
                                    const cost = getMineUpgradeCost(mine);
                                    let costStr = Object.entries(cost).map(([r,a])=>`${a} ${r}`).join(', ');
                                    return `<b>${GAME.mineTypes[mine.type]?.name || mine.type} ур.${mine.level}</b><br>Добыча: ${mine.production_rate}/сек<br>Улучшить: ${costStr}<br><button onclick="event.stopPropagation(); upgradeMine(${mine.id})">⬆ Улучшить</button>`;
                                });
                                minesLayer.addLayer(circle);

                                const imgSrc = GAME.mineImages[mine.type];
                                if (imgSrc) {
                                    const imgIcon = L.divIcon({
                                        className: 'mine-image-icon',
                                        html: `<img src="${imgSrc}" style="width:20px;height:20px;transform:translate(-50%,-50%);" />`,
                                        iconSize: [0,0], iconAnchor: [0,0]
                                    });
                                    const imgMarker = L.marker([mine.latitude, mine.longitude], { icon: imgIcon, interactive: false });
                                    mineImagesLayer.addLayer(imgMarker);
                                }
                                allMinesCoords.push({lat: mine.latitude, lng: mine.longitude});
                            });
                        }
                    }
                });

                if (!myHeadquarters) {
                    ['upgradeHqBtn','enterBuildMode','miningBtn','factoryBtn','storageBtn'].forEach(id=>{
                        document.getElementById(id).style.display='none';
                    });
                }

                updateImageLayerVisibility();
            })
            .catch(err => {
                document.getElementById('debugMsg').textContent = 'Ошибка загрузки штабов: ' + err.message;
                console.error(err);
            });
    }

    function updateImageLayerVisibility() {
        if (map.getZoom() >= 16) {
            if (!map.hasLayer(mineImagesLayer)) map.addLayer(mineImagesLayer);
        } else {
            if (map.hasLayer(mineImagesLayer)) map.removeLayer(mineImagesLayer);
        }
    }
    map.on('zoomend', updateImageLayerVisibility);

    function getMineUpgradeCost(mine) {
        const baseCost = GAME.mineTypes[mine.type]?.upgrade_cost || {};
        const cost = {};
        for (const [res, amount] of Object.entries(baseCost)) {
            cost[res] = amount * mine.level;
        }
        return cost;
    }

    function createPlayerHqIcon(nickname, level) {
        return L.divIcon({
            className: 'hq-icon',
            html: `<div style="position:relative; text-align:center;">
                <div style="background:#2563eb;color:white;width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:14px;margin:0 auto;">${level}</div>
                <div style="font-size:10px;color:#2563eb;white-space:nowrap;text-shadow:0 0 2px white;">${nickname}</div>
            </div>`,
            iconSize: [50,42], iconAnchor: [25,42], popupAnchor: [0,-42]
        });
    }
    function createEnemyHqIcon(nickname, level) {
        return L.divIcon({
            className: 'hq-icon',
            html: `<div style="position:relative; text-align:center;">
                <div style="background:#dc2626;color:white;width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:14px;margin:0 auto;">${level}</div>
                <div style="font-size:10px;color:#dc2626;white-space:nowrap;text-shadow:0 0 2px white;">${nickname}</div>
            </div>`,
            iconSize: [50,42], iconAnchor: [25,42], popupAnchor: [0,-42]
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('enterBuildMode').addEventListener('click', startBuilding);
        document.getElementById('buildIronMine').addEventListener('click', function(){ selectBuildType('iron_mine'); });
        document.getElementById('buildClayPit').addEventListener('click', function(){ selectBuildType('clay_pit'); });
        document.getElementById('cancelBuild').addEventListener('click', cancelBuildMode);
        document.getElementById('cancelBuildModeBtn').addEventListener('click', cancelBuildMode);
        document.getElementById('upgradeHqBtn').addEventListener('click', upgradeHeadquarters);
        document.getElementById('miningBtn').addEventListener('click', showMining);
    });

    function startBuilding() {
        document.getElementById('enterBuildMode').style.display = 'none';
        document.getElementById('buildControls').style.display = 'flex';
        document.getElementById('cancelBuildModeBtn').style.display = 'none';
        cancelBuildMode(); // исправлено: cancelGhostMode → cancelBuildMode
    }

    function selectBuildType(type) {
        currentBuildType = type;
        document.getElementById('buildControls').style.display = 'none';
        document.getElementById('cancelBuildModeBtn').style.display = 'inline-block';
        if (radiusCircle) map.removeLayer(radiusCircle);
        radiusCircle = L.circle([myHeadquarters.latitude, myHeadquarters.longitude], {
            radius: GAME.radiusFromHq,
            color: '#ff3333',
            fillColor: '#ff6666',
            fillOpacity: 0.1
        }).addTo(map);

        createGhost(map.getCenter());
        map.on('mousemove', onMouseMove);
        document.getElementById('debugMsg').textContent = 'Режим: ' + GAME.mineTypes[type].name;
    }

    function cancelBuildMode() {
        currentBuildType = null;
        document.getElementById('buildControls').style.display = 'none';
        document.getElementById('enterBuildMode').style.display = 'inline-block';
        document.getElementById('cancelBuildModeBtn').style.display = 'none';
        if (radiusCircle) { map.removeLayer(radiusCircle); radiusCircle = null; }
        if (ghostCircle) { map.removeLayer(ghostCircle); ghostCircle = null; }
        map.off('mousemove', onMouseMove);
        document.getElementById('debugMsg').textContent = '';
    }

    function onMouseMove(e) {
        if (!currentBuildType) return;
        updateGhost(e.latlng);
    }

    function createGhost(latlng) {
        if (ghostCircle) map.removeLayer(ghostCircle);
        ghostCircle = L.circle(latlng, {
            radius: GAME.buildingRadius,
            color: '#00ff00',
            fillColor: '#00ff00',
            fillOpacity: 0.3,
            interactive: false
        }).addTo(map);
    }

    function updateGhost(latlng) {
        if (!ghostCircle) createGhost(latlng);
        else ghostCircle.setLatLng(latlng);
        const valid = isPlacementValid(latlng);
        ghostCircle.setStyle({
            color: valid ? '#00ff00' : '#ff0000',
            fillColor: valid ? '#00ff00' : '#ff0000'
        });
    }

    function isPlacementValid(latlng) {
        if (!myHeadquarters) return false;
        if (haversine(myHeadquarters.latitude, myHeadquarters.longitude, latlng.lat, latlng.lng) > GAME.radiusFromHq) return false;
        for (let coord of allMinesCoords) {
            if (haversine(coord.lat, coord.lng, latlng.lat, latlng.lng) < GAME.minDistBetween) return false;
        }
        return true;
    }

    map.on('click', function(e) {
        if (currentBuildType) {
            if (!isPlacementValid(e.latlng)) {
                alert('Нельзя построить здесь – слишком близко к другой шахте или далеко от штаба.');
                return;
            }
            if (confirm(`Построить ${GAME.mineTypes[currentBuildType].name} здесь?`)) {
                buildMine(e.latlng, currentBuildType);
                cancelBuildMode();
            }
        } else if (!myHeadquarters) {
            if (confirm('Построить здесь штаб? Вы получите стартовые ресурсы.')) {
                buildHeadquarters(e.latlng);
            }
        }
    });

    function buildHeadquarters(latlng) {
        fetch('/api/headquarters', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ latitude: latlng.lat, longitude: latlng.lng })
        })
        .then(async r => {
            if (!r.ok) {
                let errorMsg = 'Неизвестная ошибка сервера';
                try { const errorData = await r.json(); errorMsg = errorData.message || JSON.stringify(errorData); }
                catch(e) { errorMsg = await r.text(); }
                throw new Error(errorMsg);
            }
            return r.json();
        })
        .then(() => { loadHeadquarters(); startResourcePolling(); })
        .catch(err => {
            alert('Ошибка при постройке штаба: ' + err.message);
            console.error(err);
        });
    }

    function buildMine(latlng, type) {
        fetch('/api/mines', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ latitude: latlng.lat, longitude: latlng.lng, type: type })
        })
        .then(async r => {
            if (!r.ok) {
                let errorMsg = 'Неизвестная ошибка сервера';
                try { const errorData = await r.json(); errorMsg = errorData.message || JSON.stringify(errorData); }
                catch(e) { errorMsg = await r.text(); }
                throw new Error(errorMsg);
            }
            return r.json();
        })
        .then(() => loadHeadquarters())
        .catch(err => {
            alert('Ошибка при постройке шахты: ' + err.message);
            console.error(err);
        });
    }

    function upgradeHeadquarters() {
        if (!confirm('Улучшить штаб?')) return;
        fetch(`/api/headquarters/${myHeadquarters.id}/upgrade`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        })
        .then(async r => {
            if (!r.ok) throw new Error((await r.json()).message || 'Ошибка');
            return r.json();
        })
        .then(d => { alert(d.message); loadHeadquarters(); })
        .catch(err => alert('Ошибка улучшения: ' + err.message));
    }

    function upgradeMine(id) {
        if (!confirm('Улучшить шахту?')) return;
        fetch(`/api/mines/${id}/upgrade`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        })
        .then(async r => {
            if (!r.ok) throw new Error((await r.json()).message || 'Ошибка');
            return r.json();
        })
        .then(d => { alert(d.message); loadHeadquarters(); })
        .catch(err => alert('Ошибка улучшения шахты: ' + err.message));
    }

    function updateUpgradeButton() {
        if (!myHeadquarters) return;
        document.getElementById('upgradeHqBtn').textContent = `⬆ Улучшить штаб (${GAME.upgradeCost * myHeadquarters.level} зол)`;
    }

    function showMining() {
        if (!myHeadquarters) return;
        const mines = myHeadquarters.mines || [];
        let html = '<table><tr><th>Тип</th><th>Уровень</th><th>Добыча/сек</th></tr>';
        let total = {};
        mines.forEach(m => {
            const name = GAME.mineTypes[m.type]?.name || m.type;
            html += `<tr><td>${name}</td><td>${m.level}</td><td>${m.production_rate}</td></tr>`;
            for (const [res, rate] of Object.entries(GAME.mineTypes[m.type].production)) {
                total[res] = (total[res] || 0) + m.production_rate * rate;
            }
        });
        html += '</table><p><b>Суммарная добыча:</b> ';
        for (const [res, val] of Object.entries(total)) {
            html += `${val} ${res}/сек `;
        }
        html += '</p>';
        // Показываем в модальном окне (можно оставить как раньше)
        document.getElementById('miningContent').innerHTML = html;
        openModal('miningModal');
    }

    function openModal(id) { document.getElementById(id).classList.add('active'); document.getElementById('modalBackdrop').classList.add('active'); }
    function closeModal(id) { document.getElementById(id).classList.remove('active'); document.getElementById('modalBackdrop').classList.remove('active'); }

    function startResourcePolling() {
        if (resourceInterval) clearInterval(resourceInterval);
        resourceInterval = setInterval(() => {
            if (!myHeadquarters) return;
            fetch(`/api/headquarters/${myHeadquarters.id}/resources`, {headers:{'Accept':'application/json'}})
            .then(r=>r.json())
            .then(d=>{
                const res = d.resources;
                document.getElementById('resources').innerHTML =
                    `💰 Золото: ${res.gold || 0} ⛏ Жел. руда: ${res.iron || 0} 🧱 Глина: ${res.clay || 0}`;
            })
            .catch(()=>{});
        }, 1000);
    }

    loadHeadquarters();
    @if(auth()->user()->headquarters()->exists())
        setTimeout(() => { if (myHeadquarters) startResourcePolling(); }, 500);
    @endif
</script>
</body>
</html>