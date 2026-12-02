<?php

namespace App\Support;

/**
 * Mengurai teks tempelan menjadi banyak soal pilihan ganda.
 *
 * Satu soal dipisahkan dengan satu baris kosong. Contoh:
 *
 * 彼は英語を＿＿ばかりいます。
 * A. 話した
 * B. 話す
 * C. 話して
 * D. 話せて
 * Jawaban: B
 * Pembahasan: 〜てばかりいます = selalu hanya melakukan itu.
 */
class QuizQuestionParser
{
    /**
     * @return array{questions: array<int, array{teks: string, penjelasan: string, options: array<string, string>, answer: string}>, errors: array<int, string>}
     */
    public static function parse(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        $blocks = $text === '' ? [] : (preg_split('/\n\s*\n/u', $text) ?: []);

        $questions = [];
        $errors = [];

        foreach ($blocks as $index => $block) {
            $result = self::parseBlock($block);

            if (is_string($result)) {
                $errors[$index + 1] = $result;

                continue;
            }

            $questions[] = $result;
        }

        return ['questions' => $questions, 'errors' => $errors];
    }

    /**
     * @return array{teks: string, penjelasan: string, options: array<string, string>, answer: string}|string
     */
    private static function parseBlock(string $block): array|string
    {
        $teks = [];
        $options = [];
        $penjelasan = [];
        $answer = null;
        $inPenjelasan = false;

        foreach (preg_split('/\n/u', trim($block)) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (preg_match('/^pembahasan\s*[:：]\s*(.*)$/iu', $line, $match)) {
                $inPenjelasan = true;

                if (trim($match[1]) !== '') {
                    $penjelasan[] = trim($match[1]);
                }

                continue;
            }

            if ($inPenjelasan) {
                $penjelasan[] = $line;

                continue;
            }

            if (preg_match('/^(?:jawaban|kunci)\s*[:：]\s*([A-Da-dＡ-Ｄａ-ｄ１-４1-4])/iu', $line, $match)) {
                $answer = self::letter($match[1]);

                continue;
            }

            if (preg_match('/^\s*([A-Da-dＡ-Ｄａ-ｄ])\s*[\.\)．、:：\x{3000}]\s*(.+)$/iu', $line, $match)) {
                $options[self::letter($match[1])] = trim($match[2]);

                continue;
            }

            $teks[] = $line;
        }

        $teks = implode("\n", $teks);

        if ($teks === '') {
            return 'Soal belum diisi.';
        }

        $missing = array_diff(['A', 'B', 'C', 'D'], array_keys($options));

        if ($missing !== []) {
            return 'Pilihan '.implode(', ', $missing).' belum ada. Isi pilihan A sampai D.';
        }

        if ($answer === null) {
            return 'Jawaban belum diisi. Tambahkan baris "Jawaban: B".';
        }

        if (! isset($options[$answer])) {
            return 'Jawaban '.$answer.' tidak ada di daftar pilihan.';
        }

        return [
            'teks' => $teks,
            'penjelasan' => implode("\n", $penjelasan),
            'options' => $options,
            'answer' => $answer,
        ];
    }

    /**
     * Huruf pilihan jadi A-D: huruf kecil dan huruf lebar disamakan, angka 1-4 jadi A-D.
     */
    private static function letter(string $letter): string
    {
        return match (mb_convert_kana($letter, 'a', 'UTF-8')) {
            '1' => 'A',
            '2' => 'B',
            '3' => 'C',
            '4' => 'D',
            default => strtoupper(mb_convert_kana($letter, 'a', 'UTF-8')),
        };
    }
}
