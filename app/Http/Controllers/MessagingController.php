<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\HubUser;
use App\Models\Message;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MessagingController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $channel = $request->query('channel', 'all');
        $selectedId = $request->query('c');
        $search = trim((string) $request->query('q', ''));

        if (! $user) {
            return Inertia::render('Pesan', [
                'channel' => $channel,
                'conversations' => [],
                'activeConversation' => null,
                'messages' => [],
                'search' => $search,
            ]);
        }

        $memberConvIds = ConversationMember::where('core_user_id', $user->core_user_id)
            ->whereNull('left_at')
            ->pluck('conversation_id');

        $convQuery = Conversation::whereIn('id', $memberConvIds)->latest('updated_at');

        if (in_array($channel, ['direct', 'community', 'event', 'project'], true)) {
            $convQuery->where('type', $channel);
        }

        $conversations = $convQuery->get()->map(function (Conversation $conv) use ($user) {
            $lastMessage = $conv->messages()->latest()->first();
            $lastReadAt = DB::table('message_reads')
                ->where('conversation_id', $conv->id)
                ->where('core_user_id', $user->core_user_id)
                ->value('read_at');

            $unreadCount = $conv->messages()
                ->where('sender_core_user_id', '!=', $user->core_user_id)
                ->when($lastReadAt, fn ($q) => $q->where('created_at', '>', $lastReadAt))
                ->count();

            return [
                'id' => $conv->id,
                'type' => $conv->type,
                'title' => $conv->title ?? 'Percakapan',
                'context_app' => $conv->context_app,
                'last_message' => $lastMessage?->body,
                'last_message_at' => $lastMessage?->created_at?->toIso8601String(),
                'unread_count' => $unreadCount,
            ];
        });

        $activeConv = $selectedId
            ? $conversations->firstWhere('id', $selectedId)
            : $conversations->first();

        $messages = [];
        if ($activeConv) {
            $msgQuery = Message::where('conversation_id', $activeConv['id'])
                ->with('replyTo:id,body,sender_core_user_id')
                ->orderBy('created_at');

            if ($search !== '') {
                $msgQuery->where('body', 'like', "%{$search}%");
            }

            $rawMessages = $msgQuery->get();
            $senderIds = $rawMessages->pluck('sender_core_user_id')->unique()->values();
            $senders = HubUser::whereIn('core_user_id', $senderIds)->get()->keyBy('core_user_id');

            $messages = $rawMessages->map(fn (Message $m) => [
                'id' => $m->id,
                'sender_core_user_id' => $m->sender_core_user_id,
                'sender_name' => $senders->get($m->sender_core_user_id)?->full_name ?? 'Pengguna YOTA',
                'is_mine' => $m->sender_core_user_id === $user->core_user_id,
                'body' => $m->body,
                'is_pinned' => $m->is_pinned,
                'reactions' => $m->reactions ?? [],
                'reply_to' => $m->replyTo ? [
                    'id' => $m->replyTo->id,
                    'body' => $m->replyTo->body,
                ] : null,
                'created_at' => $m->created_at->format('H:i'),
            ]);

            if ($rawMessages->isNotEmpty()) {
                DB::table('message_reads')->updateOrInsert(
                    ['conversation_id' => $activeConv['id'], 'core_user_id' => $user->core_user_id],
                    ['last_read_message_id' => $rawMessages->last()->id, 'read_at' => now()]
                );
            }
        }

        return Inertia::render('Pesan', [
            'channel' => $channel,
            'conversations' => $conversations->values(),
            'activeConversation' => $activeConv,
            'messages' => $messages,
            'search' => $search,
        ]);
    }

    public function send(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $isActiveMember = ConversationMember::where('conversation_id', $conversation->id)
            ->where('core_user_id', $user->core_user_id)
            ->whereNull('left_at')
            ->exists();

        abort_unless($isActiveMember, 403, 'Anda tidak lagi memiliki akses ke percakapan ini.');

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:4000'],
            'reply_to_message_id' => ['nullable', 'uuid', 'exists:messages,id'],
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_core_user_id' => $user->core_user_id,
            'reply_to_message_id' => $validated['reply_to_message_id'] ?? null,
            'body' => $validated['body'],
            'reactions' => [],
        ]);

        $conversation->touch();

        DB::table('message_reads')->updateOrInsert(
            ['conversation_id' => $conversation->id, 'core_user_id' => $user->core_user_id],
            ['last_read_message_id' => $message->id, 'read_at' => now()]
        );

        return back();
    }

    public function react(Request $request, Message $message): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $this->ensureMember($message->conversation_id, $user->core_user_id);

        $validated = $request->validate([
            'emoji' => ['required', 'string', 'max:16'],
        ]);

        $reactions = $message->reactions ?? [];
        $emoji = $validated['emoji'];
        $users = $reactions[$emoji] ?? [];

        if (in_array($user->core_user_id, $users, true)) {
            $users = array_values(array_diff($users, [$user->core_user_id]));
        } else {
            $users[] = $user->core_user_id;
        }

        if (empty($users)) {
            unset($reactions[$emoji]);
        } else {
            $reactions[$emoji] = $users;
        }

        $message->update(['reactions' => $reactions]);

        return back();
    }

    public function togglePin(Request $request, Message $message): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $this->ensureMember($message->conversation_id, $user->core_user_id);

        $message->update(['is_pinned' => ! $message->is_pinned]);

        return back();
    }

    private function ensureMember(string $conversationId, string $coreUserId): void
    {
        $exists = ConversationMember::where('conversation_id', $conversationId)
            ->where('core_user_id', $coreUserId)
            ->whereNull('left_at')
            ->exists();

        abort_unless($exists, 403, 'Akses percakapan ditolak.');
    }
}
