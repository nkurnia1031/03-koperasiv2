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
        $videoSeries = GuideCatalog::videoSeries();
        $requestedEp = (string) ($query['ep'] ?? '');
        $selectedEpisode = ($requestedEp !== '' ? GuideCatalog::findVideo($requestedEp) : null) ?? $videoSeries[0];

        return [
            'guides' => GuideCatalog::search((string) ($query['q'] ?? ''), $category),
            'categories' => GuideCatalog::categories(),
            'query' => (string) ($query['q'] ?? ''),
            'categoryFilter' => $category,
            'videoSeries' => $videoSeries,
            'videoBabaks' => GuideCatalog::videoBabaks(),
            'selectedEpisode' => $selectedEpisode,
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

        $guideVideos = $guide['videos'] ?? [];
        $requestedEp = strtolower(trim((string) $this->value($request, 'ep')));
        $activeVideo = $guide['video'] ?? null;
        if ($requestedEp !== '' && !empty($guideVideos)) {
            foreach ($guideVideos as $videoItem) {
                if (($videoItem['id'] ?? '') === $requestedEp) {
                    $activeVideo = $videoItem;
                    break;
                }
            }
        }

        return $this->renderCustomPage($blade, is_array($session) ? $session : $_SESSION, [
            'title' => $guide['title'],
            'view' => 'Pages.HRD.Guide.Detail',
            'route' => 'HRD-Guide-Detail',
            'icon' => 'fa fa-book-open',
        ], [
            'guide' => $guide,
            'activeVideo' => $activeVideo,
            'previousGuide' => $guides[$position - 1] ?? null,
            'nextGuide' => $guides[$position + 1] ?? null,
        ]);
    }
}
