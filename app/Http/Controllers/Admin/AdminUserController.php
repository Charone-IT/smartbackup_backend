<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\DeleteAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $verification = (string) $request->query('verification');

        $users = User::where('is_admin', false)
            ->withCount(['files', 'backupSessions'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('public_id', 'like', "%{$search}%");
                });
            })
            ->when($verification === 'verified', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->when($verification === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'verification'));
    }

    public function show(User $user): View
    {
        abort_if($user->is_admin, 404);

        $user->loadCount(['files', 'backupSessions', 'searchQueries'])
            ->load([
                'files' => fn ($query) => $query->latest()->limit(6),
                'backupSessions' => fn ($query) => $query->latest('started_at')->limit(6),
            ]);

        return view('admin.users.show', compact('user'));
    }

    public function verify(User $user): RedirectResponse
    {
        abort_if($user->is_admin, 404);
        $user->markEmailAsVerified();

        return back()->with('success', "{$user->name}'s email has been verified.");
    }

    public function revokeTokens(User $user): RedirectResponse
    {
        abort_if($user->is_admin, 404);
        $count = $user->revokeAllTokens();

        return back()->with('success', "{$count} active device token(s) were revoked.");
    }

    public function toggleActive(User $user): RedirectResponse
    {
        abort_if($user->is_admin, 403);

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        if (! $user->is_active) {
            $user->revokeAllTokens();
        }

        $state = $user->is_active ? 'reactivated' : 'suspended';

        return back()->with('success', "{$user->name}'s account has been {$state}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->is_admin, 403, 'Administrator accounts cannot be removed here.');

        $name = $user->name;
        $user->revokeAllTokens();
        DeleteAccount::dispatch($user->id);

        return redirect()->route('admin.users.index')
            ->with('success', "{$name}'s account deletion has been scheduled.");
    }
}
