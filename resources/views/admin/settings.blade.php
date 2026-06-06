<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Настройки игры</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-4xl mx-auto bg-white p-6 rounded shadow">
        <h1 class="text-2xl font-bold mb-4">Настройки игры</h1>

        @if (session('success'))
            <div class="bg-green-100 text-green-800 p-2 rounded mb-4">{{ session('success') }}</div>
        @endif

        <form method="POST">
            @csrf
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="text-left">Ключ</th>
                        <th class="text-left">Значение (JSON, если массив)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($settings as $setting)
                        <tr>
                            <td class="py-2 pr-4">{{ $setting->key }}</td>
                            <td class="py-2">
                                @if (json_decode($setting->value, true) !== null || is_numeric($setting->value) || is_bool($setting->value))
                                    <textarea name="{{ $setting->key }}" rows="2"
                                              class="w-full border rounded p-1 font-mono text-sm"
                                    >{{ $setting->value }}</textarea>
                                @else
                                    <input type="text" name="{{ $setting->key }}" value="{{ $setting->value }}"
                                           class="w-full border rounded p-1">
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <button type="submit" class="mt-4 bg-blue-600 text-white px-4 py-2 rounded">Сохранить</button>
        </form>
    </div>
</body>
</html>