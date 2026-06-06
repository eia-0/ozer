<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Склад</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .resource { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        .resource img { width: 24px; height: 24px; }
        button { margin-left: 10px; }
        .error { color: red; }
    </style>
</head>
<body>
    <h1>Склад</h1>

    @if (!$headquarters)
        <p class="error">У вас ещё нет штаба. Постройте его на <a href="{{ route('map') }}">карте</a>.</p>
    @else
        <div id="storageContent">
            <!-- Первичный рендеринг через Blade -->
            <div class="resource"><img src="/images/resources/glina.png"> Глина: <span id="res-clay">{{ $resources['clay'] ?? 0 }}</span> <button onclick="sell('clay')">Продать ({{ config('game.sell_prices.clay', 5) }} зол/шт)</button></div>
            <div class="resource"><img src="/images/resources/gelezryd.png"> Железная руда: <span id="res-iron">{{ $resources['iron'] ?? 0 }}</span> <button onclick="sell('iron')">Продать ({{ config('game.sell_prices.iron', 10) }} зол/шт)</button></div>
            <div class="resource"><img src="/images/resources/kirpiz.png"> Кирпичи: <span id="res-bricks">{{ $resources['bricks'] ?? 0 }}</span></div>
            <div class="resource"><img src="/images/resources/ferum.png"> Железо: <span id="res-steel">{{ $resources['steel'] ?? 0 }}</span></div>
            <div class="resource">💰 Золото: <span id="res-gold">{{ $resources['gold'] ?? 0 }}</span></div>
        </div>

        <script>
            const hqId = {{ $headquarters->id }};
            const sellPrices = @json(config('game.sell_prices', ['clay' => 5, 'iron' => 10]));

            async function updateResources() {
                try {
                    const res = await fetch(`/api/headquarters/${hqId}/resources`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) throw new Error('Ошибка загрузки');
                    const data = await res.json();
                    const r = data.resources;
                    document.getElementById('res-clay').textContent = r.clay || 0;
                    document.getElementById('res-iron').textContent = r.iron || 0;
                    document.getElementById('res-bricks').textContent = r.bricks || 0;
                    document.getElementById('res-steel').textContent = r.steel || 0;
                    document.getElementById('res-gold').textContent = r.gold || 0;
                } catch (err) {
                    console.error(err);
                }
            }

            setInterval(updateResources, 2000);

            function sell(res) {
                const amount = prompt(`Сколько ${res} продать?`, '10');
                if (!amount) return;
                fetch('/api/sell', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ resource: res, amount: parseInt(amount) })
                })
                .then(async r => {
                    if (!r.ok) throw new Error((await r.json()).message || 'Ошибка');
                    return r.json();
                })
                .then(d => { alert(d.message); updateResources(); })
                .catch(err => alert('Ошибка продажи: ' + err.message));
            }
        </script>
    @endif

    <p><a href="{{ route('map') }}">← На карту</a></p>
</body>
</html>