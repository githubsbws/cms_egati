<?php

namespace Tests\Feature\Web;

use App\Models\Post;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WebNewsSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_search_matches_the_text_of_the_content_but_not_its_html_tags(): void
    {
        $post = Post::factory()->create();
        $post->translations()->create([
            'locale' => 'en',
            'title' => 'Search check item',
            'slug' => 'search-check-item',
            'content' => '<p>Zebracorn <span class="zqxtag">turbine</span> report</p>',
        ]);

        $this->assertTrue($this->resultsContain('zebracorn'));
        $this->assertTrue($this->resultsContain('turbine'));
        $this->assertFalse($this->resultsContain('zqxtag'));
    }

    /**
     * Whether the result grid (not the featured block above it) links to the test article.
     */
    private function resultsContain(string $query): bool
    {
        $html = $this->get('/en/news?q='.$query)->assertOk()->getContent();

        return str_contains((string) strstr($html, 'id="nr-results"'), 'news/search-check-item');
    }
}
