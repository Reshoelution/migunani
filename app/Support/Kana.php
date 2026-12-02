<?php

namespace App\Support;

/**
 * Membandingkan jawaban latihan mengetik: kana dan romaji dianggap sama.
 */
class Kana
{
    /**
     * Bentuk baku jawaban: huruf kecil, tanpa spasi, katakana jadi hiragana, lalu romaji.
     */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = mb_convert_kana($text, 'asK', 'UTF-8');
        $text = preg_replace('/[\s\x{3000}]+/u', '', $text) ?? '';

        return self::canonicalRomaji(self::romaji(self::toHiragana($text)));
    }

    /**
     * Katakana (kode U+30A1..U+30F6) digeser turun 0x60 menjadi hiragana.
     */
    private static function toHiragana(string $text): string
    {
        $out = '';

        foreach (mb_str_split($text, 1, 'UTF-8') as $char) {
            $code = mb_ord($char, 'UTF-8');

            if ($code >= 0x30A1 && $code <= 0x30F6) {
                $char = mb_chr($code - 0x60, 'UTF-8');
            }

            $out .= $char;
        }

        return $out;
    }

    /**
     * Ubah hiragana menjadi romaji; karakter lain dibiarkan apa adanya.
     */
    private static function romaji(string $text): string
    {
        $chars = mb_str_split($text, 1, 'UTF-8');
        $out = '';
        $sokuon = false;

        for ($i = 0; $i < count($chars); $i++) {
            $char = $chars[$i];
            $pair = $char.($chars[$i + 1] ?? '');

            if ($char === 'っ') {
                $sokuon = true;

                continue;
            }

            if ($char === 'ー') {
                $last = substr($out, -1);
                $out .= in_array($last, ['a', 'i', 'u', 'e', 'o'], true) ? $last : '';

                continue;
            }

            if (isset(self::DIGRAPHS[$pair])) {
                $romaji = self::DIGRAPHS[$pair];
                $i++;
            } else {
                $romaji = self::MONOGRAPHS[$char] ?? $char;
            }

            if ($sokuon) {
                $romaji = self::double($romaji);
                $sokuon = false;
            }

            $out .= $romaji;
        }

        return $out;
    }

    /**
     * っ menggandakan huruf konsonan berikutnya; "chi" ditulis "tchi".
     */
    private static function double(string $romaji): string
    {
        if ($romaji === '') {
            return '';
        }

        return str_starts_with($romaji, 'ch') ? 't'.$romaji : $romaji[0].$romaji;
    }

    /**
     * Ejaan romaji alternatif disamakan, misalnya "si" dan "shi".
     */
    private static function canonicalRomaji(string $romaji): string
    {
        return strtr($romaji, [
            'sya' => 'sha', 'syu' => 'shu', 'syo' => 'sho',
            'tya' => 'cha', 'tyu' => 'chu', 'tyo' => 'cho',
            'zya' => 'ja', 'zyu' => 'ju', 'zyo' => 'jo',
            'si' => 'shi',
            'ti' => 'chi',
            'tu' => 'tsu',
            'hu' => 'fu',
            'zi' => 'ji',
            'di' => 'ji',
            'du' => 'zu',
            'tch' => 'ch',
            'wo' => 'o',
        ]);
    }

    private const MONOGRAPHS = [
        'あ' => 'a', 'い' => 'i', 'う' => 'u', 'え' => 'e', 'お' => 'o',
        'か' => 'ka', 'き' => 'ki', 'く' => 'ku', 'け' => 'ke', 'こ' => 'ko',
        'さ' => 'sa', 'し' => 'shi', 'す' => 'su', 'せ' => 'se', 'そ' => 'so',
        'た' => 'ta', 'ち' => 'chi', 'つ' => 'tsu', 'て' => 'te', 'と' => 'to',
        'な' => 'na', 'に' => 'ni', 'ぬ' => 'nu', 'ね' => 'ne', 'の' => 'no',
        'は' => 'ha', 'ひ' => 'hi', 'ふ' => 'fu', 'へ' => 'he', 'ほ' => 'ho',
        'ま' => 'ma', 'み' => 'mi', 'む' => 'mu', 'め' => 'me', 'も' => 'mo',
        'や' => 'ya', 'ゆ' => 'yu', 'よ' => 'yo',
        'ら' => 'ra', 'り' => 'ri', 'る' => 'ru', 'れ' => 're', 'ろ' => 'ro',
        'わ' => 'wa', 'ゐ' => 'i', 'ゑ' => 'e', 'を' => 'o', 'ん' => 'n',
        'が' => 'ga', 'ぎ' => 'gi', 'ぐ' => 'gu', 'げ' => 'ge', 'ご' => 'go',
        'ざ' => 'za', 'じ' => 'ji', 'ず' => 'zu', 'ぜ' => 'ze', 'ぞ' => 'zo',
        'だ' => 'da', 'ぢ' => 'ji', 'づ' => 'zu', 'で' => 'de', 'ど' => 'do',
        'ば' => 'ba', 'び' => 'bi', 'ぶ' => 'bu', 'べ' => 'be', 'ぼ' => 'bo',
        'ぱ' => 'pa', 'ぴ' => 'pi', 'ぷ' => 'pu', 'ぺ' => 'pe', 'ぽ' => 'po',
        'ゔ' => 'vu',
        'ぁ' => 'a', 'ぃ' => 'i', 'ぅ' => 'u', 'ぇ' => 'e', 'ぉ' => 'o',
        'ゃ' => 'ya', 'ゅ' => 'yu', 'ょ' => 'yo', 'ゎ' => 'wa',
    ];

    private const DIGRAPHS = [
        'きゃ' => 'kya', 'きゅ' => 'kyu', 'きょ' => 'kyo',
        'しゃ' => 'sha', 'しゅ' => 'shu', 'しょ' => 'sho',
        'ちゃ' => 'cha', 'ちゅ' => 'chu', 'ちょ' => 'cho',
        'にゃ' => 'nya', 'にゅ' => 'nyu', 'にょ' => 'nyo',
        'ひゃ' => 'hya', 'ひゅ' => 'hyu', 'ひょ' => 'hyo',
        'みゃ' => 'mya', 'みゅ' => 'myu', 'みょ' => 'myo',
        'りゃ' => 'rya', 'りゅ' => 'ryu', 'りょ' => 'ryo',
        'ぎゃ' => 'gya', 'ぎゅ' => 'gyu', 'ぎょ' => 'gyo',
        'じゃ' => 'ja', 'じゅ' => 'ju', 'じょ' => 'jo',
        'びゃ' => 'bya', 'びゅ' => 'byu', 'びょ' => 'byo',
        'ぴゃ' => 'pya', 'ぴゅ' => 'pyu', 'ぴょ' => 'pyo',
        'ぢゃ' => 'ja', 'ぢゅ' => 'ju', 'ぢょ' => 'jo',
        'ふぁ' => 'fa', 'ふぃ' => 'fi', 'ふぇ' => 'fe', 'ふぉ' => 'fo',
        'うぃ' => 'wi', 'うぇ' => 'we',
        'しぇ' => 'she', 'じぇ' => 'je', 'ちぇ' => 'che',
        'ゔぁ' => 'va', 'ゔぃ' => 'vi', 'ゔぇ' => 've', 'ゔぉ' => 'vo',
    ];
}
