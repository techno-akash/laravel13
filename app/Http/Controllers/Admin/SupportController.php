<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportConversation;
use App\Services\SupportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportController extends Controller
{
    public function __construct(private readonly SupportService $support) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $conversations = $this->support->adminConversations($filters)->paginate(15)->withQueryString();

        return view('admin.support.index', compact('conversations', 'filters'));
    }

    public function show(Request $request, SupportConversation $conversation): View
    {
        $conversation->markReadByAdmin();
        $conversation->load(['user:id,name,email', 'order:id,status,total,created_at', 'latestMessage']);
        $messages = $this->support->messagesFor($conversation, null, 'admin');
        $conversations = $this->support->adminConversations()->limit(30)->get();
        $filters = $this->filters($request);

        return view('admin.support.show', compact('conversation', 'messages', 'conversations', 'filters'));
    }

    public function list(Request $request): View
    {
        $filters = $this->filters($request);
        $conversations = $this->support->adminConversations($filters)->paginate(15)->withQueryString();
        $compact = $request->boolean('compact');
        $activeId = $request->integer('active') ?: null;

        return view('admin.support.partials.list', compact('conversations', 'filters', 'compact', 'activeId'));
    }

    public function unread(): JsonResponse
    {
        return response()->json(['unread' => $this->support->adminUnreadCount()]);
    }

    public function messages(Request $request, SupportConversation $conversation): JsonResponse
    {
        $validated = $request->validate(['after_id' => ['nullable', 'integer', 'min:0']]);
        $afterId = array_key_exists('after_id', $validated) ? (int) $validated['after_id'] : null;
        $messages = $this->support->messagesFor($conversation, $afterId, 'admin');

        $conversation->markReadByAdmin();
        $conversation->load(['user:id,name,email', 'order:id,status,total,created_at', 'latestMessage']);

        return response()->json([
            'messages' => $messages
                ->map(fn ($message): array => $message->toChatArray($conversation->displayName()))
                ->values()
                ->all(),
            'conversation' => $this->support->conversationSummary($conversation, 'admin'),
            'unread' => $this->support->adminUnreadCount(),
        ]);
    }

    public function storeMessage(Request $request, SupportConversation $conversation): JsonResponse|RedirectResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $message = $this->support->sendAdminMessage($request, $conversation, $validated['body']);

        if ($request->expectsJson()) {
            $conversation->load(['user:id,name,email', 'order:id,status,total,created_at', 'latestMessage']);
            $message->load('user:id,name');

            return response()->json([
                'message' => $message->toChatArray($conversation->displayName()),
                'conversation' => $this->support->conversationSummary($conversation, 'admin'),
                'unread' => $this->support->adminUnreadCount(),
            ], 201);
        }

        return back()->with('success', 'Reply sent.');
    }

    public function updateStatus(Request $request, SupportConversation $conversation): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(SupportConversation::STATUSES)],
        ]);

        $conversation->update([
            'status' => $validated['status'],
            'closed_at' => $validated['status'] === SupportConversation::STATUS_CLOSED ? now() : null,
        ]);

        if ($request->expectsJson()) {
            $conversation->load(['user:id,name,email', 'order:id,status,total,created_at', 'latestMessage']);

            return response()->json([
                'conversation' => $this->support->conversationSummary($conversation, 'admin'),
            ]);
        }

        return back()->with('success', $conversation->isClosed() ? 'Conversation closed.' : 'Conversation reopened.');
    }

    /**
     * @return array{status?: string|null, q?: string|null}
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'status' => ['nullable', Rule::in([...SupportConversation::STATUSES, 'all'])],
            'q' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
