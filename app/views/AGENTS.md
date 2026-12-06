# AGENTS — PHP Views

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML (and fragments) only. Use Flight's native PHP view engine under `app/views/`.

## Nuances (easy to get wrong)

1. **Engine:** Flight's native view engine uses `flight.views.path` and `flight.views.extension` from bootstrap. Controllers call `$app->render('name', $data)`; `.php` is appended automatically.
2. **Layout:** buffer page content and include `layout.php`:

   ```php
   <?php ob_start(); ?>
   <h1><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
   <?php $content = ob_get_clean(); require __DIR__ . '/layout.php'; ?>
   ```

3. **Globals available:** `csp_nonce` and `base_url` are shared with PHP views by `services.php`.
4. **Escaping:** PHP does not escape output automatically. Escape every untrusted value with `htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
5. **No business logic:** no DB calls, no `$_ENV`, no Flight facades in templates. Pass data from the controller.
6. **Links:** `$base_url` is normalized with a trailing slash by `Config::baseUrl()`, so concatenate it with paths such as `posts`.
7. **CSP:** if you add inline `<script>` or `<style>`, attach the escaped `$csp_nonce` attribute and keep `SecurityHeadersMiddleware` in mind.
8. **Partials:** use `include` for reusable PHP fragments; keep names clear (for example, `posts/_row.php`).
9. **JSON APIs** do not use PHP views — controllers return `$app->json(...)`.

## Do not

- Add another template engine alongside PHP views.
- Put secrets or env dumps in templates for “debugging” on shared environments.
