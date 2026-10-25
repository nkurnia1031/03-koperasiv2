<?php

declare(strict_types=1);

namespace app\Cooperative\SuratKuasa;

use DOMDocument;
use DOMElement;
use RuntimeException;
use UnexpectedValueException;

final class SuratKuasaSnapshotImage
{
    private const MAX_BYTES = 5_000_000;

    public static function dataUriFromFile(string $path): string
    {
        $bytes = @file_get_contents($path);
        if (!is_string($bytes) || $bytes === '') {
            throw new RuntimeException('Aset kop Surat Kuasa tidak dapat dibaca.');
        }

        [$mime, $safeBytes, $extension] = self::validatedImageBytes($bytes);
        return 'data:' . $mime . ';base64,' . base64_encode($safeBytes);
    }

    public static function normalize(string $value, string $projectRoot): string
    {
        $value = trim($value);
        if ($value === '') {
            throw new UnexpectedValueException('Snapshot gambar Surat Kuasa tidak tersedia.');
        }

        if (str_starts_with(strtolower($value), 'data:image/')) {
            $bytes = self::decodeDataUri($value);
            [$mime, $safeBytes] = self::validatedImageBytes($bytes);
            return 'data:' . $mime . ';base64,' . base64_encode($safeBytes);
        }

        $relative = ltrim(str_replace('\\', '/', $value), '/');
        if (!preg_match('~^(?:upload|assets)/[^?#]+$~i', $relative)) {
            throw new UnexpectedValueException('Snapshot tanda tangan tidak memakai gambar lokal yang aman.');
        }

        $root = realpath($projectRoot);
        $path = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        if ($root === false || $path === false || !self::isWithin($path, $root)) {
            throw new UnexpectedValueException('Snapshot tanda tangan lokal tidak tersedia.');
        }

        $bytes = @file_get_contents($path);
        if (!is_string($bytes) || $bytes === '') {
            throw new UnexpectedValueException('Snapshot tanda tangan lokal tidak dapat dibaca.');
        }
        [$mime, $safeBytes] = self::validatedImageBytes($bytes);

        return 'data:' . $mime . ';base64,' . base64_encode($safeBytes);
    }

    public static function normalizeOptional(string $value, string $projectRoot): string
    {
        if (trim($value) === '') {
            return '';
        }

        try {
            return self::normalize($value, $projectRoot);
        } catch (UnexpectedValueException) {
            return '';
        }
    }

    /**
     * Normalize only the PDF rendering copy of an SVG signature. Older saved SVGs can
     * have a large canvas around a small path, so fit the path to the same 2.8:1 box
     * used by the browser preview without changing the stored approval snapshot.
     */
    public static function normalizeSvgForPdf(string $value): string
    {
        if (!str_starts_with(strtolower($value), 'data:image/svg+xml')) {
            return $value;
        }

        [$mime, $safeBytes] = self::validatedImageBytes(self::decodeDataUri($value));
        if ($mime !== 'image/svg+xml') {
            return $value;
        }

        $normalizedSvg = self::normalizeSvgViewBox($safeBytes);
        return 'data:image/svg+xml;base64,' . base64_encode($normalizedSvg);
    }

    public static function writeToFile(string $value, string $projectRoot, string $directory, string $basename): string
    {
        $dataUri = self::normalize($value, $projectRoot);
        if (!preg_match('~^data:image/(png|jpeg|gif|webp|svg\+xml);base64,([A-Za-z0-9+/]+={0,2})$~i', $dataUri, $matches)) {
            throw new UnexpectedValueException('Snapshot gambar Surat Kuasa tidak valid.');
        }

        $bytes = base64_decode($matches[2], true);
        if (!is_string($bytes) || $bytes === '') {
            throw new UnexpectedValueException('Snapshot gambar Surat Kuasa tidak valid.');
        }

        $extension = strtolower($matches[1]) === 'svg+xml' ? 'svg' : strtolower($matches[1]);
        $path = $directory . DIRECTORY_SEPARATOR . $basename . '.' . $extension;
        if (file_put_contents($path, $bytes, LOCK_EX) !== strlen($bytes)) {
            throw new RuntimeException('Gambar surat tidak dapat disiapkan untuk renderer PDF.');
        }

        return $path;
    }

    private static function decodeDataUri(string $value): string
    {
        if (preg_match('~^data:image/(?:png|jpeg|gif|webp|svg\+xml);base64,([A-Za-z0-9+/]+={0,2})$~i', $value, $matches) === 1) {
            $bytes = base64_decode($matches[1], true);
            if (!is_string($bytes) || $bytes === '') {
                throw new UnexpectedValueException('Snapshot gambar Surat Kuasa tidak valid.');
            }
            return $bytes;
        }

        if (preg_match('~^data:image/svg\+xml;charset=utf-8,((?:[A-Za-z0-9_.!\~*\'()-]|%[0-9a-f]{2})+)$~i', $value, $matches) === 1) {
            $bytes = rawurldecode($matches[1]);
            if ($bytes !== '') {
                return $bytes;
            }
        }

        throw new UnexpectedValueException('Format snapshot gambar Surat Kuasa tidak didukung.');
    }

    /** @return array{string,string,string} */
    private static function validatedImageBytes(string $bytes): array
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new UnexpectedValueException('Ukuran snapshot gambar Surat Kuasa melebihi batas aman.');
        }

        if (str_starts_with(ltrim($bytes), '<')) {
            $safeSvg = self::sanitizeSvg($bytes);
            return ['image/svg+xml', $safeSvg, 'svg'];
        }

        $details = @getimagesizefromstring($bytes);
        $mime = is_array($details) ? strtolower((string) ($details['mime'] ?? '')) : '';
        if (!in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
            throw new UnexpectedValueException('Snapshot gambar Surat Kuasa bukan berkas gambar yang didukung.');
        }

        $extension = match ($mime) {
            'image/png' => 'png',
            'image/jpeg' => 'jpeg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        };

        return [$mime, $bytes, $extension];
    }

    private static function sanitizeSvg(string $svg): string
    {
        if (strlen($svg) > self::MAX_BYTES || preg_match('/<!DOCTYPE|<!ENTITY/i', $svg) === 1) {
            throw new UnexpectedValueException('Snapshot tanda tangan SVG tidak aman.');
        }

        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = $document->documentElement;
        if (!$loaded || !$root instanceof DOMElement || strtolower($root->localName) !== 'svg' || $document->doctype !== null) {
            throw new UnexpectedValueException('Snapshot tanda tangan SVG tidak valid.');
        }

        $allowedElements = ['svg', 'g', 'path', 'line', 'polyline', 'polygon', 'rect', 'circle', 'ellipse', 'defs', 'lineargradient', 'radialgradient', 'stop', 'title', 'desc'];
        $allowedAttributes = ['xmlns', 'width', 'height', 'viewbox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'd', 'points', 'x', 'y', 'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'transform', 'opacity', 'fill-rule', 'clip-rule', 'stop-color', 'offset', 'gradientunits', 'gradienttransform', 'id'];
        $sanitize = static function (DOMElement $element) use (&$sanitize, $allowedElements, $allowedAttributes): void {
            $childrenToRemove = [];
            foreach ($element->childNodes as $child) {
                if ($child instanceof DOMElement) {
                    if (!in_array(strtolower($child->localName), $allowedElements, true)) {
                        $childrenToRemove[] = $child;
                    } else {
                        $sanitize($child);
                    }
                } elseif ($child->nodeType !== XML_TEXT_NODE) {
                    $childrenToRemove[] = $child;
                }
            }
            foreach ($childrenToRemove as $child) {
                $element->removeChild($child);
            }

            $attributesToRemove = [];
            foreach ($element->attributes as $attribute) {
                $name = strtolower($attribute->localName);
                $value = trim($attribute->value);
                if (!in_array($name, $allowedAttributes, true)
                    || preg_match('/url\s*\(|javascript:|data:|[<>]/i', $value) === 1
                ) {
                    $attributesToRemove[] = $attribute->name;
                }
            }
            foreach ($attributesToRemove as $name) {
                $element->removeAttribute($name);
            }
        };
        $sanitize($root);

        $safeSvg = $document->saveXML($root);
        if (!is_string($safeSvg) || $safeSvg === '') {
            throw new UnexpectedValueException('Snapshot tanda tangan SVG tidak dapat disiapkan.');
        }

        return $safeSvg;
    }

    private static function normalizeSvgViewBox(string $svg): string
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = $document->documentElement;
        if (!$loaded || !$root instanceof DOMElement || strtolower($root->localName) !== 'svg') {
            return $svg;
        }

        $pathNodes = [];
        foreach ([$root, ...iterator_to_array($root->getElementsByTagName('*'))] as $element) {
            if (!$element instanceof DOMElement) {
                continue;
            }

            if (trim($element->getAttribute('transform')) !== '') {
                return $svg;
            }

            $insideDefinition = false;
            for ($ancestor = $element->parentNode; $ancestor instanceof DOMElement; $ancestor = $ancestor->parentNode) {
                if (strtolower($ancestor->localName) === 'defs') {
                    $insideDefinition = true;
                    break;
                }
            }
            if ($insideDefinition) {
                continue;
            }

            $name = strtolower($element->localName);
            if ($name === 'path') {
                if (trim($element->getAttribute('d')) !== '') {
                    $pathNodes[] = $element;
                }
                continue;
            }

            if (!in_array($name, ['svg', 'g', 'defs', 'lineargradient', 'radialgradient', 'stop', 'title', 'desc'], true)) {
                // Keep unfamiliar SVG geometry intact instead of cropping it incorrectly.
                return $svg;
            }
        }

        if ($pathNodes === []) {
            return $svg;
        }

        $minX = INF;
        $minY = INF;
        $maxX = -INF;
        $maxY = -INF;
        foreach ($pathNodes as $pathNode) {
            $bounds = self::svgPathBounds($pathNode->getAttribute('d'));
            if ($bounds === null) {
                return $svg;
            }

            $minX = min($minX, $bounds[0]);
            $minY = min($minY, $bounds[1]);
            $maxX = max($maxX, $bounds[2]);
            $maxY = max($maxY, $bounds[3]);
        }

        $width = $maxX - $minX;
        $height = $maxY - $minY;
        if (!is_finite($width) || !is_finite($height) || $width > 10_000_000 || $height > 10_000_000) {
            return $svg;
        }

        $paddingX = max($width * 0.08, 1.0);
        $paddingY = max($height * 0.08, 1.0);
        $viewBoxX = $minX - $paddingX;
        $viewBoxY = $minY - $paddingY;
        $viewBoxWidth = max($width, 1.0) + (2 * $paddingX);
        $viewBoxHeight = max($height, 1.0) + (2 * $paddingY);
        $aspectRatio = 2.8;
        $currentAspectRatio = $viewBoxWidth / $viewBoxHeight;

        if ($currentAspectRatio > $aspectRatio) {
            $targetHeight = $viewBoxWidth / $aspectRatio;
            $viewBoxY -= ($targetHeight - $viewBoxHeight) / 2;
            $viewBoxHeight = $targetHeight;
        } else {
            $targetWidth = $viewBoxHeight * $aspectRatio;
            $viewBoxX -= ($targetWidth - $viewBoxWidth) / 2;
            $viewBoxWidth = $targetWidth;
        }

        $root->setAttribute('viewBox', implode(' ', array_map(self::formatSvgNumber(...), [
            $viewBoxX,
            $viewBoxY,
            $viewBoxWidth,
            $viewBoxHeight,
        ])));
        $root->setAttribute('width', self::formatSvgNumber($viewBoxWidth));
        $root->setAttribute('height', self::formatSvgNumber($viewBoxHeight));
        $root->setAttribute('preserveAspectRatio', 'xMidYMid meet');

        $normalizedSvg = $document->saveXML($root);
        return is_string($normalizedSvg) && $normalizedSvg !== '' ? $normalizedSvg : $svg;
    }

    /** @return array{float,float,float,float}|null */
    private static function svgPathBounds(string $pathData): ?array
    {
        if (preg_match_all('/[-+]?(?:\d*\.\d+|\d+\.?)(?:[eE][-+]?\d+)?|[A-Za-z]/', $pathData, $matches) === false) {
            return null;
        }

        $tokens = $matches[0];
        $withoutSeparators = preg_replace('/[\s,]+/', '', $pathData);
        if (!is_string($withoutSeparators) || implode('', $tokens) !== $withoutSeparators) {
            return null;
        }

        $minimumX = INF;
        $minimumY = INF;
        $maximumX = -INF;
        $maximumY = -INF;
        $includePoint = static function (float $pointX, float $pointY) use (&$minimumX, &$minimumY, &$maximumX, &$maximumY): void {
            if (!is_finite($pointX) || !is_finite($pointY)) {
                return;
            }

            $minimumX = min($minimumX, $pointX);
            $minimumY = min($minimumY, $pointY);
            $maximumX = max($maximumX, $pointX);
            $maximumY = max($maximumY, $pointY);
        };

        $arity = ['m' => 2, 'l' => 2, 'h' => 1, 'v' => 1, 'c' => 6, 's' => 4, 'q' => 4, 't' => 2, 'a' => 7];
        $index = 0;
        $command = null;
        $x = 0.0;
        $y = 0.0;
        $subpathX = 0.0;
        $subpathY = 0.0;
        $previousCommand = '';
        $lastCubicControl = null;
        $lastQuadraticControl = null;

        while ($index < count($tokens)) {
            if (ctype_alpha($tokens[$index])) {
                $command = $tokens[$index++];
            }
            if ($command === null) {
                return null;
            }

            $upperCommand = strtoupper($command);
            $relative = $command !== $upperCommand;
            if ($upperCommand === 'Z') {
                $includePoint($x, $y);
                $includePoint($subpathX, $subpathY);
                $x = $subpathX;
                $y = $subpathY;
                $previousCommand = 'Z';
                $lastCubicControl = null;
                $lastQuadraticControl = null;
                $command = null;
                continue;
            }

            $parameterCount = $arity[strtolower($command)] ?? 0;
            if ($parameterCount === 0) {
                return null;
            }

            $values = [];
            while ($index < count($tokens) && !ctype_alpha($tokens[$index])) {
                $value = (float) $tokens[$index++];
                if (!is_finite($value) || abs($value) > 10_000_000) {
                    return null;
                }
                $values[] = $value;
            }

            if ($values === [] || count($values) % $parameterCount !== 0 || $upperCommand === 'A') {
                // Arc parameters need ellipse geometry; retain their original SVG viewport.
                return null;
            }

            for ($offset = 0; $offset < count($values); $offset += $parameterCount) {
                $segmentCommand = $upperCommand;
                $baseX = $x;
                $baseY = $y;
                $value = static fn (int $position): float => $values[$offset + $position];

                switch ($segmentCommand) {
                    case 'M':
                    case 'L':
                        $x = $value(0) + ($relative ? $baseX : 0.0);
                        $y = $value(1) + ($relative ? $baseY : 0.0);
                        $includePoint($x, $y);
                        if ($segmentCommand === 'M') {
                            $subpathX = $x;
                            $subpathY = $y;
                            $upperCommand = 'L';
                        }
                        break;
                    case 'H':
                        $x = $value(0) + ($relative ? $baseX : 0.0);
                        $includePoint($x, $y);
                        break;
                    case 'V':
                        $y = $value(0) + ($relative ? $baseY : 0.0);
                        $includePoint($x, $y);
                        break;
                    case 'C':
                        $controlOneX = $value(0) + ($relative ? $baseX : 0.0);
                        $controlOneY = $value(1) + ($relative ? $baseY : 0.0);
                        $controlTwoX = $value(2) + ($relative ? $baseX : 0.0);
                        $controlTwoY = $value(3) + ($relative ? $baseY : 0.0);
                        $x = $value(4) + ($relative ? $baseX : 0.0);
                        $y = $value(5) + ($relative ? $baseY : 0.0);
                        $includePoint($baseX, $baseY);
                        $includePoint($controlOneX, $controlOneY);
                        $includePoint($controlTwoX, $controlTwoY);
                        $includePoint($x, $y);
                        $lastCubicControl = [$controlTwoX, $controlTwoY];
                        break;
                    case 'S':
                        $controlOneX = in_array($previousCommand, ['C', 'S'], true) && is_array($lastCubicControl)
                            ? (2 * $baseX) - $lastCubicControl[0]
                            : $baseX;
                        $controlOneY = in_array($previousCommand, ['C', 'S'], true) && is_array($lastCubicControl)
                            ? (2 * $baseY) - $lastCubicControl[1]
                            : $baseY;
                        $controlTwoX = $value(0) + ($relative ? $baseX : 0.0);
                        $controlTwoY = $value(1) + ($relative ? $baseY : 0.0);
                        $x = $value(2) + ($relative ? $baseX : 0.0);
                        $y = $value(3) + ($relative ? $baseY : 0.0);
                        $includePoint($controlOneX, $controlOneY);
                        $includePoint($controlTwoX, $controlTwoY);
                        $includePoint($x, $y);
                        $lastCubicControl = [$controlTwoX, $controlTwoY];
                        break;
                    case 'Q':
                        $controlX = $value(0) + ($relative ? $baseX : 0.0);
                        $controlY = $value(1) + ($relative ? $baseY : 0.0);
                        $x = $value(2) + ($relative ? $baseX : 0.0);
                        $y = $value(3) + ($relative ? $baseY : 0.0);
                        $includePoint($baseX, $baseY);
                        $includePoint($controlX, $controlY);
                        $includePoint($x, $y);
                        $lastQuadraticControl = [$controlX, $controlY];
                        break;
                    case 'T':
                        $controlX = in_array($previousCommand, ['Q', 'T'], true) && is_array($lastQuadraticControl)
                            ? (2 * $baseX) - $lastQuadraticControl[0]
                            : $baseX;
                        $controlY = in_array($previousCommand, ['Q', 'T'], true) && is_array($lastQuadraticControl)
                            ? (2 * $baseY) - $lastQuadraticControl[1]
                            : $baseY;
                        $x = $value(0) + ($relative ? $baseX : 0.0);
                        $y = $value(1) + ($relative ? $baseY : 0.0);
                        $includePoint($controlX, $controlY);
                        $includePoint($x, $y);
                        $lastQuadraticControl = [$controlX, $controlY];
                        break;
                }

                $previousCommand = $segmentCommand;
                if (!in_array($segmentCommand, ['C', 'S'], true)) {
                    $lastCubicControl = null;
                }
                if (!in_array($segmentCommand, ['Q', 'T'], true)) {
                    $lastQuadraticControl = null;
                }
            }

            $command = null;
        }

        if (!is_finite($minimumX) || !is_finite($minimumY) || !is_finite($maximumX) || !is_finite($maximumY)) {
            return null;
        }
        if (max(abs($minimumX), abs($minimumY), abs($maximumX), abs($maximumY)) > 10_000_000) {
            return null;
        }

        return [$minimumX, $minimumY, $maximumX, $maximumY];
    }

    private static function formatSvgNumber(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        return $formatted === '-0' || $formatted === '' ? '0' : $formatted;
    }

    private static function isWithin(string $path, string $root): bool
    {
        $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        return str_starts_with(strtolower($path), strtolower($prefix));
    }
}
