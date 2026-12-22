<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Analyzer pieteikumi</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem auto; max-width: 1000px; padding: 0 1rem; color: #172033; }
        section { border: 1px solid #d5dbe5; border-radius: 8px; margin: 1rem 0; padding: 1rem; }
        pre { font: inherit; white-space: pre-wrap; overflow-wrap: anywhere; }
        form { display: inline-flex; gap: .75rem; }
        button { font: inherit; padding: .55rem .8rem; }
        .message { background: #e6f4ea; padding: .75rem; }
        .error { background: #fdecec; padding: .75rem; }
    </style>
</head>
<body>
    <h1>Analyzer pieteikumi</h1>
    <p><a href="{{ route('admin.dashboard') }}">Admin panelis</a> · <a href="{{ route('admin.users') }}">Lietotāji</a></p>

    @if (session('success'))
        <p class="message">{{ session('success') }}</p>
    @endif

    @if ($errors->any())
        <div class="error" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @forelse ($applications as $application)
        <section>
            <h2>{{ $application->user->name }}</h2>
            <p>{{ $application->user->email }} · Iesniegts {{ $application->created_at->format('Y-m-d H:i') }}</p>
            <pre>{{ $application->description }}</pre>
            <form method="POST" action="{{ route('admin.analyzer-applications.review', $application) }}">
                @csrf
                @method('PATCH')
                <button type="submit" name="decision" value="approved">Apstiprināt analyzer lomu</button>
                <button type="submit" name="decision" value="rejected">Noraidīt</button>
            </form>
        </section>
    @empty
        <p>Nav gaidošu analyzer pieteikumu.</p>
    @endforelse

    {{ $applications->links() }}
</body>
</html>
