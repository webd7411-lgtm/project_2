# Project Rules: Ali Cut Peace (project-2)

## STRICT RULE: NO NPM USAGE (NPM KABHI BHI NAHI CHALANI)

1. **NEVER RUN NPM / NPX:**
   - Do NOT run `npm`, `npx`, `npm run build`, `npm run dev`, `npm install`, or any other npm/node-related command under any circumstances in this project.
   - Node/npm is strictly prohibited in this project workflow.

2. **WORK DIRECTLY WITHOUT NPM (NPM KE BAGAIR DIRECT KAAM):**
   - All styling (CSS) changes must be applied directly in Blade views (using inline `style="..."`, `<style>` tags, or `@push('styles')`) or directly in the public CSS files without requiring any build step.
   - All JavaScript functionality must be written directly in Blade views (using `<script>` tags or `@push('scripts')`) or direct public JS files.
   - Never introduce build steps or dependencies that require Vite build, Webpack, or npm compilation.

3. **LARAVEL & BLADE ARCHITECTURE:**
   - For backend, database, and cache clearing, use `php artisan` commands only (e.g. `php artisan view:clear`, `php artisan route:clear`, `php artisan migrate`).
   - Rely purely on PHP, Laravel Blade templates, native HTML/CSS/JS, and existing compiled/CDN assets.
