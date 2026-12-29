<?php
declare(strict_types=1);

function norm7b(string $text, string $mode, array $maps): string
{
    $text = strtr($text, $maps[$mode === 'native' ? 'native' : 'fold']);
    if ($mode === 'neg') {
        $text = preg_replace('/(*UCP)\b(degil\w*|yok\w*|hic|diyem\w+|\w+(?:miyor|miyorlar|miyoru[mz]|madi\w*|medi\w*|miyo\w*))\b/u',
            '$1 olumsuzlukizi', $text) ?? $text;
    }
    return $text;
}

function terms7b(string $text, array $block): iterable
{
    [$minimum, $maximum] = $block['ngram'];
    if ($block['type'] === 'word') {
        preg_match_all('/[\p{L}\p{N}_]{2,}/u', $text, $matched);
        $tokens = $matched[0];
        $count = count($tokens);
        for ($n = $minimum; $n <= $maximum; $n++) {
            for ($i = 0; $i + $n <= $count; $i++) {
                yield implode(' ', array_slice($tokens, $i, $n));
            }
        }
        return;
    }
    foreach (preg_split('/[\s\x{001c}-\x{001f}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
        $word = ' '.$word.' ';
        $length = mb_strlen($word, 'UTF-8');
        for ($n = $minimum; $n <= $maximum; $n++) {
            yield mb_substr($word, 0, $n, 'UTF-8');
            for ($i = 1; $i + $n <= $length; $i++) {
                yield mb_substr($word, $i, $n, 'UTF-8');
            }
            if ($n >= $length) {
                break;
            }
        }
    }
}

function score7b(string $text, array $task, array $maps): array
{
    $text = norm7b($text, $task['norm'], $maps);
    $score = $task['bias'];
    foreach ($task['blocks'] as $block) {
        $counts = [];
        foreach (terms7b($text, $block) as $term) {
            if (isset($block['terms'][$term])) {
                $counts[$term] = ($counts[$term] ?? 0) + 1;
            }
        }
        $values = [];
        $squared = 0.0;
        foreach ($counts as $term => $count) {
            $tf = $block['sublinear'] ? 1 + log($count) : $count;
            $value = $tf * $block['terms'][$term][0];
            $values[$term] = $value;
            $squared += $value * $value;
        }
        if ($squared === 0.0) {
            continue;
        }
        $scale = $block['weight'] / sqrt($squared);
        foreach ($values as $term => $value) {
            $weights = $block['terms'][$term];
            foreach ($score as $idx => $sum) {
                $score[$idx] = $sum + $scale * $value * $weights[$idx + 1];
            }
        }
    }
    return $score;
}
