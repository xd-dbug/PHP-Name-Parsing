# gateway-tools

PHP code that normalizes names in data files from different clients. Each client lays out its files differently, so the data is normalized after it arrives.

Name normalization works today. Address normalization is not started (the client address formats aren't documented yet).

## Requirements

- PHP 8.1 or newer (the code uses an enum). Tested on 8.3.
- The `mbstring` extension.
- Composer, to install the autoloader and PHPUnit.

## Install

```
composer install
```

## Quick start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use App\ClientFormat;
use App\NameNormalizer;

$normalizer = new NameNormalizer();

$name = $normalizer->normalize('john a smith', ClientFormat::SingleField);
// ['first_name' => 'john a', 'middle_name' => null, 'last_name' => 'smith', 'suffix' => null]
```

Run the full demo with `php SampleUsage.php`.

## Client formats

You must tell the parser which layout a file uses. It never guesses from the content, because a stray `#` in a name would change how it was read.

| Client | `ClientFormat` | Input | Example |
|---|---|---|---|
| 1 | `SingleField` | string | `'john a smith'` |
| 2 | `SplitField` | array, one element per component | `['john', 'a', 'smith']` |
| 3 | `Delimiter` | string split by `#` (trailing `#` optional) | `'#john#a#smith'` |

Extra spaces between components and leading or trailing spaces are ignored in every format. For `SplitField`, empty or `null` fields are skipped.

## Result

`normalize()` returns an array with four keys:

| Key | Value |
|---|---|
| `first_name` | everything before the last name, joined by single spaces, or `null` |
| `middle_name` | always `null` (see "Name rule") |
| `last_name` | the last name |
| `suffix` | the suffix, or `null` |

### Name rule

1. A suffix from the list in `suffixes.php` (`jr`, `sr`, `iii`, `estate of`, `md`, ...) goes in `suffix`. Matching ignores case and periods.
2. The component just before the suffix is the last name. With no suffix, the last component is the last name.
3. Everything else is the first name. The middle name stays blank.

```php
$normalizer->normalize('john smith jr', ClientFormat::SingleField);
// first 'john', last 'smith', suffix 'Jr'

$normalizer->normalize('estate of john smith', ClientFormat::SingleField);
// first 'john', last 'smith', suffix 'Estate of'

$normalizer->normalize('#john#smith#jr#md#', ClientFormat::Delimiter);
// first 'john', last 'smith', suffix 'Jr, MD'   (several suffixes are joined with ', ')

$normalizer->normalize(['mary ann', '', 'de la cruz'], ClientFormat::SplitField);
// first 'mary ann', last 'de la cruz'   (for Clients 2 and 3 a component is a field, not a word)
```

## Errors

`normalize()` throws `App\Exception\ParsingException` when the input is:

| `getErrorType()` | Cause |
|---|---|
| `empty_input` | nothing left after trimming |
| `invalid_type` | an array for a string format, or a string for `SplitField` |
| `invalid_field` | a `SplitField` element that isn't a string or `null` |
| `invalid_encoding` | not valid UTF-8 |
| `missing_delimiter` | `Delimiter` input with no `#` |

```php
use App\Exception\ParsingException;

try {
    $normalizer->normalize('   ', ClientFormat::SingleField);
} catch (ParsingException $e) {
    echo $e->getErrorType() . ': ' . $e->getMessage();
    $e->getInputData(); // the input that failed
}
```

## Processing a whole file

`normalizeBatch()` takes one client's rows and never stops on a bad row. Each result carries the row's original key.

```php
$results = $normalizer->normalizeBatch(['john a smith', null, 'jane doe iii'], ClientFormat::SingleField);
```

```
{"original_index":0,"success":true,"data":{"first_name":"john a","middle_name":null,"last_name":"smith","suffix":null}}
{"original_index":1,"success":false,"error":"Row must be a string or an array, got null","input_data":{"input":null}}
{"original_index":2,"success":true,"data":{"first_name":"jane","middle_name":null,"last_name":"doe","suffix":"III"}}
```

On failure a result has `error` and `input_data` instead of `data`.

## Known limits

These follow from the name rule and the suffix list. See `docs/known-issues.md` for the full list.

- A surname that is also a suffix is read as the suffix when it's the last word: `kim do` gives last `kim`, suffix `DO`.
- `SingleField` has no field boundaries, so multi-word surnames split: `maria de la cruz` gives first `maria de la`, last `cruz`.
- `smith, john` (last name first) isn't a supported format.
- Input must be UTF-8. Convert other encodings (such as Windows-1252) first.

## Changing the suffix list

Edit `suffixes.php`. `short` entries match at the end of a name. `compound` entries (`estate of`, `late`, ...) match at either end.

## Tests

```
vendor/bin/phpunit                       # all tests
vendor/bin/phpunit --filter testName     # one test
php -l path/to/file.php                  # syntax check
```

## Layout

```
NameNormalizer.php          App\NameNormalizer
ClientFormat.php            enum of the three client formats
suffixes.php                suffix list
SampleUsage.php             demo script
Interfaces/                 NormalizerInterface
Exception/                  ParsingException
tests/                      PHPUnit tests
docs/                       progress, decisions, known issues
```
