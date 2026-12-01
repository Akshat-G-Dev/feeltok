<?php
// FT-17 Positive content check: the blocked negative words. The product owner can add words to this list.
const BLOCKED_WORDS = ['hate', 'stupid', 'idiot', 'ugly', 'loser', 'dumb', 'worthless', 'disgusting', 'horrible', 'shut up'];

// true when the text has a blocked word as a whole word, in small or capital letters ("skill" is not "kill")
function has_blocked_word(string $text): bool
{
    $words = implode('|', array_map(fn($word) => preg_quote($word, '/'), BLOCKED_WORDS));
    return preg_match('/\b(' . $words . ')\b/i', $text) === 1;
}
