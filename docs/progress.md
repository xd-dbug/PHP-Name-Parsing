# Progress

Newest session first.

## 2026-12-18: README
- Added README.md: install, the three client formats, the name rule, errors, batch use, known limits and tests. Example outputs were copied from a real run of `SampleUsage.php`.
- No code changed. I didn't run PHPUnit this session.

## 2026-12-15: name normalizer works
- The user answered four open questions: "estate of", field or word, professional titles, client format. See decisions.md.
- Rewrote `NameNormalizer.php` to the name rule. The caller passes a `ClientFormat` (new enum) to `normalize()` and `normalizeBatch()`. `suffixes.php` is now loaded and is the only suffix list.
- Fixed every blocker, parsing bug and suffix bug that was in known-issues.md. A bad row no longer stops a batch.
- Rewrote the tests around the name rule, and rewrote `SampleUsage.php` so it runs.
- Checked on PHP 8.3.37 in Docker: `vendor/bin/phpunit` passes (112 tests) and `SampleUsage.php` exits 0.
- Updated CLAUDE.md to match (reflect, approved by the user).
- Pushed the branch `fix/name-normalizer` and opened PR #2.
- Added `.github/workflows/tests.yml`: GitHub Actions runs PHPUnit and the demo on PHP 8.3 for every PR and every push to main.

### Next
1. Confirm how several suffixes should be written (`Estate of, Jr`).
2. Find out which PHP version production runs, then add `php` and `ext-mbstring` requirements to composer.json.
3. Get sample address data from each client, then design address normalization.

## 2026-12-11 (session 2): local PHP setup
- Installed PHP 8.3.37 (NTS, via winget) and Composer 2.11.4 (official installer, signature checked) for the current user. Both are on the user PATH. php.ini enables curl, fileinfo, mbstring, openssl, zip.
- Added composer.json (PHPUnit ^12, PSR-4 `App\` → repo root, `Tests\` → tests/), composer.lock, phpunit.xml and .gitignore.
- Checked: `composer validate --strict` passes, `vendor/bin/phpunit --version` prints 12.5.48, and the autoloader finds `App\Interfaces\NormalizerInterface`.
- `vendor/bin/phpunit` exits 255 before running any test: `Illegal offset type` in tests/NameNormalizerTest.php (compile error, see known-issues.md).
- No PHP code changed. Nothing committed.

### Next
Replaced by the 2026-12-15 list. All three items were done that session, apart from the open questions on addresses and PHP version.

## 2026-12-11
- Reviewed the code against the name normalization issue (client formats, extra spaces, suffixes). Findings are in known-issues.md. They came from reading the code; nothing has been run yet.
- Set up the orchestrator and workers: CLAUDE.md, four agents, the reflect skill, and these docs.
- No code changed.

### Next
Replaced by session 2's list. Item 1 (PHP, Composer, PHPUnit config) was done in session 2.
