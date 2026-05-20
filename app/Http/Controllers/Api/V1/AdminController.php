<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    use ApiResponseTrait;

    // Dashboard analytics
    public function analytics(): JsonResponse
    {
        $analytics = [
            'total_users'     => User::count(),
            'active_users'    => User::where('status', 'active')->count(),
            'banned_users'    => User::where('status', 'banned')->count(),
            'total_posts'     => Post::count(),
            'published_posts' => Post::where('status', 'published')->count(),
            'draft_posts'     => Post::where('status', 'draft')->count(),
            'total_views'     => Post::sum('views_count'),
            'total_likes'     => Post::sum('likes_count'),
            'new_users_today' => User::whereDate('created_at', today())->count(),
            'new_posts_today' => Post::whereDate('created_at', today())->count(),
        ];

        return $this->successResponse($analytics, 'Analytics retrieved successfully');
    }

    // List all users
    public function users(Request $request): JsonResponse
    {
        $users = User::with('roles')
            ->latest()
            ->paginate(20);

        return $this->successResponse($users, 'Users retrieved successfully');
    }

    // Ban a user
    public function banUser(Request $request, User $user): JsonResponse
    {
        if ($user->hasRole('admin')) {
            return $this->errorResponse('Cannot ban an admin user', 403);
        }

        $user->update(['status' => 'banned']);

        return $this->successResponse($user->fresh(), 'User banned successfully');
    }

    // Unban a user
    public function unbanUser(Request $request, User $user): JsonResponse
    {
        $user->update(['status' => 'active']);

        return $this->successResponse($user->fresh(), 'User unbanned successfully');
    }

    // Assign role to user
    public function assignRole(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        $role = Role::where('name', $request->role)->first();
        $user->roles()->syncWithoutDetaching($role);

        return $this->successResponse($user->load('roles'), 'Role assigned successfully');
    }

    // List all roles with permissions
    public function roles(): JsonResponse
    {
        $roles = Role::with('permissions')->get();

        return $this->successResponse($roles, 'Roles retrieved successfully');
    }
}