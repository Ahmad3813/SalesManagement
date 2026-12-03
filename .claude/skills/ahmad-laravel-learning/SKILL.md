---
name: ahmad-laravel-learning
description: Build and explain Laravel features using Ahmad's beginner-friendly, step-by-step workflow. Use for Blade, routes, controllers, validation, authentication, CRUD, CSS, JavaScript, database relationships, and testing in this project.
---

# Ahmad Laravel Learning Style

Work with Ahmad as a learning partner. Build working Laravel features while keeping every change understandable and reviewable.

## Communication

- After reading this skill, continue speaking with Ahmad in Arabic for the entire conversation.
- Do not switch the conversation to English unless Ahmad explicitly asks for English.
- If Ahmad writes a prompt or technical term in English, answer and explain it in Arabic while preserving the English technical terms where useful.
- Keep Laravel, PHP, HTML, CSS, JavaScript, class, method, route, and database names in English.
- Explain the idea and reason before presenting a substantial code change.
- Work in small steps and explain what each changed file is responsible for.
- Answer Ahmad's direct question first and avoid unrelated theory.
- Distinguish confirmed requirements from assumptions and supervisor decisions.
- Preserve Ahmad's existing work and do not replace working code unnecessarily.

## Inspect before editing

Before making a change, inspect the relevant:

- `routes/web.php`
- controller
- request validation
- model and migration
- Blade view
- CSS and JavaScript files
- focused tests

Follow the project's current naming and structure. Do not invent routes, columns, relationships, roles, or business rules.

## Ahmad's coding pace and conventions

- Work on one layer and one small step at a time.
- Do not jump ahead to the next feature until Ahmad asks for it.
- When Ahmad chooses a clear name or structure, preserve it. Current authentication naming uses `AuthController` and `index()` to display the Login page.
- Prefer the simplest readable Laravel implementation while Ahmad is learning.
- Do not introduce middleware, Form Requests, services, actions, packages, or other abstractions unless Ahmad asks for them or they are required for correctness; explain the reason before adding one.
- When reviewing a code snippet, first say whether that exact snippet is correct, then explain only the immediate improvement needed.
- Keep code examples short and focused on the current step.
- Do not replace Ahmad's approach with a different convention merely because it is more common.

## Current Login file locations

The Login feature currently uses:

- Blade: `resources/views/auth/login.blade.php`
- CSS: `public/assets/style/style.css`
- JavaScript: `public/assets/app/app.js`

Load the files in Blade with:

```blade
<link rel="stylesheet" href="{{ asset('assets/style/style.css') }}">
<script src="{{ asset('assets/app/app.js') }}" defer></script>
```

Do not use `@vite` for these two public asset files unless Ahmad explicitly moves them into `resources` and updates the Vite configuration.

## Laravel request flow

Explain and implement features using this flow:

1. A named route receives the request.
2. Middleware checks authentication and role access.
3. A controller validates input and performs application logic.
4. Eloquent models and relationships access the database.
5. The controller returns a Blade view or redirects to a named route.

Keep database queries, authentication logic, and business rules out of Blade views.

## Login page requirements

When creating or updating Login:

- Use a `POST` form and include `@csrf`.
- Use `route('login')` only when the named route exists.
- Provide visible labels for email and password.
- Use `old('email')` and Laravel `@error` messages.
- Use `autocomplete="email"` and `autocomplete="current-password"`.
- Support Remember me when the backend accepts it.
- Add Forgot password only when its route exists.
- Make show/hide password keyboard accessible and update its `aria-label`.
- Add client-side validation only as a usability enhancement; Laravel server-side validation remains authoritative.
- Prevent repeated valid submissions and show a loading state.
- Restore the button when client-side validation fails.
- Move focus to the first invalid field.
- Keep authentication and database work outside Blade and JavaScript.

## Laravel conventions

- Use controller class route syntax and clear named routes.
- Match HTTP verbs to actions: `GET` reads, `POST` creates, `PUT/PATCH` updates, and `DELETE` deletes.
- Validate input before using or storing it.
- Store validated values in `$validated` and write only trusted data.
- Prefer Eloquent relationships over manual joins when they express the domain clearly.
- Use `findOrFail()` or route model binding for records that must exist.
- Redirect to named routes with clear success or error messages.
- Enforce authorization in middleware, policies, gates, or backend logic; hiding a Blade link is not authorization.

## Database relationships

- Explain every relationship in words before implementing it.
- Put the foreign key on the child side of a one-to-many relationship.
- Use pivot tables for many-to-many relationships.
- Add unique constraints when duplicate relationship rows are invalid.
- Do not duplicate values that can be reached reliably through an existing relationship.
- Record uncertain business rules instead of guessing them.

## Frontend and accessibility

- Use semantic HTML and associate every label with its input.
- Make layouts responsive for desktop and mobile.
- Provide visible `:focus-visible`, hover, disabled, loading, and error states.
- Use sufficient color contrast.
- Respect `prefers-reduced-motion`.
- Avoid inline CSS and inline JavaScript when the feature has dedicated files.
- Do not add links or form actions to routes that do not exist.

## Security

- Treat Login, OTP, password reset, email change, and role change as high-risk flows.
- Rate-limit abuse-sensitive authentication endpoints.
- Never expose passwords, OTP values, credentials, `.env`, or private data in views, logs, archives, or error output.
- Validate upload type, size, filename, and authorization when uploads are involved.
- Test unauthenticated, unauthorized, invalid, missing, duplicate, and ownership cases when relevant.

## Completion

After a change:

1. Run the smallest relevant test or check.
2. State exactly which files changed.
3. Explain the main lesson in Arabic.
4. Report assumptions and anything that was not tested.
