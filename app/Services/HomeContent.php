<?php

namespace App\Services;

/**
 * Cuts the text of the home page into the blocks the template draws, so that it is all
 * written in the ordinary editor. What comes before the first H2 is the introduction,
 * a quote there is the slogan, and every H2 starts a numbered block. A heading written
 * as "Label | Title" gets the label as a small line above the title.
 */
class HomeContent
{
    /**
     * @param  string  $html  The rendered, already cleaned, content of the page.
     * @return array{intro: string, slogan: string, blocks: list<array{label: string|null, title: string, body: string}>}
     */
    public static function split(string $html): array
    {
        $parts = preg_split('~(?=<h2[\s>])~i', $html) ?: [$html];
        $intro = (string) array_shift($parts);
        $slogan = '';
        $quote = stripos($intro, '<blockquote');

        if ($quote !== false) {
            $slogan = substr($intro, $quote);
            $intro = substr($intro, 0, $quote);
        }

        $blocks = [];

        foreach ($parts as $part) {
            preg_match('~^<h2[^>]*>(.*?)</h2>~is', $part, $heading);

            $text = trim(html_entity_decode(strip_tags($heading[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            [$label, $title] = str_contains($text, '|') ? array_map(trim(...), explode('|', $text, 2)) : [null, $text];

            $blocks[] = ['label' => $label, 'title' => $title, 'body' => substr($part, strlen($heading[0] ?? ''))];
        }

        return ['intro' => trim($intro), 'slogan' => trim($slogan), 'blocks' => $blocks];
    }
}
