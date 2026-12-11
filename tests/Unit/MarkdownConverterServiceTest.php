<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Services\MarkdownConverterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class MarkdownConverterServiceTest extends TestCase
{
    use RefreshDatabase;

    private MarkdownConverterService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MarkdownConverterService();
    }

    public function test_converts_basic_markdown(): void
    {
        $html = $this->service->convertArticle("# 見出し\n\n**太字**");

        $this->assertStringContainsString('<h1>見出し</h1>', $html);
        $this->assertStringContainsString('<strong>太字</strong>', $html);
    }

    public function test_raw_html_is_escaped(): void
    {
        $html = $this->service->convertArticle('<script>alert(1)</script>');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_external_links_open_in_new_window(): void
    {
        $html = $this->service->convertArticle('[外部](https://example.com/)');

        $this->assertStringContainsString('class="external-link"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
    }

    public function test_links_to_app_host_are_internal(): void
    {
        config(['app.url' => 'https://blog.example.jp']);
        $service = new MarkdownConverterService();

        $internal = $service->convertArticle('[内部](https://blog.example.jp/article/foo)');
        $external = $service->convertArticle('[外部](https://other.example.com/)');

        $this->assertStringNotContainsString('external-link', $internal);
        $this->assertStringNotContainsString('target="_blank"', $internal);
        $this->assertStringContainsString('external-link', $external);
    }

    public function test_gfm_table_is_supported(): void
    {
        $html = $this->service->convertArticle("| a | b |\n|---|---|\n| 1 | 2 |");

        $this->assertStringContainsString('<table>', $html);
    }

    public function test_gfm_alert_is_converted(): void
    {
        $html = $this->service->convertArticle("> [!NOTE]\n> これは**注記**です");

        $this->assertStringContainsString('<div class="markdown-alert markdown-alert-note">', $html);
        $this->assertStringContainsString('<p class="markdown-alert-title">', $html);
        $this->assertStringContainsString('<p>これは<strong>注記</strong>です</p>', $html);
        $this->assertStringNotContainsString('[!NOTE]', $html);
        $this->assertStringNotContainsString('<blockquote>', $html);
    }

    public function test_all_gfm_alert_types_are_supported(): void
    {
        foreach (['note', 'tip', 'important', 'warning', 'caution'] as $type) {
            $html = $this->service->convertArticle('> [!'.mb_strtoupper($type)."]\n> 本文");

            $this->assertStringContainsString("markdown-alert-{$type}", $html);
        }
    }

    public function test_gfm_alert_marker_is_case_insensitive_and_allows_multiple_blocks(): void
    {
        $html = $this->service->convertArticle("> [!warning]\n> 1行目\n>\n> - リスト");

        $this->assertStringContainsString('markdown-alert-warning', $html);
        $this->assertStringContainsString('<p>1行目</p>', $html);
        $this->assertStringContainsString('<li>リスト</li>', $html);
    }

    public function test_normal_blockquote_is_kept(): void
    {
        $unknown = $this->service->convertArticle("> [!UNKNOWN]\n> 本文");
        $inline = $this->service->convertArticle('> [!NOTE] 同じ行に本文');
        $plain = $this->service->convertArticle('> ただの引用');

        foreach ([$unknown, $inline, $plain] as $html) {
            $this->assertStringContainsString('<blockquote>', $html);
            $this->assertStringNotContainsString('markdown-alert', $html);
        }
    }

    public function test_article_conversion_is_cached_when_key_given(): void
    {
        $first = $this->service->convertArticle('最初の本文', 'test.key');
        $second = $this->service->convertArticle('別の本文', 'test.key');

        $this->assertSame($first, $second);
        $this->assertTrue(Cache::has('test.key'));
    }

    public function test_generate_cache_key(): void
    {
        $this->assertSame('article.1_1700000000', $this->service->generateCacheKey('article', 1, 1700000000));
    }

    public function test_profile_conversion_is_inline_only(): void
    {
        $user = User::factory()->create(['biography' => "# 見出しにならない\n\n*強調*"]);

        $html = $this->service->convertProfile($user);

        $this->assertStringNotContainsString('<h1>', $html);
        $this->assertStringContainsString('<em>強調</em>', $html);
    }

    public function test_profile_conversion_handles_null_biography(): void
    {
        $user = User::factory()->create(['biography' => null]);

        $this->assertSame('', trim($this->service->convertProfile($user)));
    }
}
