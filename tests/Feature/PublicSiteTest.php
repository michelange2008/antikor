<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_have_individual_titles_and_descriptions(): void
    {
        $titles = [];
        foreach (['front.index', 'front.antikor', 'front.alim', 'front.parasitisme', 'front.reproduction',
            'formations.index', 'macros.outil', 'oligos.outil', 'oligos.avertissement', 'oligos.dosages'] as $name) {
            $page = $this->get(route($name))->assertOk()->assertSee('<meta name="description"', false);
            $this->assertSame(1, preg_match('/<title>(.+?)<\/title>/', $page->getContent(), $title));
            $this->assertNotContains($title[1], $titles);
            $titles[] = $title[1];
        }
    }

    public function test_public_navigation_and_text_alternatives(): void
    {
        $this->get('/')->assertSee(route('front.antikor').'#phyto');
        $this->get('/antikor')->assertSee('id="phyto"', false);
        $this->get('/alim')->assertSee('alt="Macroéléments"', false)
            ->assertSee('alt="Oligoéléments et vitamines"', false);
        $this->get('/parasitisme')->assertSee('Coproscopies');
        $this->actingAs(User::factory()->create());
        $this->get('/dashboard')->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk();
        $this->get('/intranet/visites')->assertNotFound();
    }

    public function test_minerals_work_before_and_after_import(): void
    {
        $this->get(route('macros.outil'))->assertOk()->assertSee('Aucun minéral');
        $this->seed();
        $this->assertDatabaseHas('aliments', ['nom' => 'Carbonate de Ca', 'alstade_id' => null]);
        $this->get(route('macros.outil'))->assertOk()->assertDontSee('Aucun minéral');

        $count = DB::table('aliments')->count();
        $this->assertGreaterThan(0, $count);
        try {
            $this->seed();
            $this->fail('Une seconde initialisation doit être refusée.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Import annulé', $exception->getMessage());
        }
        $this->assertDatabaseCount('aliments', $count);
    }
}
