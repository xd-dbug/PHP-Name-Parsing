# Progress

Newest session first.

## 2026-12-11 (session 2): local PHP setup
- Installed PHP 8.3.37 (NTS, via winget) and Composer 2.11.4 (official installer, signature checked) for the current user. Both are on the user PATH. php.ini enables curl, fileinfo, mbstring, openssl, zip.
- Added composer.json (PHPUnit ^12, PSR-4 `App\` → repo root, `Tests\` → tests/), composer.lock, phpunit.xml and .gitignore.
- Checked: `composer validate --strict` passes, `vendor/bin/phpunit --version` prints 12.5.48, and the autoloader finds `App\Interfaces\NormalizerInterface`.
- `vendor/bin/phpunit` exits 255 before running any test: `Illegal offset type` in tests/NameNormalizerTest.php (compile error, see known-issues.md).
- No PHP code changed. Nothing committed.

### Next
1. Answer the open questions in decisions.md.
2. Fix the blockers in known-issues.md so the class and the test file load. Start with the array-key compile errors, since nothing runs until they're gone.
3. Rewrite the tests around the name rule in CLAUDE.md, then fix the parsing.

## 2026-12-11
- Reviewed the code against the name normalization issue (client formats, extra spaces, suffixes). Findings are in known-issues.md. They came from reading the code; nothing has been run yet.
- Set up the orchestrator and workers: CLAUDE.md, four agents, the reflect skill, and these docs.
- No code changed.

### Next
Replaced by session 2's list. Item 1 (PHP, Composer, PHPUnit config) was done in session 2.
