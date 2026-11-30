@extends('layouts.app')

@section('title', 'My Notes')

@section('vite')
    @vite(['resources/js/home.js'])
@endsection

@section('navbar')
    <button id="logoutButton" type="button" class="btn btn-gc-outline rounded-pill px-3 px-md-4 py-2 fw-semibold">
        Sign out
    </button>
@endsection

@section('content')
<main class="container py-5">
    <div class="mx-auto" style="max-width: 760px;">
        <header class="mb-4">
            <h1 class="fw-bold">My Notes</h1>
            <p class="text-secondary mb-0">Signed in as <span id="currentUser">Loading...</span></p>
        </header>

        <div id="appMessage" class="alert d-none" role="status" aria-live="polite"></div>

        <form id="noteForm" class="card bg-dark border-secondary p-3 mb-4">
            <div class="mb-3">
                <label for="noteTitle" class="form-label visually-hidden">Title</label>
                <input id="noteTitle" name="title" class="form-control note-title" maxlength="255"
                       placeholder="Title" required>
            </div>
            <div class="mb-3">
                <label for="noteContent" class="form-label visually-hidden">Content</label>
                <textarea id="noteContent" name="content" class="form-control note-content" rows="4"
                          placeholder="Content" required></textarea>
            </div>
            <button type="submit" class="btn btn-gc-primary fw-bold">Add note</button>
        </form>

        <section id="notesList" class="d-grid gap-3" aria-live="polite"></section>
    </div>
</main>
@endsection
