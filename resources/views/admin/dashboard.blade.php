<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Administrācijas panelis - Stats Tracker</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app">
        <admin-dashboard
            :total-users="{{ $total_users }}"
            :total-admins="{{ $total_admins }}"
            :pending-analyzer-applications="{{ $pending_analyzer_applications }}"
            :recent-users='@json($recent_users)'
            user-name="{{ Auth::user()->name }}"
            csrf-token="{{ csrf_token() }}"
        ></admin-dashboard>
    </div>
</body>
</html>
