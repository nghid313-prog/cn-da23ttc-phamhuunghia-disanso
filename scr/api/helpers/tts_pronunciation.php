<?php
/** TTS-only pronunciation spelling. Do not use this function for displayed text or DB writes. */
function viettelTtsPronunciation(string $text): string {
    return (string)preg_replace(
        '/(?<![\p{L}\p{N}])(?:Ok|Ook|Oóc)[\s\p{Pd}]+Om[\s\p{Pd}]+(?:Bok|Bóc)(?![\p{L}\p{N}])/iu',
        'Ốc ôm bốc',
        $text
    );
}
