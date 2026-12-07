<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ArticleManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_article_index_shows_only_own_articles(): void
    {
        $mine = Article::factory()->for($this->user)->create(['title' => '自分の記事']);
        $others = Article::factory()->create(['title' => '他人の記事']);

        $this->actingAsCognito($this->user)
            ->get(route('article.index'))
            ->assertOk()
            ->assertSee($mine->title)
            ->assertDontSee($others->title);
    }

    public function test_create_form_is_displayed(): void
    {
        $this->actingAsCognito($this->user)
            ->get(route('article.create'))
            ->assertOk();
    }

    public function test_article_can_be_created_with_tags(): void
    {
        $this->actingAsCognito($this->user)
            ->post(route('article.store'), [
                'title' => '新規記事',
                'slug' => 'new-article',
                'content' => '本文',
                'published' => '1',
                'tags' => 'PHP,Laravel',
            ])
            ->assertRedirect(route('article.index'));

        $article = Article::where('slug', 'new-article')->firstOrFail();
        $this->assertSame('新規記事', $article->title);
        $this->assertSame($this->user->id, $article->user_id);
        $this->assertTrue($article->published);
        $this->assertEqualsCanonicalizing(['PHP', 'Laravel'], $article->tags->pluck('tag')->all());
    }

    public function test_slug_is_generated_when_omitted(): void
    {
        $this->actingAsCognito($this->user)
            ->post(route('article.store'), [
                'title' => 'スラッグなし',
                'content' => '本文',
                'published' => '0',
            ])
            ->assertRedirect(route('article.index'));

        $article = Article::where('title', 'スラッグなし')->firstOrFail();
        $this->assertNotEmpty($article->slug);
    }

    public function test_store_validation_errors(): void
    {
        $this->actingAsCognito($this->user)
            ->post(route('article.store'), [
                'slug' => 'invalid slug/あ',
            ])
            ->assertSessionHasErrors(['title', 'content', 'published', 'slug']);
    }

    public function test_edit_form_is_displayed(): void
    {
        $article = Article::factory()->for($this->user)->create();

        $this->actingAsCognito($this->user)
            ->get(route('article.edit', $article))
            ->assertOk()
            ->assertSee($article->title);
    }

    public function test_own_article_can_be_updated(): void
    {
        $article = Article::factory()->for($this->user)->create();

        $this->actingAsCognito($this->user)
            ->put(route('article.update', $article), [
                'title' => '更新後タイトル',
                'content' => '更新後本文',
                'published' => '0',
            ])
            ->assertRedirect(route('article.index'));

        $article->refresh();
        $this->assertSame('更新後タイトル', $article->title);
        $this->assertFalse($article->published);
    }

    public function test_others_article_cannot_be_updated(): void
    {
        $article = Article::factory()->create();

        $this->actingAsCognito($this->user)
            ->put(route('article.update', $article), [
                'title' => '乗っ取り',
                'content' => '本文',
                'published' => '1',
            ])
            ->assertForbidden();
    }

    public function test_own_article_can_be_deleted(): void
    {
        $article = Article::factory()->for($this->user)->create();

        $this->actingAsCognito($this->user)
            ->delete(route('article.destroy', $article))
            ->assertRedirect(route('article.index'));

        $this->assertSoftDeleted($article);
    }

    public function test_others_article_cannot_be_deleted(): void
    {
        $article = Article::factory()->create();

        $this->actingAsCognito($this->user)
            ->delete(route('article.destroy', $article))
            ->assertForbidden();

        $this->assertNotSoftDeleted($article);
    }

    public function test_preview_renders_markdown(): void
    {
        $this->actingAsCognito($this->user)
            ->post(route('article.preview'), [
                'title' => 'プレビュー記事',
                'content' => '**プレビュー本文**',
            ])
            ->assertOk()
            ->assertSee('<strong>プレビュー本文</strong>', false);
    }
}
