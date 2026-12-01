# NoteApp

NoteApp is a web application for creating and managing personal notes. This
document describes the frontend pages and workflows that are implemented in
the current project.

## Technology

- PHP 8.3 or later
- Laravel Framework 13.43.0
- Laravel Sanctum 4.5.0 for bearer-token authentication
- Blade templates and vanilla JavaScript (`fetch` API)
- Bootstrap 5.3.8 and Sass 1.108.2 for styling
- Vite 7.3.8 for frontend asset builds

## Completed frontend pages

### Sign in — `/login`

Users can enter an email address and password and submit the sign-in form.
Successful authentication stores the returned bearer token and user data in
browser `localStorage`, then redirects to the notes page. Failed requests show
an error message. The page links to account registration.

### Create account — `/register`

The registration form collects a full name, email address, password, and
password confirmation. On successful registration, the returned token and
user data are stored in `localStorage` and the user is redirected to the notes
page. Validation or registration errors are displayed on the page. A link
returns existing users to sign in.

### Notes — `/home`

The notes page displays the signed-in user's name and email, a form for a note
title and content, and the user's notes. It supports:

- Creating a note and refreshing the displayed list.
- Editing a note inline, saving changes, or cancelling an edit.
- Deleting a note.
- Showing an empty state when the user has no notes.
- Displaying success and error alerts; these alerts automatically disappear
  after three seconds.
- Signing out, which revokes the current token and returns the user to
  `/login`.

The root path `/` redirects to `/home`. The notes page requires a stored token;
if a protected API request returns `401`, the token and cached user data are
cleared and the browser returns to sign in.

## User workflow

1. A new user opens `/register` and submits their details. Existing users open
   `/login` and submit their credentials.
2. The app receives a Sanctum bearer token, saves it in `localStorage`, and
   redirects to `/home`.
3. The notes page uses the token to load the current user and their notes.
4. The user can create, edit, or delete notes. Changes are sent to the API and
   the list is reloaded to reflect the result.
5. The user selects **Sign out** to revoke the token and clear local
   authentication data.

## Scope limitations

- The interface currently covers registration, sign-in, and basic personal
  note CRUD only. Password reset, email verification, profile management,
  search, categories, attachments, and pagination are not implemented.
- There is no frontend dashboard for container status, Redis/cache activity,
  or crash/recovery demonstrations.
- Docker Compose orchestration and application-level Redis cache integration
  are not included in the current implementation.
- The local example configuration uses SQLite. The backend also has database
  configuration for other drivers, but deployment configuration is outside
  this frontend scope.
