# LinkLaci: notes for coding agents

- Build brief: phases 1-5 (see README). Laravel 13 + Inertia 3 (Vue) + Tailwind 4. UI copy is Bahasa Indonesia.
- Local PHP: PHP 8.3 at `~/.config/herd/bin/php83` (run as `php83`), matching the Docker image's PHP 8.3. It is the official
  windows.php.net build placed in Herd's folder by hand, not installed through Herd. Composer platform is pinned to 8.3.0.
- Run `php artisan test` (SQLite in memory). Postgres-only code paths (pg_trgm) are guarded by `DB::getDriverName()`.
- Every user-owned model uses `BelongsToUser`. Code that runs without a signed-in user over HTTP (e.g. the maintenance
  route) must call `withoutGlobalScope(Model::OWNER_SCOPE)` explicitly, or it will see no rows.
- Never store images or files on disk (Render's filesystem is ephemeral). No queue workers: `QUEUE_CONNECTION=sync`.
