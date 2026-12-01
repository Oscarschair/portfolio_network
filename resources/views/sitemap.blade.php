@php
    echo '<' . '?xml version="1.0" encoding="UTF-8"?' . '>';
@endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach($staticPages as $page)
        <url>
            <loc>{{ $page['loc'] }}</loc>
            <lastmod>{{ $latestPortfolioDate }}</lastmod>
            <changefreq>{{ $page['changefreq'] }}</changefreq>
            <priority>{{ $page['priority'] }}</priority>
        </url>
    @endforeach
    @foreach($categoryPages as $catPage)
        <url>
            <loc>{{ $catPage['loc'] }}</loc>
            <lastmod>{{ $latestPortfolioDate }}</lastmod>
            <changefreq>{{ $catPage['changefreq'] }}</changefreq>
            <priority>{{ $catPage['priority'] }}</priority>
        </url>
    @endforeach
    @foreach($columnPages ?? [] as $colPage)
        <url>
            <loc>{{ $colPage['loc'] }}</loc>
            <lastmod>{{ $colPage['lastmod'] }}</lastmod>
            <changefreq>{{ $colPage['changefreq'] }}</changefreq>
            <priority>{{ $colPage['priority'] }}</priority>
        </url>
    @endforeach
    @foreach($portfolios as $portfolio)
        <url>
            <loc>{{ route('viewPortfolio', ['id' => $portfolio->id]) }}</loc>
            <lastmod>{{ \Carbon\Carbon::parse($portfolio->updated_at ?? $portfolio->verified_at)->toDateString() }}</lastmod>
            <changefreq>weekly</changefreq>
            <priority>0.8</priority>
        </url>
    @endforeach
    @foreach($users as $user)
        <url>
            <loc>{{ route('viewProfile', ['id' => $user->id]) }}</loc>
            <lastmod>{{ \Carbon\Carbon::parse($user->updated_at ?? $user->created_at ?? $latestPortfolioDate)->toDateString() }}</lastmod>
            <changefreq>weekly</changefreq>
            <priority>0.6</priority>
        </url>
    @endforeach
</urlset>
