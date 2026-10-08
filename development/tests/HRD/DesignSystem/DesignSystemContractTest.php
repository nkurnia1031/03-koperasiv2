<?php

declare(strict_types=1);

namespace Tests\HRD\DesignSystem;

use PHPUnit\Framework\TestCase;

final class DesignSystemContractTest extends TestCase
{
    private string $root;
    private string $css;
    private string $javascript;
    private string $preview;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 4);
        $this->css = $this->read('assets/mine/kjppt-design-system.css');
        $this->javascript = $this->read('assets/mine/kjppt-ui.js');
        $this->preview = $this->read('development/tests/HRD/DesignSystem/fixtures/preview.html');
    }

    public function testVisualContractUsesTheApprovedTokens(): void
    {
        $tokens = [
            '--kj-color-brand: #135058',
            '--kj-color-brand-hover: #0f4147',
            '--kj-color-info: #2d8f9c',
            '--kj-color-info-strong: #1f6f79',
            '--kj-color-cream: #f1f2b5',
            '--kj-color-canvas: #f5f7f6',
            '--kj-color-ink: #1f2933',
            '--kj-color-muted: #66737f',
            '--kj-color-border: #d9e2e1',
            '--kj-font-sans: "Plus Jakarta Sans"',
        ];

        foreach ($tokens as $token) {
            self::assertStringContainsString($token, $this->css);
        }
    }

    public function testStylesRemainAdditiveAndDoNotImportAnotherFramework(): void
    {
        self::assertStringNotContainsString('@import', $this->css);
        self::assertStringNotContainsString('url(http', $this->css);
        self::assertDoesNotMatchRegularExpression(
            '/(?:^|})\s*(?:html|body|table|\.btn|\.card|\.form-control)\s*[{,]/m',
            $this->css
        );
        self::assertStringContainsString('@media (prefers-reduced-motion: reduce)', $this->css);
        self::assertStringContainsString(':focus-visible', $this->css);
        self::assertStringContainsString('font-variant-numeric: tabular-nums', $this->css);
    }

    public function testRequiredComponentsAreAvailable(): void
    {
        foreach ([
            '.kj-page-header', '.kj-action-bar', '.kj-panel', '.kj-metric',
            '.kj-btn', '.kj-field', '.kj-feedback--error', '.kj-status',
            '.kj-state', '.kj-skeleton', '.kj-table-scroll', '.kj-data-table',
        ] as $selector) {
            self::assertStringContainsString($selector, $this->css);
        }
    }

    public function testCoreForegroundPairsMeetWcagAa(): void
    {
        self::assertGreaterThanOrEqual(4.5, $this->contrast('#135058', '#ffffff'));
        self::assertGreaterThanOrEqual(4.5, $this->contrast('#1f2933', '#f5f7f6'));
        self::assertGreaterThanOrEqual(4.5, $this->contrast('#66737f', '#ffffff'));
        self::assertGreaterThanOrEqual(4.5, $this->contrast('#a63737', '#ffffff'));
    }

    public function testJavascriptIsExplicitAndContainsNoNetworkOrGlobalAutoBinding(): void
    {
        foreach (['window.KJPPTUI', 'setButtonLoading', 'setFormBusy', 'setFormErrors', 'clearFormErrors'] as $api) {
            self::assertStringContainsString($api, $this->javascript);
        }

        self::assertStringNotContainsString('fetch(', $this->javascript);
        self::assertStringNotContainsString('innerHTML', $this->javascript);
        self::assertStringNotContainsString('document.addEventListener', $this->javascript);
    }

    public function testPreviewExercisesComponentsWithoutExternalDependencies(): void
    {
        self::assertStringContainsString('../../../../assets/mine/kjppt-design-system.css', $this->preview);
        self::assertStringContainsString('../../../../assets/mine/kjppt-ui.js', $this->preview);
        self::assertStringContainsString('class="kj-app kj-page"', $this->preview);
        self::assertStringContainsString('kj-state--empty', $this->preview);
        self::assertStringContainsString('kj-is-invalid', $this->preview);
        self::assertStringNotContainsString('href="#"', $this->preview);
        self::assertStringNotContainsString('http://', $this->preview);
        self::assertStringNotContainsString('https://', $this->preview);
    }

    private function read(string $path): string
    {
        $contents = file_get_contents($this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
        self::assertNotFalse($contents, sprintf('Tidak dapat membaca %s', $path));

        return $contents;
    }

    private function contrast(string $foreground, string $background): float
    {
        $lighter = max($this->luminance($foreground), $this->luminance($background));
        $darker = min($this->luminance($foreground), $this->luminance($background));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function luminance(string $hex): float
    {
        $rgb = sscanf(ltrim($hex, '#'), '%2x%2x%2x');
        self::assertIsArray($rgb);

        $channels = array_map(static function (int $channel): float {
            $value = $channel / 255;
            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
