<?php

namespace Tests\Feature;

use App\Livewire\Macros;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MacrosTest extends TestCase
{
    use RefreshDatabase;

    // Résultats de référence avec les paramètres par défaut sous Laravel 11.
    public static function besoins(): array
    {
        return [
            ['cp', 'lactation', 5.1, 5.8, 0.70],
            ['cp', 'gestation', 3.2, 2.6, 0.70],
            ['oa', 'lactation', 3.4, 3.4, 0.60],
            ['oa', 'gestation', 2.8, 1.9, 0.60],
            ['ol', 'lactation', 5.2, 5.8, 0.65],
            ['ol', 'gestation', 2.8, 2.0, 0.65],
            ['vl', 'lactation', 40.0, 47.6, 7.50],
            ['vl', 'gestation', 27.3, 31.6, 7.50],
            ['va', 'lactation', 26.0, 30.3, 6.50],
            ['va', 'gestation', 22.3, 26.8, 6.50],
        ];
    }

    #[DataProvider('besoins')]
    public function test_besoins_par_atelier_et_stade(
        string $atelier, string $stade, float $p, float $ca, float $mg
    ): void {
        DB::table('altypes')->insert(['nom' => 'minéral']);

        $besoins = Livewire::test(Macros::class)
            ->call('choixAtelier', $atelier)
            ->call('setStade', $stade)
            ->get('besoins');

        $this->assertEqualsWithDelta($p, $besoins['P'], 1e-8);
        $this->assertEqualsWithDelta($ca, $besoins['Ca'], 1e-8);
        $this->assertEqualsWithDelta($mg, $besoins['Mg'], 1e-8);
    }
}
