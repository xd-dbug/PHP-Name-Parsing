<?php

namespace Tests;

use App\ClientFormat;
use App\Exception\ParsingException;
use App\NameNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NameNormalizerTest extends TestCase
{
    private NameNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new NameNormalizer();
    }

    /** @return array{first_name: ?string, middle_name: null, last_name: ?string, suffix: ?string} */
    private static function expected(?string $first, ?string $last, ?string $suffix = null): array
    {
        return ['first_name' => $first, 'middle_name' => null, 'last_name' => $last, 'suffix' => $suffix];
    }

    #[DataProvider('validNames')]
    public function testNormalize(string|array $input, ClientFormat $format, array $expected): void
    {
        $this->assertSame($expected, $this->normalizer->normalize($input, $format));
    }

    public static function validNames(): iterable
    {
        $single = ClientFormat::SingleField;
        $split = ClientFormat::SplitField;
        $delim = ClientFormat::Delimiter;
        $nbsp = "\u{00A0}";

        // Client 1
        yield 'single: three words' => ['john a smith', $single, self::expected('john a', 'smith')];
        yield 'single: two words' => ['john smith', $single, self::expected('john', 'smith')];
        yield 'single: one word' => ['smith', $single, self::expected(null, 'smith')];
        yield 'single: extra spaces' => ["  john   a \t smith  ", $single, self::expected('john a', 'smith')];
        yield 'single: case kept' => ['John A SMITH', $single, self::expected('John A', 'SMITH')];
        yield 'single: # is ordinary text' => ['john#a smith', $single, self::expected('john#a', 'smith')];
        yield 'single: zero is a name' => ['0', $single, self::expected(null, '0')];
        yield 'single: NBSP separates words' => ["john{$nbsp}a{$nbsp}smith", $single, self::expected('john a', 'smith')];
        yield 'single: NBSP padding' => ["{$nbsp}john smith{$nbsp}", $single, self::expected('john', 'smith')];
        yield 'single: BOM' => ["\u{FEFF}john smith", $single, self::expected('john', 'smith')];

        // Client 2
        yield 'split: three fields' => [['john', 'a', 'smith'], $split, self::expected('john a', 'smith')];
        yield 'split: field with spaces stays one component' => [['mary ann', '', 'de la cruz'], $split, self::expected('mary ann', 'de la cruz')];
        yield 'split: blank middle' => [['john', '', 'smith'], $split, self::expected('john', 'smith')];
        yield 'split: null middle' => [['john', null, 'smith'], $split, self::expected('john', 'smith')];
        yield 'split: whitespace and NBSP middle' => [['john', " {$nbsp} ", 'smith'], $split, self::expected('john', 'smith')];
        yield 'split: padded fields' => [['  john ', ' a ', ' smith  '], $split, self::expected('john a', 'smith')];
        yield 'split: blank last field' => [['john', 'smith', ''], $split, self::expected('john', 'smith')];
        yield 'split: zero field' => [['john', '0'], $split, self::expected('john', '0')];
        yield 'split: BOM' => [["\u{FEFF}john", 'smith'], $split, self::expected('john', 'smith')];

        // Client 3
        yield 'delimiter: leading and trailing #' => ['#john#a#smith#', $delim, self::expected('john a', 'smith')];
        yield 'delimiter: no trailing #' => ['#john#a#smith', $delim, self::expected('john a', 'smith')];
        yield 'delimiter: blank middle piece' => ['#john##smith', $delim, self::expected('john', 'smith')];
        yield 'delimiter: pieces with spaces' => ['# mary  ann # # de la cruz #', $delim, self::expected('mary ann', 'de la cruz')];
        yield 'delimiter: NBSP piece dropped' => ["#john#{$nbsp}#smith", $delim, self::expected('john', 'smith')];
        yield 'delimiter: BOM' => ["\u{FEFF}#john#smith", $delim, self::expected('john', 'smith')];
        yield 'delimiter: zero piece' => ['#john#0', $delim, self::expected('john', '0')];
        yield 'delimiter: no leading #' => ['john#smith', $delim, self::expected('john', 'smith')];
    }

    #[DataProvider('suffixNames')]
    public function testSuffixes(string|array $input, ClientFormat $format, array $expected): void
    {
        $this->assertSame($expected, $this->normalizer->normalize($input, $format));
    }

    public static function suffixNames(): iterable
    {
        $single = ClientFormat::SingleField;
        $split = ClientFormat::SplitField;
        $delim = ClientFormat::Delimiter;

        yield 'jr' => ['john smith jr', $single, self::expected('john', 'smith', 'Jr')];
        yield 'case-insensitive' => ['john smith JR', $single, self::expected('john', 'smith', 'Jr')];
        yield 'period' => ['john smith jr.', $single, self::expected('john', 'smith', 'Jr')];
        yield 'list spelling, first wins' => ['john smith Jr.', $single, self::expected('john', 'smith', 'Jr')];
        yield 'roman III' => ['john smith iii', $single, self::expected('john', 'smith', 'III')];
        yield 'title' => ['john smith md', $single, self::expected('john', 'smith', 'MD')];
        yield 'title with periods' => ['john smith m.d.', $single, self::expected('john', 'smith', 'MD')];
        yield 'comma before suffix' => ['john smith, jr', $single, self::expected('john', 'smith', 'Jr')];
        yield 'comma stands alone' => ['john smith , jr', $single, self::expected('john', 'smith', 'Jr')];
        yield 'comma after suffix' => ['john smith jr,', $single, self::expected('john', 'smith', 'Jr')];
        yield 'lone suffix' => ['III', $single, self::expected(null, null, 'III')];
        yield 'suffix with one name' => ['smith jr', $single, self::expected(null, 'smith', 'Jr')];
        yield 'two suffixes, input order' => ['john smith jr md', $single, self::expected('john', 'smith', 'Jr, MD')];
        yield 'two suffixes, other order' => ['john smith md jr', $single, self::expected('john', 'smith', 'MD, Jr')];
        yield 'two suffixes with commas' => ['john smith, jr, md', $single, self::expected('john', 'smith', 'Jr, MD')];

        yield 'comma stands alone between suffixes' => ['john smith jr , md', $single, self::expected('john', 'smith', 'Jr, MD')];
        yield 'commas stand alone everywhere' => ['john smith , jr , md ,', $single, self::expected('john', 'smith', 'Jr, MD')];

        // Surnames that contain suffix letters
        yield 'davis' => ['john davis', $single, self::expected('john', 'davis')];
        yield 'rivera' => ['john rivera', $single, self::expected('john', 'rivera')];
        yield 'cox' => ['john cox', $single, self::expected('john', 'cox')];
        yield 'levi' => ['john levi', $single, self::expected('john', 'levi')];
        yield 'vi inside a name' => ['vivian li', $single, self::expected('vivian', 'li')];
        yield 'iii-like surname' => ['john iiio', $single, self::expected('john', 'iiio')];

        // Short suffixes only match at the end
        yield 'middle initial V' => ['john v smith', $single, self::expected('john v', 'smith')];
        yield 'middle initial X' => ['john x smith', $single, self::expected('john x', 'smith')];
        yield 'short suffix at start' => ['jr john smith', $single, self::expected('jr john', 'smith')];

        // Compound suffixes
        yield 'estate of at start' => ['estate of john smith', $single, self::expected('john', 'smith', 'Estate of')];
        yield 'Estate Of mixed case' => ['Estate Of john smith', $single, self::expected('john', 'smith', 'Estate of')];
        yield 'estate of at end' => ['john smith estate of', $single, self::expected('john', 'smith', 'Estate of')];
        yield 'deceased' => ['john smith deceased', $single, self::expected('john', 'smith', 'Deceased')];
        yield 'curly apostrophe' => ['john smith dec’d', $single, self::expected('john', 'smith', "Dec'd")];
        yield 'estate of and jr' => ['estate of john smith jr', $single, self::expected('john', 'smith', 'Estate of, Jr')];
        yield 'compound not in the middle' => ['john estate of smith', $single, self::expected('john estate of', 'smith')];
        yield 'estate is not estate of' => ['estate john smith', $single, self::expected('estate john', 'smith')];

        // Across components
        yield 'split: suffix field' => [['john', 'smith', 'jr'], $split, self::expected('john', 'smith', 'Jr')];
        yield 'split: suffix inside last field' => [['john', 'smith jr'], $split, self::expected('john', 'smith', 'Jr')];
        yield 'split: suffix and blank field' => [['john', 'smith', 'jr', ''], $split, self::expected('john', 'smith', 'Jr')];
        yield 'split: comma in field' => [['john', 'smith,', 'jr'], $split, self::expected('john', 'smith', 'Jr')];
        yield 'split: estate of inside first field' => [['estate of john', 'smith'], $split, self::expected('john', 'smith', 'Estate of')];
        yield 'split: estate of in own fields' => [['estate', 'of', 'john', 'smith'], $split, self::expected('john', 'smith', 'Estate of')];
        yield 'split: estate of field' => [['estate of', 'john', 'smith'], $split, self::expected('john', 'smith', 'Estate of')];
        yield 'split: multi-word last name' => [['mary ann', 'de la cruz', 'jr'], $split, self::expected('mary ann', 'de la cruz', 'Jr')];
        yield 'delimiter: suffix piece' => ['#john#smith#jr', $delim, self::expected('john', 'smith', 'Jr')];
        yield 'delimiter: suffix inside piece' => ['#john#smith jr#', $delim, self::expected('john', 'smith', 'Jr')];
        yield 'delimiter: estate of piece' => ['#estate of#john#smith', $delim, self::expected('john', 'smith', 'Estate of')];
        yield 'delimiter: two suffixes' => ['#john#smith#jr#md#', $delim, self::expected('john', 'smith', 'Jr, MD')];
        yield 'delimiter: comma pieces' => ['#john#smith#,#jr#,#md#', $delim, self::expected('john', 'smith', 'Jr, MD')];
        yield 'delimiter: lone suffix' => ['#iii#', $delim, self::expected(null, null, 'III')];
    }

    #[DataProvider('badInputs')]
    public function testNormalizeThrows(mixed $input, ClientFormat $format, string $message, string $type): void
    {
        try {
            $this->normalizer->normalize($input, $format);
            $this->fail('Expected ParsingException');
        } catch (ParsingException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
            $this->assertSame($type, $e->getErrorType());
            $this->assertSame(['input' => $input], $e->getInputData());
        }
    }

    public static function badInputs(): iterable
    {
        $single = ClientFormat::SingleField;
        $split = ClientFormat::SplitField;
        $delim = ClientFormat::Delimiter;
        $empty = 'Empty input provided for normalization';

        yield 'single: empty' => ['', $single, $empty, 'empty_input'];
        yield 'single: whitespace' => ["  \t ", $single, $empty, 'empty_input'];
        yield 'single: NBSP only' => ["\u{00A0}\u{00A0}", $single, $empty, 'empty_input'];
        yield 'single: BOM only' => ["\u{FEFF}", $single, $empty, 'empty_input'];
        yield 'single: comma only' => [' , ', $single, $empty, 'empty_input'];
        yield 'split: empty array' => [[], $split, $empty, 'empty_input'];
        yield 'split: all blank' => [['', null, '  '], $split, $empty, 'empty_input'];
        yield 'delimiter: empty' => ['', $delim, $empty, 'empty_input'];
        yield 'delimiter: whitespace' => ['   ', $delim, $empty, 'empty_input'];
        yield 'delimiter: only #' => ['###', $delim, $empty, 'empty_input'];
        yield 'delimiter: blank pieces' => ['# # #', $delim, $empty, 'empty_input'];

        yield 'delimiter: no #' => ['john smith', $delim, "must contain '#'", 'missing_delimiter'];
        yield 'split: given a string' => ['john smith', $split, 'must be an array', 'invalid_type'];
        yield 'single: given an array' => [['john', 'smith'], $single, 'needs a string', 'invalid_type'];
        yield 'delimiter: given an array' => [['john', 'smith'], $delim, 'needs a string', 'invalid_type'];

        yield 'split: int field' => [['john', 5], $split, 'string or null', 'invalid_field'];
        yield 'split: array field' => [['john', ['smith']], $split, 'string or null', 'invalid_field'];
        yield 'split: bool field' => [['john', false], $split, 'string or null', 'invalid_field'];

        yield 'single: invalid UTF-8' => ["john \xB1 smith", $single, 'not valid UTF-8', 'invalid_encoding'];
        yield 'split: invalid UTF-8' => [['john', "sm\xFFith"], $split, 'not valid UTF-8', 'invalid_encoding'];
        yield 'delimiter: invalid UTF-8' => ["#john#sm\xC3", $delim, 'not valid UTF-8', 'invalid_encoding'];
    }

    public function testExceptionIsConstructible(): void
    {
        $e = new ParsingException('boom');
        $this->assertSame('boom', $e->getMessage());
        $this->assertSame([], $e->getInputData());
        $this->assertSame('parsing', $e->getErrorType());
    }

    public function testBatchKeepsShapeAndKeys(): void
    {
        $results = $this->normalizer->normalizeBatch(
            ['a' => 'john a smith', 7 => 'jane doe jr'],
            ClientFormat::SingleField
        );

        $this->assertSame([
            [
                'original_index' => 'a',
                'success' => true,
                'data' => self::expected('john a', 'smith'),
            ],
            [
                'original_index' => 7,
                'success' => true,
                'data' => self::expected('jane', 'doe', 'Jr'),
            ],
        ], $results);
        $this->assertSame(['original_index', 'success', 'data'], array_keys($results[0]));
    }

    public function testBatchWithSplitAndDelimiterFormats(): void
    {
        $split = $this->normalizer->normalizeBatch([['john', '', 'smith']], ClientFormat::SplitField);
        $this->assertSame(self::expected('john', 'smith'), $split[0]['data']);

        $delim = $this->normalizer->normalizeBatch(['#john#smith'], ClientFormat::Delimiter);
        $this->assertSame(self::expected('john', 'smith'), $delim[0]['data']);
    }

    public function testBatchEmptyInput(): void
    {
        $this->assertSame([], $this->normalizer->normalizeBatch([], ClientFormat::SingleField));
    }

    #[DataProvider('badBatchRows')]
    public function testBatchRecordsBadRowAndContinues(mixed $badRow, ClientFormat $format, array $goodRows): void
    {
        $rows = [0 => $goodRows[0], 'bad' => $badRow, 'after' => $goodRows[0]];
        $results = $this->normalizer->normalizeBatch($rows, $format);

        $this->assertCount(3, $results);
        $this->assertTrue($results[0]['success']);
        $this->assertTrue($results[2]['success']);
        $this->assertSame('after', $results[2]['original_index']);

        $failure = $results[1];
        $this->assertSame(['original_index', 'success', 'error', 'input_data'], array_keys($failure));
        $this->assertSame('bad', $failure['original_index']);
        $this->assertFalse($failure['success']);
        $this->assertIsString($failure['error']);
        $this->assertNotSame('', $failure['error']);
        $this->assertEquals(['input' => $badRow], $failure['input_data']);
    }

    public static function badBatchRows(): iterable
    {
        $single = ClientFormat::SingleField;
        $good = ['john smith'];

        yield 'null' => [null, $single, $good];
        yield 'int' => [42, $single, $good];
        yield 'float' => [1.5, $single, $good];
        yield 'bool' => [true, $single, $good];
        yield 'object' => [new \stdClass(), $single, $good];
        yield 'empty string' => ['', $single, $good];
        yield 'array for single field' => [['john', 'smith'], $single, $good];
        yield 'invalid UTF-8' => ["john \xB1", $single, $good];
        yield 'string for split field' => ['john smith', ClientFormat::SplitField, [['john', 'smith']]];
        yield 'bad field for split field' => [['john', 3], ClientFormat::SplitField, [['john', 'smith']]];
        yield 'no # for delimiter' => ['john smith', ClientFormat::Delimiter, ['#john#smith']];
        yield 'array for delimiter' => [['john'], ClientFormat::Delimiter, ['#john#smith']];
    }
}
