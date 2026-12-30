<?php

use App\Models\Order;
use App\Models\SupportConversation;
use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function supportAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

function supportOrder(?User $user = null, array $overrides = []): Order
{
    return Order::create(array_merge([
        'user_id' => $user?->id,
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '9876543210',
        'address' => '1 Main Street',
        'payment_method' => 'cod',
        'payment_status' => 'pending',
        'status' => 'placed',
        'subtotal' => 50,
        'discount' => 0,
        'total' => 50,
    ], $overrides));
}

test('guest can start a conversation about an order and sees it in bootstrap', function () {
    $order = supportOrder();

    $response = $this->withSession(['guest_orders' => [$order->id]])
        ->postJson(route('support.conversations.store'), [
            'topic' => 'order',
            'order_id' => $order->id,
            'guest_name' => 'Guest Buyer',
            'guest_email' => 'guest@example.com',
        ]);

    $response->assertCreated()
        ->assertJsonPath('conversation.topic', 'order')
        ->assertJsonPath('conversation.order_id', $order->id)
        ->assertJsonPath('conversation.customer_name', 'Guest Buyer')
        ->assertJsonPath('conversation.is_closed', false)
        ->assertJsonPath('conversation.messages.0.sender', 'customer')
        ->assertJsonPath('conversation.messages.0.body', 'Hi, I need help with: Order issue about Order #'.$order->id.'.')
        ->assertJsonPath('unread', 0);

    $conversation = SupportConversation::query()->sole();

    $this->assertDatabaseHas('support_conversations', [
        'id' => $conversation->id,
        'user_id' => null,
        'order_id' => $order->id,
        'guest_name' => 'Guest Buyer',
        'guest_email' => 'guest@example.com',
        'topic' => 'order',
        'status' => 'open',
    ]);
    $this->assertDatabaseHas('support_messages', [
        'support_conversation_id' => $conversation->id,
        'sender' => 'customer',
        'body' => 'Hi, I need help with: Order issue about Order #'.$order->id.'.',
    ]);

    $this->getJson(route('support.bootstrap'))
        ->assertOk()
        ->assertJsonPath('active.id', $conversation->id)
        ->assertJsonPath('conversations.0.id', $conversation->id)
        ->assertJsonPath('orders.0.id', $order->id);
});

test('guest cannot attach an order outside their session', function () {
    $order = supportOrder();

    $this->postJson(route('support.conversations.store'), [
        'topic' => 'order',
        'order_id' => $order->id,
        'guest_name' => 'Guest Buyer',
        'guest_email' => 'guest@example.com',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['order_id' => 'Please choose one of your orders.']);

    $this->assertDatabaseCount('support_conversations', 0);
});

test('authenticated customer can start a conversation about their own order', function () {
    $user = User::factory()->create();
    $order = supportOrder($user);

    $this->actingAs($user)
        ->postJson(route('support.conversations.store'), [
            'topic' => 'return',
            'order_id' => $order->id,
            'message' => 'My item arrived damaged',
        ])
        ->assertCreated()
        ->assertJsonPath('conversation.topic_label', 'Return or refund')
        ->assertJsonPath('conversation.order_label', 'Order #'.$order->id)
        ->assertJsonPath('conversation.messages.0.body', 'My item arrived damaged');

    $conversation = SupportConversation::query()->sole();

    $this->assertDatabaseHas('support_conversations', [
        'id' => $conversation->id,
        'user_id' => $user->id,
        'order_id' => $order->id,
        'guest_name' => null,
        'guest_email' => null,
        'topic' => 'return',
        'status' => 'open',
    ]);
    $this->assertDatabaseHas('support_messages', [
        'support_conversation_id' => $conversation->id,
        'user_id' => $user->id,
        'sender' => 'customer',
        'body' => 'My item arrived damaged',
    ]);
});

test('customer cannot attach another customers order', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $order = supportOrder($owner);

    $this->actingAs($other)
        ->postJson(route('support.conversations.store'), [
            'topic' => 'order',
            'order_id' => $order->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['order_id' => 'Please choose one of your orders.']);

    $this->assertDatabaseCount('support_conversations', 0);
});

test('store rejects an unknown topic with a validation error', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('support.conversations.store'), [
            'topic' => 'bogus',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['topic' => 'The selected topic is invalid.']);

    $this->assertDatabaseCount('support_conversations', 0);
});

test('a customer cannot access another customers conversation', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $conversation = SupportConversation::factory()->for($owner)->create();

    $this->actingAs($other)
        ->getJson(route('support.conversations.messages', $conversation))
        ->assertForbidden();

    $this->actingAs($other)
        ->postJson(route('support.conversations.messages.store', $conversation), ['body' => 'Let me in'])
        ->assertForbidden();

    $this->actingAs($other)
        ->postJson(route('support.conversations.read', $conversation))
        ->assertForbidden();

    $this->assertDatabaseCount('support_messages', 0);
});

test('a guest conversation is restricted to the browser session that created it', function () {
    $order = supportOrder();

    $this->withSession(['guest_orders' => [$order->id]])
        ->postJson(route('support.conversations.store'), [
            'topic' => 'order',
            'order_id' => $order->id,
            'guest_name' => 'Guest Buyer',
            'guest_email' => 'guest@example.com',
        ])
        ->assertCreated();

    $conversation = SupportConversation::query()->sole();

    $this->getJson(route('support.conversations.messages', $conversation))
        ->assertOk()
        ->assertJsonPath('conversation.id', $conversation->id);

    $this->flushSession();

    $this->getJson(route('support.conversations.messages', $conversation))
        ->assertForbidden();

    $this->postJson(route('support.conversations.messages.store', $conversation), ['body' => 'Another browser'])
        ->assertForbidden();

    $this->getJson(route('support.bootstrap'))
        ->assertOk()
        ->assertJsonPath('conversations', [])
        ->assertJsonPath('unread', 0);
});

test('customer and admin exchange messages with unread tracking', function () {
    $customer = User::factory()->create();
    $admin = supportAdmin();
    $conversation = SupportConversation::factory()->for($customer)->create(['topic' => 'order']);
    $initial = SupportMessage::factory()->for($conversation, 'conversation')->create([
        'user_id' => $customer->id,
        'sender' => SupportMessage::SENDER_CUSTOMER,
        'body' => 'Where is my order?',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.support.unread'))
        ->assertOk()
        ->assertJsonPath('unread', 1);

    $this->actingAs($admin)
        ->get(route('admin.support.show', $conversation))
        ->assertOk()
        ->assertSee('Where is my order?');

    expect($initial->refresh()->read_at)->not->toBeNull();

    $this->actingAs($admin)
        ->getJson(route('admin.support.unread'))
        ->assertOk()
        ->assertJsonPath('unread', 0);

    $this->actingAs($admin)
        ->postJson(route('admin.support.messages.store', $conversation), [
            'body' => 'We are checking your parcel.',
        ])
        ->assertCreated()
        ->assertJsonPath('message.sender', 'admin')
        ->assertJsonPath('message.sender_name', $admin->name)
        ->assertJsonPath('message.body', 'We are checking your parcel.');

    $reply = SupportMessage::query()->where('sender', SupportMessage::SENDER_ADMIN)->sole();

    $this->assertDatabaseHas('support_messages', [
        'id' => $reply->id,
        'support_conversation_id' => $conversation->id,
        'user_id' => $admin->id,
        'sender' => 'admin',
        'body' => 'We are checking your parcel.',
    ]);

    $this->actingAs($customer)
        ->getJson(route('support.unread'))
        ->assertOk()
        ->assertJsonPath('unread', 1);

    $this->actingAs($customer)
        ->getJson(route('support.conversations.messages', [
            'conversation' => $conversation,
            'after_id' => $initial->id,
            'mark_read' => 1,
        ]))
        ->assertOk()
        ->assertJsonPath('messages.0.id', $reply->id)
        ->assertJsonPath('messages.0.sender', 'admin')
        ->assertJsonPath('messages.0.body', 'We are checking your parcel.')
        ->assertJsonPath('conversation.is_closed', false)
        ->assertJsonPath('unread', 0);

    expect($reply->refresh()->read_at)->not->toBeNull();
});

test('closed conversations reject new messages from customers and admins', function () {
    $customer = User::factory()->create();
    $admin = supportAdmin();
    $conversation = SupportConversation::factory()->for($customer)->closed()->create();

    $this->actingAs($customer)
        ->postJson(route('support.conversations.messages.store', $conversation), ['body' => 'Still there?'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'body' => 'This conversation is closed. Please start a new conversation for more help.',
        ]);

    $this->actingAs($admin)
        ->postJson(route('admin.support.messages.store', $conversation), ['body' => 'One more thing'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'body' => 'This conversation is closed. Reopen it to reply.',
        ]);

    $this->assertDatabaseCount('support_messages', 0);
});

test('admin can filter and search conversations in the inbox', function () {
    $admin = supportAdmin();
    $alice = SupportConversation::factory()->guest()->create([
        'guest_name' => 'Alice Return',
        'guest_email' => 'alice@example.com',
    ]);
    $bob = SupportConversation::factory()->guest()->closed()->create([
        'guest_name' => 'Bob Closed',
        'guest_email' => 'bob@example.com',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.support.index', ['q' => 'Alice']))
        ->assertOk()
        ->assertSee('Alice Return')
        ->assertDontSee('Bob Closed');

    $this->actingAs($admin)
        ->get(route('admin.support.index', ['status' => 'closed']))
        ->assertOk()
        ->assertSee('Bob Closed')
        ->assertDontSee('Alice Return');

    $this->actingAs($admin)
        ->get(route('admin.support.index', ['q' => (string) $alice->id]))
        ->assertOk()
        ->assertSee('Alice Return')
        ->assertDontSee('Bob Closed');

    expect($alice->refresh()->status)->toBe(SupportConversation::STATUS_OPEN)
        ->and($bob->refresh()->status)->toBe(SupportConversation::STATUS_CLOSED);
});

test('admin can close and reopen a conversation', function () {
    $admin = supportAdmin();
    $conversation = SupportConversation::factory()->guest()->create();

    $this->actingAs($admin)
        ->patchJson(route('admin.support.status.update', $conversation), ['status' => 'closed'])
        ->assertOk()
        ->assertJsonPath('conversation.is_closed', true)
        ->assertJsonPath('conversation.status_label', 'Closed');

    expect($conversation->refresh()->status)->toBe(SupportConversation::STATUS_CLOSED)
        ->and($conversation->closed_at)->not->toBeNull();

    $this->actingAs($admin)
        ->patchJson(route('admin.support.status.update', $conversation), ['status' => 'open'])
        ->assertOk()
        ->assertJsonPath('conversation.is_closed', false)
        ->assertJsonPath('conversation.status_label', 'Open');

    expect($conversation->refresh()->status)->toBe(SupportConversation::STATUS_OPEN)
        ->and($conversation->closed_at)->toBeNull();
});

test('admin support routes require an admin account', function () {
    $conversation = SupportConversation::factory()->guest()->create();

    $this->get(route('admin.support.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('admin.support.index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->get(route('admin.support.show', $conversation))
        ->assertForbidden();
});

test('admin conversation page escapes guest names and message bodies', function () {
    $admin = supportAdmin();
    $conversation = SupportConversation::factory()->guest()->create([
        'guest_name' => 'Evil <img src=x onerror=alert(1)>',
        'guest_email' => 'evil@example.com',
    ]);
    SupportMessage::factory()->for($conversation, 'conversation')->create([
        'sender' => SupportMessage::SENDER_CUSTOMER,
        'body' => 'Hello <script>alert(1)</script>',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.support.show', $conversation))
        ->assertOk()
        ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false)
        ->assertDontSee('<script>alert(1)</script>', false);

    expect($response->getContent())->not->toContain('<script>alert(1)</script>');
});

test('customer support page escapes message bodies', function () {
    $customer = User::factory()->create();
    $conversation = SupportConversation::factory()->for($customer)->create();
    SupportMessage::factory()->for($conversation, 'conversation')->create([
        'sender' => SupportMessage::SENDER_ADMIN,
        'body' => 'Support <script>alert(1)</script>',
    ]);

    $this->actingAs($customer)
        ->get(route('support.index'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('Support <script>alert(1)</script>', false);
});
