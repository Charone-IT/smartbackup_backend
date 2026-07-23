<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackupSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBackupController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $status = (string) $request->query('status');

        $backups = BackupSession::with('user')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('public_id', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($user) use ($search): void {
                            $user->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('started_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.backups.index', compact('backups', 'search', 'status'));
    }
}
