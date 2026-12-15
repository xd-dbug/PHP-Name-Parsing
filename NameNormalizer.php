<?php

namespace App;

use App\Exception\ParsingException;
use App\Interfaces\NormalizerInterface;

/**
 * Normalizes names from the three client formats (see ClientFormat) using the name rule in CLAUDE.md.
 */
class NameNormalizer implements NormalizerInterface
{
    /** @var list<array{name: string, words: list<string>, compound: bool}> longest first */
    private array $suffixes;

    public function __construct()
    {
        $this->suffixes = $this->loadSuffixes(require __DIR__ . '/suffixes.php');
    }

    public function normalize(string|array $input, ClientFormat $format): array
    {
        $components = $this->toComponents($input, $format);
        if ($components === []) {
            throw new ParsingException(
                'Empty input provided for normalization',
                ['input' => $input],
                'empty_input'
            );
        }

        [$components, $suffixes] = $this->extractSuffixes($components);

        $last = array_pop($components);

        return [
            'first_name' => $this->nullIfBlank(implode(' ', $components)),
            'middle_name' => null,
            'last_name' => $last,
            'suffix' => $suffixes === [] ? null : implode(', ', $suffixes),
        ];
    }

    public function normalizeBatch(array $inputs, ClientFormat $format): array
    {
        $results = [];

        foreach ($inputs as $index => $input) {
            try {
                if (!is_string($input) && !is_array($input)) {
                    throw new ParsingException(
                        'Row must be a string or an array, got ' . get_debug_type($input),
                        ['input' => $input],
                        'invalid_type'
                    );
                }
                $results[] = [
                    'original_index' => $index,
                    'success' => true,
                    'data' => $this->normalize($input, $format),
                ];
            } catch (ParsingException $e) {
                $results[] = [
                    'original_index' => $index,
                    'success' => false,
                    'error' => $e->getMessage(),
                    'input_data' => $e->getInputData(),
                ];
            }
        }

        return $results;
    }

    /**
     * Turn the raw input into components, each a list of words. Blank components are dropped.
     *
     * @return list<list<string>>
     */
    private function toComponents(string|array $input, ClientFormat $format): array
    {
        $fail = fn(string $message, string $type) => new ParsingException($message, ['input' => $input], $type);

        if ($format === ClientFormat::SplitField) {
            if (!is_array($input)) {
                throw $fail('Split-field input must be an array of fields', 'invalid_type');
            }
            $pieces = [];
            foreach ($input as $field) {
                if ($field === null) {
                    continue;
                }
                if (!is_string($field)) {
                    throw $fail('Every field must be a string or null, got ' . get_debug_type($field), 'invalid_field');
                }
                $pieces[] = $this->decode($field) ?? throw $fail('Input is not valid UTF-8', 'invalid_encoding');
            }
            return $this->wordLists($pieces);
        }

        if (!is_string($input)) {
            throw $fail('This format needs a string, not an array', 'invalid_type');
        }
        $text = $this->decode($input) ?? throw $fail('Input is not valid UTF-8', 'invalid_encoding');

        if ($format === ClientFormat::SingleField) {
            return array_map(fn(string $word) => [$word], $this->words($text));
        }

        if ($this->words($text) !== [] && !str_contains($text, '#')) {
            throw $fail("Delimiter input must contain '#'", 'missing_delimiter');
        }
        return $this->wordLists(explode('#', $text));
    }

    /** Returns null for invalid UTF-8. Strips a leading BOM. */
    private function decode(string $text): ?string
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            return null;
        }
        return str_starts_with($text, "\u{FEFF}") ? substr($text, 3) : $text;
    }

    /**
     * Split on whitespace. Words that are only commas ("smith , jr") are dropped.
     *
     * @return list<string>
     */
    private function words(string $text): array
    {
        // The /u flag makes \s match non-breaking spaces too.
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_filter($words, fn(string $word) => trim($word, ',') !== ''));
    }

    /**
     * @param list<string> $pieces
     * @return list<list<string>>
     */
    private function wordLists(array $pieces): array
    {
        return array_values(array_filter(array_map($this->words(...), $pieces)));
    }

    /**
     * Remove suffixes from the words of the whole name, whichever components they sit in.
     *
     * @param list<list<string>> $components
     * @return array{0: list<string>, 1: list<string>} remaining components, and suffixes in input order
     */
    private function extractSuffixes(array $components): array
    {
        $tokens = [];
        foreach ($components as $componentIndex => $words) {
            foreach ($words as $word) {
                // 'position' is the original order, used to order the suffixes by where they appeared.
                $tokens[] = [
                    'component' => $componentIndex,
                    'word' => $word,
                    'key' => $this->key($word),
                    'position' => count($tokens),
                ];
            }
        }

        $found = [];
        $removedFromEnd = false;

        do {
            $matched = false;
            foreach ($this->suffixes as $suffix) {
                $length = count($suffix['words']);
                $starts = $suffix['compound'] ? [0] : [];
                $atEnd = count($tokens) - $length;
                foreach ([$atEnd, ...$starts] as $offset) {
                    if ($offset < 0 || !$this->matchesAt($tokens, $offset, $suffix['words'])) {
                        continue;
                    }
                    $found[$tokens[$offset]['position']] = $suffix['name'];
                    $removedFromEnd = $removedFromEnd || $offset === $atEnd;
                    array_splice($tokens, $offset, $length);
                    $matched = true;
                    break 2;
                }
            }
        } while ($matched && $tokens !== []);

        $remaining = [];
        foreach ($tokens as $token) {
            $remaining[$token['component']][] = $token['word'];
        }
        $remaining = array_map(fn(array $words) => implode(' ', $words), array_values($remaining));

        // "smith, jr" leaves "smith,"
        if ($removedFromEnd && $remaining !== []) {
            $remaining[] = rtrim(array_pop($remaining), ',');
        }

        ksort($found);
        return [$remaining, array_values($found)];
    }

    private function matchesAt(array $tokens, int $offset, array $words): bool
    {
        foreach ($words as $i => $word) {
            if (($tokens[$offset + $i]['key'] ?? null) !== $word) {
                return false;
            }
        }
        return true;
    }

    /** Compare form of a word: lower case, no periods, no trailing comma, curly apostrophe as straight. */
    private function key(string $word): string
    {
        $word = str_replace(['’', '.'], ["'", ''], $word);
        return mb_strtolower(rtrim($word, ','));
    }

    /**
     * Flatten suffixes.php into match entries, longest first. When two entries compare equal, the first wins.
     *
     * @return list<array{name: string, words: list<string>, compound: bool}>
     */
    private function loadSuffixes(array $config): array
    {
        $entries = [];
        foreach (['short' => false, 'compound' => true] as $group => $compound) {
            foreach ($config[$group] as $name) {
                $words = array_map($this->key(...), $this->words($name));
                $entries[implode(' ', $words)] ??= ['name' => $name, 'words' => $words, 'compound' => $compound];
            }
        }
        $entries = array_values($entries);
        usort($entries, fn(array $a, array $b) => count($b['words']) <=> count($a['words']));
        return $entries;
    }

    private function nullIfBlank(string $text): ?string
    {
        return $text === '' ? null : $text;
    }
}
