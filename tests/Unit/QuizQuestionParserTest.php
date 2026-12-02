<?php

namespace Tests\Unit;

use App\Support\QuizQuestionParser;
use PHPUnit\Framework\TestCase;

class QuizQuestionParserTest extends TestCase
{
    public function test_parses_multiple_questions(): void
    {
        $parsed = QuizQuestionParser::parse(<<<'TEXT'
彼は英語を＿＿ばかりいます。
A. 話した
B. 話す
C. 話して
D. 話せて
Jawaban: B
Pembahasan: 〜てばかりいます = selalu hanya melakukan itu.

この漢字は日本人で＿＿書ける人は少ないだろう。
A. なら
B. しか
C. ほど
D. さえ
Jawaban: 4
TEXT);

        $this->assertSame([], $parsed['errors']);
        $this->assertCount(2, $parsed['questions']);

        $this->assertSame('彼は英語を＿＿ばかりいます。', $parsed['questions'][0]['teks']);
        $this->assertSame('B', $parsed['questions'][0]['answer']);
        $this->assertSame('話す', $parsed['questions'][0]['options']['B']);
        $this->assertSame('〜てばかりいます = selalu hanya melakukan itu.', $parsed['questions'][0]['penjelasan']);

        $this->assertSame('D', $parsed['questions'][1]['answer']);
        $this->assertSame('', $parsed['questions'][1]['penjelasan']);
    }

    public function test_reports_question_without_answer(): void
    {
        $parsed = QuizQuestionParser::parse(<<<'TEXT'
Soal tanpa jawaban.
A. satu
B. dua
C. tiga
D. empat
TEXT);

        $this->assertSame([], $parsed['questions']);
        $this->assertArrayHasKey(1, $parsed['errors']);
        $this->assertStringContainsString('Jawaban belum diisi', $parsed['errors'][1]);
    }

    public function test_reports_missing_option(): void
    {
        $parsed = QuizQuestionParser::parse(<<<'TEXT'
Soal kurang pilihan.
A. satu
B. dua
C. tiga
Jawaban: A
TEXT);

        $this->assertArrayHasKey(1, $parsed['errors']);
        $this->assertStringContainsString('Pilihan D belum ada', $parsed['errors'][1]);
    }

    public function test_reports_answer_not_in_options(): void
    {
        $parsed = QuizQuestionParser::parse(<<<'TEXT'
Soal.
A. satu
B. dua
C. tiga
D. empat
Jawaban: D
TEXT);

        $this->assertSame('D', $parsed['questions'][0]['answer']);
        $this->assertSame([], $parsed['errors']);
    }

    public function test_lowercase_and_fullwidth_letters_are_normalized(): void
    {
        $parsed = QuizQuestionParser::parse(<<<'TEXT'
問題。
ａ． いち
ｂ． に
ｃ． さん
ｄ． よん
Jawaban： ３
TEXT);

        $this->assertSame([], $parsed['errors']);
        $this->assertSame('C', $parsed['questions'][0]['answer']);
        $this->assertSame('さん', $parsed['questions'][0]['options']['C']);
    }
}
