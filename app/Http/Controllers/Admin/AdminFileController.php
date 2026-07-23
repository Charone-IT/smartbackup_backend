<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\File;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminFileController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $category = (string) $request->query('category');
        $state = (string) $request->query('state', 'active');

        $query = File::query()
            ->with(['user', 'latestVersion'])
            ->when($state === 'trashed', fn ($query) => $query->onlyTrashed())
            ->when($state === 'all', fn ($query) => $query->withTrashed())
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('relative_path', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%"));
                });
            })
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->latest();

        return view('admin.files.index', [
            'files' => $query->paginate(15)->withQueryString(),
            'search' => $search,
            'category' => $category,
            'state' => $state,
        ]);
    }

    public function toggleTrash(string $publicId): RedirectResponse
    {
        $file = File::withTrashed()->where('public_id', $publicId)->firstOrFail();

        if ($file->trashed()) {
            $file->restore();
            $message = "{$file->name} was restored.";
        } else {
            $file->delete();
            $message = "{$file->name} was moved to trash.";
        }

        return back()->with('success', $message);
    }
}
