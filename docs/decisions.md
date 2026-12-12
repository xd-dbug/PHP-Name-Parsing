# Decisions

One entry per decision: date, what was decided, and why. Newest first. Questions still waiting for an answer go under "Open".

## Open
- **"Estate of":** for `estate of john smith`, which part is the last name? Do clients also send `john smith estate of`?
- **Component = field or word?** For Clients 2 and 3, take `["mary ann", "", "de la cruz"]`. By field: first `mary ann`, last `de la cruz`. By word: first `mary ann de la`, last `cruz`.
- **Professional titles:** should MD, DDS and DO count as suffixes?
- **Client format:** pass in each file's client layout instead of guessing it from the content? Recommended: yes.
- **Address formats:** how does each client send property addresses?
- **PHP version:** which version does production run?

## 2026-12-11: Composer and PHPUnit setup
PHPUnit `^12`, the newest series that runs on PHP 8.3. PSR-4 autoload maps `App\` to the repo root and `Tests\` to tests/. composer.json has no `php` requirement for now, and composer.lock stays in the repo. Why: the mapping matches the existing namespaces without moving files. The `php` requirement waits on the open production-version question. The lock file keeps every worker on the same package versions.

## 2026-12-11: Run checks on a local PHP install
Install PHP 8.3 and Composer on this machine instead of running checks in Docker. Why: plain commands like `vendor/bin/phpunit` are easiest for the Haiku workers, and checks don't depend on the Docker daemon.

## 2026-12-11: Repo covers names and addresses
Property address normalization will live here alongside name normalization. Why: the client files contain both.

## 2026-12-11: Name rule
Suffix → suffix field. Component just before the suffix → last name. Everything else → first name. Middle name stays blank. Why: this is the business rule described in the issue. The current code and tests fill a middle name instead, and will be changed.

## 2026-12-11: Orchestrator and workers
The main session plans, briefs and checks. Haiku workers (scout, builder) take quick, clearly defined work. Sonnet workers (engineer, reviewer) take work that needs judgment. Why: match the model to how hard the job is.
