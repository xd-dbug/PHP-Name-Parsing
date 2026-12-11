<?php

namespace Tests;

use App\NameNormalizer;
use PHPUnit\Framework\TestCase;

class NameNormalizerTest extends TestCase
{
    private NameNormalizer $normalizer;
    
    protected function setUp(): void
    {
        $this->normalizer = new NameNormalizer();
    }
    
    public function testSingleFieldFormat()
    {
        // Client 1: Single field "john a smith"
        $input = 'john a smith';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('a', $result['middle_name']);
        $this->assertEquals('smith', $result['last_name']);
        $this->assertNull($result['suffix']);
    }
    
    public function testSingleFieldWithSuffix()
    {
        // Single field with suffix: "john a smith Jr"
        $input = 'john a smith Jr';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('a', $result['middle_name']);
        $this->assertEquals('smith', $result['last_name']);
        $this->assertEquals('Jr', $result['suffix']);
    }
    
    public function testSplitFieldFormat()
    {
        // Client 2: Split fields ["john", "a", "smith"]
        $input = ['john', 'a', 'smith'];
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('a', $result['middle_name']);
        $this->assertEquals('smith', $result['last_name']);
        $this->assertNull($result['suffix']);
    }
    
    public function testDelimiterFormat()
    {
        // Client 3: Delimiter format "#john#a#smith#"
        $input = '#john#a#smith#';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('a', $result['middle_name']);
        $this->assertEquals('smith', $result['last_name']);
        $this->assertNull($result['suffix']);
    }
    
    public function testDelimiterFormatWithSuffix()
    {
        // Delimiter format with suffix: "#john#smith#Jr#"
        $input = '#john#smith#Jr#';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('smith', $result['last_name']);
        $this->assertNull($result['middle_name']);
        $this->assertEquals('Jr', $result['suffix']);
    }
    
    public function testSingleFieldWithMultipleParts()
    {
        // Complex single field: "john q a smith" (first, middle initial, middle name, last)
        $input = 'john q a smith';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('q a', $result['middle_name']); // Middle initial + name combined
        $this->assertEquals('smith', $result['last_name']);
    }
    
    public function testSplitFieldWithExtraParts()
    {
        // Split field with extra parts: ["john", "a", "b", "smith"]
        $input = ['john', 'a', 'b', 'smith'];
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('a b', $result['middle_name']);
        $this->assertEquals('smith', $result['last_name']);
    }
    
    public function testLeadingTrailingWhitespace()
    {
        // Test handling of leading/trailing whitespace
        $input = '  john a smith  ';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('a', $result['middle_name']);
        $this->assertEquals('smith', $result['last_name']);
    }
    
    public function testExtraSpacesWithinName()
    {
        // Test extra spaces: "john   a   smith"
        $input = 'john   a   smith';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('a', $result['middle_name']);
        $this->assertEquals('smith', $result['last_name']);
    }
    
    public function testSplitFieldWithExtraSpaces()
    {
        // Test split field with extra spaces: ["  john  ", "  a  ", "  smith  "]
        $input = ['  john  ', '  a  ', '  smith  '];
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('a', $result['middle_name']);
        $this->assertEquals('smith', $result['last_name']);
    }
    
    public function testDelimiterWithExtraSpaces()
    {
        // Test delimiter format with extra spaces: "#  john  #  a  #  smith  #"
        $input = '#  john  #  a  #  smith  #';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('a', $result['middle_name']);
        $this->assertEquals('smith', $result['last_name']);
    }
    
    public function testDetectFormat()
    {
        // Test format detection for single field
        $singleField = 'john a smith';
        $format = $this->normalizer->detectFormat($singleField);
        $this->assertEquals('single_field', $format);
        
        // Test format detection for split field
        $splitField = ['john', 'a', 'smith'];
        $format = $this->normalizer->detectFormat(implode(' ', $splitField));
        $this->assertEquals('split_field', $format);
        
        // Test format detection for delimiter
        $delimiter = '#john#a#smith#';
        $format = $this->normalizer->detectFormat($delimiter);
        $this->assertEquals('delimiter', $format);
    }
    
    public function testBatchNormalization()
    {
        $inputs = [
            'john a smith',
            ['john', 'a', 'smith'],
            '#jane#dow#jones#',
            'robert e lee Jr'
        ];
        
        $results = $this->normalizer->normalizeBatch($inputs);
        
        $this->assertCount(4, $results);
        
        // Check each result has success flag
        foreach ($results as $result) {
            $this->assertArrayHasKey('success', $result);
            $this->assertArrayHasKey('original_index', $result);
            if ($result['success']) {
                $this->assertArrayHasKey('data', $result);
            } else {
                $this->assertArrayHasKey('error', $result);
            }
        }
    }
    
    public function testBatchNormalizationWithFailures()
    {
        $inputs = [
            'valid name here',
            '',  // empty input should fail
            null,  // null should fail
        ];
        
        $results = $this->normalizer->normalizeBatch($inputs);
        
        $this->assertCount(3, $results);
        
        // First should succeed
        $this->assertTrue($results[0]['success']);
        
        // Second and third should fail
        $this->assertFalse($results[1]['success']);
        $this->assertFalse($results[2]['success']);
    }
    
    public function testNumericOnlyInput()
    {
        // Test input that is only numbers (like "III" or "IV")
        $input = 'III';
        $result = $this->normalizer->normalize($input);
        
        // Should be treated as suffix since it's numeric-only
        $this->assertEquals('III', $result['suffix']);
    }
    
    public function testRomanNumerals()
    {
        // Test Roman numerals in various formats
        $testCases = [
            ['John Smith III', 'Smith', null, 'III'],
            ['#john#smith#II#', 'John', null, 'II'],
            ['robert a lee IV', 'Robert', 'a', 'Lee'] // IV is part of name here, not suffix
        ];
        
        foreach ($testCases as [$input, $expectedFirstName, $expectedMiddle, $expectedSuffix]) {
            $result = $this->normalizer->normalize($input);
            
            if ($expectedSuffix !== null) {
                $this->assertEquals($expectedFirstName, $result['first_name']);
                $this->assertEquals($expectedMiddle, $result['middle_name']);
                $this->assertEquals($expectedSuffix, $result['suffix']);
            } else {
                $this->assertEquals($expectedFirstName, $result['first_name']);
                $this->assertEquals($expectedMiddle, $result['middle_name']);
            }
        }
    }
    
    public function testEstateOfSuffix()
    {
        // Test compound suffix: "Estate of John Smith"
        $input = 'Estate of john smith';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('smith', $result['last_name']);
        $this->assertEquals('Estate of', $result['suffix']);
    }
    
    public function testDeceasedSuffix()
    {
        // Test deceased suffix: "Deceased John Smith"
        $input = 'Deceased john smith';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('john', $result['first_name']);
        $this->assertEquals('smith', $result['last_name']);
        $this->assertEquals('Deceased', $result['suffix']);
    }
    
    public function testProfessionalTitles()
    {
        // Test professional titles that should NOT be treated as suffixes
        // These are typically part of the name, not generation indicators
        
        $input = 'Dr. John Smith MD';
        $result = $this->normalizer->normalize($input);
        
        $this->assertEquals('John', $result['first_name']);
        $this->assertEquals('Smith', $result['last_name']);
        // Professional titles should not create suffix unless configured
    }
    
    public function testTwoPartName()
    {
        // Test simple two-part names (first + last only)
        $testCases = [
            'john smith' => ['john', null, 'smith', null],
            ['#john#smith#'] => ['john', null, 'smith', null],
            ['John', 'Smith'] => ['John', null, 'Smith', null]
        ];
        
        foreach ($testCases as $input => $expected) {
            $result = $this->normalizer->normalize($input);
            
            $this->assertEquals(
                $expected[0], $result['first_name'],
                "First name mismatch for input: " . var_export($input, true)
            );
            
            if ($expected[1] !== null) {
                $this->assertEquals(
                    $expected[1], $result['middle_name'],
                    "Middle name mismatch for input: " . var_export($input, true)
                );
            } else {
                $this->assertNull(
                    $result['middle_name'],
                    "Middle name should be null for input: " . var_export($input, true)
                );
            }
            
            $this->assertEquals(
                $expected[2], $result['last_name'],
                "Last name mismatch for input: " . var_export($input, true)
            );
            
            $this->assertEquals(
                $expected[3], $result['suffix'],
                "Suffix mismatch for input: " . var_export($input, true)
            );
        }
    }
    
    public function testEmptyInput()
    {
        // Test empty string handling
        $input = '';
        
        try {
            $this->normalizer->normalize($input);
            $this->fail('Should throw exception for empty input');
        } catch (\Exception $e) {
            $this->assertStringContainsString('Empty input', $e->getMessage());
        }
    }
    
    public function testWhitespaceOnlyInput()
    {
        // Test whitespace-only input
        $input = '   ';
        
        try {
            $this->normalizer->normalize($input);
            $this->fail('Should throw exception for whitespace-only input');
        } catch (\Exception $e) {
            $this->assertStringContainsString('Empty', $e->getMessage());
        }
    }
}
