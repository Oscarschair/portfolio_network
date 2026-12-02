<?php

namespace App\Libs;

class PortfolioVerifier
{
    /**
     * 3方式（metaタグ・認定バッジリンク・HTMLファイル）による所有者認証を実行する
     */
    public static function verify(object $portfolio): array
    {
        $baseUrl = trim((string) ($portfolio->url ?? ''));
        $firstToken = trim((string) ($portfolio->first_token ?? ''));
        $secondToken = trim((string) ($portfolio->second_token ?? ''));
        $portfolioId = (int) ($portfolio->id ?? 0);

        if ($baseUrl === '' || $firstToken === '' || $secondToken === '' || $portfolioId <= 0) {
            return [
                'ok' => false,
                'method' => null,
                'method_label' => null,
                'message' => '認証に必要なポートフォリオ情報が不足しています。',
            ];
        }

        // 1 & 2: 登録URLのHTMLから metaタグ認証 および 認定バッジリンク認証 を検証
        $pageRes = UrlMetaFetcher::fetchRawHtml($baseUrl);
        if ($pageRes['ok'] && $pageRes['html'] !== '') {
            if (self::hasMetaAuthenticationToken($pageRes['html'], $secondToken)) {
                return [
                    'ok' => true,
                    'method' => 'meta_tag',
                    'method_label' => 'metaタグ設置認証',
                    'message' => 'metaタグの設置を確認し、所有者認証を完了しました。',
                ];
            }

            if (self::hasBadgeBacklink($pageRes['html'], $portfolioId)) {
                return [
                    'ok' => true,
                    'method' => 'badge_link',
                    'method_label' => '認定バッジリンク認証',
                    'message' => '認定リンクバッジの設置を確認し、所有者認証を完了しました。',
                ];
            }
        }

        // 3: HTMLファイル配置認証（パス配下およびドメインルート直下の両方を検証）
        foreach (self::buildHtmlFileCandidates($baseUrl, $firstToken) as $fileUrl) {
            $fileRes = UrlMetaFetcher::fetchRawHtml($fileUrl);
            if ($fileRes['ok'] && $fileRes['html'] !== '' && strpos($fileRes['html'], $secondToken) !== false) {
                return [
                    'ok' => true,
                    'method' => 'html_file',
                    'method_label' => 'HTMLファイル配置認証',
                    'message' => '認証用HTMLファイルの配置を確認し、所有者認証を完了しました。',
                ];
            }
        }

        if (!$pageRes['ok']) {
            return [
                'ok' => false,
                'method' => null,
                'method_label' => null,
                'message' => '登録URLへアクセスできませんでした（' . ($pageRes['error'] ?? '接続エラー') . '）。公開設定をご確認のうえ再度お試しください。',
            ];
        }

        return [
            'ok' => false,
            'method' => null,
            'method_label' => null,
            'message' => 'metaタグ・認定バッジリンク・認証用HTMLファイルのいずれも確認できませんでした。反映直後の場合はキャッシュ更新後に再度お試しください。',
        ];
    }

    /**
     * HTML文字列内に一致する portfolio-authentication metaタグが含まれるか判定する
     */
    public static function hasMetaAuthenticationToken(string $html, string $secondToken): bool
    {
        if ($html === '' || $secondToken === '') {
            return false;
        }

        $dom = self::loadDom($html);
        $xpath = new \DOMXPath($dom);
        $metas = $xpath->query('//meta[@name and @content]');

        if ($metas) {
            foreach ($metas as $node) {
                $name = strtolower(trim((string) $node->getAttribute('name')));
                if ($name === 'portfolio-authentication') {
                    $content = trim((string) $node->getAttribute('content'));
                    if (hash_equals($secondToken, $content)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * HTML文字列内に当該ポートフォリオ詳細ページへの認定リンクが存在するか判定する
     */
    public static function hasBadgeBacklink(string $html, int $portfolioId): bool
    {
        if ($html === '' || $portfolioId <= 0) {
            return false;
        }

        $expectedPath = '/portfolio/' . $portfolioId;
        $allowedHosts = ['portfolio-network.oscarchair.jp'];
        $appHost = parse_url(url('/'), PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '') {
            $allowedHosts[] = strtolower($appHost);
        }
        $allowedHosts = array_unique($allowedHosts);

        $dom = self::loadDom($html);
        $xpath = new \DOMXPath($dom);
        $links = $xpath->query('//a[@href]');

        if ($links) {
            foreach ($links as $node) {
                $href = trim((string) $node->getAttribute('href'));
                if ($href === '') {
                    continue;
                }

                $parts = @parse_url($href);
                if (!$parts || empty($parts['host']) || empty($parts['path'])) {
                    continue;
                }

                $host = strtolower($parts['host']);
                $path = rtrim($parts['path'], '/');

                if (in_array($host, $allowedHosts, true) && $path === $expectedPath) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * 認証用metaタグのHTMLスニペットを生成する
     */
    public static function buildMetaTagSnippet(string $secondToken): string
    {
        return '<meta name="portfolio-authentication" content="' . htmlspecialchars($secondToken, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * 掲載認定バッジリンクのHTMLスニペットを生成する
     */
    public static function buildBadgeHtmlSnippet(int $portfolioId): string
    {
        $href = route('viewPortfolio', ['id' => $portfolioId]);
        return '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:9999px;background:#EEF2FF;color:#4F46E5;border:1px solid #C7D2FE;font-size:12px;font-weight:700;text-decoration:none;">Portfolio Network 認定ポートフォリオ</a>';
    }

    private static function buildHtmlFileCandidates(string $baseUrl, string $firstToken): array
    {
        $candidates = [];
        $trimmed = rtrim($baseUrl, '/');
        $candidates[] = $trimmed . '/' . $firstToken . '.html';

        $parts = @parse_url($baseUrl);
        if ($parts && !empty($parts['scheme']) && !empty($parts['host'])) {
            $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
            $candidates[] = $origin . '/' . $firstToken . '.html';
        }

        return array_values(array_unique($candidates));
    }

    private static function loadDom(string $html): \DOMDocument
    {
        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);
        return $dom;
    }
}
