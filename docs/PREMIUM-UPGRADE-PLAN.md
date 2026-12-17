# Ali Cut Peace — Premium Upgrade Master Plan

> Goal: poore software ko **high-class premium, professional, fast aur animated** banana —
> bina npm/build step ke (sirf Blade + `public/css` + `public/js` + CDN).

---

## 0. Rules & Workflow (Permissions)

1. **No npm / no Vite build.** Har cheez Blade, `public/css`, `public/js` aur CDN se.
2. **Approval-gated:** har phase se pehle main dikhaunga:
   - kya banega
   - kaunsi files touch hongi
   - risk / rollback
   Aap "OK" karenge tab implement karunga.
3. **DB/destructive change** (migration, delete, role change) ke liye alag confirmation.
4. **Permission-aware UI:** har button/link/action `hasPermission()` se gated hoga.
5. Har phase ke baad: `php artisan view:clear`, smoke check, aur short summary.
6. Git commit sirf aap ke kehne par.

---

## 1. Current State (Baseline)

- ✅ Phase 1 complete: `public/css/acp-theme.css` — Midnight & Gold design system
  - navy + gold tokens, fonts, buttons, cards, tables, forms, badges, alerts, modals,
    pagination, login page, AI widget.
- Layout: top navbar + mobile sidebar, auto page-hero, responsive table→card.
- ✅ Phase 2: motion layer (`acp-motion.css`, `acp-ui.js`) — toasts, skeletons, count-up.
- ✅ Phase 3: app shell (`acp-shell.css`, `acp-shell.js`) — Ctrl+K palette with live
  search, breadcrumbs, dark mode, notification bell.
- Still missing: charts/trends on dashboard, POS premium UX, table bulk actions.
- Performance: `Setting::getValue()` layout mein baar baar call hota hai; kuch pages par
  N+1 ke chances; DataTables/jQuery conflict (`$ is not defined`) pre-existing.

---

## 2. Roadmap Overview

| # | Phase | Focus | Outcome |
|---|-------|-------|---------|
| 1 | ✅ Design System | tokens + components | done |
| 2 | ✅ Motion & Animation Layer | micro-interactions, page transitions, skeletons | done |
| 3 | ✅ App Shell | navbar, breadcrumbs, Ctrl+K, dark mode, notifications | done |
| 4 | Smart Dashboard | charts, trends, count-up, alerts | executive view |
| 5 | Lists & Tables | sticky headers, empty states, bulk actions, AJAX delete, export | fast tables |
| 6 | Forms | inline validation, autosave, unsaved guard, smart defaults | fewer errors |
| 7 | POS Premium | shortcuts, hold/resume, quick customer, barcode focus | fast selling |
| 8 | Reports & Analytics | charts, date presets, drill-down, print | decisions |
| 9 | Permissions & Security | matrix audit, middleware, policies, audit log, tests | safe access |
| 10 | Speed & Performance | eager loading, indexes, caching, lazy assets | fast software |
| 11 | QA & Accessibility | keyboard, ARIA, mobile, console clean | professional finish |
| 12 | Docs & Handover | usage notes, permission map | maintainable |

---

## 3. Phase Details

### Phase 2 — ✅ Motion & Animation Layer (done)
**Goal:** premium feel without heaviness.

- [x] Motion tokens (`--acp-dur-*`, `--acp-ease-*`)
- [x] Page enter: fade + 6–8px slide
- [x] Stagger animation for KPI/stat card rows (max 8 items)
- [x] Micro-interactions: button press (scale .98), icon nudge, `.acp-lift`
- [x] Table row hover polish (theme) + transitions
- [x] Skeleton loaders (`.acp-skeleton`, shimmer)
- [x] Toast system (`ACP.toast`) — slide-in, auto-dismiss, hover pause, stack
- [x] Modal scale/fade + backdrop blur
- [x] Dropdown smooth open (transform only)
- [x] KPI number count-up (`requestAnimationFrame`)
- [x] Scroll reveal opt-in (`data-reveal` + IntersectionObserver)
- [x] `prefers-reduced-motion`: sab animations off
- [x] Session flash alerts → premium toasts (JS fallback safe)
- Files: `public/css/acp-motion.css`, `public/js/acp-ui.js`, layouts.
- **Definition of Done:** ✅ verified — no console errors, reduced-motion safe.

#### Fix log — modal blur / unclickable form
- Root cause: `animation-fill-mode: both` on `#content` / `.card` kept a
  `transform` applied forever → the element became a **stacking context**.
  Bootstrap appends `.modal-backdrop` to `<body>`, so the backdrop painted
  above modals nested inside `#content` → whole dialog looked blurred
  (`backdrop-filter`) and could not be clicked.
- Fix: fill-mode changed to `backwards` (same entrance effect, transform
  released afterwards); backdrop blur removed (clean scrim only); safety net
  `body.modal-open` disables transforms/animations on page wrappers.
- Verified: modal z-index 1055 > backdrop 1050, `backdrop-filter: none`,
  hit-test inside modal, inputs focusable.

### Phase 3 — ✅ App Shell & Navigation (done)
- [x] Global **Ctrl+K / ⌘K command palette** — 45 permission-filtered items
      (Quick Actions, Pages, Finance, Reports, Settings) + live entity search
      (products, customers, suppliers, invoices) with debounce + abort.
- [x] Breadcrumbs auto-generated from the route name (Home → … → current),
      deduplicated labels, dashboard suppressed, parent links resolved safely.
- [x] **Dark mode toggle** — pre-paint init (no flash), `data-theme` on `<html>`,
      localStorage persistence, tokens re-pointed + legacy component overrides
      (tables, responsive cards, forms, modals, dropdowns, alerts, toasts).
- [x] Notification bell — low stock, held sales, customer dues, supplier
      payables; permission-aware, cached 120s, every query guarded.
- [x] Navbar shell controls: search pill (Ctrl K), theme switch, alerts.
- [x] Mobile: search collapses to icon, bell/theme stay 34px tap targets.
- Files: `config/acp-nav.php`, `app/Services/NotificationService.php`,
  `app/Http/Controllers/Admin/QuickSearchController.php`,
  `public/css/acp-shell.css`, `public/js/acp-shell.js`,
  `resources/views/admin/partials/{command-palette,breadcrumbs,notifications}.blade.php`,
  layout, `routes/web.php` (GET /admin/quick-search).
- Verified: palette 45 items / 5 groups, live search returns Products group,
  dark body #070e18 + cards #0f1b2d, breadcrumbs render, bell dropdown opens,
  zero console errors from new code.

Remaining for a later polish pass: mobile sidebar grouping, global quick-add
menu, sidebar gesture close (deferred to Phase 5 polish).

### Phase 4 — Smart Dashboard
- [ ] KPI cards: trend arrows (today vs yesterday), sparkline
- [ ] Chart.js (CDN, lazy) — sales/purchase/cashflow charts, date presets
- [ ] Low-stock / due-payment alert cards (click → filtered list)
- [ ] Top products / top customers widgets
- [ ] Count-up numbers + skeleton while loading
- [ ] Permission-based widget visibility
- Files: `dashboard/index.blade.php`, dashboard controller, CDN Chart.js.

### Phase 5 — Lists & Tables
- [ ] Sticky table headers, zebra + hover polish
- [ ] Empty states with icon + CTA
- [ ] Skeleton rows while loading
- [ ] Bulk actions (selected rows) with permission checks
- [ ] AJAX delete + undo toast
- [ ] Export CSV/Excel/PDF (CDN libs, lazy)
- [ ] Saved filters + search debounce (250ms)
- Files: index views, `public/js/acp-tables.js`.

### Phase 6 — Forms & Input Intelligence
- [ ] Inline validation + first-error focus
- [ ] Unsaved-changes warning
- [ ] Autosave draft (localStorage) for long forms (purchase/sale)
- [ ] Loading button state (spinner + disable)
- [ ] Smart defaults (today date, last warehouse, last supplier)
- [ ] Input masks: phone, amount, barcode
- [ ] Image preview/upload UX
- Files: create/edit views, `public/js/acp-forms.js`.

### Phase 7 — POS Premium
- [ ] Keyboard shortcuts: F1 search, F2 qty, F4 payment, Esc clear
- [ ] Hold / resume sale
- [ ] Quick customer add (modal, AJAX)
- [ ] Auto-focus barcode + scanner support
- [ ] Better cart layout, quantity stepper, discount UX
- [ ] Receipt print layout polish
- [ ] Optional beep on scan (user toggle)
- Files: `sales/pos.blade.php`, POS JS, sale controller.

### Phase 8 — Reports & Analytics
- [ ] Date presets (today, week, month, custom)
- [ ] Charts + KPI summary per report
- [ ] Drill-down from report row to detail
- [ ] Print-friendly layouts + export
- [ ] Profit/expense breakdown visuals
- Files: report views + `ReportController`.

### Phase 9 — Permissions, Roles & Security
- [ ] **Audit matrix:** route ↔ permission ↔ UI visibility
- [ ] Har route par middleware (`CheckPermission`) verify
- [ ] Controller-level authorization (policies/gates) missing jagahen add
- [ ] API controllers same permission rules
- [ ] UI gating: nav links, buttons, bulk actions, exports
- [ ] Roles editor UX: grouped matrix, search, select-all
- [ ] Audit log for create/update/delete/role changes/login
- [ ] Security: login throttling, password policy, session timeout, optional 2FA
- [ ] Feature tests for permission gates
- Files: routes, middleware, controllers, `admin/roles/*`, models, tests.

### Phase 10 — Speed & Performance
- [ ] `Setting::getValue()` ko cache/service se replace (layout calls kam)
- [ ] Eager loading audit (N+1 fix) — products, sales, purchases, reports
- [ ] DB indexes: barcode, name, phone, sale/purchase dates, status
- [ ] Pagination everywhere + limit report queries
- [ ] Lazy-load charts/export libs only on demand
- [ ] Font `preconnect` + `display=swap` (done), defer non-critical JS
- [ ] Images: `loading="lazy"`, `decoding="async"`, size limits
- [ ] Production: `php artisan optimize` (config/route/view cache)
- [ ] Targets: TTFB < 300ms (local), LCP < 2.0s, 0 console errors, 0 horizontal scroll
- Files: models, controllers, config, composer autoload.

### Phase 11 — QA & Accessibility
- [ ] Keyboard navigation for every interactive element
- [ ] ARIA labels, focus traps in modals, skip-link
- [ ] Contrast audit (gold on white = text ke liye sirf gold-700)
- [ ] Mobile/tablet/desktop pass (POS, tables, forms)
- [ ] Console + network clean (fix `$ is not defined` etc.)
- [ ] Regression checklist per module.

### Phase 12 — Docs & Handover
- [ ] Design tokens + component usage guide
- [ ] Permission map (role → pages → actions)
- [ ] Animation/JS helper usage
- [ ] Backup/rollback notes.

---

## 4. Motion System Spec

```css
:root {
  --acp-dur-1: 120ms;   /* micro: press, hover */
  --acp-dur-2: 200ms;   /* standard: cards, dropdowns */
  --acp-dur-3: 320ms;   /* complex: page enter, modals */
  --acp-ease-out: cubic-bezier(.22, 1, .36, 1);
  --acp-ease-in-out: cubic-bezier(.4, 0, .2, 1);
}
```

Rules:
- Sirf `transform` aur `opacity` animate karo (60fps).
- Ek view mein max 8 staggered items.
- `will-change` sirf active animation par.
- `prefers-reduced-motion: reduce` → sab off.
- Long tables (50+ rows) par row-level stagger nahi.

---

## 5. Permission-Aware UI Pattern

```blade
@if(auth()->user()->hasPermission('products.create'))
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Add Product</a>
@endif
```

- Nav link: `hasPermission()`
- Action button: `hasPermission('x.create' | 'x.edit' | 'x.delete')`
- Route: middleware `permission:x`
- Controller: `abort_unless(...)` / policy
- API: same rule
- Test: har role ke liye expected 200/403

---

## 6. Definition of Done (har phase)

- [ ] Feature kaam karta hai desktop + mobile par
- [ ] Permission gating verified (allowed + denied)
- [ ] Koi console error nahi, koi horizontal scroll nahi
- [ ] Reduced-motion safe
- [ ] `php artisan view:clear` + smoke check
- [ ] Short summary + affected files list

---

## 7. Next Step

Phase 4 (Smart Dashboard: charts, trends, count-up, alert widgets) — approved plan ke tehat agla phase.
