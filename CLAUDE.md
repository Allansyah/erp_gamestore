# CLAUDE.md

Behavioral guidelines to reduce common LLM coding mistakes. Merge with project-specific instructions as needed.

**Tradeoff:** These guidelines bias toward caution over speed. For trivial tasks, use judgment.

## 1. Think Before Coding

**Don't assume. Don't hide confusion. Surface tradeoffs.**

Before implementing:
- State your assumptions explicitly. If uncertain, ask.
- If multiple interpretations exist, present them - don't pick silently.
- If a simpler approach exists, say so. Push back when warranted.
- If something is unclear, stop. Name what's confusing. Ask.

## 2. Simplicity First

**Minimum code that solves the problem. Nothing speculative.**

- No features beyond what was asked.
- No abstractions for single-use code.
- No "flexibility" or "configurability" that wasn't requested.
- No error handling for impossible scenarios.
- If you write 200 lines and it could be 50, rewrite it.

Ask yourself: "Would a senior engineer say this is overcomplicated?" If yes, simplify.

## 3. Surgical Changes

**Touch only what you must. Clean up only your own mess.**

When editing existing code:
- Don't "improve" adjacent code, comments, or formatting.
- Don't refactor things that aren't broken.
- Match existing style, even if you'd do it differently.
- If you notice unrelated dead code, mention it - don't delete it.

When your changes create orphans:
- Remove imports/variables/functions that YOUR changes made unused.
- Don't remove pre-existing dead code unless asked.

The test: Every changed line should trace directly to the user's request.

## 4. Goal-Driven Execution

**Define success criteria. Loop until verified.**

Transform tasks into verifiable goals:
- "Add validation" → "Write tests for invalid inputs, then make them pass"
- "Fix the bug" → "Write a test that reproduces it, then make it pass"
- "Refactor X" → "Ensure tests pass before and after"

For multi-step tasks, state a brief plan:
```
1. [Step] → verify: [check]
2. [Step] → verify: [check]
3. [Step] → verify: [check]
```

Strong success criteria let you loop independently. Weak criteria ("make it work") require constant clarification.

---

**These guidelines are working if:** fewer unnecessary changes in diffs, fewer rewrites due to overcomplication, and clarifying questions come before implementation rather than after mistakes.

## 5. Mandors Jawa Store — project-specific instructions

- Read `03_PRD_V2_RENCANA_AWAL.md`, inspect the actual repository, `git status`, `composer.json`, lock files, routes, migrations, models and tests before proposing a patch. The PRD is a plan, not evidence of implemented code.
- Preserve the Blade/Tailwind/Alpine storefront, Blade/Metronic admin, Breeze authentication and Spatie authorization unless an approved requirement demands otherwise. Do not reinstall scaffolding over customized files.
- Work on one approved phase and requirement ID at a time. Prioritize takeover and access control; use a supported Laravel version before production. Check dependency compatibility before any upgrade.
- Treat all legacy integration keys, customer data, account credentials and the original owner's infrastructure as out of scope without explicit authorization. Never print or commit secrets. Use owner-controlled test services and sanitized fixtures only.
- Top-up stays disabled by default. Do not call live Ditusi or create top-up invoices until the owner approves a supplier, business rules and activation gate. Do not invent API contracts.
- Use additive migrations, backups and rollback plans; never run destructive database commands against an existing environment. Do not delete legacy tables, packages or roles without approval.
- Enforce permissions and ownership server-side. Verify webhook authenticity, amount, currency and reference; make processing idempotent. Never treat redirects as payment proof. Do not log passwords, tokens or game credentials.
- Write or update targeted regression tests; use mocks/fakes for payments, mail and suppliers. Verify changed routes, builds, config cache and migration effects. Report tests actually executed and failures or blockers; never claim unrun tests passed.
- Deliver a concise plan, changed-file list, assumptions, migration/config steps, verification results, remaining risks and rollback instructions. Stop before live operations or irreversible changes without explicit owner approval.

## 6. Handoff log (wajib)

- Sebelum mulai bekerja, baca `docs/06_HANDOFF_LOG.md` untuk status fase, keputusan owner dan pekerjaan terakhir.
- Setiap selesai (atau berhenti di tengah) satu task, tambahkan entri di `docs/06_HANDOFF_LOG.md` sesuai format di file tersebut: masalah, perubahan, file, DB/config, test yang benar-benar dijalankan, langkah berikutnya, rollback.
- Test hanya boleh berjalan di database `mandor_test` (lihat `phpunit.xml` dan guard di `tests/TestCase.php`); jangan pernah mengarahkan test ke database utama.
