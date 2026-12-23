<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function conversations(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        $conversations = $user->conversations()
            ->with(['users', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->get();

        // Single batch query for unread message senders (eliminates N+1 queries)
        $unreadSenderIds = Notification::where('user_id', $user->id)
            ->where('type', 'message')
            ->where('is_read', false)
            ->pluck('from_user_id')
            ->flip();

        $formatted = $conversations->map(function ($c) use ($user, $unreadSenderIds) {
            $otherUser = $c->users->firstWhere('id', '!=', $user->id);
            $lastMessage = $c->messages->first();

            $hasUnread = $lastMessage
                && $lastMessage->sender_id !== $user->id
                && isset($unreadSenderIds[$lastMessage->sender_id]);

            return [
                'id' => $c->id,
                'title' => $c->title ?: ($otherUser ? $otherUser->name : 'Conversation'),
                'avatar' => $otherUser?->avatar,
                'otherUser' => $otherUser,
                'lastMessage' => $lastMessage ? $lastMessage->text : null,
                'lastMessageTime' => $lastMessage && $lastMessage->created_at ? $lastMessage->created_at->diffForHumans() : null,
                'lastMessageAt' => $lastMessage && $lastMessage->created_at ? $lastMessage->created_at->timestamp : ($c->updated_at ? $c->updated_at->timestamp : 0),
                'unread' => $hasUnread,
            ];
        })->sortByDesc('lastMessageAt')->values();

        return response()->json($formatted);
    }

    public function showConversation(Request $request, int $id): JsonResponse
    {
        $user = $this->resolveUser($request);

        $conversation = Conversation::with('users')->findOrFail($id);

        if (!$conversation->users->contains('id', $user->id)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $otherUser = $conversation->users->firstWhere('id', '!=', $user->id);

        // Automatically mark unread message notifications from this user as read
        if ($otherUser) {
            Notification::where('user_id', $user->id)
                ->where('from_user_id', $otherUser->id)
                ->where('type', 'message')
                ->where('is_read', false)
                ->update(['is_read' => true, 'read_at' => now()]);
        }

        // Single eager-loaded query sorted oldest -> newest so latest reply is at the bottom
        $messages = Message::with('sender')
            ->where('conversation_id', $conversation->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($m) use ($user) {
                $m->isMine = ($m->sender_id === $user->id);
                return $m;
            });

        return response()->json([
            'conversation' => $conversation,
            'otherUser' => $otherUser,
            'messages' => $messages,
        ]);
    }

    public function startOrGetConversation(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        $validated = $request->validate([
            'recipient_id' => 'required|exists:users,id',
        ]);

        $recipientId = (int) $validated['recipient_id'];

        // Find existing conversation between these 2 users
        $conversation = Conversation::where('is_group', false)
            ->whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->whereHas('users', fn ($q) => $q->where('users.id', $recipientId))
            ->first();

        if (!$conversation) {
            $recipient = User::findOrFail($recipientId);
            $conversation = Conversation::create([
                'title' => "Chat with {$recipient->name}",
                'is_group' => false,
            ]);
            $conversation->users()->attach([$user->id, $recipientId]);
        }

        return response()->json([
            'conversationId' => $conversation->id,
        ]);
    }

    public function sendMessage(Request $request, int $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        $conversation = Conversation::with('users')->findOrFail($id);

        if (!$conversation->users->contains('id', $user->id)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'text' => 'nullable|string',
            'media_url' => 'nullable|string',
            'media_type' => 'nullable|string',
        ]);

        if (empty($validated['text']) && empty($validated['media_url'])) {
            return response()->json(['message' => 'Message text or media is required'], 422);
        }

        $msgText = $validated['text'] ?? '';
        if (trim($msgText) === '') {
            $mediaType = $validated['media_type'] ?? '';
            if ($mediaType === 'audio' || str_contains($validated['media_url'] ?? '', '.webm') || str_contains($validated['media_url'] ?? '', '.mp3')) {
                $msgText = '🎤 Voice note';
            } elseif ($mediaType === 'video' || str_contains($validated['media_url'] ?? '', '.mp4')) {
                $msgText = '🎥 Video';
            } elseif ($mediaType === 'image') {
                $msgText = '📷 Photo';
            } elseif ($mediaType === 'location') {
                $msgText = '📍 Shared location';
            } else {
                $msgText = '📎 Attachment';
            }
        }

        $msg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'text' => $msgText,
            'media_url' => $validated['media_url'] ?? null,
            'media_type' => $validated['media_type'] ?? null,
        ]);

        $otherUser = $conversation->users->firstWhere('id', '!=', $user->id);
        if ($otherUser) {
            Notification::create([
                'user_id' => $otherUser->id,
                'type' => 'message',
                'title' => "New message from {$user->name}",
                'description' => mb_substr($msgText, 0, 70),
                'from_user_id' => $user->id,
                'data' => [
                    'conversation_id' => (string) $conversation->id,
                    'route' => '/messages',
                ],
            ]);
        }

        $msg->load('sender');

        try {
            broadcast(new \App\Events\MessageSent([
                'id' => (string) $msg->id,
                'conversation_id' => (int) $conversation->id,
                'receiver_id' => $otherUser ? (int) $otherUser->id : null,
                'sender' => $user->name,
                'sender_id' => $user->id,
                'sender_avatar' => $user->avatar,
                'text' => $msg->text,
                'time' => 'Just now',
                'media_url' => $msg->media_url,
                'media_type' => $msg->media_type,
            ]));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Broadcasting failed: ' . $e->getMessage());
        }

        $msg->isMine = true;

        return response()->json([
            'message' => 'Message sent',
            'data' => $msg,
        ], 201);
    }
}

