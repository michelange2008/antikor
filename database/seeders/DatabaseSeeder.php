<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Les identifiants des trois fichiers forment un seul référentiel.
            foreach (['altypes', 'alstades', 'aliments'] as $table) {
                if (DB::table($table)->exists()) {
                    throw new RuntimeException("Import annulé : la table {$table} contient déjà des données.");
                }
            }

            foreach (['altypes', 'alstades', 'aliments'] as $table) {
                $file = fopen(database_path("seeders/csvs/{$table}.csv"), 'r');
                try {
                    $columns = fgetcsv($file, separator: ';', escape: '');
                    while (($values = fgetcsv($file, separator: ';', escape: '')) !== false) {
                        if ($values === [null]) {
                            continue;
                        }
                        $row = array_combine($columns, $values);
                        unset($row['created_at'], $row['updated_at']);
                        DB::table($table)->insert(array_map(
                            fn ($value) => $value === 'NULL' ? null : $value,
                            $row
                        ));
                    }
                } finally {
                    fclose($file);
                }
            }
        });
    }
}
