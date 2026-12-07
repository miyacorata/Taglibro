<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class VisitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_top_page_is_displayed(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_top_page_lists_only_published_articles(): void
    {
        $published = Article::factory()->create(['title' => '公開記事タイトル']);
        $draft = Article::factory()->unpublished()->create(['title' => '下書き記事タイトル']);

        $this->get('/')
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee($draft->title);
    }

    public function test_published_article_is_displayed(): void
    {
        $article = Article::factory()->create([
            'title' => '表示テスト',
            'content' => "## 小見出し\n\n本文テキスト",
        ]);

        $this->get(route('viewArticle', ['slug' => $article->slug]))
            ->assertOk()
            ->assertSee('表示テスト')
            ->assertSee('<h2>小見出し</h2>', false);
    }

    public function test_unpublished_article_returns_404(): void
    {
        $article = Article::factory()->unpublished()->create();

        $this->get(route('viewArticle', ['slug' => $article->slug]))->assertNotFound();
    }

    public function test_unknown_article_returns_404(): void
    {
        $this->get('/article/does-not-exist')->assertNotFound();
    }

    public function test_article_by_user_without_biography_is_displayed(): void
    {
        $article = Article::factory()
            ->for(User::factory()->state(['biography' => null]))
            ->create();

        $this->get(route('viewArticle', ['slug' => $article->slug]))->assertOk();
    }

    public function test_edit_link_is_shown_only_to_author(): void
    {
        $article = Article::factory()->create();
        $url = route('viewArticle', ['slug' => $article->slug]);

        $this->get($url)->assertOk()->assertDontSee('記事を編集する');

        $this->actingAsCognito($article->user)
            ->get($url)
            ->assertOk()
            ->assertSee('記事を編集する');
    }
}
