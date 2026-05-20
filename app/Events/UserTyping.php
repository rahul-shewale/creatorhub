<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\MessageSent;
use App\Events\UserTyping;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    use ApiResponseTrait;

    // Get all conversations for current user
    public function conversations(Request $request): JsonResponse
    {
        $conversations = Conversation::where('sender_id', $request->user()->id)
            ->orWhere('receiver_id', $request->user()->id)
            ->with([
                'sender:id,name,username,avatar',
                'receiver:id,name,username,avatar',
                'lastMessage',
            ])
            ->orderBy('last_message_at', 'desc')
            ->paginate(20);

        return $this->successResponse($conversations, 'Conversations retrieved successfully');
    }

    // Get or create conversation with a user
    public function findOrCreateConversation(Request $request, User $user): JsonResponse
    {
        $authUser = $request->user();

        if ($authUser->id === $user->id) {
            return $this->errorResponse('Cannot start conversation with yourself', 400);
        }

        $conversation = Conversation::where(function ($query) use ($authUser, $user) {
            $query->where('sender_id', $authUser->id)
                  ->where('receiver_id', $user->id);
        })->orWhere(function ($query) use ($authUser, $user) {
            $query->where('sender_id', $user->id)
                  ->where('receiver_id', $authUser->id);
        })->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'sender_id'   => $authUser->id,
                'receiver_id' => $user->id,
            ]);
        }

        return $this->successResponse(
            $conversation->load([
                'sender:id,name,username,avatar',
                'receiver:id,name,username,avatar',
            ]),
            'Conversation ready'
        );
    }

    // Get messages in a conversation
    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();

        if ($conversation->sender_id !== $user->id && $conversation->receiver_id !== $user->id) {
            return $this->unauthorizedResponse('You are not part of this conversation');
        }

        $messages = $conversation->messages()
            ->with('sender:id,name,username,avatar')
            ->latest()
            ->paginate(30);

        // Mark unread messages as read
        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return $this->successResponse($messages, 'Messages retrieved successfully');
    }

    // Send a message
    public function sendMessage(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();

        if ($conversation->sender_id !== $user->id && $conversation->receiver_id !== $user->id) {
            return $this->unauthorizedResponse('You are not part of this conversation');
        }

        $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $user->id,
            'body'            => $request->body,
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Broadcast to WebSocket
        broadcast(new MessageSent($message->load('sender')))->toOthers();

        return $this->createdResponse(
            $message->load('sender:id,name,username,avatar'),
            'Message sent successfully'
        );
    }

    // Typing indicator
    public function typing(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'is_typing' => 'required|boolean',
        ]);

        broadcast(new UserTyping($user, $conversation->id, $request->is_typing))->toOthers();

        return $this->successResponse(null, 'Typing status broadcasted');
    }
}