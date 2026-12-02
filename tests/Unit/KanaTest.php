<?php

namespace Tests\Unit;

use App\Support\Kana;
use PHPUnit\Framework\TestCase;

class KanaTest extends TestCase
{
    public function test_kana_and_romaji_match(): void
    {
        $this->assertSame('neko', Kana::normalize('ねこ'));
        $this->assertSame(Kana::normalize('ねこ'), Kana::normalize('NEKO'));
        $this->assertSame(Kana::normalize('ネコ'), Kana::normalize('neko'));
        $this->assertSame(Kana::normalize('ﾈｺ'), Kana::normalize('neko'));
    }

    public function test_alternate_romaji_spellings_match(): void
    {
        $this->assertSame(Kana::normalize('しゃしん'), Kana::normalize('syasin'));
        $this->assertSame(Kana::normalize('つくえ'), Kana::normalize('tukue'));
        $this->assertSame(Kana::normalize('ふじ'), Kana::normalize('huzi'));
    }

    public function test_sokuon_and_spaces_are_normalized(): void
    {
        $this->assertSame(Kana::normalize('きって'), Kana::normalize('kitte'));
        $this->assertSame(Kana::normalize('に ほ ん'), Kana::normalize('nihon'));
    }

    public function test_different_readings_do_not_match(): void
    {
        $this->assertNotSame(Kana::normalize('いぬ'), Kana::normalize('neko'));
    }
}
