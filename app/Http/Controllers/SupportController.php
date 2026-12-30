<?php

namespace App\Http\Controllers;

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
        $preferredId = $request->integer('conversation') ?: null;
        $supportState = $this->support->bootstrap($request, $preferredId);

        return view('support.index', compact('supportState'));
    }

    public function bootstrap(Request $request): JsonResponse
    {
        return response()->json($this->support->bootstrap($request));
    }

    public function unread(Request $request): JsonResponse
    {
        return response()->json(['unread' => $this->support->customerUnreadCount($request)]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $rules = [
            'topic' => ['required', Rule::in(array_keys(SupportConversation::TOPICS))],
            'order_id' => ['nullable', 'integer'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];

        if ($request->user() === null) {
            $rules['guest_name'] = ['required', 'string', 'max:120'];
            $rules['guest_email'] = ['required', 'email', 'max:190'];
        }

        $validated = $request->validate($rules);
        $result = $this->support->createConversation($request, $validated);
        $conversation = $result['conversation']->load(['user:id,name,email', 'order:id,status,total,created_at']);
        $messages = $this->support->messagesFor($conversation, null, 'customer');

        if ($request->expectsJson()) {
            return response()->json([
                'conversation' => $this->support->conversationDetail($conversation, $messages, 'customer'),
                'unread' => $this->support->customerUnreadCount($request),
            ], 201);
        }

        return redirect()->route('support.index', ['conversation' => $conversation->id])
            ->with('success', 'Conversation started. Our team will reply shortly.');
    }

    public function poll(Request $request, SupportConversation $conversation): JsonResponse
    {
        $this->support->authorizeCustomer($request, $conversation);
        $validated = $request->validate([
            'after_id' => ['nullable', 'integer', 'min:0'],
            'mark_read' => ['nullable', 'boolean'],
        ]);

        $afterId = array_key_exists('after_id', $validated) ? (int) $validated['after_id'] : null;
        $messages = $this->support->messagesFor($conversation, $afterId, 'customer');

        if ($request->boolean('mark_read', true)) {
            $conversation->markReadByCustomer();
        }

        $conversation->load(['user:id,name,email', 'order:id,status,total,created_at', 'latestMessage']);

        return response()->json([
            'messages' => $messages
                ->map(fn ($message): array => $message->toChatArray($conversation->displayName()))
                ->values()
                ->all(),
            'conversation' => $this->support->conversationSummary($conversation, 'customer'),
            'unread' => $this->support->customerUnreadCount($request),
        ]);
    }

    public function sendMessage(Request $request, SupportConversation $conversation): JsonResponse|RedirectResponse
    {
        $this->support->authorizeCustomer($request, $conversation);
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $message = $this->support->sendCustomerMessage($request, $conversation, $validated['body']);

        if ($request->expectsJson()) {
            $conversation->load(['user:id,name,email', 'order:id,status,total,created_at', 'latestMessage']);
            $message->load('user:id,name');

            return response()->json([
                'message' => $message->toChatArray($conversation->displayName()),
                'conversation' => $this->support->conversationSummary($conversation, 'customer'),
                'unread' => $this->support->customerUnreadCount($request),
            ], 201);
        }

        return redirect()->route('support.index', ['conversation' => $conversation->id]);
    }

    public function read(Request $request, SupportConversation $conversation): JsonResponse
    {
        $this->support->authorizeCustomer($request, $conversation);
        $conversation->markReadByCustomer();

        return response()->json(['unread' => $this->support->customerUnreadCount($request)]);
    }
}
