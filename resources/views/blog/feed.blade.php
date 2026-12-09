{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>Blog | {{ $company }}</title>
        <link>{{ url('/blog') }}</link>
        <description>Notícias e curiosidades sobre comandos, placas eletrônicas e elevadores.</description>
        <language>pt-BR</language>
        <atom:link href="{{ url('/blog/feed.xml') }}" rel="self" type="application/rss+xml" />
        @if ($posts->isNotEmpty())
            <lastBuildDate>{{ $posts->first()->published_at->toRfc2822String() }}</lastBuildDate>
        @endif
        @foreach ($posts as $post)
            <item>
                <title>{{ $post->title }}</title>
                <link>{{ url($post->url()) }}</link>
                <guid isPermaLink="true">{{ url($post->url()) }}</guid>
                <pubDate>{{ $post->published_at->toRfc2822String() }}</pubDate>
                <category>{{ $post->category->name }}</category>
                <description>{{ $post->excerpt }}</description>
            </item>
        @endforeach
    </channel>
</rss>
