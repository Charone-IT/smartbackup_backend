<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BackupSessionStatus;
use App\Http\Controllers\Controller;
use App\Models\BackupSession;
use App\Models\File;
use App\Models\FileVersion;
use App\Models\SearchQuery;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        $users = User::where('is_admin', false);
        $files = File::query();
        $sevenDaysAgo = now()->subDays(6)->startOfDay();

        $signups = User::where('is_admin', false)
            ->where('created_at', '>=', $sevenDaysAgo)
            ->get(['created_at'])
            ->countBy(fn (User $user): string => $user->created_at->toDateString());

        $signupChart = collect(range(0, 6))->map(function (int $offset) use ($sevenDaysAgo, $signups): array {
            $date = $sevenDaysAgo->copy()->addDays($offset);

            return [
                'label' => $date->format('D'),
                'value' => (int) $signups->get($date->toDateString(), 0),
            ];
        });

        $maxSignup = max(1, (int) $signupChart->max('value'));

        return view('admin.dashboard', [
            'stats' => [
                'users' => (clone $users)->count(),
                'verified_users' => (clone $users)->whereNotNull('email_verified_at')->count(),
                'files' => (clone $files)->count(),
                'trashed_files' => File::onlyTrashed()->count(),
                'storage_bytes' => (int) FileVersion::sum('size_bytes'),
                'backups' => BackupSession::count(),
                'completed_backups' => BackupSession::where('status', BackupSessionStatus::Completed->value)->count(),
                'failed_backups' => BackupSession::whereIn('status', [
                    BackupSessionStatus::Failed->value,
                    BackupSessionStatus::Partial->value,
                ])->count(),
                'searches' => SearchQuery::count(),
                'average_search_ms' => (int) round((float) SearchQuery::avg('duration_ms')),
            ],
            'recentUsers' => User::where('is_admin', false)->latest()->limit(5)->get(),
            'recentBackups' => BackupSession::with('user')->latest('started_at')->limit(6)->get(),
            'signupChart' => $signupChart,
            'maxSignup' => $maxSignup,
            'queueDepth' => DB::table('jobs')->count(),
            'generatedAt' => Carbon::now(),
        ]);
    }
}
