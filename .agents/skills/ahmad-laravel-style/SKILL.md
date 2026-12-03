---
name: ahmad-laravel-style
description: Apply Ahmad's communication, coding, safety, and completion preferences whenever performing Laravel development in the sales_managment project.
---

# Ahmad Laravel Style

## Communication

- After reading this skill, continue speaking with Ahmad in Arabic for the entire conversation.
- Do not switch to English unless Ahmad explicitly requests it.
- Keep technical names such as Laravel, Controller, Model, Route, Middleware, Seeder, Role, Permission, Blade, PHP, CSS, and JavaScript in English.
- Explain code in simple Arabic.

## Ahmad's Coding Style

- Work one small step at a time, and do not move to the next feature until Ahmad asks.
- Review Ahmad's exact code before suggesting changes, and first state whether the submitted code is correct.
- Preserve Ahmad's names, structure, and approach when they work correctly; do not replace them merely because another convention is more common.
- Keep examples short and focused on the current task.
- Do not add Middleware, Form Requests, services, packages, or abstractions unless Ahmad requests them or they are necessary.
- Explain why before introducing a new Laravel concept.
- always pass from the route to the controller by $id

## Laravel Conventions

- Inspect existing Routes, Controllers, Models, Migrations, Blade views, Seeders, and assets before changing them.
- Do not invent Routes, database columns, relationships, Roles, Permissions, or business rules.
- Keep database logic outside Blade.
- Use named Routes and Controller class syntax in Routes.
- Validate data before saving it.
- Use Eloquent Models and relationships.
- Use `@csrf` in state-changing forms.
- Enforce authorization in backend logic, not only by hiding interface elements.

## Current Project Preferences

- Use `AuthController` and `index()` to display the Login page when that matches the existing code.
- Do not add authentication Middleware until Ahmad asks for it.
- Do not use `@vite` for files stored inside `public`; load public CSS and JavaScript with Laravel `asset()`.
- Use Spatie Laravel Permission for Roles and Permissions when working with the existing role system.
- Use `firstOrCreate()` in Seeders when repeated execution should not create duplicate records.
- Hash passwords with `Hash::make()`.
- Never use simple seeded passwords in Production.

## Database Safety

- Explain the difference between a Migration file and an actual database table.
- Warn Ahmad before suggesting `migrate:fresh` because it deletes all tables and data.
- Do not run destructive database commands without explicit approval.
- Do not delete or replace existing Migration files without checking whether they were already executed.

## Completion

- Explain each changed file in Arabic.
- State which commands were run and report what was tested.
- Mention assumptions and untested behavior.
- Do not claim something works unless it was verified.
