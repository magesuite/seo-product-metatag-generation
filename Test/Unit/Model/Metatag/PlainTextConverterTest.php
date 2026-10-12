<?php

declare(strict_types=1);

namespace MageSuite\SeoProductMetatagGeneration\Test\Unit\Model\Metatag;

class PlainTextConverterTest extends \PHPUnit\Framework\TestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('getTextCases')]
    public function testItConvertsHtmlToPlainText(string $text, string $expectedText): void
    {
        $this->assertSame($expectedText, (new \MageSuite\SeoProductMetatagGeneration\Model\Metatag\PlainTextConverter())->convert($text));
    }

    public static function getTextCases(): array
    {
        return [
            'paragraph_with_entities' => ['<p>&nbsp;Description &amp; &quot;details&quot;</p>', 'Description & "details"'],
            'adjacent_blocks_and_line_breaks' => ["<p>First.</p><p>Second<br/>third.</p>\n<ul><li>One</li><li>Two</li></ul>", 'First. Second third. One Two'],
            'inline_tags_inside_a_word' => ['Desc<strong>ription</strong>', 'Description'],
            'table_cells_and_horizontal_rule' => ['<table><tr><th>Brand</th><td>Acme</td></tr><tr><th>Weight</th><td>5 kg</td></tr></table>First<hr>Second', 'Brand Acme Weight 5 kg First Second'],
            'block_opened_after_text' => ['<div>Introduction<ul><li>One</li><li>Two</li></ul></div>', 'Introduction One Two'],
            'angle_bracket_in_quoted_attribute' => ['<p>One<br title="a > b">Two</p>', 'One Two'],
            'literal_less_than_signs' => ['<50 cm, <p>for pets <5 kg and x <= 5</p>', '<50 cm, for pets <5 kg and x <= 5'],
            'definition_list_section_and_preformatted_text' => ['<section><dl><dt>Material</dt><dd>Cotton</dd></dl></section><pre>Size</pre>M', 'Material Cotton Size M'],
            'long_unquoted_attribute' => [sprintf('<div data-payload=%s>Description</div>', str_repeat('x', 10000)), 'Description']
        ];
    }
}
