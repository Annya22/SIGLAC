<?php

namespace Database\Seeders;

use App\Models\Grado;
use App\Models\Nivel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AcademicCatalogSeeder extends Seeder
{
    /**
     * Catálogo académico base de SIGLAC.
     *
     * Conserva los niveles existentes e incorpora
     * los ciclos de Educación Básica Alternativa.
     */
    public function run(): void
    {
        $catalogo = [
            [
                'nombre' => 'Primaria',
                'orden' => 1,
                'grados' => 6,
            ],
            [
                'nombre' => 'Secundaria',
                'orden' => 2,
                'grados' => 5,
            ],
            [
                'nombre' => 'Inicial',
                'orden' => 3,
                'grados' => 0,
            ],
            [
                'nombre' => 'EBA - Ciclo inicial',
                'orden' => 4,
                'grados' => 2,
            ],
            [
                'nombre' => 'EBA - Ciclo intermedio',
                'orden' => 5,
                'grados' => 3,
            ],
            [
                'nombre' => 'EBA - Ciclo avanzado',
                'orden' => 6,
                'grados' => 4,
            ],
        ];

        DB::transaction(function () use ($catalogo) {

            foreach ($catalogo as $item) {

                $nivel = Nivel::firstOrCreate(
                    [
                        'nombre' => $item['nombre'],
                    ],
                    [
                        'orden' => $item['orden'],
                        'activo' => true,
                    ]
                );

                for (
                    $numero = 1;
                    $numero <= $item['grados'];
                    $numero++
                ) {

                    Grado::firstOrCreate(
                        [
                            'nivel_id' => $nivel->id,
                            'nombre' => $numero . '.º',
                        ],
                        [
                            'orden' => $numero,
                            'activo' => true,
                        ]
                    );
                }
            }
        });
    }
}