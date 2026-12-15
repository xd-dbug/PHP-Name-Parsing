# gateway-tools

## What this project is
PHP code that normalizes names and property addresses in data files from different clients. Each client lays out its files differently, so the data is normalized after it arrives.

- **Names:** `NameNormalizer.php` works for all three client formats.
- **Addresses:** not started. The client address formats aren't documented yet.

### Name formats
- Client 1, one field: `john a smith`
- Client 2, one field per component: `john` | `a` | `smith`
- Client 3, one string split by `#`: `#john#a#smith` (a trailing `#` is optional)

Any format can have extra spaces between components, or leading/trailing spaces around them.

### Name rule
1. Find a suffix from the set list (`jr`, `sr`, `iii`, `estate of`, …) and put it in the suffix field.
2. The component just before the suffix is the last name. With no suffix, the last component is the last name.
3. Everything else goes in first name, joined by single spaces. Middle name stays blank.

`john a smith` → first `john a`, middle blank, last `smith`, suffix blank.

Open questions about this rule are in docs/decisions.md. Don't guess the answers in code.

## How to run checks
PHP 8.3 (NTS, via winget) and Composer 2 are installed for the current user. If `php` isn't found, the shell's PATH is stale: see known-issues.md, Environment. On the Linux machine, run PHP through Docker: see known-issues.md, Environment.

- `composer install` installs PHPUnit and the autoloader
- `vendor/bin/phpunit` runs all tests
- `vendor/bin/phpunit --filter testName` runs one test
- `php -l path/to/file.php` checks a file's syntax

## Rules

### Roles
Start Claude Code inside this repo, or the workers won't load.

You (the main session) are the orchestrator. You plan, write briefs and check results. Don't do bulk work yourself when a worker can do it.

Pick the worker by how hard the job is. Quick, clearly defined work goes to Haiku. Work that needs judgment goes to Sonnet.

| Worker | Model | Give it |
|---|---|---|
| `scout` | Haiku | Finding files, answering questions about the code. Never edits. |
| `builder` | Haiku | Renames, formatting, running tests, a small change to an exact brief. |
| `engineer` | Sonnet | A feature across several files, a bug with no obvious cause. |
| `reviewer` | Sonnet | Reviewing a diff against its brief. Read-only. |

### Briefs
Every brief has these three parts:

```
Goal: what should be true when the job is done
Read: the files to read first
Done when: a check that can be run or seen, e.g. a command and its expected output
```

Base each "Done when:" check on something you've confirmed (a path you listed, a command you ran), not on how you expect a tool to behave.

The reviewer can't run git. Paste the diff into its brief, or save it to a file and give the path.

### Checking work
- Before accepting any worker's output, run its "Done when:" check yourself.
- If the check fails, send the job back with the failure output.
- If a Haiku worker fails the same check twice, give the job to `engineer`.
- Never pass on a worker's report unchecked.

### Sessions
- **Start:** read CLAUDE.md, docs/progress.md, docs/decisions.md and docs/known-issues.md.
- **End:** update docs/progress.md, add new decisions to docs/decisions.md and new gotchas to docs/known-issues.md. Then run the `reflect` skill to propose edits to skills or CLAUDE.md, with evidence from the session. Apply them only after the user approves.

## Folder map

```
gateway-tools/
├── CLAUDE.md                        this file
├── NameNormalizer.php               App\NameNormalizer: parses and normalizes names
├── ClientFormat.php                 App\ClientFormat: enum of the three client formats
├── suffixes.php                     suffix list
├── SampleUsage.php                  demo script
├── composer.json / composer.lock    PHPUnit ^12; autoload App\ → root, Tests\ → tests/
├── phpunit.xml                      runs tests/
├── Interfaces/
│   └── NormalizerInterface.php      interface that NameNormalizer implements
├── Exception/
│   └── ParsingException.php         exception thrown on bad input
├── tests/
│   └── NameNormalizerTest.php       PHPUnit tests
├── docs/
│   ├── progress.md                  what's done and what's next, per session
│   ├── decisions.md                 decisions with reasons, plus open questions
│   └── known-issues.md              bugs and gotchas found so far
└── .claude/
    ├── agents/                      scout, builder, engineer, reviewer
    └── skills/reflect/SKILL.md      end-of-session review
```
