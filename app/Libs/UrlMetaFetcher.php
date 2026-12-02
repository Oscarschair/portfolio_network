<?php

namespace App\Libs;

use Illuminate\Support\Str;

class UrlMetaFetcher
{
    private const MAX_HTML_BYTES = 524288;      // 512 KB
    private const MAX_IMAGE_BYTES = 2097152;    // 2 MB
    private const MAX_REDIRECTS = 3;

    /**
     * 外部URLのHTML文字列を安全に取得しUTF-8正規化して返す（SSRF対策済み）
     */
    public static function fetchRawHtml(string $url): array
    {
        $response = self::httpGetSafe($url, self::MAX_HTML_BYTES);
        if (!$response['ok']) {
            return [
                'ok' => false,
                'html' => '',
                'effective_url' => $response['effective_url'] ?: $url,
                'error' => $response['error'] ?: 'Fetch failed',
            ];
        }

        return [
            'ok' => true,
            'html' => self::normalizeUtf8($response['body'], $response['content_type'] ?? ''),
            'effective_url' => $response['effective_url'] ?: $url,
            'error' => null,
        ];
    }

    /**
     * 外部URLから title / description / og:image を安全に自動取得する
     */
    public static function fetch(string $url): array
    {
        $result = [
            'ok' => false,
            'title' => null,
            'description' => null,
            'image_url' => null,
            'saved_icon_path' => null,
            'error' => null,
        ];

        $response = self::fetchRawHtml($url);
        if (!$response['ok']) {
            $result['error'] = $response['error'];
            return $result;
        }

        $html = $response['html'];
        $effectiveUrl = $response['effective_url'] ?: $url;

        $meta = self::parseHtmlMeta($html, $effectiveUrl);
        $result['title'] = $meta['title'];
        $result['description'] = $meta['description'];
        $result['image_url'] = $meta['image_url'];

        if (!empty($meta['image_url'])) {
            $result['saved_icon_path'] = self::downloadPortfolioImage($meta['image_url']);
        }

        $result['ok'] = ($result['title'] !== null || $result['description'] !== null || $result['saved_icon_path'] !== null);
        return $result;
    }

    /**
     * URL形式と解決IPがパブリックネットワークであることを検証する（SSRF防止）
     */
    public static function isPublicHttpUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = trim($parts['host'], '[]');
        $lowerHost = strtolower($host);
        if ($lowerHost === 'localhost' || str_ends_with($lowerHost, '.local') || str_ends_with($lowerHost, '.internal')) {
            return false;
        }

        // IPリテラル直指定のチェック
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        // DNS解決後の全IPがパブリックIPであることを確認
        $ips = [];
        $ipv4s = @gethostbynamel($host);
        if (is_array($ipv4s)) {
            $ips = array_merge($ips, $ipv4s);
        }

        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaa)) {
                foreach ($aaaa as $rec) {
                    if (!empty($rec['ipv6'])) {
                        $ips[] = $rec['ipv6'];
                    }
                }
            }
        }

        if (empty($ips)) {
            return false;
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
    }

    private static function httpGetSafe(string $url, int $maxBytes): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'body' => '', 'content_type' => '', 'effective_url' => $url, 'error' => 'cURL unavailable'];
        }

        $currentUrl = trim($url);

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            if (!self::isPublicHttpUrl($currentUrl)) {
                return ['ok' => false, 'body' => '', 'content_type' => '', 'effective_url' => $currentUrl, 'error' => 'Invalid or restricted URL'];
            }

            $body = '';
            $headers = [];
            $abortedBySize = false;

            $ch = curl_init($currentUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; PortfolioNetworkBot/1.0; +https://portfolio-network.oscarchair.jp)',
                CURLOPT_HTTPHEADER => [
                    'Accept: text/html,application/xhtml+xml,image/*;q=0.8',
                    'Accept-Language: ja,en-US;q=0.7,en;q=0.3',
                ],
                CURLOPT_HEADERFUNCTION => function ($ch, $headerLine) use (&$headers) {
                    $len = strlen($headerLine);
                    $parts = explode(':', $headerLine, 2);
                    if (count($parts) === 2) {
                        $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                    }
                    return $len;
                },
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, $maxBytes, &$abortedBySize) {
                    $len = strlen($chunk);
                    if (strlen($body) + $len > $maxBytes) {
                        $remaining = $maxBytes - strlen($body);
                        if ($remaining > 0) {
                            $body .= substr($chunk, 0, $remaining);
                        }
                        $abortedBySize = true;
                        // HTMLは先頭512KB内でメタタグ解析可能なためサイズ超過時は中断する
                        return 0;
                    }
                    $body .= $chunk;
                    return $len;
                },
            ]);

            curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = (string) ($headers['content-type'] ?? curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?? '');
            $curlErr = curl_error($ch);
            curl_close($ch);

            if (in_array($status, [301, 302, 303, 307, 308], true) && !empty($headers['location'])) {
                $nextUrl = self::resolveUrl($headers['location'], $currentUrl);
                if (!$nextUrl) {
                    return ['ok' => false, 'body' => '', 'content_type' => '', 'effective_url' => $currentUrl, 'error' => 'Invalid redirect'];
                }
                $currentUrl = $nextUrl;
                continue;
            }

            if ($status >= 200 && $status < 400 && ($body !== '' || $abortedBySize)) {
                return [
                    'ok' => true,
                    'body' => $body,
                    'content_type' => $contentType,
                    'effective_url' => $currentUrl,
                    'truncated' => $abortedBySize,
                    'error' => null,
                ];
            }

            return [
                'ok' => false,
                'body' => '',
                'content_type' => $contentType,
                'effective_url' => $currentUrl,
                'error' => $curlErr ?: "HTTP {$status}",
            ];
        }

        return ['ok' => false, 'body' => '', 'content_type' => '', 'effective_url' => $currentUrl, 'error' => 'Too many redirects'];
    }

    private static function normalizeUtf8(string $html, string $contentType): string
    {
        $charset = null;
        if (preg_match('/charset\s*=\s*["\']?([A-Za-z0-9_\-]+)/i', $contentType, $m)) {
            $charset = $m[1];
        } elseif (preg_match('/<meta[^>]+charset=["\']?\s*([A-Za-z0-9_\-]+)/i', substr($html, 0, 8192), $m)) {
            $charset = $m[1];
        }

        if ($charset && strtoupper($charset) !== 'UTF-8') {
            $converted = @mb_convert_encoding($html, 'UTF-8', $charset . ', UTF-8, SJIS-win, EUC-JP');
            if (is_string($converted) && $converted !== '') {
                return $converted;
            }
        }

        if (!mb_check_encoding($html, 'UTF-8')) {
            $converted = @mb_convert_encoding($html, 'UTF-8', 'UTF-8, SJIS-win, EUC-JP, ISO-2022-JP, ASCII');
            if (is_string($converted) && $converted !== '') {
                return $converted;
            }
        }

        return $html;
    }

    private static function parseHtmlMeta(string $html, string $baseUrl): array
    {
        $title = null;
        $description = null;
        $imageUrl = null;

        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $xpath = new \DOMXPath($dom);

        $metaLookup = function (array $queries) use ($xpath): ?string {
            foreach ($queries as $q) {
                $nodes = $xpath->query($q);
                if ($nodes && $nodes->length > 0) {
                    $val = trim((string) $nodes->item(0)->nodeValue);
                    if ($val !== '') {
                        return $val;
                    }
                }
            }
            return null;
        };

        $rawTitle = $metaLookup([
            '//meta[@property="og:title"]/@content',
            '//meta[@name="twitter:title"]/@content',
            '//title',
        ]);
        if ($rawTitle !== null) {
            $cleanTitle = self::cleanText($rawTitle);
            if ($cleanTitle !== '') {
                $title = mb_strimwidth($cleanTitle, 0, 95, '', 'UTF-8');
            }
        }

        $rawDesc = $metaLookup([
            '//meta[@property="og:description"]/@content',
            '//meta[@name="description"]/@content',
            '//meta[@name="twitter:description"]/@content',
        ]);
        if ($rawDesc !== null) {
            $cleanDesc = self::cleanText($rawDesc);
            if ($cleanDesc !== '') {
                $description = mb_strimwidth($cleanDesc, 0, 600, '...', 'UTF-8');
            }
        }

        $rawImg = $metaLookup([
            '//meta[@property="og:image"]/@content',
            '//meta[@property="og:image:secure_url"]/@content',
            '//meta[@name="twitter:image"]/@content',
        ]);
        if ($rawImg !== null) {
            $resolvedImg = self::resolveUrl($rawImg, $baseUrl);
            if ($resolvedImg !== null) {
                $imageUrl = $resolvedImg;
            }
        }

        return [
            'title' => $title,
            'description' => $description,
            'image_url' => $imageUrl,
        ];
    }

    private static function downloadPortfolioImage(string $imageUrl): ?string
    {
        $res = self::httpGetSafe($imageUrl, self::MAX_IMAGE_BYTES);
        if (!$res['ok'] || !empty($res['truncated']) || $res['body'] === '') {
            return null;
        }

        $info = @getimagesizefromstring($res['body']);
        if (!$info || empty($info[0]) || empty($info[1]) || empty($info[2])) {
            return null;
        }

        if ($info[0] < 32 || $info[1] < 32) {
            return null;
        }

        $extMap = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            IMAGETYPE_GIF => 'gif',
        ];

        $ext = $extMap[$info[2]] ?? null;
        if (!$ext) {
            return null;
        }

        $dir = public_path('portfolioimages');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $filename = Str::random(16) . '.' . $ext;
        $targetPath = $dir . DIRECTORY_SEPARATOR . $filename;
        if (@file_put_contents($targetPath, $res['body']) === false) {
            return null;
        }

        return $filename;
    }

    private static function cleanText(string $text): string
    {
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', $decoded));
    }

    private static function resolveUrl(string $relative, string $baseUrl): ?string
    {
        $relative = trim($relative);
        if ($relative === '' || str_starts_with($relative, 'data:')) {
            return null;
        }

        $base = parse_url($baseUrl);
        if (!$base || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }

        if (preg_match('#^https?://#i', $relative)) {
            return $relative;
        }

        if (str_starts_with($relative, '//')) {
            return $base['scheme'] . ':' . $relative;
        }

        $origin = $base['scheme'] . '://' . $base['host'] . (isset($base['port']) ? ':' . $base['port'] : '');

        if (str_starts_with($relative, '/')) {
            return $origin . $relative;
        }

        $basePath = $base['path'] ?? '/';
        $dir = preg_replace('#/[^/]*$#', '/', $basePath);
        return $origin . $dir . $relative;
    }
}
