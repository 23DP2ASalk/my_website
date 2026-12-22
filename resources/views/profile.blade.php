<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mans profils</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app">
        <profile
            :user='@json($user)'
            :errors='@json($errors->getMessages())'
            success="{{ $success }}"
        ></profile>
    </div>
</body>
</html>
