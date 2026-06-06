<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Управление пользователями</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-6xl mx-auto bg-white p-6 rounded shadow">
        <h1 class="text-2xl font-bold mb-4">Пользователи</h1>

        @if (session('success'))
            <div class="bg-green-100 text-green-800 p-2 rounded mb-4">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="bg-red-100 text-red-800 p-2 rounded mb-4">{{ session('error') }}</div>
        @endif

        <table class="w-full table-auto border-collapse">
            <thead>
                <tr>
                    <th class="border px-4 py-2">ID</th>
                    <th class="border px-4 py-2">Ник</th>
                    <th class="border px-4 py-2">Email</th>
                    <th class="border px-4 py-2">Роль</th>
                    <th class="border px-4 py-2">Штаб (ур.)</th>
                    <th class="border px-4 py-2">Действия</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td class="border px-4 py-2">{{ $user->id }}</td>
                        <td class="border px-4 py-2">{{ $user->nickname ?? '—' }}</td>
                        <td class="border px-4 py-2">{{ $user->email }}</td>
                        <td class="border px-4 py-2">{{ $user->role }}</td>
                        <td class="border px-4 py-2">
                            @if ($user->headquarters)
                                Ур.{{ $user->headquarters->level }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="border px-4 py-2 flex gap-2">
                            @if ($user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Удалить пользователя и все его данные?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="bg-red-500 text-white px-2 py-1 rounded text-sm">Удалить</button>
                                </form>
                            @endif

                            @if ($user->headquarters)
                                <!-- Форма добавления ресурсов -->
                                <form method="POST" action="{{ route('admin.users.add-resources', $user) }}" class="flex gap-1">
                                    @csrf
                                    <select name="resource" class="border rounded text-sm">
                                        <option value="gold">Золото</option>
                                        <option value="iron">Железная руда</option>
                                        <option value="clay">Глина</option>
                                        <option value="bricks">Кирпичи</option>
                                        <option value="steel">Железо</option>
                                    </select>
                                    <input type="number" name="amount" value="100" min="1" class="border rounded w-20 text-sm">
                                    <button class="bg-green-500 text-white px-2 py-1 rounded text-sm">Добавить</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4">
            {{ $users->links() }}
        </div>
    </div>
</body>
</html>