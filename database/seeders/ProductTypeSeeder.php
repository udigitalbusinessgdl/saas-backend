<?php

namespace Database\Seeders;

use App\Models\ProductType;
use Illuminate\Database\Seeder;

/**
 * Siembra los tipos de producto base del sistema. Idempotente — si un tipo
 * ya existe (mismo slug), no se duplica.
 *
 * Tipos iniciales:
 *   - cake (Pastel) — primer cliente Pastelería América.
 *
 * Tipos nuevos (casa, zapato, material) se agregan vía super-admin desde
 * la UI, no desde este seeder.
 */
class ProductTypeSeeder extends Seeder
{
    public function run(): void
    {
        ProductType::firstOrCreate(
            ['slug' => 'cake'],
            [
                'label'          => 'Pastel',
                'singular_label' => 'pastel',
                'plural_label'   => 'pasteles',
                'description'    => 'Pasteles y productos de pastelería.',
                'attributes_schema' => [
                    [
                        'key'      => 'ingredients',
                        'label'    => 'Ingredientes',
                        'type'     => 'text',
                        'required' => false,
                        'help'     => 'Texto libre con los ingredientes principales.',
                        'group'    => 'composición',
                    ],
                ],
            ],
        );

        $this->command->info('ProductTypes seeded: cake');
    }
}
