<?php

namespace App\Exception;

class ParsingException extends \RuntimeException
{
    /**
     * Create a new exception instance with context.
     */
    public function __construct(
        string $message,
        private array $inputData = [],
        private string $errorType = 'parsing'
    ) {
        parent::__construct($message);
        
        $this->code = \Exception::CUSTOM;
    }
    
    /**
     * Get the input data that caused the parsing error.
     */
    public function getInputData(): array
    {
        return $this->inputData;
    }
    
    /**
     * Get the error type (parsing, validation, etc.).
     */
    public function getErrorType(): string
    {
        return $this->errorType;
    }
}
