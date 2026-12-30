@extends('layouts.app')

@section('title', 'Help & support')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'Help & support'],
    ]" />

    <div class="support-page-shell">
        <div class="support-page-intro">
            <span class="support-intro-badge">Customer care</span>
            <h1>Help &amp; support</h1>
            <p>Chat with our team about an order, return, product or payment. Choose a topic and we will pick up the
                conversation here.</p>
        </div>

        @include('partials.support-widget', ['supportInline' => true, 'supportState' => $supportState])
    </div>
@endsection
