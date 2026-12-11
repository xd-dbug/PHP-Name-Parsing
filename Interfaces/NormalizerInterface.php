<?php

namespace App\Interfaces;

/**
 * Name Normalizer Interface
 * 
 * Defines the contract for normalizing name formats from different clients.
 */
interface NormalizerInterface
{
    /**
     * Normalize a name input to standard format.
     * 
     * @param string $input The raw name input (any format)
     * @return array Normalized result with first, middle, last name and suffix
     * @throws ParsingException If normalization fails
     */
    public function normalize(string $input): array;
    
    /**
     * Normalize multiple names at once (batch processing).
     * 
     * @param array $inputs Array of raw name inputs
     * @return array Array of normalized results
     * @throws ParsingException If any normalization fails
     */
    public function normalizeBatch(array $inputs): array;
    
    /**
     * Detect the format type of a name input.
     * 
     * @param string $input The raw name input
     * @return string Format type: 'single_field', 'split_field', or 'delimiter'
     */
    public function detectFormat(string $input): string;
    
    /**
     * Get version information.
     * 
     * @return array Version details
     */
    public function getVersion(): array;
}
