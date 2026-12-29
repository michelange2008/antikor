<?php

namespace Tests\Feature;

use App\Models\Formation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntranetTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_pages_and_cards_respect_roles(): void
    {
        foreach (['administration', 'aroma', 'qualite-lait'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('home'))->assertOk()
            ->assertDontSee(route('administration'))->assertDontSee(route('aroma'))
            ->assertSee(route('front.alim'))->assertSee(route('front.reproduction'))->assertSee(route('qualite-lait'));
        $this->get(route('qualite-lait'))->assertOk()->assertSee('Aucune formation');
        $this->get(route('administration'))->assertForbidden();
        $this->get(route('aroma'))->assertForbidden();

        $user->assignRole('antikor');
        $this->get(route('home'))->assertSee(route('administration'))->assertSee(route('aroma'));
        $user->syncRoles('invité');
        $this->get(route('home'))->assertDontSee(route('administration'))->assertSee(route('aroma'));
    }

    public function test_desktop_and_mobile_navigation_follow_the_home_cards(): void
    {
        $user = User::factory()->create();
        $user->assignRole('antikor');
        $this->actingAs($user)->get('/intranet/administrations')->assertRedirect(route('administration'));
        $page = $this->get(route('home'))->assertOk()->assertDontSee('Administrations');
        $document = new \DOMDocument;
        $document->loadHTML($page->getContent(), LIBXML_NOERROR);
        $xpath = new \DOMXPath($document);
        $nav = $xpath->query('//nav[@aria-label="Navigation principale"]')->item(0);
        $cards = $xpath->query('//main//nav//a');
        $this->assertCount(5, $cards);
        foreach ($cards as $card) {
            $links = $xpath->query('.//a[@href="'.$card->getAttribute('href').'"]', $nav);
            $this->assertCount(2, $links);
            foreach ($links as $link) {
                $this->assertSame(trim($card->getElementsByTagName('h2')->item(0)->textContent), trim($link->textContent));
            }
        }
        foreach (['users', 'produits', 'formations.index'] as $route) {
            $this->assertCount(0, $xpath->query('.//a[@href="'.route($route).'"]', $nav));
        }
    }

    public function test_intranet_sections_link_to_existing_tools_and_milk_training(): void
    {
        $this->seed();
        $attributes = [
            'icone' => 'test.svg',
            'duree_id' => DB::table('durees')->insertGetId(['nom' => 'Jour']),
            'stagiaire_id' => DB::table('stagiaires')->insertGetId(['nom' => 'Groupe']),
            'intervenant_id' => DB::table('intervenants')->insertGetId(['nom' => 'Intervenant']),
        ];
        $milk = Formation::create(['name' => 'Santé de la mamelle'] + $attributes);
        Formation::create(['name' => 'Ostéopathie des animaux'] + $attributes);
        $user = User::factory()->create();
        $user->assignRole('antikor');
        $this->actingAs($user)->get(route('home'))->assertOk()
            ->assertSee('Administration')->assertSee('Phytothérapie')->assertSee('Qualité du lait');
        $this->get(route('qualite-lait'))->assertOk()
            ->assertSee(route('formations.show', $milk))
            ->assertDontSee('Ostéopathie des animaux');
        foreach ([
            'administration' => ['users', 'aliments', 'rations', 'types', 'stades'],
            'aroma' => ['produits', 'preparations', 'formapreparations', 'formaproduits'],
        ] as $section => $tools) {
            $page = $this->get(route($section))->assertOk();
            if ($section === 'administration') {
                $page->assertDontSee(route('roles'))->assertDontSee(route('permissions'));
            }
            foreach ($tools as $tool) {
                $page->assertSee(route($tool));
                $this->get(route($tool))->assertOk();
            }
        }
    }
}
