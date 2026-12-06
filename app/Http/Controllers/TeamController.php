<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(): View
    {
        $users = User::withCount('workflows')->orderBy('name')->get();

        return view('teams.index', ['users' => $users]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:admin,editor,viewer'],
        ]);

        // Never let an admin demote themselves out of the admin role.
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['role' => 'لا يمكنك تغيير دورك الخاص من هنا.']);
        }

        $user->update(['role' => $validated['role']]);

        return redirect()->route('teams.index')
            ->with('success', 'تم تحديث دور '.$user->name.' إلى '.$validated['role'].'.');
    }
}
