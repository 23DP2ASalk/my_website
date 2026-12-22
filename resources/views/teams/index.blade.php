<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Komandas - Stats Tracker</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --brand: #0f766e;
            --brand-dark: #153b36;
            --ink: #17312d;
            --muted: #64756f;
            --line: #d9e5df;
            --surface: #ffffff;
            --background: #f4f7f5;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at 10% 0%, rgba(132, 204, 22, .10), transparent 30rem),
                var(--background);
        }
        a { color: inherit; }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            color: #fff;
            background: linear-gradient(135deg, #153b36, #0f766e);
            box-shadow: 0 8px 24px rgba(19,78,74,.18);
        }
        .topbar-inner {
            max-width: 1180px;
            height: 72px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.25rem;
            font-weight: 800;
            text-decoration: none;
        }
        .brand-mark {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: rgba(255,255,255,.16);
        }
        .nav-actions { display: flex; gap: 8px; }
        .nav-link, .button {
            border: 0;
            border-radius: 10px;
            padding: 10px 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            text-decoration: none;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            transition: .18s ease;
        }
        .nav-link { color: #fff; background: rgba(255,255,255,.12); }
        .nav-link:hover { background: rgba(255,255,255,.22); transform: translateY(-1px); }
        .page { max-width: 1180px; margin: 0 auto; padding: 38px 24px 56px; }
        .page-heading {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 24px;
        }
        .page-heading h1 {
            margin: 0 0 6px;
            font-size: clamp(2rem, 5vw, 3.2rem);
            line-height: 1.05;
            letter-spacing: -.04em;
        }
        .page-heading p { margin: 0; color: var(--muted); font-size: 1.05rem; }
        .notice {
            margin-bottom: 18px;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
            color: #166534;
        }
        .error {
            margin-bottom: 18px;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid #fecaca;
            background: #fff1f2;
            color: #9f1239;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px, 1fr)), 1fr);
            gap: 20px;
        }
        .create-card {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: minmax(180px, .55fr) 1fr;
            align-items: center;
        }
        .card, .create-card {
            background: var(--surface);
            border: 1px solid rgba(226,232,240,.9);
            border-radius: 18px;
            box-shadow: 0 12px 35px rgba(15, 23, 42, .07);
        }
        .card { padding: 22px; }
        .create-card { overflow: hidden; }
        .create-intro {
            min-height: 190px;
            padding: 28px;
            color: #fff;
            background: linear-gradient(135deg, #153b36, #0f766e);
        }
        .create-intro h2 { margin: 8px 0; font-size: 1.55rem; }
        .create-intro p { margin: 0; opacity: .86; }
        .create-intro-icon {
            width: 44px; height: 44px; display: grid; place-items: center;
            border-radius: 14px; background: rgba(255,255,255,.16); font-size: 1.35rem;
        }
        .create-form { padding: 24px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end; }
        label {
            display: block;
            margin-bottom: 7px;
            color: #334155;
            font-size: .88rem;
            font-weight: 800;
        }
        input, select {
            width: 100%;
            height: 46px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 0 12px;
            background: #fff;
            color: var(--ink);
            font: inherit;
            outline: none;
        }
        input:focus, select:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(15,118,110,.12); }
        .button-primary { height: 46px; color: #fff; background: var(--brand); }
        .button-primary:hover { background: var(--brand-dark); transform: translateY(-1px); }
        .button-secondary { color: #0f766e; background: #edf8f4; border: 1px solid #b7ddd1; }
        .button-danger { color: #be123c; background: #fff1f2; border: 1px solid #fecdd3; }
        .button-success { color: #15803d; background: #f0fdf4; border: 1px solid #bbf7d0; }
        .team-card { padding: 0; overflow: hidden; }
        .team-card-header {
            padding: 20px 22px 16px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }
        .team-card-header h2 { margin: 0 0 5px; font-size: 1.25rem; }
        .sport-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 999px;
            color: #0f766e;
            background: #edf8f4;
            font-size: .82rem;
            font-weight: 800;
        }
        .team-body { padding: 18px 22px 22px; }
        .team-section { margin-top: 16px; }
        .team-section:first-child { margin-top: 0; }
        .team-section h3 {
            margin: 0 0 10px;
            font-size: .82rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--muted);
        }
        .member, .request {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 0;
            border-top: 1px solid #edf2f7;
        }
        .member:first-child, .request:first-child { border-top: 0; }
        .person { min-width: 0; }
        .person strong { display: block; }
        .person span { color: var(--muted); font-size: .82rem; }
        .inline-form { display: flex; gap: 8px; align-items: end; }
        .inline-form input { min-width: 180px; }
        .request-actions { display: flex; gap: 7px; }
        .request-actions .button { padding: 8px 10px; }
        .empty {
            padding: 28px;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            color: var(--muted);
            text-align: center;
            background: #fff;
        }
        .join-card { text-align: center; padding: 26px 22px; }
        .join-card h2 { margin: 12px 0 5px; }
        .join-card p { margin: 5px 0; color: var(--muted); }
        .join-card .button { margin-top: 16px; }
        .member-count {
            width: 42px; height: 42px; display: grid; place-items: center;
            border-radius: 50%; background: #edf8f4; color: #0f766e; font-weight: 800;
        }
        @media (max-width: 760px) {
            .topbar-inner { height: auto; min-height: 72px; }
            .nav-link span { display: none; }
            .page { padding: 26px 16px 40px; }
            .create-card { grid-template-columns: 1fr; }
            .create-intro { min-height: 0; }
            .form-grid { grid-template-columns: 1fr; }
            .page-heading { align-items: start; flex-direction: column; }
            .member, .request { align-items: flex-start; flex-direction: column; }
            .inline-form { width: 100%; flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">📊</span>
                <span>Stats Tracker</span>
            </a>
            <nav class="nav-actions" aria-label="Galvenā navigācija">
                <a class="nav-link" href="{{ route('dashboard') }}"><span>⌂</span><span>Pārskats</span></a>
                <a class="nav-link" href="{{ route('statistics.index') }}"><span>▥</span><span>Statistika</span></a>
            </nav>
        </div>
    </header>

    <main class="page">
        <div class="page-heading">
            <div>
                <h1>{{ $isAnalyzer ? 'Manas komandas' : 'Komandas' }}</h1>
                <p>{{ $isAnalyzer ? 'Pārvaldi komandas, dalībniekus un pievienošanās pieprasījumus.' : 'Atrast komandu un pieprasīt pievienošanos.' }}</p>
            </div>
        </div>

        @if (session('success'))
            <div class="notice">{{ session('success') }}</div>
        @endif

        @if (session('teamInviteUrl'))
            <div class="notice">
                <strong>Ielūgums: {{ session('teamInviteName') }}</strong>
                <p>Nosūti šo vienreizējo saiti spēlētājam:</p>
                <a href="{{ session('teamInviteUrl') }}">{{ session('teamInviteUrl') }}</a>
            </div>
        @endif

        @if ($errors->any())
            <div class="error" role="alert">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        @if ($isAnalyzer)
            <div class="grid">
                <section class="create-card">
                    <div class="create-intro">
                        <div class="create-intro-icon">＋</div>
                        <h2>Izveidot jaunu komandu</h2>
                        <p>Izvēlies sporta veidu un sāksi pārvaldīt spēlētāju statistikā.</p>
                    </div>
                    <form class="create-form" method="POST" action="{{ route('teams.store') }}">
                        @csrf
                        <div class="form-grid">
                            <div>
                                <label for="team-name">Komandas nosaukums</label>
                                <input id="team-name" name="name" required maxlength="255" placeholder="Piem., Rīgas Valzners">
                            </div>
                            <div>
                                <label for="team-sport-type">Sporta veids</label>
                                <select id="team-sport-type" name="sport_type" required>
                                    <option value="">Izvēlies sporta veidu</option>
                                    @foreach (\App\Models\Team::SPORT_TYPE_LABELS as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="button button-primary" type="submit">Izveidot</button>
                        </div>
                    </form>
                </section>

                @forelse ($teams as $team)
                    <article class="card team-card">
                        <div class="team-card-header">
                            <div>
                                <h2>{{ $team->name }}</h2>
                                <span class="sport-badge">
                                    {{ $team->sport_type ? (\App\Models\Team::SPORT_TYPE_LABELS[$team->sport_type] ?? $team->sport_type) : 'Sporta veids nav iestatīts' }}
                                </span>
                            </div>
                        </div>
                        <div class="team-body">
                            @if (!$team->sport_type)
                                <form class="team-section" method="POST" action="{{ route('teams.sport-type.update', $team) }}">
                                    @csrf @method('PATCH')
                                    <label for="team-sport-type-{{ $team->id }}">Iestatīt komandas sporta veidu</label>
                                    <div class="inline-form">
                                        <select id="team-sport-type-{{ $team->id }}" name="sport_type" required>
                                            <option value="">Izvēlies sporta veidu</option>
                                            @foreach (\App\Models\Team::SPORT_TYPE_LABELS as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button class="button button-primary" type="submit">Saglabāt</button>
                                    </div>
                                </form>
                            @endif

                            <div class="team-section">
                                <h3>Dalībnieki</h3>
                                @forelse ($team->members as $member)
                                    <div class="member">
                                        <div class="person">
                                            <strong>{{ $member->name }}</strong>
                                            <span>{{ $member->role }}</span>
                                        </div>
                                        @if ($team->created_by !== $member->id)
                                            <form method="POST" action="{{ route('teams.members.destroy', [$team, $member]) }}">
                                                @csrf @method('DELETE')
                                                <button class="button button-danger" type="submit">Noņemt</button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <p class="person"><span>Komandai vēl nav dalībnieku.</span></p>
                                @endforelse
                            </div>

                            <div class="team-section">
                                <h3>Pievienot spēlētāju</h3>
                                <form class="inline-form" method="POST" action="{{ route('teams.invitations.store', $team) }}">
                                    @csrf
                                    <input name="player_name" required maxlength="255" placeholder="Spēlētāja vārds">
                                    <button class="button button-secondary" type="submit">Izveidot saiti</button>
                                </form>
                            </div>

                            <div class="team-section">
                                <h3>Gaida reģistrāciju</h3>
                                @forelse ($team->invitations as $invitation)
                                    <div class="member">
                                        <div class="person"><strong>{{ $invitation->player_name }}</strong><span>Gaida reģistrāciju</span></div>
                                        <form method="POST" action="{{ route('teams.invitations.destroy', [$team, $invitation]) }}">
                                            @csrf @method('DELETE')
                                            <button class="button button-danger" type="submit">Anulēt</button>
                                        </form>
                                    </div>
                                @empty
                                    <p class="person"><span>Nav neizmantotu ielūgumu.</span></p>
                                @endforelse
                            </div>

                            <div class="team-section">
                                <h3>Pievienošanās pieprasījumi</h3>
                                @forelse ($team->joinRequests as $joinRequest)
                                    <div class="request">
                                        <div class="person">
                                            <strong>{{ $joinRequest->user->name }}</strong>
                                            <span>{{ $joinRequest->user->email }} · {{ $joinRequest->user->role }}</span>
                                        </div>
                                        <form class="request-actions" method="POST" action="{{ route('teams.join-requests.review', [$team, $joinRequest]) }}">
                                            @csrf @method('PATCH')
                                            <button class="button button-success" type="submit" name="decision" value="approved">Apstiprināt</button>
                                            <button class="button button-danger" type="submit" name="decision" value="rejected">Noraidīt</button>
                                        </form>
                                    </div>
                                @empty
                                    <p class="person"><span>Nav jaunu pieprasījumu.</span></p>
                                @endforelse
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="empty" style="grid-column: 1 / -1;">Vēl nav izveidota neviena komanda.</div>
                @endforelse
            </div>
        @else
            <div class="grid">
                @forelse ($teams as $team)
                    <article class="card join-card">
                        <div class="member-count">{{ $team->members_count }}</div>
                        <h2>{{ $team->name }}</h2>
                        <p>{{ $team->sport_type ? (\App\Models\Team::SPORT_TYPE_LABELS[$team->sport_type] ?? $team->sport_type) : 'Nav iestatīts' }}</p>
                        <p>Analizētājs: {{ $team->creator->name }}</p>

                        @if ($team->is_member)
                            <button class="button button-success" type="button" disabled>Tu jau esi dalībnieks</button>
                        @elseif ($team->has_pending_request)
                            <button class="button button-secondary" type="button" disabled>Pieprasījums nosūtīts</button>
                        @else
                            <form method="POST" action="{{ route('teams.join-requests.store', $team) }}">
                                @csrf
                                <button class="button button-primary" type="submit">Pieprasīt pievienošanos</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="empty" style="grid-column: 1 / -1;">Pašlaik nav pieejamu komandu.</div>
                @endforelse
            </div>
        @endif
    </main>
</body>
</html>
