<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Производство</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .section { margin-bottom: 30px; }
        .price { color: #555; font-size: 0.9em; }
        button { padding: 6px 12px; cursor: pointer; }
        .process { border: 1px solid #ccc; padding: 10px; margin: 10px 0; border-radius: 5px; background: #f9f9f9; }
        .progress-bar { width: 100%; height: 10px; background: #eee; margin-top: 5px; }
        .progress-fill { height: 10px; background: #16a34a; transition: width 0.3s; }
        input[type="number"] { width: 80px; }
        .timer { font-weight: bold; color: #d97706; }
        .resource-count { margin-left: 10px; font-size: 1.2em; }
    </style>
</head>
<body>
    <h1>Производство</h1>

    @if (!$headquarters)
        <p>Сначала постройте штаб на <a href="{{ route('map') }}">карте</a>.</p>
    @else
        @php
            $hasBrick = $headquarters->has_brick_factory;
            $hasSteel = $headquarters->has_steel_mill;
        @endphp

        <div class="section">
            <h2>Кирпичный завод</h2>
            @if (!$hasBrick)
                <p>Завод не куплен. Стоимость: 50 золота + 20 глины.</p>
                <button onclick="buyFactory('brick')">Купить завод</button>
            @else
                <p class="price">Цена 1 кирпича: 1 золото + 3 глины. Время изготовления: 10 сек.</p>
                <div>
                    <label>Золото: <input type="number" id="goldBrick" value="0" min="0" oninput="calcBrick()"></label>
                    <span>→ Глина: <span id="clayBrickCalc">0</span></span>
                    <span>→ Продуктов: <span id="brickCount">0</span> (время: <span id="brickTime">0</span> сек)</span>
                    <button onclick="startProduction('brick')">Запустить</button>
                </div>
                <div id="brickProcesses"></div>
            @endif
        </div>

        <div class="section">
            <h2>Сталелитейня</h2>
            @if (!$hasSteel)
                <p>Завод не куплен. Стоимость: 100 золота + 10 кирпичей (требуется кирпичный завод).</p>
                <button onclick="buyFactory('steel')">Купить завод</button>
            @else
                <p class="price">Цена 1 железа: 3 золота + 10 жел. руды. Время изготовления: 10 сек.</p>
                <div>
                    <label>Золото: <input type="number" id="goldSteel" value="0" min="0" oninput="calcSteel()"></label>
                    <span>→ Жел. руда: <span id="ironSteelCalc">0</span></span>
                    <span>→ Продуктов: <span id="steelCount">0</span> (время: <span id="steelTime">0</span> сек)</span>
                    <button onclick="startProduction('steel')">Запустить</button>
                </div>
                <div id="steelProcesses"></div>
            @endif
        </div>
    @endif

    <p><a href="{{ route('map') }}">← На карту</a> | <a href="{{ route('storage') }}">📦 Склад</a></p>

    <script>
        const PRICE_BRICK = { gold: 1, secondary: 3 };
        const PRICE_STEEL = { gold: 3, secondary: 10 };
        const HQ_ID = {{ $headquarters->id ?? 'null' }};

        function calcBrick() {
            let gold = parseInt(document.getElementById('goldBrick').value) || 0;
            let count = Math.floor(gold / PRICE_BRICK.gold);
            document.getElementById('clayBrickCalc').textContent = count * PRICE_BRICK.secondary;
            document.getElementById('brickCount').textContent = count;
            document.getElementById('brickTime').textContent = count * 10;
        }

        function calcSteel() {
            let gold = parseInt(document.getElementById('goldSteel').value) || 0;
            let count = Math.floor(gold / PRICE_STEEL.gold);
            document.getElementById('ironSteelCalc').textContent = count * PRICE_STEEL.secondary;
            document.getElementById('steelCount').textContent = count;
            document.getElementById('steelTime').textContent = count * 10;
        }

        function buyFactory(type) {
            if (!confirm('Купить завод?')) return;
            fetch('/api/headquarters/buy-factory', {
                method: 'POST',
                headers: {
                    'Content-Type':'application/json',
                    'Accept':'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ type })
            })
            .then(r => r.json())
            .then(d => { alert(d.message); location.reload(); })
            .catch(err => alert('Ошибка: ' + err.message));
        }

        function startProduction(type) {
            let gold, secondary;
            if (type === 'brick') {
                gold = parseInt(document.getElementById('goldBrick').value) || 0;
                secondary = parseInt(document.getElementById('clayBrickCalc').textContent) || 0;
            } else {
                gold = parseInt(document.getElementById('goldSteel').value) || 0;
                secondary = parseInt(document.getElementById('ironSteelCalc').textContent) || 0;
            }
            if (gold <= 0 || secondary <= 0) { alert('Укажите ресурсы'); return; }
            fetch('/api/headquarters/start-production', {
                method: 'POST',
                headers: {
                    'Content-Type':'application/json',
                    'Accept':'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ type, gold, secondary })
            })
            .then(r => r.json())
            .then(d => { alert(d.message); location.reload(); })
            .catch(err => alert('Ошибка: ' + err.message));
        }

        function stopProcess(processId) {
            if (!confirm('Остановить процесс? Неиспользованные ресурсы вернутся на склад.')) return;
            fetch(`/api/headquarters/stop-production/${processId}`, {
                method: 'POST',
                headers: {
                    'Accept':'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(r => r.json())
            .then(d => { alert(d.message); location.reload(); })
            .catch(err => alert('Ошибка: ' + err.message));
        }

        async function refreshProcesses() {
            if (!HQ_ID) return;

            try {
                const hqRes = await fetch('/api/headquarters', { headers: { 'Accept': 'application/json' } });
                if (!hqRes.ok) return;
                const allHqs = await hqRes.json();
                const myHq = allHqs.find(hq => hq.user_id === {{ auth()->id() }});
                if (!myHq || !myHq.production_processes) return;

                const resRes = await fetch(`/api/headquarters/${HQ_ID}/resources`, { headers: { 'Accept': 'application/json' } });
                if (!resRes.ok) return;
                const resData = await resRes.json();
                const resources = resData.resources;

                const now = Date.now();

                function renderProcesses(type, containerId) {
                    const container = document.getElementById(containerId);
                    if (!container) return;
                    let html = '';
                    const processes = myHq.production_processes.filter(p => !p.stopped_at && p.completed_products < p.total_products && p.type === type);

                    processes.forEach(p => {
                        const startTime = new Date(p.started_at).getTime();
                        const elapsed = Math.floor((now - startTime) / 1000);
                        const cycle = p.cycle_duration;
                        const completed = p.completed_products;
                        const total = p.total_products;
                        const nextIn = cycle - (elapsed % cycle);
                        const percent = total > 0 ? (completed / total * 100).toFixed(1) : 0;

                        let name = (p.type === 'brick') ? 'кирпич' : 'железо';
                        let emoji = (p.type === 'brick') ? '🧱' : '⚙️';
                        let resourceKey = (p.type === 'brick') ? 'bricks' : 'steel';
                        let totalResource = resources[resourceKey] || 0;

                        html += `<div class="process">
                            <strong>${emoji} ${name}</strong>
                            <span class="resource-count">(всего на складе: ${totalResource})</span><br>
                            Прогресс: ${completed} / ${total} (${percent}%)
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: ${percent}%"></div>
                            </div>
                            <span class="timer">Следующий через: ${nextIn} сек</span><br>
                            Начато: ${new Date(p.started_at).toLocaleTimeString()}<br>
                            <button onclick="stopProcess(${p.id})">Остановить</button>
                        </div>`;
                    });

                    container.innerHTML = html;
                }

                renderProcesses('brick', 'brickProcesses');
                renderProcesses('steel', 'steelProcesses');

            } catch (e) {
                console.error(e);
            }
        }

        refreshProcesses();
        setInterval(refreshProcesses, 1000);
    </script>
</body>
</html>