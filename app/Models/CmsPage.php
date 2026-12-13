<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CmsPage extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'badge',
        'summary',
        'content',
        'show_in_footer',
        'is_published',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_in_footer' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget('cms:footer_pages'));
        static::deleted(static fn () => Cache::forget('cms:footer_pages'));
    }

    /**
     * @return Collection<int, CmsPage>
     */
    public static function publishedFooterLinks(): Collection
    {
        try {
            if (! Schema::hasTable('cms_pages')) {
                return new Collection;
            }

            return Cache::remember('cms:footer_pages', 300, static fn (): Collection => static::query()
                ->where('is_published', true)
                ->where('show_in_footer', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'title', 'slug']));
        } catch (Throwable) {
            return new Collection;
        }
    }

    /**
     * Render structured text into safe escaped HTML (supports headings, bullets, **bold**, and safe links).
     */
    public function renderedHtml(): string
    {
        $lines = preg_split("/\r\n|\r|\n/", (string) $this->content) ?: [];
        $html = [];
        $inList = false;

        $formatInline = static function (string $text): string {
            $escaped = e($text);
            $escaped = (string) preg_replace('/\*\*(.+?)\*\*/', '<strong class="font-bold text-ink">$1</strong>', $escaped);

            return (string) preg_replace_callback('/\[([^\]]+)\]\(([^)]+)\)/', static function (array $m): string {
                $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
                if (preg_match('/^(https?:\/\/|\/)/i', $url)) {
                    return '<a href="'.e($url).'" class="underline font-bold text-ink hover:text-blue-700" target="_blank" rel="noopener">'.$m[1].'</a>';
                }

                return $m[1];
            }, $escaped);
        };

        $closeList = static function () use (&$html, &$inList): void {
            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }
        };

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);

            if ($line === '') {
                $closeList();

                continue;
            }

            if (str_starts_with($line, '## ')) {
                $closeList();
                $html[] = '<h3 class="text-lg sm:text-xl font-black text-ink mt-5 mb-2">'.$formatInline(substr($line, 3)).'</h3>';

                continue;
            }

            if (str_starts_with($line, '# ')) {
                $closeList();
                $html[] = '<h2 class="text-xl sm:text-2xl font-black text-ink mt-6 mb-2.5 border-b-2 border-ink/15 pb-1">'.$formatInline(substr($line, 2)).'</h2>';

                continue;
            }

            if (str_starts_with($line, '- ') || str_starts_with($line, '* ')) {
                if (! $inList) {
                    $html[] = '<ul class="list-disc pl-6 space-y-1.5 my-3 text-gray-700">';
                    $inList = true;
                }
                $html[] = '<li class="leading-relaxed">'.$formatInline(substr($line, 2)).'</li>';

                continue;
            }

            $closeList();
            $html[] = '<p class="leading-relaxed text-gray-700 my-3">'.$formatInline($line).'</p>';
        }

        $closeList();

        return implode("\n", $html);
    }
}
