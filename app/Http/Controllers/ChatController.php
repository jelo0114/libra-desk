<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isBorrower() || $user->isAdmin(), 403);
        if ($user->isBorrower()) {
            DB::transaction(function () use ($user): void {
                User::query()->lockForUpdate()->findOrFail($user->getKey());
                Conversation::query()->firstOrCreate(
                    ['borrower_id' => $user->getKey(), 'fine_id' => null],
                    ['subject' => 'Message to Library']
                );
            }, 3);
        }

        $conversationsQuery = Conversation::query()
            ->with(['borrower:id,name,borrower_id', 'admin:id,name'])
            ->withMax('messages', 'created_at')
            ->withCount('messages')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('created_at');

        if ($user->isBorrower()) {
            $conversationsQuery->where('borrower_id', $user->getKey());
        } else {
            $conversationsQuery->whereHas('messages');
        }

        $storedConversations = $conversationsQuery->get();
        $conversations = $storedConversations
            ->groupBy('borrower_id')
            ->map(function ($threads): array {
                $primary = $threads->firstWhere('fine_id', null) ?? $threads->first();

                return [
                    'id' => (int) $primary->getKey(),
                    'borrowerId' => (int) $primary->borrower_id,
                    'subject' => 'Chat with '.$primary->borrower?->name,
                    'borrowerName' => $primary->borrower?->name ?? 'Borrower',
                    'borrowerNumber' => $primary->borrower?->borrower_id,
                    'adminName' => $primary->admin?->name ?? 'Library team',
                    'conversationIds' => $threads->pluck('id')->map(fn ($id): int => (int) $id)->all(),
                    'messageCount' => (int) $threads->sum('messages_count'),
                    'latestMessageAt' => $threads->max('messages_max_created_at'),
                ];
            })
            ->sortByDesc('latestMessageAt')
            ->values();
        $selectedId = $request->integer('conversation_id');
        $selected = $conversations->firstWhere('id', $selectedId) ?? $conversations->first();

        $messages = $selected
            ? ConversationMessage::query()
                ->with('sender:id,name,role')
                ->whereIn('conversation_id', $selected['conversationIds'])
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->map(fn (ConversationMessage $message): array => [
                    'id' => (int) $message->getKey(),
                    'conversationId' => (int) $message->conversation_id,
                    'senderId' => (int) $message->sender_id,
                    'senderName' => $message->sender?->name ?? 'Unknown',
                    'mine' => (int) $message->sender_id === (int) $user->getKey(),
                    'message' => $message->message,
                    'attachmentUrl' => $message->attachment_path
                        ? route('chat.attachments.show', $message->getKey())
                        : null,
                    'createdAt' => $message->created_at?->timezone('Asia/Manila')->format('M j, h:i A'),
                ])
                ->all()
            : [];

        return response()->json([
            'conversations' => $conversations->map(fn (array $conversation): array => [
                'id' => $conversation['id'],
                'subject' => $conversation['subject'],
                'borrowerId' => $conversation['borrowerId'],
                'borrowerName' => $conversation['borrowerName'],
                'borrowerNumber' => $conversation['borrowerNumber'],
                'adminName' => $conversation['adminName'],
                'conversationIds' => $conversation['conversationIds'],
                'messageCount' => $conversation['messageCount'],
            ])->all(),
            'selectedConversationId' => $selected['id'] ?? null,
            'messages' => $messages,
        ]);
    }

    public function store(Request $request, Conversation $conversation, NotificationService $notifications): JsonResponse
    {
        $this->authorizeConversation($request, $conversation);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:3000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);
        $attachmentPath = $request->file('attachment')?->store('chat-attachments', 'local');
        if ($request->hasFile('attachment') && (! is_string($attachmentPath) || $attachmentPath === '')) {
            throw ValidationException::withMessages([
                'attachment' => 'The attachment could not be uploaded. Please try again.',
            ]);
        }

        DB::transaction(function () use ($request, $conversation, $validated, $attachmentPath, $notifications): void {
            $lockedConversation = Conversation::query()->lockForUpdate()->findOrFail($conversation->getKey());
            $lockedConversation->admin_id ??= $request->user()->isAdmin() ? $request->user()->getKey() : null;
            $lockedConversation->save();
            $message = ConversationMessage::query()->create([
                'conversation_id' => $lockedConversation->getKey(),
                'sender_id' => $request->user()->getKey(),
                'message' => trim($validated['message']),
                'attachment_path' => $attachmentPath,
            ]);
            $preview = mb_substr(trim($validated['message']), 0, 180);
            if ($request->user()->isAdmin()) {
                $notifications->send(
                    User::query()->findOrFail($lockedConversation->borrower_id),
                    'chat',
                    'New message from the library',
                    $preview,
                    'chat-message-'.$message->getKey().'-borrower-'.$lockedConversation->borrower_id,
                );
            } else {
                $notifications->sendToAdmins(
                    'chat',
                    'New borrower message',
                    $request->user()->name.': '.$preview,
                    'chat-message-'.$message->getKey().'-admins',
                );
            }
        }, 3);

        return response()->json(['message' => 'Message sent.'], 201);
    }

    public function attachment(Request $request, ConversationMessage $message)
    {
        $message->loadMissing('conversation');
        abort_unless($message->conversation, 404);
        $this->authorizeConversation($request, $message->conversation);
        abort_if(! $message->attachment_path, 404);

        $disk = Storage::disk('local')->exists($message->attachment_path) ? 'local' : 'public';

        return response()->file(Storage::disk($disk)->path($message->attachment_path));
    }

    private function authorizeConversation(Request $request, Conversation $conversation): void
    {
        $user = $request->user();
        if ($user->isBorrower()) {
            abort_unless((int) $conversation->borrower_id === (int) $user->getKey(), 404);

            return;
        }

        abort_unless($user->isAdmin(), 403);
    }
}
