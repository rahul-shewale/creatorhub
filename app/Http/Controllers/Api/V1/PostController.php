<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Traits\ApiResponseTrait;
use App\Jobs\SendNotificationJob;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostController extends Controller
{
    use ApiResponseTrait;

    // Feed - all published posts paginated
    public function index(Request $request): JsonResponse
    {
        $posts = Post::published()
            ->with('user:id,name,username,avatar')
            ->withCount(['comments', 'likes'])
            ->latest('published_at')
            ->paginate(10);

        return $this->successResponse($posts, 'Feed retrieved successfully');
    }

    // My posts
    public function myPosts(Request $request): JsonResponse
    {
        $posts = Post::where('user_id', $request->user()->id)
            ->withCount(['comments', 'likes'])
            ->latest()
            ->paginate(10);

        return $this->successResponse($posts, 'My posts retrieved successfully');
    }

    // Single post
    public function show(string $slug): JsonResponse
    {
        $post = Post::published()
            ->with('user:id,name,username,avatar')
            ->withCount(['comments', 'likes'])
            ->where('slug', $slug)
            ->firstOrFail();

        // Increment views
        $post->increment('views_count');

        return $this->successResponse($post, 'Post retrieved successfully');
    }

    // Create post
    public function store(StorePostRequest $request): JsonResponse
    {
        $data            = $request->validated();
        $data['user_id'] = $request->user()->id;

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->storeAs(
                'covers',
                Str::uuid() . '.' . $request->file('cover_image')->extension(),
                'public'
            );
        }

        if (isset($data['status']) && $data['status'] === 'published') {
            $data['published_at'] = now();
        }

        $post = Post::create($data);

        return $this->createdResponse($post, 'Post created successfully');
    }

    // Update post
    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        if ($post->user_id !== $request->user()->id) {
            return $this->unauthorizedResponse('You can only edit your own posts');
        }

        $data = $request->validated();

        if ($request->hasFile('cover_image')) {
            if ($post->cover_image) {
                Storage::disk('public')->delete($post->cover_image);
            }
            $data['cover_image'] = $request->file('cover_image')->storeAs(
                'covers',
                Str::uuid() . '.' . $request->file('cover_image')->extension(),
                'public'
            );
        }

        if (isset($data['status']) && $data['status'] === 'published' && !$post->published_at) {
            $data['published_at'] = now();
        }

        $post->update($data);

        return $this->successResponse($post->fresh(), 'Post updated successfully');
    }

    // Delete post
    public function destroy(Request $request, Post $post): JsonResponse
    {
        if ($post->user_id !== $request->user()->id) {
            return $this->unauthorizedResponse('You can only delete your own posts');
        }

        if ($post->cover_image) {
            Storage::disk('public')->delete($post->cover_image);
        }

        $post->delete();

        return $this->successResponse(null, 'Post deleted successfully');
    }


    // Toggle like on post
    public function toggleLike(Request $request, Post $post): JsonResponse
    {
        $user     = $request->user();
        $existing = $post->likes()->where('user_id', $user->id)->first();

        if ($existing) {
            $existing->delete();
            $post->decrement('likes_count');
            $message = 'Post unliked successfully';
        } else {
            $post->likes()->create(['user_id' => $user->id]);
            $post->increment('likes_count');
            $message = 'Post liked successfully';

            // Notify post owner (only if not liking own post)
            if ($post->user_id !== $user->id) {
                SendNotificationJob::dispatch(
                    $post->user_id,
                    'like',
                    'Someone liked your post',
                    "{$user->name} liked your post \"{$post->title}\"",
                    ['post_id' => $post->id]
                );
            }
        }

        return $this->successResponse([
            'likes_count' => $post->fresh()->likes_count,
            'liked'       => !$existing,
        ], $message);
    }
}