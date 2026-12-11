<?php

/**
 * Sample Usage Demonstration for Name Normalizer
 * 
 * This file demonstrates how to use the NameNormalizer class with various
 * input formats from different clients.
 */

use App\NameNormalizer;

require_once __DIR__ . '/../vendor/autoload.php';

class NameNormalizationDemo
{
    private $normalizer;
    
    public function __construct()
    {
        $this->normalizer = new NameNormalizer();
    }
    
    /**
     * Demonstrate all three client formats.
     */
    public function demonstrateFormats(): void
    {
        echo "\n=== DEMONSTRATING ALL THREE CLIENT FORMATS ===\n\n";
        
        // Format 1: Single field with spaces (Client 1)
        echo "1. Client 1 - Single Field Format:\n";
        echo "   Input: 'john a smith'\n";
        $result = $this->normalizer->normalize('john a smith');
        print_r($result);
        
        // Format 2: Split fields (Client 2)
        echo "\n\n2. Client 2 - Split Fields:\n";
        echo "   Input: ['john', 'a', 'smith']\n";
        $result = $this->normalizer->normalize(['john', 'a', 'smith']);
        print_r($result);
        
        // Format 3: Delimiter format (Client 3)
        echo "\n\n3. Client 3 - Delimiter Format:\n";
        echo "   Input: '#john#a#smith#'\n";
        $result = $this->normalizer->normalize('#john#a#smith#');
        print_r($result);
    }
    
    /**
     * Demonstrate suffix handling.
     */
    public function demonstrateSuffixes(): void
    {
        echo "\n=== DEMONSTRATING SUFFIX HANDLING ===\n\n";
        
        $testCases = [
            'john a smith Jr' => ['Jr'],
            '#john#a#smith#Sr#' => ['Sr'],
            'robert e lee III' => ['III'],
            'michael thompson II' => ['II'],
            'maria rae Garcia IV' => ['IV'],
            'Estate of john smith' => ['Estate of'],
            'Deceased John Smith' => ['Deceased'],
            'Living Trust of jane doe' => ['Living Trust of']
        ];
        
        foreach ($testCases as $input => $expectedSuffix) {
            echo "Input: '$input'\n";
            $result = $this->normalizer->normalize($input);
            
            if (in_array($result['suffix'], $expectedSuffix, true)) {
                echo "✓ Suffix correctly extracted: '{$result['suffix']}'\n";
            } else {
                echo "! Expected suffix {$expectedSuffix}, got: " . var_export($result['suffix'], true) . "\n";
            }
            
            echo "   First: '{$result['first_name']}', Middle: '{$result['middle_name']}', Last: '{$result['last_name']}'\n";
        }
    }
    
    /**
     * Demonstrate edge cases.
     */
    public function demonstrateEdgeCases(): void
    {
        echo "\n=== DEMONSTRATING EDGE CASES ===\n\n";
        
        $testCases = [
            // Whitespace handling
            '  john a smith  ' => "leading/trailing whitespace",
            'john   a   smith' => "extra spaces within name",
            
            // Mixed formats with suffixes
            '#john#smith# Jr#' => "delimiter format with trailing suffix",
            ['#john', '#smith', '#Jr#'] => "split field with suffix elements",
            
            // Complex middle names
            'john q a smith' => "multiple middle name parts",
            '#j#doe#' => "single-letter first and last name"
        ];
        
        foreach ($testCases as $input => $description) {
            echo "Test: $description\n";
            echo "Input: '" . str_replace(['#', "\n"], ['&hash;', '<br>'], $input) . "'\n";
            
            try {
                $result = $this->normalizer->normalize($input);
                
                if (!empty($result['first_name'])) {
                    echo "✓ Success\n";
                    echo "  Output: F: '{$result['first_name']}', M: '{$result['middle_name']}', L: '{$result['last_name']}', S: '{$result['suffix']}'\n";
                } else {
                    echo "! Warning: No first name extracted\n";
                }
            } catch (\Exception $e) {
                echo "! Error: {$e->getMessage()}\n";
            }
            
            echo "\n";
        }
    }
    
    /**
     * Demonstrate batch processing.
     */
    public function demonstrateBatch(): void
    {
        echo "\n=== DEMONSTRATING BATCH PROCESSING ===\n\n";
        
        $batchInputs = [
            'john a smith',              // Client 1 format
            ['jane', 'marie', 'dow'],   // Client 2 format
            '#robert#lee#jones#Jr#',    // Client 3 with suffix
            '#mary#white#',              // Client 3, two parts
            'David Michael Brown II',    // Single field with Roman numeral
        ];
        
        $results = $this->normalizer->normalizeBatch($batchInputs);
        
        echo "Processing {$count} inputs...\n\n";
        
        foreach ($results as $index => $result) {
            echo "Input #{$result['original_index']}: ";
            
            if ($result['success']) {
                echo "✓ SUCCESS\n";
                $data = $result['data'];
                echo "   Output: " . json_encode($data, JSON_PRETTY_PRINT);
            } else {
                echo "! FAILED\n";
                echo "   Error: {$result['error']}\n";
            }
            
            echo "\n";
        }
    }
    
    /**
     * Demonstrate format detection.
     */
    public function demonstrateFormatDetection(): void
    {
        echo "\n=== DEMONSTRATING FORMAT DETECTION ===\n\n";
        
        $testInputs = [
            'john a smith' => 'single_field',
            ['first', 'middle', 'last'] => 'split_field',
            '#j#d#s#' => 'delimiter',
            'Mary Jane Watson Spiderman' => 'single_field' // Could be ambiguous
        ];
        
        foreach ($testInputs as $input => $expectedFormat) {
            echo "Input: " . var_export($input, true);
            $format = $this->normalizer->detectFormat($input);
            
            if (is_array($input)) {
                $output = implode(' ', $input);
            } else {
                $output = $input;
            }
            
            echo "\nDetected as: {$format}\n";
            
            if ($expectedFormat) {
                echo "Expected: {$expectedFormat} - ";
                if (strcasecmp($format, $expectedFormat) === 0) {
                    echo "✓ Match\n";
                } else {
                    echo "✗ Mismatch\n";
                }
            }
            
            echo "\n";
        }
    }
    
    /**
     * Full end-to-end example with JSON conversion.
     */
    public function demonstrateJsonConversion(): void
    {
        echo "\n=== DEMONSTRATING JSON OUTPUT ===\n\n";
        
        $normalizer = new NameNormalizer();
        
        // Process multiple formats and convert to JSON
        $examples = [
            'john a smith' => "Client 1 format",
            ['Mary', 'Louise', 'Johnson'] => "Client 2 format",
            '#robert#lee#jones#' => "Client 3 format"
        ];
        
        foreach ($examples as $input => $description) {
            $normalized = $normalizer->normalize($input);
            
            // Pretty print the normalized result
            $jsonOutput = json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            
            echo "$description\n";
            echo "Input: " . var_export($input, true) . "\n";
            echo "Normalized:\n$jsonOutput\n\n";
        }
    }
    
    /**
     * Real-world scenarios.
     */
    public function demonstrateRealWorld(): void
    {
        echo "\n=== REAL-WORLD SCENARIOS ===\n\n";
        
        $scenarios = [
            // Property listing names from different clients
            'Property Manager 1 sends:',
                "john a smith",
                'john q a smith',
                'michael thompson',
                
            "Property Manager 2 sends:",
                ['david', 'richardson'],
                ['elizabeth', 'a', 'harris'],
                ['thomas', 'j', 'williams', 'jr'],
                
            "Property Manager 3 sends:",
                '#alice#miller#',
                '#bobby#brown#II#',
                '#charles#davis#III#',
                '#estate of#smith#trust#'
        ];
        
        $scenarios = [
            ['john a smith' => "Client 1: Simple name", 'michael thompson' => "Client 1: Two-part name"],
            ['david richardson' => "Client 2: First + last", ['elizabeth', 'a', 'harris'] => "Client 2: Three parts"],
            ['#bobby#brown#II#' => "Client 3 with suffix", '#alice#miller#' => "Client 3: Two parts"]
        ];
        
        foreach ($scenarios as $scenario) {
            echo $scenario[$description];
            echo "\nInput: ";
            
            if (is_array($scenario['input'])) {
                echo implode(', ', $scenario['input']);
            } else {
                echo $scenario['input'];
            }
            echo "\n";
            
            $normalizer = new NameNormalizer();
            $result = $normalizer->normalize($scenario['input']);
            
            echo "Normalized:\n";
            echo json_encode($result, JSON_PRETTY_PRINT) . "\n\n";
        }
    }
}

// Run demonstration if executed directly
if (php_sapi_name() === 'cli') {
    $demo = new NameNormalizationDemo();
    
    echo "==========================================\n";
    echo "   NAME NORMALIZER DEMONSTRATION\n";
    echo "==========================================\n\n";
    
    $demo->demonstrateFormats();
    $demo->demonstrateSuffixes();
    $demo->demonstrateEdgeCases();
    $demo->demonstrateBatch();
    $demo->demonstrateFormatDetection();
    $demo->demonstrateJsonConversion();
    $demo->demonstrateRealWorld();
    
    echo "==========================================\n";
    echo "   DEMONSTRATION COMPLETE\n";
    echo "==========================================\n\n";
}
