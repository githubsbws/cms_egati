<?php

namespace Tests\Feature\Web;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WebSitemapTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sitemap_page_lists_the_site_in_both_languages(): void
    {
        $this->get('/th/sitemap')->assertOk()->assertSee('sm-link', false)->assertSee('/th/about', false)->assertSee('/th/documents/annual', false);
        $this->get('/en/sitemap')->assertOk()->assertSee('Website sitemap')->assertSee('/en/news/videos', false)->assertSee('/en/careers', false);
    }

    public function test_footer_links_to_the_sitemap_page(): void
    {
        $this->get('/th')->assertOk()->assertSee('href="'.web_url('sitemap').'"', false);
    }
}
