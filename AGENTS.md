# LinkLaci: notes for coding agents

- Build brief: phases 1-5 (see README). Laravel 13 + Inertia 3 (Vue) + Tailwind 4. UI copy is Bahasa Indonesia.
- Local PHP: Herd's PHP 8.4 (`~/.config/herd/bin/php84`); Composer platform is pinned to PHP 8.3 for the Docker image.
- Run `php artisan test` (SQLite in memory). Postgres-only code paths (pg_trgm) are guarded by `DB::getDriverName()`.
- Every user-owned model uses `BelongsToUser`. Code that runs without a signed-in user over HTTP (e.g. the maintenance
  route) must call `withoutGlobalScope(Model::OWNER_SCOPE)` explicitly, or it will see no rows.
- Never store images or files on disk (Render's filesystem is ephemeral). No queue workers: `QUEUE_CONNECTION=sync`.
