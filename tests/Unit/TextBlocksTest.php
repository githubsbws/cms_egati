<?php

namespace Tests\Unit;

use App\Helpers\TextBlocks;
use PHPUnit\Framework\TestCase;

class TextBlocksTest extends TestCase
{
    public function test_lines_become_paragraphs_and_dash_lines_become_one_list(): void
    {
        $blocks = TextBlocks::parse("Intro\r\n\r\n- One\n- Two\n  \nOutro\n- Three");

        $this->assertSame([
            ['type' => 'p', 'items' => ['Intro']],
            ['type' => 'ul', 'items' => ['One', 'Two']],
            ['type' => 'p', 'items' => ['Outro']],
            ['type' => 'ul', 'items' => ['Three']],
        ], $blocks);
    }

    public function test_empty_text_has_no_blocks_and_a_dash_inside_a_line_is_text(): void
    {
        $this->assertSame([], TextBlocks::parse(" \n\n"));
        $this->assertSame([['type' => 'p', 'items' => ['Part-time work']]], TextBlocks::parse('Part-time work'));
    }

    public function test_contact_lines_that_are_an_email_or_a_phone_number_become_links(): void
    {
        $this->assertSame('mailto:info@egati.co.th', TextBlocks::contactLink(' info@egati.co.th '));
        $this->assertSame('tel:024366909', TextBlocks::contactLink('02-436-6909'));
        $this->assertSame('tel:+6624366909', TextBlocks::contactLink('+66 2 436 6909'));
        $this->assertNull(TextBlocks::contactLink('EGAT International Co.,Ltd. 53 Moo 2'));
        $this->assertNull(TextBlocks::contactLink('EGATi'));
    }
}
