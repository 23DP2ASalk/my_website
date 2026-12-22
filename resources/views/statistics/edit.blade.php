<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Edit Statistics - Stats Tracker</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app">
        <statistics-edit
            :statistic='@json($statistic)'
            :teams='@json($teams)'
            user-name="{{ Auth::user()->name }}"
            user-role="{{ Auth::user()->role }}"
            :is-admin="@json(Auth::user()->isAdmin())"
            csrf-token="{{ csrf_token() }}"
        ></statistics-edit>
    </div>
</body>
</html>
