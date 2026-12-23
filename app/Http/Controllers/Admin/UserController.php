<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListUsersRequest;
use App\Http\Resources\Admin\AdminUserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public const int PER_PAGE = 25;

    public function index(ListUsersRequest $request): Response
    {
        $busca = $request->busca();

        $users = User::query()
            ->select(['id', 'name', 'email', 'email_verified_at', 'is_admin', 'suspended_at', 'last_seen_at', 'created_at'])
            ->withCount('alerts')
            ->when($busca, fn (Builder $query, string $busca) => $query->where(fn (Builder $query) => $query
                ->whereLike('name', "%{$busca}%")
                ->orWhereLike('email', "%{$busca}%")))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('admin/users/index', [
            'users' => AdminUserResource::collection($users),
            'busca' => $busca,
        ]);
    }
}
