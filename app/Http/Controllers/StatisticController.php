<?php

namespace App\Http\Controllers;

use App\Models\Statistic;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StatisticController extends Controller
{
    public function index(Request $request)
    {
        $query = Statistic::visibleTo(auth()->user())
            ->with(['user:id,name', 'team:id,name'])
            ->orderBy('game_date', 'desc');

        // Filters...
        if ($request->sport_type && $request->sport_type !== 'all') {
            $query->where('sport_type', $request->sport_type);
        }

        if ($request->start_date && $request->end_date) {
            $query->whereBetween('game_date', [$request->start_date, $request->end_date]);
        }

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('notes', 'like', "%{$request->search}%")
                ->orWhere('sport_type', 'like', "%{$request->search}%");
            });
        }

        $statistics = $query->paginate(10)->withQueryString();

        return view('statistics.index', [
            'statistics' => $statistics,
            'filters' => $request->only(['sport_type', 'start_date', 'end_date', 'search'])
        ]);
    }

    public function create()
    {
        $this->ensureAnalyzer();

        return view('statistics.create', [
            'teams' => auth()->user()->createdTeams()
                ->with(['members' => fn ($query) => $query->where('role', User::ROLE_PLAYER)])
                ->get(['teams.id', 'teams.name', 'teams.sport_type']),
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureAnalyzer();

        $validated = $request->validate($this->statisticRules($request));
        $validated['sport_type'] = $this->sportTypeForTeam($validated['team_id']);
        $validated['custom_stats'] = $this->customStatsForSport(
            $validated['sport_type'],
            $validated['custom_stats'] ?? []
        );
        Statistic::create($validated);

        return redirect()->route('statistics.index')
            ->with('success', 'Statistics added successfully!');
    }

    public function edit(Statistic $statistic)
    {
        $this->ensureAnalyzer();
        $statistic = Statistic::visibleTo(auth()->user())->findOrFail($statistic->id);

        return view('statistics.edit', [
            'statistic' => $statistic,
            'teams' => auth()->user()->createdTeams()
                ->with(['members' => fn ($query) => $query->where('role', User::ROLE_PLAYER)])
                ->get(['teams.id', 'teams.name', 'teams.sport_type']),
        ]);
    }

    public function update(Request $request, Statistic $statistic)
    {
        $this->ensureAnalyzer();
        $statistic = Statistic::visibleTo(auth()->user())->findOrFail($statistic->id);
        $validated = $request->validate($this->statisticRules($request));
        $validated['sport_type'] = $this->sportTypeForTeam($validated['team_id']);
        $validated['custom_stats'] = $this->customStatsForSport(
            $validated['sport_type'],
            $validated['custom_stats'] ?? []
        );
        $statistic->update($validated);

        return redirect()->route('statistics.index')
            ->with('success', 'Statistics updated successfully!');
    }

    public function destroy(Statistic $statistic)
    {
        $this->ensureAnalyzer();
        $statistic = Statistic::visibleTo(auth()->user())->findOrFail($statistic->id);
        $statistic->delete();

        return redirect()->route('statistics.index')
            ->with('success', 'Statistics deleted successfully!');
    }

    public function summary()
    {
        $query = Statistic::visibleTo(auth()->user());

        $summary = [
            'total_games' => (clone $query)->count(),
            'by_sport' => (clone $query)
                ->selectRaw('sport_type, count(*) as count')
                ->groupBy('sport_type')
                ->get(),
            'recent_games' => (clone $query)
                ->orderBy('game_date', 'desc')
                ->take(5)
                ->get(),
        ];

        return response()->json($summary);
    }

    private function ensureAnalyzer(): void
    {
        abort_unless(
            auth()->user()->role === User::ROLE_ANALYZER && !auth()->user()->isAdmin(),
            403,
            'Only analyzers can manage statistics.'
        );
    }

    private function statisticRules(Request $request): array
    {
        return [
            'team_id' => [
                'required',
                'integer',
                Rule::exists('teams', 'id')->where('created_by', auth()->id()),
            ],
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_PLAYER),
                Rule::exists('team_user', 'user_id')->where('team_id', $request->input('team_id')),
            ],
            'game_date' => 'required|date',
            'minutes_played' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:1000',
            'points' => 'nullable|integer|min:0',
            'assists' => 'nullable|integer|min:0',
            'rebounds' => 'nullable|integer|min:0',
            'steals' => 'nullable|integer|min:0',
            'blocks' => 'nullable|integer|min:0',
            'goals' => 'nullable|integer|min:0',
            'assists_football' => 'nullable|integer|min:0',
            'shots' => 'nullable|integer|min:0',
            'passes' => 'nullable|integer|min:0',
            'tackles' => 'nullable|integer|min:0',
            'spikes' => 'nullable|integer|min:0',
            'blocks_volleyball' => 'nullable|integer|min:0',
            'serves' => 'nullable|integer|min:0',
            'digs' => 'nullable|integer|min:0',
            'aces' => 'nullable|integer|min:0',
            'custom_stats' => 'nullable|array',
        ];
    }

    private function sportTypeForTeam(int $teamId): string
    {
        $team = auth()->user()->createdTeams()->findOrFail($teamId);

        if (!$team->sport_type) {
            throw ValidationException::withMessages([
                'team_id' => 'Pirms statistikas pievienošanas iestati sporta veidu komandai.',
            ]);
        }

        return $team->sport_type;
    }

    private function customStatsForSport(string $sportType, array $customStats): ?array
    {
        $fields = Team::SPORT_STAT_FIELDS[$sportType] ?? null;
        if (!$fields) {
            return null;
        }

        $sanitized = [];
        foreach (array_keys($fields) as $field) {
            $value = $customStats[$field] ?? null;
            $sanitized[$field] = is_numeric($value) ? (float) $value : null;
        }

        return $sanitized;
    }
}