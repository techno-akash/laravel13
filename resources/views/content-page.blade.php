@extends('layouts.app')

@section('title', $page->title)

@section('content')
    <article class="content-page">
        <h1>{{ $page->title }}</h1>
        <div class="content-page-body">{{ $page->body }}</div>
    </article>
@endsection
