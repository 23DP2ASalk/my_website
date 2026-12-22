<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stats Tracker - Pieslēgšanās</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<main class="auth-shell">
    <section class="auth-story" aria-label="Par aplikāciju">
        <div class="auth-brand"><span class="brand-mark">▥</span> Stats Tracker</div>
        <div class="auth-story-copy">
            <h1>Katrs rādītājs ir progresa punkts.</h1>
            <p>Apkopojiet spēļu statistiku, veidojiet komandas un pieņemiet labākus lēmumus ar skaidriem datiem.</p>
            <div class="story-points">
                <span>Komandu pārvaldība</span>
                <span>Detalizēta analīze</span>
                <span>Datu eksporti</span>
            </div>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-container">
            <div class="form-box {{ ($showRegister ?? false) || ($errors->any() && (old('role') || old('team_invitation'))) ? '' : 'active' }}" id="login-form">
                <form action="{{ route('login') }}" method="POST">
                    @csrf
                    <div class="form-eyebrow">Sveiks atkal</div>
                    <h2>Pieslēgties</h2>
                    <p class="form-subtitle">Turpini darbu ar savu sporta analītikas profilu.</p>

                    @if($errors->any())
                        <div class="error-message">{{ $errors->first() }}</div>
                    @endif

                    <div class="field">
                        <label for="login-email">E-pasts</label>
                        <input id="login-email" type="email" name="email" placeholder="vards@piemers.lv" value="{{ old('email') }}" required>
                    </div>
                    <div class="field">
                        <label for="login-password">Parole</label>
                        <input id="login-password" type="password" name="password" placeholder="Ievadi paroli" autocomplete="current-password" required>
                    </div>
                    <button class="auth-button" type="submit">Pieslēgties</button>
                    <p class="auth-switch">Nav konta? <a href="#" onclick="showForm('register-form'); return false;">Izveidot kontu</a></p>
                </form>
            </div>

            <div class="form-box {{ ($showRegister ?? false) || ($errors->any() && (old('role') || old('team_invitation'))) ? 'active' : '' }}" id="register-form">
                <form action="{{ route('register') }}" method="POST">
                    @csrf
                    <div class="form-eyebrow">Jauns konts</div>
                    <h2>Reģistrēties</h2>
                    <p class="form-subtitle">Izvēlies savu lomu un pievienojies sporta komandai.</p>

                    @if($errors->any())
                        <div class="error-message">{{ $errors->first() }}</div>
                    @endif

                    <div class="field">
                        <label for="register-name">Vārds</label>
                        <input id="register-name" type="text" name="name" placeholder="Tavs vārds" value="{{ old('name', $teamInvitation?->player_name) }}" required>
                    </div>
                    <div class="field">
                        <label for="register-email">E-pasts</label>
                        <input id="register-email" type="email" name="email" placeholder="vards@piemers.lv" value="{{ old('email') }}" required>
                    </div>
                    <div class="field">
                        <label for="register-password">Parole</label>
                        <input id="register-password" type="password" name="password" placeholder="Izveido drošu paroli" autocomplete="new-password" minlength="10" maxlength="128" required>
                    </div>
                    <small class="password-hint">Vismaz 10 rakstzīmes, lielais un mazais burts, cipars un speciālais simbols.</small>
                    <div class="field">
                        <label for="register-password-confirmation">Atkārtota parole</label>
                        <input id="register-password-confirmation" type="password" name="password_confirmation" placeholder="Atkārto paroli" autocomplete="new-password" minlength="10" maxlength="128" required>
                    </div>

                    @if ($teamInvitation)
                        <p class="form-subtitle">Tevi aicina pievienoties komandai <strong>{{ $teamInvitation->team->name }}</strong> kā spēlētāju.</p>
                        <input type="hidden" name="team_invitation" value="{{ old('team_invitation', $teamInviteToken) }}">
                        <input type="hidden" name="role" value="player">
                    @else
                        <div class="field">
                            <label for="registration-role">Loma</label>
                            <select id="registration-role" name="role" required onchange="toggleAnalyzerApplication()">
                                <option value="player" @selected(old('role', 'player') === 'player')>Spēlētājs</option>
                                <option value="coach" @selected(old('role') === 'coach')>Treneris</option>
                                <option value="manager" @selected(old('role') === 'manager')>Menedžeris</option>
                                <option value="analyzer" @selected(old('role') === 'analyzer')>Analizētājs</option>
                            </select>
                        </div>
                        <div id="analyzer-application" style="display: none;">
                            <div class="field">
                                <label for="analyzer-description">Pieredze</label>
                                <textarea id="analyzer-description" name="analyzer_description" placeholder="Apraksti savu pieredzi un to, kāpēc vēlies būt analizētājs" maxlength="5000">{{ old('analyzer_description') }}</textarea>
                            </div>
                        </div>
                    @endif
                    <button class="auth-button" type="submit">Izveidot kontu</button>
                    <p class="auth-switch">Jau ir konts? <a href="#" onclick="showForm('login-form'); return false;">Pieslēgties</a></p>
                </form>
            </div>
        </div>
    </section>
</main>

<script src="{{ asset('js/script.js') }}"></script>
<script>
    function toggleAnalyzerApplication() {
        const role = document.getElementById('registration-role');
        if (!role) return;
        const isAnalyzer = role.value === 'analyzer';
        const application = document.getElementById('analyzer-application');
        const description = document.getElementById('analyzer-description');
        application.style.display = isAnalyzer ? 'block' : 'none';
        description.required = isAnalyzer;
    }
    toggleAnalyzerApplication();
</script>
</body>
</html>
