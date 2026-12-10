<?php

namespace App\Models\Concerns;

trait HasSeoMeta
{
    private const int SEO_DESCRIPTION_LENGTH = 160;

    /**
     * The attributes a description is made from, in order of preference.
     *
     * @return list<string>
     */
    abstract protected function seoDescriptionSources(): array;

    public function seoTitle(): string
    {
        return filled($this->meta_title)
            ? $this->meta_title
            : (string) ($this->getAttribute('name') ?? $this->getAttribute('title'));
    }

    public function seoDescription(): ?string
    {
        if (filled($this->meta_description)) {
            return $this->meta_description;
        }

        foreach ($this->seoDescriptionSources() as $attribute) {
            $text = $this->toPlainText((string) $this->getAttribute($attribute));

            if ($text !== '') {
                return $this->truncateAtWord($text, self::SEO_DESCRIPTION_LENGTH);
            }
        }

        return null;
    }

    private function toPlainText(string $html): string
    {
        // Keep the words of neighbouring blocks apart once the tags are gone.
        $html = (string) preg_replace('#</(p|div|h[1-6]|li|blockquote|pre|td|th)>|<br\s*/?>#i', '$0 ', $html);

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    private function truncateAtWord(string $text, int $limit): string
    {
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        // One extra character shows whether the limit falls between two words.
        $lastSpace = mb_strrpos(mb_substr($text, 0, $limit + 1), ' ');

        return rtrim(mb_substr($text, 0, $lastSpace === false ? $limit : $lastSpace));
    }
}
