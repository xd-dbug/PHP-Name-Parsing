# Known issues

Bugs and gotchas found so far. When one is fixed, delete it here and note the fix in progress.md.

## Environment: Linux machine
- PHP and Composer aren't installed. Run them through Docker from the repo root:
  - `docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/app" -w /app php:8.3-cli php vendor/bin/phpunit`
  - `docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -v "$PWD:/app" -w /app composer:2 install`
- The project's agents and the `reflect` skill only load when Claude Code is started inside this repo, not in its parent folder.

## Environment: Windows machine
- A shell started before PHP and Composer were installed (2026-12-11), including Claude's tool shells and workers launched from them, has a stale PATH and can't find `php`. Fix in PowerShell: `$env:Path = [Environment]::GetEnvironmentVariable('Path','Machine') + ';' + [Environment]::GetEnvironmentVariable('Path','User')`. In Git Bash, prepend `/c/Users/Big D/AppData/Local/Microsoft/WinGet/Packages/PHP.PHP.NTS.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe` and `/c/Users/Big D/AppData/Local/Programs/Composer` to PATH. Shells started after the install work.
- winget installs PHP by putting its package folder (above) on the user PATH, and php.ini lives there. It does NOT create `WinGet\Links\php.exe`.
- Python isn't installed. Use PowerShell or the Edit tool for scripted edits.
- The Bash tool runs Git Bash; the default shell is PowerShell.

## Names that are misread
These follow from the suffix list and the name rule. They aren't bugs in the matching.
- A surname that is also a suffix is taken as the suffix when it's the last word: `kim do` → last `kim`, suffix `DO`. The same goes for `malcolm x`, `john v` and `john late`.
- `late` and `died` also match at the start of a name.
- Client 1 sends no field boundaries, so multi-word surnames are split: `maria de la cruz` → first `maria de la`, last `cruz`.
- `smith, john` (last name first) isn't a documented client format. It gives first `smith,`, last `john`.

## Input
- Text must be UTF-8. A file in another encoding, such as Windows-1252, fails on every row with an accented letter. Convert it first.
