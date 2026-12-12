<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Services\Cache\HairlineCacheService;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember(
            HairlineCacheService::KEY_SITEMAP_XML,
            HairlineCacheService::TTL_ONE_DAY,
            fn (): string => $this->buildXml(),
        );

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function buildXml(): string
    {
        $baseUrl = rtrim((string) config('brand.canonical_url', 'https://hairline.sa'), '/');
        if ($baseUrl === '') {
            $baseUrl = 'https://hairline.sa';
        }

        $categories = ServiceCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'updated_at']);

        $specialists = Specialist::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'updated_at']);

        $latestCatalogDate = $categories->max('updated_at');
        $latestSpecialistDate = $specialists->max('updated_at');
        $siteLastMod = $this->formatLastMod(collect([$latestCatalogDate, $latestSpecialistDate])->filter()->max());

        $urls = [
            ['loc' => "{$baseUrl}/", 'lastmod' => $siteLastMod],
            ['loc' => "{$baseUrl}/services", 'lastmod' => $this->formatLastMod($latestCatalogDate)],
            ['loc' => "{$baseUrl}/booking", 'lastmod' => $siteLastMod],
            ['loc' => "{$baseUrl}/specialists", 'lastmod' => $this->formatLastMod($latestSpecialistDate)],
            ['loc' => "{$baseUrl}/about", 'lastmod' => $siteLastMod],
            ['loc' => "{$baseUrl}/contact", 'lastmod' => $siteLastMod],
            ['loc' => "{$baseUrl}/privacy", 'lastmod' => $siteLastMod],
        ];

        foreach ($categories as $category) {
            $cleanSlug = str_replace('_', '-', (string) $category->slug);
            $urls[] = [
                'loc' => "{$baseUrl}/services/{$cleanSlug}",
                'lastmod' => $this->formatLastMod($category->updated_at),
            ];
        }

        foreach ($specialists as $specialist) {
            $urls[] = [
                'loc' => "{$baseUrl}/specialists/{$specialist->slug}",
                'lastmod' => $this->formatLastMod($specialist->updated_at),
            ];
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lines[] = '    <url>';
            $lines[] = "        <loc>{$loc}</loc>";
            if ($entry['lastmod'] !== null) {
                $lines[] = "        <lastmod>{$entry['lastmod']}</lastmod>";
            }
            $lines[] = '    </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    private function formatLastMod(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return Carbon::parse($value)->toAtomString();
        } catch (\Throwable) {
            return null;
        }
    }
}
