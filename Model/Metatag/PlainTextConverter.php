<?php

declare(strict_types=1);

namespace MageSuite\SeoProductMetatagGeneration\Model\Metatag;

class PlainTextConverter
{
    protected const LITERAL_LESS_THAN_PATTERN = '#<(?![a-z/!?])#i';
    protected const BLOCK_BOUNDARY_PATTERN = '#</?(?:%s)\b(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>#i';
    protected const BLOCK_ELEMENTS = [
        'address',
        'article',
        'aside',
        'blockquote',
        'br',
        'caption',
        'dd',
        'details',
        'div',
        'dl',
        'dt',
        'figcaption',
        'figure',
        'footer',
        'h[1-6]',
        'header',
        'hr',
        'li',
        'main',
        'nav',
        'ol',
        'p',
        'pre',
        'section',
        'summary',
        'table',
        'td',
        'th',
        'tr',
        'ul'
    ];

    public function convert(string $text): string
    {
        $text = $this->replacePattern(self::LITERAL_LESS_THAN_PATTERN, '&lt;', $text);
        $text = $this->replacePattern(sprintf(self::BLOCK_BOUNDARY_PATTERN, implode('|', self::BLOCK_ELEMENTS)), ' ', $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'); // phpcs:ignore Magento2.Functions.DiscouragedFunction

        return trim($this->replacePattern('/[\s\x{00A0}]+/u', ' ', $text));
    }

    protected function replacePattern(string $pattern, string $replacement, string $text): string
    {
        return preg_replace($pattern, $replacement, $text) ?? $text;
    }
}
