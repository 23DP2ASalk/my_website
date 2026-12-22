<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnalyzerApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    /**
     * Display admin dashboard
     */
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'total_admins' => User::where('is_admin', true)->count(),
            'pending_analyzer_applications' => AnalyzerApplication::where('status', AnalyzerApplication::STATUS_PENDING)->count(),
            'recent_users' => User::latest()->take(5)->get(),
        ];

        return view('admin.dashboard', $stats);
    }

    /**
     * Display all users
     */
    public function users()
    {
        $users = User::query()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.users', compact('users'));
    }

    public function analyzerApplications()
    {
        $applications = AnalyzerApplication::query()
            ->with('user:id,name,email')
            ->where('status', AnalyzerApplication::STATUS_PENDING)
            ->latest()
            ->paginate(20);

        return view('admin.analyzer-applications', compact('applications'));
    }

    public function reviewAnalyzerApplication(Request $request, AnalyzerApplication $application)
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($application, $validated) {
            $application = AnalyzerApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($application->status === AnalyzerApplication::STATUS_PENDING, 409);

            $applicant = $application->user;
            abort_if($applicant->isAdmin(), 409, 'Admin accounts cannot become analyzers through applications.');

            if ($validated['decision'] === AnalyzerApplication::STATUS_APPROVED) {
                $applicant->update([
                    'role' => User::ROLE_ANALYZER,
                    'is_admin' => false,
                ]);
            }

            $application->update([
                'status' => $validated['decision'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()->route('admin.analyzer-applications')
            ->with('success', 'Analyzer pieteikums izskatīts.');
    }

    /**
     * Toggle admin status
     */
    public function toggleAdmin(User $user)
    {
        $user->is_admin = !$user->is_admin;
        $user->role = $user->is_admin ? User::ROLE_ADMIN : User::ROLE_PLAYER;
        $user->save();

        return redirect()->back()->with('success', 'Admin status updated successfully!');
    }

    /**
     * Change a user's role
     */
    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ADMIN_ASSIGNABLE_ROLES)],
        ]);

        if ($user->id === auth()->id() && $validated['role'] !== User::ROLE_ADMIN) {
            return redirect()->back()->with('error', 'You cannot remove your own admin role!');
        }

        $user->role = $validated['role'];
        $user->is_admin = $validated['role'] === User::ROLE_ADMIN;
        $user->save();

        return redirect()->back()->with('success', 'User role updated successfully!');
    }

    /**
     * Delete user
     */
    public function deleteUser(User $user)
    {
        // Prevent deleting yourself
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'You cannot delete yourself!');
        }

        $user->delete();

        return redirect()->back()->with('success', 'User deleted successfully!');
    }
}
