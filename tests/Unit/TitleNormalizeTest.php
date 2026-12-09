<?php

namespace Tests\Unit;

use App\Models\Title;
use PHPUnit\Framework\TestCase;

class TitleNormalizeTest extends TestCase
{
    public function test_lowercases_strips_accents_and_collapses_spaces()
    {
        $this->assertSame('attack on titan', Title::normalize(' Attack  On Titán '));
        $this->assertSame('pokemon', Title::normalize('Pokémon'));
        $this->assertSame('acao', Title::normalize('AÇÃO'));
    }

    public function test_keeps_non_latin_scripts()
    {
        $this->assertSame('進撃の巨人', Title::normalize(' 進撃の巨人 '));
    }
}
