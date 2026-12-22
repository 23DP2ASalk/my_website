<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatisticController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\Admin\AdminController;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect('/login');
});

/*
|--------------------------------------------------------------------------
| Login & Register Routes
|--------------------------------------------------------------------------
*/

Route::get('/login', function () {
    return view('login', [
        'teamInvitation' => null,
        'teamInviteToken' => null,
        'showRegister' => false,
    ]);
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return redirect()->intended('/dashboard');
    }

    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ])->onlyInput('email');
});

Route::get('/register', function (Request $request) {
    $teamInviteToken = null;
    $teamInvitation = null;

    if ($request->filled('invite')) {
        $teamInviteToken = $request->validate([
            'invite' => ['required', 'string', 'size:64'],
        ])['invite'];

        $teamInvitation = TeamInvitation::query()
            ->with('team:id,name')
            ->where('token_hash', hash('sha256', $teamInviteToken))
            ->where('status', TeamInvitation::STATUS_PENDING)
            ->firstOrFail();
    }

    return view('login', [
        'teamInvitation' => $teamInvitation,
        'teamInviteToken' => $teamInviteToken,
        'showRegister' => $teamInvitation !== null,
    ]);
})->name('register');

Route::post('/register', function (Request $request) {
    $rules = [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
        'password' => ['required', 'string', 'confirmed', Password::defaults()],
        'role' => ['required_without:team_invitation', 'nullable', Rule::in(User::REGISTRABLE_ROLES)],
        'analyzer_description' => ['nullable', 'string', 'max:5000'],
        'team_invitation' => ['nullable', 'string', 'size:64'],
    ];

    if (!$request->filled('team_invitation')) {
        $rules['analyzer_description'][] = 'required_if:role,analyzer';
    }

    $validated = $request->validate($rules);

    $user = DB::transaction(function () use ($validated) {
        $invitation = null;

        if (!empty($validated['team_invitation'])) {
            $invitation = TeamInvitation::query()
                ->where('token_hash', hash('sha256', $validated['team_invitation']))
                ->where('status', TeamInvitation::STATUS_PENDING)
                ->lockForUpdate()
                ->first();

            if (!$invitation) {
                throw ValidationException::withMessages([
                    'team_invitation' => 'Šis komandas ielūgums vairs nav derīgs.',
                ]);
            }
        }

        $requestedRole = $invitation ? User::ROLE_PLAYER : $validated['role'];
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'role' => $requestedRole === User::ROLE_ANALYZER ? User::ROLE_PLAYER : $requestedRole,
            'is_admin' => false,
        ]);

        if ($requestedRole === User::ROLE_ANALYZER) {
            $user->analyzerApplications()->create([
                'description' => $validated['analyzer_description'],
            ]);
        }

        if ($invitation) {
            $team = Team::query()
                ->whereKey($invitation->team_id)
                ->lockForUpdate()
                ->firstOrFail();
            $team->members()->syncWithoutDetaching([$user->id]);
            $invitation->update([
                'status' => TeamInvitation::STATUS_ACCEPTED,
                'accepted_by' => $user->id,
                'accepted_at' => now(),
            ]);
        }

        return $user;
    });

    Auth::login($user);

    return redirect('/dashboard');
});

/*
|--------------------------------------------------------------------------
| Logout Route
|--------------------------------------------------------------------------
*/

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Dashboard & Profile Routes
|--------------------------------------------------------------------------
*/

Route::get('/news', function (Request $request) {
    $query = $request->query('q', 'sports');
    $query = trim(substr($query, 0, 100));
    if ($query === '') {
        $query = 'sports';
    }

    $apiKey = config('services.newsapi.key');
    if ($apiKey) {
        try {
            $response = \Illuminate\Support\Facades\Http::timeout(12)
                ->withOptions(['verify' => storage_path('cacert.pem')])
                ->retry(2, 500)
                ->get('https://gnews.io/api/v4/search', [
                    'q' => $query,
                    'token' => $apiKey,
                    'lang' => 'lv',
                    'country' => 'lv',
                    'max' => 12,
                ]);

            if ($response->successful()) {
                return response()->json($response->json(), 200);
            }
        } catch (\Throwable) {
            // Fall through to the keyless RSS source.
        }
    }

    try {
        $rssUrl = 'https://news.google.com/rss/search?' . http_build_query([
            'q' => $query,
            'hl' => 'lv',
            'gl' => 'LV',
            'ceid' => 'LV:lv',
        ]);
        $response = \Illuminate\Support\Facades\Http::timeout(12)
            ->withOptions(['verify' => storage_path('cacert.pem')])
            ->retry(2, 500)
            ->accept('application/rss+xml')
            ->get($rssUrl);

        if (!$response->successful()) {
            throw new \RuntimeException('Ziņu RSS nav pieejams.');
        }

        $xml = @simplexml_load_string($response->body());
        if (!$xml || !isset($xml->channel->item)) {
            throw new \RuntimeException('Ziņu RSS ir nederīgs.');
        }

        $articles = [];
        foreach ($xml->channel->item as $item) {
            $description = html_entity_decode((string) $item->description, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $description = strip_tags($description);
            $description = preg_replace('/\s+/u', ' ', $description) ?? '';
            $sourceElement = $item->source;
            $source = strip_tags((string) ($sourceElement ?? 'Sporta ziņas'));
            $sourceUrl = (string) ($sourceElement['url'] ?? '');
            $image = null;

            if (preg_match('/<img\b[^>]*\bsrc=["\']([^"\']+)/i', (string) $item->description, $matches)) {
                $image = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            if (!$image) {
                $media = $item->children('media', true);
                foreach ([$media->content, $media->thumbnail] as $mediaImages) {
                    foreach ($mediaImages as $mediaImage) {
                        $image = (string) ($mediaImage->attributes()->url ?? '');
                        if ($image) {
                            break 2;
                        }
                    }
                }
            }

            if (!$image) {
                $image = (string) ($item->enclosure->attributes()->url ?? '');
            }

            if ($image && (!filter_var($image, FILTER_VALIDATE_URL) || !in_array(parse_url($image, PHP_URL_SCHEME), ['http', 'https'], true))) {
                $image = null;
            }

            $sourceHost = parse_url($sourceUrl, PHP_URL_HOST);
            $sourceIcon = $sourceHost
                ? 'https://www.google.com/s2/favicons?' . http_build_query(['domain' => $sourceHost, 'sz' => 128])
                : null;
            $articles[] = [
                'title' => trim(html_entity_decode(strip_tags((string) $item->title), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                'description' => trim($description),
                'url' => (string) $item->link,
                'image' => $image,
                'publishedAt' => (string) $item->pubDate,
                'source' => ['name' => $source, 'icon' => $sourceIcon],
            ];
        }

        return response()->json(['articles' => array_slice($articles, 0, 12)], 200);
    } catch (\Throwable $exception) {
        report($exception);
        return response()->json([
            'articles' => [],
            'error' => 'Ziņu pakalpojums īslaicīgi nav pieejams.',
        ], 503);
    }
})->name('news.proxy');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $analyzerApplication = Auth::user()->analyzerApplications()->latest()->first();

        return view('dashboard', compact('analyzerApplication'));
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('auth')->prefix('teams')->group(function () {
    Route::get('/', [TeamController::class, 'index'])
        ->middleware('role:analyzer,player,coach,manager')
        ->name('teams.index');
    Route::post('/', [TeamController::class, 'store'])
        ->middleware('role:analyzer')
        ->name('teams.store');
    Route::post('/{team}/invitations', [TeamController::class, 'invitePlayer'])
        ->middleware('role:analyzer')
        ->name('teams.invitations.store');
    Route::delete('/{team}/invitations/{invitation}', [TeamController::class, 'revokeInvitation'])
        ->middleware('role:analyzer')
        ->name('teams.invitations.destroy');
    Route::patch('/{team}/sport-type', [TeamController::class, 'setSportType'])
        ->middleware('role:analyzer')
        ->name('teams.sport-type.update');
    Route::post('/{team}/join-requests', [TeamController::class, 'requestToJoin'])
        ->middleware('role:player,coach,manager')
        ->name('teams.join-requests.store');
    Route::patch('/{team}/join-requests/{joinRequest}', [TeamController::class, 'reviewJoinRequest'])
        ->middleware('role:analyzer')
        ->name('teams.join-requests.review');
    Route::delete('/{team}/members/{user}', [TeamController::class, 'removeMember'])
        ->middleware('role:analyzer')
        ->name('teams.members.destroy');
});

/*
|--------------------------------------------------------------------------
| Statistics Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    // Statistics CRUD
    Route::resource('statistics', StatisticController::class);
    Route::get('statistics-summary', [StatisticController::class, 'summary'])->name('statistics.summary');
    
    // Analytics
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    
    // Exports
    Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
    Route::get('exports/csv', [ExportController::class, 'exportCSV'])->name('exports.csv');
    Route::get('exports/json', [ExportController::class, 'exportJSON'])->name('exports.json');
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'is.admin'])->prefix('admin')->group(function () {
    // Admin Dashboard
    Route::get('/', [AdminController::class, 'index'])->name('admin.dashboard');
    
    // User Management
    Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
    Route::get('/analyzer-applications', [AdminController::class, 'analyzerApplications'])->name('admin.analyzer-applications');
    Route::patch('/analyzer-applications/{application}', [AdminController::class, 'reviewAnalyzerApplication'])->name('admin.analyzer-applications.review');
    Route::post('/users/{user}/toggle-admin', [AdminController::class, 'toggleAdmin'])->name('admin.users.toggle');
    Route::patch('/users/{user}/role', [AdminController::class, 'updateRole'])->name('admin.users.role');
    Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('admin.users.delete');
});
