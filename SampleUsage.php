<?php

/**
 * Demo of NameNormalizer: the three client formats, suffixes, and a batch with one bad row.
 * Run: php SampleUsage.php
 */

require __DIR__ . '/vendor/autoload.php';

use App\ClientFormat;
use App\Exception\ParsingException;
use App\NameNormalizer;

$normalizer = new NameNormalizer();

function show(string $label, array $name): void
{
    echo str_pad($label, 38) . json_encode($name) . PHP_EOL;
}

echo "Three client formats" . PHP_EOL;
show('Client 1: john a smith', $normalizer->normalize('john a smith', ClientFormat::SingleField));
show('Client 2: john | | smith', $normalizer->normalize(['john', '', 'smith'], ClientFormat::SplitField));
show('Client 3: #john#a#smith', $normalizer->normalize('#john#a#smith', ClientFormat::Delimiter));

echo PHP_EOL . "Suffixes" . PHP_EOL;
show('john smith jr', $normalizer->normalize('john smith jr', ClientFormat::SingleField));
show('estate of john smith', $normalizer->normalize('estate of john smith', ClientFormat::SingleField));
show('john v smith (V is a middle initial)', $normalizer->normalize('john v smith', ClientFormat::SingleField));
show('#john#smith#jr#md#', $normalizer->normalize('#john#smith#jr#md#', ClientFormat::Delimiter));

echo PHP_EOL . "A single bad input throws" . PHP_EOL;
try {
    $normalizer->normalize('   ', ClientFormat::SingleField);
} catch (ParsingException $e) {
    echo $e->getErrorType() . ': ' . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . "Batch of one client's file, the second row fails" . PHP_EOL;
$rows = ['john a smith', null, 'jane doe iii'];
foreach ($normalizer->normalizeBatch($rows, ClientFormat::SingleField) as $result) {
    echo json_encode($result) . PHP_EOL;
}
