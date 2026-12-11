<?php

namespace App;

use App\Exception\ParsingException;
use App\Interfaces\NormalizerInterface;

/**
 * Name Normalizer
 * 
 * Handles normalization of inconsistent name formats from multiple clients.
 * Supports three input formats:
 * 1. Single field: "john a smith"
 * 2. Split fields: ["john", "a", "smith"]
 * 3. Delimiter format: "#john#a#smith#"
 * 
 * Also handles suffixes (Jr, Sr, III, Estate of, etc.)
 */
class NameNormalizer implements NormalizerInterface
{
    private array $suffixes;
    private string $delimiter = '#';
    
    public function __construct()
    {
        $configPath = dirname(dirname(__DIR__)) . '/config/suffixes.php';
        
        if (file_exists($configPath)) {
            $this->suffixes = require $configPath;
        } else {
            // Default suffix list if config not found
            $this->suffixes = $this->getDefaultSuffixes();
        }
    }
    
    /**
     * Normalize a name input to standard format.
     */
    public function normalize(string $input): array
    {
        try {
            $inputData = [
                'raw_input' => $input,
                'original_length' => strlen($input),
                'format_detected' => null
            ];
            
            // Clean whitespace
            $cleanedInput = $this->trimWhitespace($input);
            
            if (empty($cleanedInput)) {
                throw new ParsingException(
                    'Empty input provided for normalization',
                    ['error_type' => 'empty_input']
                );
            }
            
            // Detect format type
            $parts = $this->detectFormat($input, $cleanedInput);
            $inputData['format_detected'] = $this->getFormatType();
            
            // Extract suffix first (before splitting)
        } catch (\Exception $e) {
            throw new ParsingException(
                'Normalization failed: ' . $e->getMessage(),
                ['error_type' => $e->getCode() ?? 'unknown']
            );
        }
        
        return [
            'first_name' => $normalized['first_name'] ?? null,
            'middle_name' => $normalized['middle_name'] ?? null,
            'last_name' => $normalized['last_name'] ?? null,
            'suffix' => $normalized['suffix'] ?? null,
        ];
    }
    
    /**
     * Normalize multiple names at once (batch processing).
     */
    public function normalizeBatch(array $inputs): array
    {
        $results = [];
        
        foreach ($inputs as $index => $input) {
            try {
                if (is_string($input)) {
                    $normalized = $this->normalize($input);
                    $results[] = [
                        'original_index' => $index,
                        'success' => true,
                        'data' => $normalized
                    ];
                } else {
                    throw new \InvalidArgumentException(
                        'Batch input must contain only strings'
                    );
                }
            } catch (ParsingException $e) {
                $results[] = [
                    'original_index' => $index,
                    'success' => false,
                    'error' => $e->getMessage(),
                    'input_data' => $e->getInputData()
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'original_index' => $index,
                    'success' => false,
                    'error' => 'Normalization failed: ' . $e->getMessage()
                ];
            }
        }
        
        return $results;
    }
    
    /**
     * Detect the format type of a name input.
     */
    public function detectFormat(string $input): string
    {
        $cleanedInput = trim($input);
        
        // Check for delimiter format (Client 3)
        if (str_contains($cleanedInput, '#')) {
            return 'delimiter';
        }
        
        // Count fields based on space separators
        $fields = preg_split('/\s+/', $cleanedInput);
        $fieldCount = count(array_filter($fields));
        
        // Check internal structure of single field (Client 1)
        if ($fieldCount === 1) {
            $singleField = $fields[0];
            $innerParts = explode(' ', trim($singleField));
            
            if (count($innerParts) >= 2 && str_contains($singleField, ' ')) {
                return 'single_field'; // Client 1 style: "john a smith"
            }
        }
        
        // Multiple fields with no obvious delimiters = split fields (Client 2)
        return 'split_field';
    }
    
    /**
     * Get the detected format type from current state.
     */
    private function getFormatType(): string
    {
        if (!isset($this->lastFormat)) {
            $cleanedInput = trim($this->currentInput);
            return $this->detectFormat($this->currentInput);
        }
        
        return $this->lastFormat;
    }
    
    /**
     * Check if input matches delimiter-based format with multiple parts.
     */
    private function isDelimiterFormat(string $input): bool
    {
        $parts = explode('#', trim($input));
        $cleanParts = array_filter(array_map('trim', $parts), fn($p) => !empty($p));
        
        return count($cleanParts) >= 3;
    }
    
    /**
     * Check if input appears to be single field format.
     */
    private function isSingleFieldFormat(string $name): bool
    {
        // Has spaces but no delimiters like # or comma
        return str_contains($name, ' ') && 
               !str_contains($name, '#') && 
               !str_contains($name, ',');
    }
    
    /**
     * Check if input is already split into individual fields.
     */
    private function isSplitFieldFormat(string $input): bool
    {
        // Count number of space-separated fields
        $fields = preg_split('/\s+/', trim($input));
        $fieldCount = count(array_filter($fields, fn($f) => !empty(trim($f))));
        
        return ($fieldCount <= 4 && 
               !str_contains($input, '#') && 
               !str_contains($input, ','));
    }
    
    /**
     * Check if string ends with suffix (case-insensitive).
     */
    private function endsWithSuffix(array $parts, string $suffix): bool
    {
        $cleanParts = array_map('trim', $parts);
        $lastPart = end($cleanParts);
        
        // Normalize both to title case for comparison
        $normalizedSuffix = $this->normalizeSuffixCase($suffix);
        $lastPartNormalized = str_title($lastPart);
        
        return str_starts_with(strtoupper($lastPart), strtoupper($suffix));
    }
    
    /**
     * Check if string contains a suffix anywhere (for compound suffixes).
     */
    private function containsSuffix(string $str, string $suffix): bool
    {
        $normalizedStr = str_replace([' ', '\t', '\n'], '', $str);
        $normalizedSuffix = str_replace([' ', '\t', '\n'], '', $suffix);
        
        return str_contains($normalizedStr, strtoupper($suffix));
    }
    
    /**
     * Extract suffix from name parts.
     */
    private function extractSuffix(array $parts): array
    {
        $cleanParts = array_map('trim', $parts);
        $originalCount = count($parts);
        $cleanedParts = array_filter($cleanParts, fn($p) => !empty($p));
        $filteredCount = count($cleanedParts);
        
        $suffixMatch = null;
        $remainingParts = $cleanedParts;
        
        // Check for short suffixes first (most common case: at end of last name)
        if ($originalCount > 0 && $filteredCount >= 2) {
            foreach ($this->suffixes['short'] as $suffix) {
                $lastPart = end($cleanedParts);
                
                // Common pattern: "smith jr" -> last part is "Jr" or "jr"
                $lastPartLower = strtolower($lastPart);
                $suffixLower = strtolower($suffix);
                
                if (str_contains($lastPartLower, $suffixLower) || 
                    str_ends_with(strtolower($lastPart), strtolower($suffix))) {
                    $suffixMatch = ucfirst($suffix);
                    $remainingParts = array_slice($cleanedParts, 0, -1);
                    break;
                }
            }
        }
        
        // If no short suffix found, check for compound suffixes at start
        if (!$suffixMatch && count($remainingParts) >= 2) {
            foreach ($this->suffixes['compound'] as $suffix) {
                if (str_starts_with(implode(' ', $remainingParts), strtoupper($suffix))) {
                    $suffixMatch = $suffix;
                    // Remove the suffix from remaining parts
                    $prefixLength = strlen($suffix) + 1; // +1 for space
                    $tempString = implode(' ', $remainingParts);
                    
                    if (str_starts_with($tempString, strtoupper($suffix) . ' ')) {
                        $remainingParts = preg_split('/\s+/', substr($tempString, $prefixLength));
                        $remainingParts = array_filter($remainingParts, fn($p) => !empty($p));
                    }
                    break;
                }
            }
        }
        
        return [
            'suffix' => $suffixMatch ?? null,
            'parts' => $remainingParts
        ];
    }
    
    /**
     * Split name parts based on format type.
     */
    private function splitNameParts(array $parts, string $formatType): array
    {
        $normalized = [
            'first_name' => null,
            'middle_name' => null,
            'last_name' => null
        ];
        
        $cleanedParts = array_map('trim', $parts);
        $cleanedParts = array_filter($cleanedParts, fn($p) => !empty($p));
        
        if (empty($cleanedParts)) {
            return $normalized;
        }
        
        $partCount = count($cleanedParts);
        
        switch ($formatType) {
            case 'single_field':
                // Format: "john a smith" with spaces inside one field
                $tempString = implode(' ', $parts);
                $innerParts = explode(' ', trim($tempString));
                $innerParts = array_filter(array_map('trim', $innerParts), fn($p) => !empty($p));
                
                if (count($innerParts) >= 2) {
                    $normalized['first_name'] = reset($innerParts);
                    $normalized['last_name'] = end($innerParts);
                    if (count($innerParts) > 2) {
                        $middleParts = array_slice($innerParts, 1, -1);
                        $normalized['middle_name'] = count($middleParts) > 1 
                            ? implode(' ', $middleParts) 
                            : reset($middleParts);
                    }
                } else if (count($innerParts) === 2) {
                    // Only first and last
                    $normalized['first_name'] = $innerParts[0];
                    $normalized['last_name'] = $innerParts[1];
                }
                break;
                
            case 'split_field':
                // Format: ["john", "a", "smith"] as separate fields
                if ($partCount === 3) {
                    $normalized['first_name'] = $cleanedParts[0];
                    $normalized['middle_name'] = $cleanedParts[1];
                    $normalized['last_name'] = $cleanedParts[2];
                } elseif ($partCount === 2) {
                    $normalized['first_name'] = $cleanedParts[0];
                    $normalized['last_name'] = $cleanedParts[1];
                } elseif ($partCount >= 4) {
                    $normalized['first_name'] = $cleanedParts[0];
                    $normalized['last_name'] = end($cleanedParts);
                    if (count($cleanedParts) > 2) {
                        $middleParts = array_slice($cleanedParts, 1, -1);
                        $normalized['middle_name'] = implode(' ', $middleParts);
                    }
                }
                break;
                
            case 'delimiter':
                // Format: "#john#a#smith#" or "#john#smith#"
                if (count($cleanedParts) >= 3) {
                    $normalized['first_name'] = $cleanedParts[0];
                    $normalized['middle_name'] = $cleanedParts[1];
                    $normalized['last_name'] = end($cleanedParts);
                } elseif (count($cleanedParts) === 2) {
                    $normalized['first_name'] = $cleanedParts[0];
                    $normalized['last_name'] = $cleanedParts[1];
                }
                break;
        }
        
        return $normalized;
    }
    
    /**
     * Clean and trim whitespace from string.
     */
    private function trimWhitespace(string $str): string
    {
        return preg_replace('/\s+/', ' ', trim($str));
    }
    
    /**
     * Normalize suffix case for comparison (Title Case).
     */
    private function normalizeSuffixCase(string $suffix): string
    {
        // Convert to title case: "JR" -> "Jr", "III" -> "III", etc.
        if (preg_match('/^[a-z]+/', $suffix, $matches)) {
            return $this->titleCase($matches[0]) . strtoupper(substr($suffix, strlen($matches[0])));
        }
        return $suffix;
    }
    
    /**
     * Title case conversion helper.
     */
    private function titleCase(string $str): string
    {
        return ucwords(strtolower($str));
    }
    
    /**
     * Create empty result structure.
     */
    private function createEmptyResult(): array
    {
        return [
            'first_name' => null,
            'middle_name' => null,
            'last_name' => null,
            'suffix' => null
        ];
    }
    
    /**
     * Get default suffix configuration if external config not available.
     */
    private function getDefaultSuffixes(): array
    {
        return [
            'short' => [
                'Jr', 'Sr', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X',
                'Junior', 'Senior', 'Jr.', 'Sr.',
                'Md', 'PharmD', 'DDS', 'DC', 'EdD'
            ],
            'compound' => [
                'Estate of', 'Deceased', 'Living Trust of',
                'Trustee of', 'Beneficiary of', 'Guardianship of',
                'Dec\'d', 'Decd', 'Died', 'Late'
            ]
        ];
    }
}
