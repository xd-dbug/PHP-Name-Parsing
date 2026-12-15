<?php

namespace App;

/**
 * How a client lays out a name. The caller says which one; it is never guessed.
 */
enum ClientFormat: string
{
    /** Client 1: one string, "john a smith". */
    case SingleField = 'single_field';

    /** Client 2: one array element per component, ["john", "a", "smith"]. */
    case SplitField = 'split_field';

    /** Client 3: one string split by '#', "#john#a#smith". */
    case Delimiter = 'delimiter';
}
