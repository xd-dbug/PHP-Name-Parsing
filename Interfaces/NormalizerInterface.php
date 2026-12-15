<?php

namespace App\Interfaces;

use App\ClientFormat;
use App\Exception\ParsingException;

/**
 * Normalizes client name data into first name, middle name, last name and suffix.
 */
interface NormalizerInterface
{
    /**
     * Normalize one name.
     *
     * @param string|array $input A string for SingleField and Delimiter, an array of fields for SplitField
     * @param ClientFormat $format The layout the client uses
     * @return array{first_name: ?string, middle_name: null, last_name: ?string, suffix: ?string}
     * @throws ParsingException If the input is empty, has the wrong type for the format, or isn't valid UTF-8
     */
    public function normalize(string|array $input, ClientFormat $format): array;

    /**
     * Normalize the rows of one client's file. A bad row never stops the batch.
     *
     * Each result has 'original_index' (the caller's array key) and 'success', then
     * 'data' on success, or 'error' and 'input_data' on failure.
     *
     * @param array $inputs Rows, in the given format
     * @param ClientFormat $format The layout the client uses
     * @return array<int, array<string, mixed>>
     */
    public function normalizeBatch(array $inputs, ClientFormat $format): array;
}
