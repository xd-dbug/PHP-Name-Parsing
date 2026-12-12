# Known issues

Bugs and gotchas found so far. When one is fixed, delete it here and note the fix in progress.md. Line numbers are from commit e76f0a2. Everything below came from reading the code unless it says "Confirmed by running".

## Environment
- A shell started before PHP and Composer were installed (2026-12-11), including Claude's tool shells and workers launched from them, has a stale PATH and can't find `php`. Fix in PowerShell: `$env:Path = [Environment]::GetEnvironmentVariable('Path','Machine') + ';' + [Environment]::GetEnvironmentVariable('Path','User')`. In Git Bash, prepend `/c/Users/Big D/AppData/Local/Microsoft/WinGet/Packages/PHP.PHP.NTS.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe` and `/c/Users/Big D/AppData/Local/Programs/Composer` to PATH. Shells started after the install work.
- winget installs PHP by putting its package folder (above) on the user PATH, and php.ini lives there. It does NOT create `WinGet\Links\php.exe`.
- Python isn't installed. Use PowerShell or the Edit tool for scripted edits.
- This is Windows. The Bash tool runs Git Bash; the default shell is PowerShell.
- `SampleUsage.php:12` loads `../vendor/autoload.php`, which is outside the repo.

## Blockers: the class can't load or run
- Arrays used as array keys are a compile-time error (`Illegal offset type`), so the whole file fails to load. `tests/NameNormalizerTest.php:279-280` (PHP reports :278, where the array starts) stops `vendor/bin/phpunit` before any test runs. `SampleUsage.php:95,167,209,253` (reported as :88) breaks the demo the same way. Confirmed by running.
- `NameNormalizer` doesn't implement `getVersion()` from `Interfaces/NormalizerInterface.php:43`, so PHP fails when the class loads.
- `Exception/ParsingException.php:17` uses `\Exception::CUSTOM`, which doesn't exist. Every `new ParsingException` throws an Error.
- `normalize()` (`NameNormalizer.php:59-75`) never calls `extractSuffix()` or `splitNameParts()`, and returns `$normalized`, which is never set.
- `getFormatType()` (`NameNormalizer.php:153-155`) reads the undefined `$currentInput` and passes null to `detectFormat(string)`, which throws a TypeError.
- `catch (\Exception)` at `:63` and `:106` doesn't catch `\Error`, so one bad row aborts a whole batch.
- `normalize(string $input)` can't accept Client 2's array of fields, and `normalizeBatch` rejects arrays (`:87-97`).

## Parsing
- `splitNameParts()` (`:298-351`) fills middle name. The name rule says middle stays blank.
- The delimiter branch keeps only the 2nd component as middle and drops the rest (`:342-345`).
- After `array_filter`, the code reads `[0]`, `[1]`, `[2]` without `array_values` (`:290`, `:324-332`, `:343-348`). Blank fields shift positions: Client 2 `['john', '', 'smith']` loses the last name, and `#john#a#smith` loses the first name.
- `trimWhitespace()` (`:361`) and `trim()` don't remove non-breaking spaces (U+00A0) or a UTF-8 BOM.
- The code and tests assume Client 3 ends with `#`; real data may not.
- `detectFormat()` can never return `single_field` (`:135-142`), and any `#` in the input makes it "delimiter".

## Suffixes
- Short suffixes match by substring (`:245-246`): `davis` → `V`, `rivera` → `IV`, `cox` → `X`, `iii` → `II`, `vi` → `V`.
- Compound suffixes compare the original-case input with `strtoupper($suffix)` (`:257`), so `Estate of …` never matches. They're only checked at the start of the name, and skipped when a short suffix matched (`:255`).
- Single-word input never gets a suffix, because of the `>= 2` guard at `:237`.
- The config path (`:26`) points outside the repo, so `suffixes.php` is never loaded and the hard-coded list (`:400-414`) is used instead. The two lists differ: `Deceased` is only in the code, `MD` and `DO` only in the file.

## Tests and demo
- Tests expect a filled middle name (`tests/NameNormalizerTest.php:23-25, 84, 95`), which contradicts the name rule.
- `testDetectFormat` expects the same string to be detected as two different formats (`:146-153`).
- `testRomanNumerals` expects first name `Smith` and suffix `Lee`. `testProfessionalTitles` contradicts the suffix list. `testNumericOnlyInput` contradicts the `>= 2` guard.
- Dead code: `endsWithSuffix` (calls `str_title()`, which doesn't exist), `containsSuffix`, `isDelimiterFormat`, `isSingleFieldFormat`, `isSplitFieldFormat`.
