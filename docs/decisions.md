# Decisions

One entry per decision: date, what was decided, and why. Newest first. Questions still waiting for an answer go under "Open".

## Open
- **Address formats:** how does each client send property addresses?
- **PHP version:** which version does production run? The code now needs PHP 8.1 or newer (it uses an enum) and the mbstring extension.

## 2026-12-15: Several suffixes are all kept (default, not confirmed by the user)
`estate of john smith jr` gives last `smith`, suffix `Estate of, Jr`. Suffixes are joined with `, ` in the order they appear. Why: taking only one would leave `jr` as the last name.

## 2026-12-15: `detectFormat()` and `getVersion()` removed from the interface
Why: the caller passes the format in, so nothing needs detecting. `getVersion()` was never implemented and nothing called it.

## 2026-12-15: "Estate of" and other compound suffixes match at either end
`estate of john smith` and `john smith estate of` both give first `john`, last `smith`, suffix `Estate of`. When the suffix comes first, the last remaining component is the last name. Why: nothing comes before a leading suffix, so the "component just before the suffix" rule can't apply to it.

## 2026-12-15: A component is a field, not a word, for Clients 2 and 3
`["mary ann", "", "de la cruz"]` gives first `mary ann`, last `de la cruz`. For Client 1 (one field) a component is a word. Why: the client already split the name, and splitting again breaks multi-word surnames.

## 2026-12-15: Professional titles are suffixes
MD, DDS, DO and the other titles in suffixes.php go in the suffix field. Why: otherwise `john smith md` gets the last name `md`. Known risk: the surname `Do` at the end of a name is read as a title.

## 2026-12-15: The caller passes in the client format
Each file is parsed with a stated client layout. The format isn't guessed from the content. Why: the content is ambiguous, and a stray `#` in a name would change how it's read.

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
