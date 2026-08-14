<?php

declare(strict_types=1);

namespace app\HRD\Modules\Guide\Controllers;

use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Guide\GuideCatalog;

final class GuideController extends HrdController
{
    protected function pageDefinition(): array
    {
        return ['title' => 'Panduan Penggunaan', 'view' => 'Pages.HRD.Guide.Index', 'route' => 'HRD-Guide', 'icon' => 'fa fa-book-open'];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        $query = $this->input($request);
        $category = (string) ($query['category'] ?? '');
        return [
            'guides' => GuideCatalog::search((string) ($query['q'] ?? ''), $category),
            'categories' => GuideCatalog::categories(),
            'query' => (string) ($query['q'] ?? ''),
            'categoryFilter' => $category,
        ];
    }

    public function detail(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $guide = GuideCatalog::find((string) $this->value($request, 'key'));
        if ($guide === null) {
            return $this->renderCustomPage($blade, is_array($session) ? $session : $_SESSION, [
                'title' => 'Panduan tidak ditemukan',
                'view' => 'Pages.HRD.Guide.NotFound',
                'route' => 'HRD-Guide-Detail',
                'icon' => 'fa fa-book-open',
            ]);
        }

        $guides = GuideCatalog::all();
        $position = array_search($guide['id'], array_column($guides, 'id'), true);
        $position = $position === false ? 0 : $position;

        return $this->renderCustomPage($blade, is_array($session) ? $session : $_SESSION, [
            'title' => $guide['title'],
            'view' => 'Pages.HRD.Guide.Detail',
            'route' => 'HRD-Guide-Detail',
            'icon' => 'fa fa-book-open',
        ], [
            'guide' => $guide,
            'previousGuide' => $guides[$position - 1] ?? null,
            'nextGuide' => $guides[$position + 1] ?? null,
        ]);
    }
}
