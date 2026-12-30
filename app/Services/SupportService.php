<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SupportConversation;
use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupportService
{
    public const GUEST_SESSION_KEY = 'support_conversations';

    /**
     * @return array{conversations: array<int, array<string, mixed>>, active_id: int|null, active: array<string, mixed>|null, orders: array<int, array<string, mixed>>, unread: int}
     */
    public function bootstrap(Request $request, ?int $preferredId = null): array
    {
        $orders = $this->accessibleOrders($request);
        $query = $this->conversationQuery($request);

        if ($request->user() === null && $this->guestConversationIds($request) === []) {
            return [
                'conversations' => [],
                'active_id' => null,
                'active' => null,
                'orders' => $this->serializeOrders($orders),
                'unread' => 0,
            ];
        }

        $conversations = (clone $query)
            ->with(['latestMessage', 'order:id,status,total,created_at', 'user:id,name,email'])
            ->withCount(['messages as unread_count' => fn (Builder $messages): Builder => $messages
                ->where('sender', SupportMessage::SENDER_ADMIN)
                ->whereNull('read_at')])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $active = null;

        if ($preferredId !== null) {
            $active = (clone $query)
                ->with(['latestMessage', 'order:id,status,total,created_at', 'user:id,name,email'])
                ->withCount(['messages as unread_count' => fn (Builder $messages): Builder => $messages
                    ->where('sender', SupportMessage::SENDER_ADMIN)
                    ->whereNull('read_at')])
                ->find($preferredId);
        }

        $active ??= $conversations->first(fn (SupportConversation $conversation): bool => ! $conversation->isClosed())
            ?? $conversations->first();

        $activeMessages = $active
            ? $this->messagesFor($active, null, 'customer')
            : collect();

        return [
            'conversations' => $conversations->map(fn (SupportConversation $conversation): array => $this->conversationSummary($conversation, 'customer'))->values()->all(),
            'active_id' => $active?->id,
            'active' => $active ? $this->conversationDetail($active, $activeMessages, 'customer') : null,
            'orders' => $this->serializeOrders($orders),
            'unread' => $this->customerUnreadCount($request),
        ];
    }

    public function customerUnreadCount(Request $request): int
    {
        return SupportMessage::query()
            ->where('sender', SupportMessage::SENDER_ADMIN)
            ->whereNull('read_at')
            ->whereIn('support_conversation_id', $this->conversationQuery($request)->select('id'))
            ->count();
    }

    public function adminUnreadCount(): int
    {
        return SupportMessage::query()
            ->where('sender', SupportMessage::SENDER_CUSTOMER)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * @return Builder<SupportConversation>
     */
    public function conversationQuery(Request $request): Builder
    {
        $user = $request->user();
        $guestIds = $this->guestConversationIds($request);

        return SupportConversation::query()->where(function (Builder $query) use ($user, $guestIds): void {
            if ($user !== null) {
                $query->where('user_id', $user->id);
            }

            if ($guestIds !== []) {
                $query->orWhereIn('id', $guestIds);
            }

            if ($user === null && $guestIds === []) {
                $query->whereRaw('1 = 0');
            }
        });
    }

    /**
     * @return array<int, int>
     */
    public function guestConversationIds(Request $request): array
    {
        return array_values(array_map('intval', (array) $request->session()->get(self::GUEST_SESSION_KEY, [])));
    }

    public function authorizeCustomer(Request $request, SupportConversation $conversation): void
    {
        abort_unless(
            $conversation->isAccessibleByCustomer($request->user(), $this->guestConversationIds($request)),
            403,
        );
    }

    /**
     * @return Collection<int, Order>
     */
    public function accessibleOrders(Request $request): Collection
    {
        $user = $request->user();

        if ($user !== null) {
            return $user->orders()
                ->latest()
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'status', 'total', 'created_at']);
        }

        $guestOrderIds = array_values(array_map('intval', (array) $request->session()->get('guest_orders', [])));

        if ($guestOrderIds === []) {
            return new Collection;
        }

        return Order::query()
            ->whereIn('id', $guestOrderIds)
            ->latest()
            ->orderByDesc('id')
            ->get(['id', 'status', 'total', 'created_at']);
    }

    /**
     * @param  array{topic: string, order_id?: int|string|null, message?: string|null, guest_name?: string|null, guest_email?: string|null}  $data
     * @return array{conversation: SupportConversation, message: SupportMessage}
     *
     * @throws ValidationException
     */
    public function createConversation(Request $request, array $data): array
    {
        $user = $request->user();
        $order = $this->resolveAccessibleOrder($request, $data['order_id'] ?? null);

        $guestName = $user === null ? ($data['guest_name'] ?? null) : null;
        $guestEmail = $user === null ? ($data['guest_email'] ?? null) : null;
        $body = trim((string) ($data['message'] ?? ''));

        if ($body === '') {
            $context = $order ? ' about Order #'.$order->id : '';
            $body = 'Hi, I need help with: '.(SupportConversation::TOPICS[$data['topic']] ?? 'Something else').$context.'.';
        }

        $result = DB::transaction(function () use ($request, $data, $user, $order, $guestName, $guestEmail, $body): array {
            $conversation = SupportConversation::create([
                'user_id' => $user?->id,
                'order_id' => $order?->id,
                'guest_name' => $guestName,
                'guest_email' => $guestEmail,
                'topic' => $data['topic'],
                'status' => SupportConversation::STATUS_OPEN,
                'last_message_at' => now(),
            ]);

            $message = $conversation->messages()->create([
                'user_id' => $user?->id,
                'sender' => SupportMessage::SENDER_CUSTOMER,
                'body' => $body,
            ]);

            $conversation->forceFill(['last_message_at' => $message->created_at])->save();

            return compact('conversation', 'message');
        });

        if ($user === null) {
            $this->rememberGuestConversation($request, $result['conversation']);
        }

        $result['conversation']->load(['user:id,name,email', 'order:id,status,total,created_at', 'latestMessage']);

        return $result;
    }

    /**
     * @throws ValidationException
     */
    public function sendCustomerMessage(Request $request, SupportConversation $conversation, string $body): SupportMessage
    {
        if ($conversation->isClosed()) {
            throw ValidationException::withMessages([
                'body' => 'This conversation is closed. Please start a new conversation for more help.',
            ]);
        }

        return $this->storeMessage($conversation, SupportMessage::SENDER_CUSTOMER, $request->user()?->id, $body);
    }

    /**
     * @throws ValidationException
     */
    public function sendAdminMessage(Request $request, SupportConversation $conversation, string $body): SupportMessage
    {
        if ($conversation->isClosed()) {
            throw ValidationException::withMessages([
                'body' => 'This conversation is closed. Reopen it to reply.',
            ]);
        }

        return $this->storeMessage($conversation, SupportMessage::SENDER_ADMIN, $request->user()?->id, $body);
    }

    /**
     * @return Collection<int, SupportMessage>
     */
    public function messagesFor(SupportConversation $conversation, ?int $afterId = null, string $audience = 'customer'): Collection
    {
        $query = $conversation->messages()->with('user:id,name');

        if ($afterId !== null) {
            return $query->where('id', '>', $afterId)->orderBy('id')->limit(200)->get();
        }

        return $query->reorder('id', 'desc')->limit(200)->get()->reverse()->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function conversationSummary(SupportConversation $conversation, string $audience = 'customer'): array
    {
        $unread = $conversation->unread_count;

        if ($unread === null) {
            $unread = $audience === 'admin'
                ? $conversation->unreadCountForAdmin()
                : $conversation->unreadCountForCustomer();
        }

        return [
            'id' => $conversation->id,
            'topic' => $conversation->topic,
            'topic_label' => $conversation->topicLabel(),
            'status' => $conversation->status,
            'status_label' => $conversation->statusLabel(),
            'is_closed' => $conversation->isClosed(),
            'order_id' => $conversation->order_id,
            'order_label' => $conversation->orderLabel(),
            'customer_name' => $conversation->displayName(),
            'customer_email' => $conversation->displayEmail(),
            'preview' => $conversation->preview(),
            'last_message_at' => $conversation->last_message_at?->toIso8601String(),
            'last_message_label' => $conversation->last_message_at?->diffForHumans(),
            'unread' => (int) $unread,
        ];
    }

    /**
     * @param  Collection<int, SupportMessage>  $messages
     * @return array<string, mixed>
     */
    public function conversationDetail(SupportConversation $conversation, Collection $messages, string $audience = 'customer'): array
    {
        $customerName = $conversation->displayName();

        return $this->conversationSummary($conversation, $audience) + [
            'messages' => $messages->map(fn (SupportMessage $message): array => $message->toChatArray($customerName))->values()->all(),
            'can_reply' => ! $conversation->isClosed(),
        ];
    }

    /**
     * @param  array{status?: string|null, q?: string|null}  $filters
     * @return Builder<SupportConversation>
     */
    public function adminConversations(array $filters = []): Builder
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? null;

        return SupportConversation::query()
            ->with(['latestMessage', 'user:id,name,email', 'order:id,status,total,created_at'])
            ->withCount(['messages as unread_count' => fn (Builder $messages): Builder => $messages
                ->where('sender', SupportMessage::SENDER_CUSTOMER)
                ->whereNull('read_at')])
            ->when(in_array($status, SupportConversation::STATUSES, true), fn (Builder $query): Builder => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                if (ctype_digit($search)) {
                    $query->where('id', (int) $search);

                    return;
                }

                $like = '%'.$search.'%';

                $query->where(fn (Builder $matches): Builder => $matches
                    ->whereLike('guest_name', $like)
                    ->orWhereLike('guest_email', $like)
                    ->orWhereHas('user', fn (Builder $user): Builder => $user->whereLike('name', $like)->orWhereLike('email', $like))
                    ->orWhereHas('order', fn (Builder $order): Builder => $order->whereLike('name', $like)->orWhereLike('email', $like)));
            })
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');
    }

    public function markReadByCustomer(SupportConversation $conversation): void
    {
        $conversation->markReadByCustomer();
    }

    public function markReadByAdmin(SupportConversation $conversation): void
    {
        $conversation->markReadByAdmin();
    }

    /**
     * @param  array<int, int|string>  $guestIds
     */
    public function canUseOrder(?User $user, array $guestIds, Order $order): bool
    {
        if ($user !== null) {
            return $order->user_id === $user->id;
        }

        return $order->user_id === null
            && in_array($order->id, array_map('intval', $guestIds), true);
    }

    /**
     * @throws ValidationException
     */
    private function resolveAccessibleOrder(Request $request, int|string|null $orderId): ?Order
    {
        if ($orderId === null || $orderId === '') {
            return null;
        }

        $order = Order::query()->find((int) $orderId);
        $guestOrderIds = (array) $request->session()->get('guest_orders', []);

        if (! $order || ! $this->canUseOrder($request->user(), $guestOrderIds, $order)) {
            throw ValidationException::withMessages([
                'order_id' => 'Please choose one of your orders.',
            ]);
        }

        return $order;
    }

    private function storeMessage(SupportConversation $conversation, string $sender, ?int $userId, string $body): SupportMessage
    {
        $body = trim($body);

        return DB::transaction(function () use ($conversation, $sender, $userId, $body): SupportMessage {
            $message = $conversation->messages()->create([
                'user_id' => $userId,
                'sender' => $sender,
                'body' => $body,
            ]);

            $conversation->forceFill(['last_message_at' => $message->created_at])->save();

            return $message;
        });
    }

    private function rememberGuestConversation(Request $request, SupportConversation $conversation): void
    {
        $ids = $this->guestConversationIds($request);
        $ids[] = $conversation->id;
        $request->session()->put(self::GUEST_SESSION_KEY, array_values(array_unique($ids)));
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array<int, array{id: int, label: string}>
     */
    private function serializeOrders(Collection $orders): array
    {
        return $orders->map(fn (Order $order): array => [
            'id' => $order->id,
            'label' => 'Order #'.$order->id.' · '.$order->statusLabel().' · $'.number_format((float) $order->total, 2),
        ])->values()->all();
    }
}
