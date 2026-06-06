<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Выберите ник</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded shadow-md w-96">
        <h2 class="text-2xl font-bold mb-6 text-center">Придумайте ник</h2>

        @if ($errors->any())
            <div class="mb-4 text-red-600 text-sm">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('nickname.store') }}">
            @csrf
            <input type="text" name="nickname" placeholder="Ваш ник" required
                   class="w-full border rounded p-2 mb-4"
                   value="{{ old('nickname') }}">
            <button type="submit" class="w-full bg-blue-600 text-white rounded p-2 hover:bg-blue-700">
                Продолжить
            </button>
        </form>
    </div>
</body>
</html>