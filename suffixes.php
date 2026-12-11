<?php
/**
 * Suffix Configuration for Name Normalizer
 * 
 * Defines known generation and compound suffixes to extract from names.
 */

return [
    /**
     * Short suffixes (generation indicators, professional titles)
     * These typically appear at the end of the last name.
     */
    'short' => [
        // Generational suffixes (most common)
        'Jr', 'Sr', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X',
        
        // Full forms
        'Junior', 'Senior',
        
        // Abbreviated with periods
        'Jr.', 'Sr.', 'II.', 'III.', 'IV.',
        
        // Professional titles that can also appear as suffixes
        'MD', 'DO', 'DDS', 'DC', 'EdD', 'PharmD',
    ],
    
    /**
     * Compound suffixes (estate, trust, death-related)
     * These typically appear at the beginning of the name or after it.
     */
    'compound' => [
        // Estate/trust designations
        'Estate of', 'Trustee of', 'Living Trust of',
        
        // Ownership designations
        'Beneficiary of', 'Guardianship of',
        
        // Death-related terms
        "Dec'd", "Decd", 'Died', 'Late'
    ],
    
    /**
     * Numeric patterns for detection
     */
    'numeric_patterns' => [
        // Pure numeric string (1+, 2-, or multi-digit)
        '#^\d+$#',
        
        # Roman numeral only strings (I-V, II-IX, X, etc.)
        '#^([IVX]+)$#'
    ]
];
