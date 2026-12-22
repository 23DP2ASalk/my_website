<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewsProxyTest extends TestCase
{
    public function test_google_news_rss_markup_is_returned_as_readable_text(): void
    {
        config(['services.newsapi.key' => null]);

        Http::fake([
            'news.google.com/*' => Http::response(
                '<?xml version="1.0"?><rss xmlns:media="http://search.yahoo.com/mrss/"><channel><item>'
                . '<title><![CDATA["Rīgas zeļļu" basketbolisti]]></title>'
                . '<description><![CDATA[<a href="https://example.com">Rīgas komanda</a>&nbsp;'
                . '<font color="#6f6f6f">TVNET Sports</font>]]></description>'
                . '<link>https://example.com/story</link>'
                . '<media:content url="https://images.example.com/story.jpg" medium="image" />'
                . '<source url="https://example.com">TVNET</source>'
                . '<pubDate>Wed, 10 Dec 2026 10:00:00 GMT</pubDate>'
                . '</item></channel></rss>',
                200,
                ['Content-Type' => 'application/rss+xml']
            ),
        ]);

        $this->getJson('/news?q=basketbols')
            ->assertOk()
            ->assertJsonPath('articles.0.title', '"Rīgas zeļļu" basketbolisti')
            ->assertJsonPath('articles.0.description', 'Rīgas komanda TVNET Sports')
            ->assertJsonPath('articles.0.source.name', 'TVNET')
            ->assertJsonPath('articles.0.image', 'https://images.example.com/story.jpg')
            ->assertJsonPath('articles.0.url', 'https://example.com/story');
    }
}
