<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pārskats - Stats Tracker</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app">
        <dashboard
            user-name="{{ Auth::user()->name }}"
            user-role="{{ Auth::user()->role }}"
            :analyzer-application='@json($analyzerApplication)'
            :is-admin="@json(Auth::user()->isAdmin())"
            logout-route="{{ route('logout') }}"
    ></dashboard>
    </div>
</body>
</html>
