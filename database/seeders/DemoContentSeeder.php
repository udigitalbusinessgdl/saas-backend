<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\BlogPost;
use App\Models\BlogPostTranslation;
use App\Models\Promotion;
use App\Models\PromotionTranslation;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\Testimonial;
use App\Models\TestimonialTranslation;
use Illuminate\Database\Seeder;

/**
 * Genera contenido editorial demo para Pastelería América:
 *   - 4 testimonios publicados
 *   - 3 entradas de blog publicadas
 *   - 1 promoción activa
 *
 * Idempotente: usa updateOrCreate por slug/identificador estable, así que
 * correr el seeder varias veces no duplica.
 */
class DemoContentSeeder extends Seeder
{
    private int $authorId;

    public function run(): void
    {
        $tenant = Tenant::where('slug', 'pasteleria-america')->first();
        if (! $tenant) {
            $this->command->warn('Tenant pasteleria-america no existe — corre DemoTenantSeeder primero.');
            return;
        }

        $admin = TenantUser::where('tenant_id', $tenant->id)
            ->whereIn('role', ['owner', 'admin'])
            ->first();
        if (! $admin) {
            $this->command->warn('No hay owner/admin para el tenant — corre DemoTenantSeeder primero.');
            return;
        }
        $this->authorId = $admin->user_id;

        // BelongsToTenant se basa en app('tenant'); lo inyectamos para que los
        // observers auto-rellenen tenant_id en cada create.
        app()->instance('tenant', $tenant);

        $this->seedTestimonials();
        $this->seedBlogPosts();
        $this->seedPromotion();

        $this->command->info('Contenido demo listo: 4 testimonios, 3 blogs, 1 promoción.');
    }

    private function seedTestimonials(): void
    {
        $items = [
            [
                'customer_name'  => 'María García',
                'customer_title' => 'Cliente desde 2018',
                'rating'         => 5,
                'sort_order'     => 1,
                'body'           => 'Los pasteles de Pastelería América son simplemente espectaculares. Siempre los pedimos para cumpleaños y nunca nos decepcionan. La atención personalizada y el sabor son inigualables.',
            ],
            [
                'customer_name'  => 'Roberto Mendoza',
                'customer_title' => 'Cliente recurrente',
                'rating'         => 5,
                'sort_order'     => 2,
                'body'           => 'El mejor capuccino pastel que he probado. La textura es perfecta y el sabor es inolvidable. Cada vez que vamos a Ajijic, no podemos irnos sin pasar a comprar uno.',
            ],
            [
                'customer_name'  => 'Ana Lucía Ramírez',
                'customer_title' => 'Cliente de pastel de bodas',
                'rating'         => 5,
                'sort_order'     => 3,
                'body'           => 'Hicieron el pastel de bodas de mis sueños. Quedó hermoso, delicioso y exactamente como lo había imaginado. Todos los invitados quedaron encantados con el sabor.',
            ],
            [
                'customer_name'  => 'Carlos Hernández',
                'customer_title' => 'Visitante frecuente',
                'rating'         => 5,
                'sort_order'     => 4,
                'body'           => 'Los muffins de elote son adictivos. Cada vez que voy a Chapala, los visito sin falta. La calidad y el sabor son premium, y la atención siempre cálida.',
            ],
        ];

        foreach ($items as $data) {
            $testimonial = Testimonial::updateOrCreate(
                ['customer_name' => $data['customer_name']],
                [
                    'customer_title' => $data['customer_title'],
                    'rating'         => $data['rating'],
                    'sort_order'     => $data['sort_order'],
                    'status'         => ContentStatus::Published,
                    'published_at'   => now(),
                    'created_by'     => $this->authorId,
                    'updated_by'     => $this->authorId,
                ],
            );

            TestimonialTranslation::updateOrCreate(
                ['testimonial_id' => $testimonial->id, 'lang_code' => 'es'],
                ['body' => $data['body']],
            );
        }
    }

    private function seedBlogPosts(): void
    {
        $posts = [
            [
                'slug'     => 'pastel-tres-leches-secreto',
                'title'    => 'El secreto detrás de nuestro pastel de tres leches',
                'subtitle' => 'Una receta tradicional con un toque que solo encontrarás aquí',
                'body'     => "El pastel de tres leches es uno de los postres más queridos de la repostería mexicana, y en Pastelería América lo hemos perfeccionado a lo largo de los años.\n\nLa clave está en la proporción exacta de las tres leches —evaporada, condensada y crema espesa— y en dejarlo reposar el tiempo justo para que el bizcocho absorba la mezcla sin perder su textura. Demasiado tiempo y se vuelve aguado; muy poco, y queda seco por dentro.\n\nUsamos huevos frescos del rancho, vainilla mexicana de Veracruz y crema natural sin conservadores. El resultado: un pastel suave, húmedo y con un sabor profundo que se queda contigo mucho después del último bocado.\n\nVisita cualquiera de nuestras sucursales para probarlo, o pídelo personalizado para tu próximo evento.",
            ],
            [
                'slug'     => 'como-elegir-pastel-de-bodas',
                'title'    => 'Cómo elegir el pastel perfecto para tu boda',
                'subtitle' => '5 consideraciones que ningún pastelero te dirá pero deberías saber',
                'body'     => "Elegir el pastel de bodas es una de las decisiones más emocionantes —y a veces más estresantes— de la planeación. Después de más de 200 bodas atendidas, estos son los puntos que recomendamos considerar.\n\n1. Empieza por el sabor, no por el diseño. Un pastel hermoso pero seco arruina la experiencia. Programa una degustación al menos 2 meses antes.\n\n2. Considera el clima del evento. En climas cálidos como el de Chapala, evita coberturas de crema fresca al aire libre — opta por fondant o buttercream americano.\n\n3. Calcula porciones reales, no porciones cortadas. Una rebanada estándar de pastel de bodas es más pequeña que la que usas en casa.\n\n4. Pide una réplica para fotos si quieres un diseño elaborado pero pocos invitados. Es más económico y permite cortar un pastel real más simple para servir.\n\n5. Confirma logística de entrega. Pregunta sobre tiempo de montaje, refrigeración en el lugar y plan B si el clima cambia.\n\nEn Pastelería América diseñamos cada pastel de bodas a medida. Agenda tu cita de degustación llamando a la sucursal más cercana.",
            ],
            [
                'slug'     => 'ingredientes-cocina-pasteleria',
                'title'    => '5 ingredientes que nunca faltan en nuestra cocina',
                'subtitle' => 'Por qué la calidad del producto final empieza mucho antes del horno',
                'body'     => "Una pastelería se construye desde sus ingredientes. Estos cinco son los pilares de todo lo que sale de nuestra cocina.\n\n1. **Mantequilla sin sal de calidad europea.** El sabor de un buen pastel empieza aquí. Usamos solo mantequilla con 82% de grasa mínima — más rica, más estable al hornear.\n\n2. **Huevos frescos del rancho.** Compramos directo a productores locales de la región. Yemas más oscuras significa mejor color y sabor en cualquier masa.\n\n3. **Vainilla natural de Papantla.** No usamos esencia artificial. La vainilla mexicana auténtica tiene matices que ningún sustituto puede igualar.\n\n4. **Chocolate belga callebaut.** Para nuestras coberturas y rellenos. Su perfil de cacao único define el sabor de nuestros pasteles de chocolate.\n\n5. **Frutas de temporada locales.** Fresas, mango, guayaba — siempre de productores cercanos cuando es posible. Sabor que recuerda a casa.\n\nLa calidad no es un secreto: es una elección que tomamos cada mañana al recibir el pedido del día.",
            ],
        ];

        foreach ($posts as $data) {
            $post = BlogPost::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'status'       => ContentStatus::Published,
                    'published_at' => now(),
                    'author_id'    => $this->authorId,
                    'created_by'   => $this->authorId,
                    'updated_by'   => $this->authorId,
                ],
            );

            BlogPostTranslation::updateOrCreate(
                ['blog_post_id' => $post->id, 'lang_code' => 'es'],
                [
                    'title'    => $data['title'],
                    'subtitle' => $data['subtitle'],
                    'body'     => $data['body'],
                ],
            );
        }
    }

    private function seedPromotion(): void
    {
        $promo = Promotion::updateOrCreate(
            ['slug' => 'descuento-pastel-personalizado'],
            [
                'kind'         => 'banner',
                'priority'     => 100,
                'button_label' => 'Pedir ahora',
                'cta_url'      => '/productos',
                'start_at'     => now()->subDay(),
                'end_at'       => now()->addMonths(2),
                'status'       => ContentStatus::Published,
                'published_at' => now(),
                'created_by'   => $this->authorId,
                'updated_by'   => $this->authorId,
            ],
        );

        PromotionTranslation::updateOrCreate(
            ['promotion_id' => $promo->id, 'lang_code' => 'es'],
            [
                'title'       => '20% de descuento en pasteles personalizados',
                'subtitle'    => 'Solo este mes',
                'description' => 'Aprovecha esta promoción exclusiva en pasteles diseñados a medida para tus celebraciones especiales. Aplica para pedidos con al menos 3 días de anticipación.',
            ],
        );
    }
}
