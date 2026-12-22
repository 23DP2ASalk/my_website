<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamJoinRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isAnalyzer = $user->role === User::ROLE_ANALYZER && !$user->isAdmin();

        if ($isAnalyzer) {
            $teams = $user->createdTeams()
                ->with('members')
                ->with(['joinRequests' => fn ($query) => $query
                    ->where('status', TeamJoinRequest::STATUS_PENDING)
                    ->with('user')])
                ->with(['invitations' => fn ($query) => $query
                    ->where('status', TeamInvitation::STATUS_PENDING)])
                ->orderBy('name')
                ->get();
        } else {
            $teams = Team::query()
                ->with('creator:id,name')
                ->withCount('members')
                ->withExists([
                    'members as is_member' => fn ($query) => $query->where('users.id', $user->id),
                    'joinRequests as has_pending_request' => fn ($query) => $query
                        ->where('user_id', $user->id)
                        ->where('status', TeamJoinRequest::STATUS_PENDING),
                ])
                ->orderBy('name')
                ->get();
        }

        return view('teams.index', compact('teams', 'isAnalyzer'));
    }

    public function store(Request $request)
    {
        $this->ensureAnalyzer();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sport_type' => ['required', Rule::in(Team::SPORT_TYPES)],
        ]);

        DB::transaction(function () use ($validated) {
            $team = Team::create([
                'name' => $validated['name'],
                'created_by' => auth()->id(),
                'sport_type' => $validated['sport_type'],
            ]);
            $team->members()->attach(auth()->id());
        });

        return redirect()->route('teams.index')->with('success', 'Komanda izveidota.');
    }

    public function invitePlayer(Request $request, Team $team)
    {
        $this->ensureAnalyzer();
        abort_unless($team->created_by === auth()->id(), 403);

        $validated = $request->validate([
            'player_name' => ['required', 'string', 'max:255'],
        ]);

        $token = Str::random(64);
        $team->invitations()->create([
            'invited_by' => auth()->id(),
            'player_name' => $validated['player_name'],
            'token_hash' => hash('sha256', $token),
        ]);

        return redirect()->route('teams.index')
            ->with('success', 'Spēlētāja ielūgums izveidots.')
            ->with('teamInviteName', $validated['player_name'])
            ->with('teamInviteUrl', route('register', ['invite' => $token]));
    }

    public function revokeInvitation(Team $team, TeamInvitation $invitation)
    {
        $this->ensureAnalyzer();
        abort_unless($team->created_by === auth()->id(), 403);
        abort_unless($invitation->team_id === $team->id, 404);
        abort_unless($invitation->status === TeamInvitation::STATUS_PENDING, 409);

        $invitation->update(['status' => TeamInvitation::STATUS_REVOKED]);

        return redirect()->route('teams.index')->with('success', 'Spēlētāja ielūgums anulēts.');
    }

    public function setSportType(Request $request, Team $team)
    {
        $this->ensureAnalyzer();
        abort_unless($team->created_by === auth()->id(), 403);
        abort_if($team->sport_type !== null, 409, 'Komandas sporta veids jau ir iestatīts.');

        $validated = $request->validate([
            'sport_type' => ['required', Rule::in(Team::SPORT_TYPES)],
        ]);

        $team->update(['sport_type' => $validated['sport_type']]);

        return redirect()->route('teams.index')->with('success', 'Komandas sporta veids iestatīts.');
    }

    public function requestToJoin(Team $team)
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, [
            User::ROLE_PLAYER,
            User::ROLE_COACH,
            User::ROLE_MANAGER,
        ], true), 403);
        abort_if(
            $user->analyzerApplications()
                ->where('status', \App\Models\AnalyzerApplication::STATUS_PENDING)
                ->exists(),
            403,
            'Pagaidi, līdz admins izskatīs analyzer pieteikumu.'
        );
        abort_if($user->teams()->whereKey($team->id)->exists(), 409, 'Jūs jau esat šīs komandas dalībnieks.');

        DB::transaction(function () use ($team, $user) {
            Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            $pendingRequestExists = TeamJoinRequest::query()
                ->where('team_id', $team->id)
                ->where('user_id', $user->id)
                ->where('status', TeamJoinRequest::STATUS_PENDING)
                ->exists();

            if ($pendingRequestExists) {
                abort(409, 'Jūsu pieprasījums jau gaida izskatīšanu.');
            }

            TeamJoinRequest::create([
                'team_id' => $team->id,
                'user_id' => $user->id,
            ]);
        });

        return redirect()->route('teams.index')->with('success', 'Pievienošanās pieprasījums nosūtīts.');
    }

    public function reviewJoinRequest(Request $request, Team $team, TeamJoinRequest $joinRequest)
    {
        $this->ensureAnalyzer();
        abort_unless($team->created_by === auth()->id(), 403);
        abort_unless($joinRequest->team_id === $team->id, 404);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        DB::transaction(function () use ($team, $joinRequest, $validated) {
            $lockedRequest = TeamJoinRequest::query()->whereKey($joinRequest->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedRequest->status === TeamJoinRequest::STATUS_PENDING, 409);

            if ($validated['decision'] === TeamJoinRequest::STATUS_APPROVED) {
                $team->members()->syncWithoutDetaching([$lockedRequest->user_id]);
            }

            $lockedRequest->update([
                'status' => $validated['decision'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()->route('teams.index')->with('success', 'Pieprasījums izskatīts.');
    }

    public function removeMember(Team $team, User $user)
    {
        $this->ensureAnalyzer();
        abort_unless($team->created_by === auth()->id(), 403);
        abort_if($team->created_by === $user->id, 422, 'Komandas izveidotāju nevar noņemt no komandas.');

        $team->members()->detach($user->id);

        return redirect()->route('teams.index')->with('success', 'Lietotājs noņemts no komandas.');
    }

    private function ensureAnalyzer(): void
    {
        abort_unless(
            auth()->user()->role === User::ROLE_ANALYZER && !auth()->user()->isAdmin(),
            403
        );
    }
}
