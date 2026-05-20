<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Traits\ApiResponseTrait;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    use ApiResponseTrait;

    public function show(Request $request): JsonResponse
    {
        return $this->successResponse($request->user(), 'Profile retrieved successfully');
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $avatarPath = $request->file('avatar')->storeAs(
                'avatars',
                Str::uuid() . '.' . $request->file('avatar')->extension(),
                'public'
            );

            $data['avatar'] = $avatarPath;
        }

        $user->update($data);

        return $this->successResponse($user->fresh(), 'Profile updated successfully');
    }

    public function creatorPage(string $username): JsonResponse
    {
        $creator = User::where('username', $username)
            ->where('status', 'active')
            ->select('id', 'name', 'username', 'avatar', 'bio', 'created_at')
            ->firstOrFail();

        return $this->successResponse($creator, 'Creator profile retrieved successfully');
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->delete();

        return $this->successResponse(null, 'Account deleted successfully');
    }
}