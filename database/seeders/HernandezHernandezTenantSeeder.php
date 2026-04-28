<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\ContentStatus;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\BlogPost;
use App\Models\BlogPostTranslation;
use App\Models\Collaborator;
use App\Models\CollaboratorTranslation;
use App\Models\Lead;
use App\Models\Location;
use App\Models\LocationTranslation;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductCategoryTranslation;
use App\Models\ProductTranslation;
use App\Models\ProductType;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\Testimonial;
use App\Models\TestimonialTranslation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder demo del tenant `hernandez-hernandez` (inmobiliaria).
 *
 * **OPT-IN**: este seeder NO está incluido en DatabaseSeeder por default.
 * Para correrlo:
 *
 *   php artisan db:seed --class=Database\\Seeders\\HernandezHernandezTenantSeeder
 *
 * Es idempotente: si los registros existen (mismo slug/email), los reutiliza.
 *
 * Lo que crea:
 *   - 1 tenant "Hernández Hernández" + admin user.
 *   - 1 ProductType `house-mx` con atributos optimizados para listings MLS
 *     (compatibles con la API de Chapala MLS).
 *   - 1 categoría "Residencial".
 *   - 1 sucursal "Oficina Ajijic".
 *   - 10 productos con datos REALES capturados de la API de Chapala MLS
 *     (snapshot tomado el 2026-04-28, no requiere conexión al API en runtime).
 *   - 2 leads sobre productos seleccionados.
 *   - 1 cita pendiente.
 *   - 3 blogs publicados.
 *   - 4 testimonios.
 *   - 3 colaboradores.
 *
 * Nota: los productos se crean con `source = 'local'` porque el módulo de
 * integraciones-API (que sincronizaría productos desde MLS en runtime) aún
 * no se implementó. Cuando ese feature exista, este seeder seguirá sirviendo
 * para tests/demo sin depender de la conectividad al MLS.
 */
class HernandezHernandezTenantSeeder extends Seeder
{
    private const TENANT_SLUG = 'hernandez-hernandez';
    private const TYPE_SLUG   = 'house-mx';

    public function run(): void
    {
        $tenant     = $this->ensureTenant();
        $type       = $this->ensureProductType();
        $tenant->productTypes()->syncWithoutDetaching([$type->id]);

        $admin      = $this->ensureAdminUser($tenant);
        $category   = $this->ensureCategory($tenant);
        $location   = $this->ensureLocation($tenant, $admin);

        $products   = $this->seedProducts($tenant, $type, $category, $admin);

        $this->seedLeads($tenant, $products);
        $this->seedAppointments($tenant);
        $this->seedBlogPosts($tenant, $admin);
        $this->seedTestimonials($tenant, $admin);
        $this->seedCollaborators($tenant, $admin);

        $this->command->info("Hernández Hernández listo: tenant=#{$tenant->id}, productos=".count($products).", admin={$admin->email}");
    }

    // ─── Tenant + tipo + admin ────────────────────────────────────────────────

    private function ensureTenant(): Tenant
    {
        // Inmobiliaria: módulos relevantes activos. Sin orders/promotions
        // (no aplica checkout pickup) ni media de catálogo grande.
        $modules = [
            'products', 'categories', 'locations', 'media', 'users',
            'integrations', 'leads', 'appointments',
            'portal_settings', 'galleries', 'blog_posts', 'testimonials', 'collaborators',
        ];

        return Tenant::firstOrCreate(
            ['slug' => self::TENANT_SLUG],
            [
                'name'             => 'Hernández Hernández',
                'status'           => 'active',
                'primary_color'    => '#0f3a5f',
                'accent_color'     => '#d4a017',
                'default_currency' => 'USD',
                'enabled_modules'  => $modules,
            ],
        );
    }

    private function ensureProductType(): ProductType
    {
        // Schema diseñado para que los listings de Chapala MLS encajen
        // 1:1 (cada key del attributes_schema mapea a un campo del payload).
        return ProductType::firstOrCreate(
            ['slug' => self::TYPE_SLUG],
            [
                'label'          => 'Casa / Inmueble (MX)',
                'singular_label' => 'inmueble',
                'plural_label'   => 'inmuebles',
                'description'    => 'Inmueble residencial / terreno / comercial. Compatible con feeds MLS.',
                'attributes_schema' => [
                    ['key' => 'ref',              'label' => 'Referencia MLS',      'type' => 'string',  'required' => true,  'group' => 'identidad'],
                    ['key' => 'property_type',    'label' => 'Tipo de propiedad',   'type' => 'string',  'required' => false, 'group' => 'identidad'],
                    ['key' => 'subdivision',      'label' => 'Fraccionamiento',     'type' => 'string',  'required' => false, 'group' => 'identidad'],
                    ['key' => 'original_currency','label' => 'Moneda original',     'type' => 'select',  'required' => false, 'group' => 'identidad',
                        'options' => [
                            ['value' => 'USD', 'label' => 'USD'],
                            ['value' => 'MXN', 'label' => 'MXN'],
                            ['value' => 'EUR', 'label' => 'EUR'],
                        ]],

                    ['key' => 'bedrooms',         'label' => 'Recámaras',           'type' => 'number',  'required' => false, 'group' => 'tamaño'],
                    ['key' => 'bathrooms',        'label' => 'Baños',               'type' => 'number',  'required' => false, 'group' => 'tamaño'],
                    ['key' => 'area_built_sqft',  'label' => 'Construcción (sqft)', 'type' => 'number',  'required' => false, 'group' => 'tamaño'],
                    ['key' => 'lot_size_sqft',    'label' => 'Terreno (sqft/m²)',   'type' => 'number',  'required' => false, 'group' => 'tamaño'],
                    ['key' => 'floors',           'label' => 'Pisos',               'type' => 'number',  'required' => false, 'group' => 'tamaño'],
                    ['key' => 'parking',          'label' => 'Cajones de auto',     'type' => 'number',  'required' => false, 'group' => 'tamaño'],

                    ['key' => 'address',          'label' => 'Dirección',           'type' => 'string',  'required' => false, 'group' => 'ubicación'],
                    ['key' => 'city',             'label' => 'Ciudad',              'type' => 'string',  'required' => false, 'group' => 'ubicación'],
                    ['key' => 'state',            'label' => 'Estado',              'type' => 'string',  'required' => false, 'group' => 'ubicación'],
                    ['key' => 'region',           'label' => 'Región',              'type' => 'string',  'required' => false, 'group' => 'ubicación'],
                    ['key' => 'lat',              'label' => 'Latitud',             'type' => 'number',  'required' => false, 'group' => 'ubicación'],
                    ['key' => 'lng',              'label' => 'Longitud',            'type' => 'number',  'required' => false, 'group' => 'ubicación'],

                    ['key' => 'pool',             'label' => 'Alberca',             'type' => 'boolean', 'required' => false, 'group' => 'características'],
                    ['key' => 'furnished',        'label' => 'Amueblada',           'type' => 'boolean', 'required' => false, 'group' => 'características'],
                    ['key' => 'gated',            'label' => 'Coto cerrado',        'type' => 'boolean', 'required' => false, 'group' => 'características'],
                    ['key' => 'with_view',        'label' => 'Vista',               'type' => 'string',  'required' => false, 'group' => 'características'],
                    ['key' => 'built_year',       'label' => 'Año de construcción', 'type' => 'string',  'required' => false, 'group' => 'características'],
                ],
            ],
        );
    }

    private function ensureAdminUser(Tenant $tenant): User
    {
        $email = env('HERNANDEZ_ADMIN_EMAIL', 'admin@hernandezhernandez.test');

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name'           => env('HERNANDEZ_ADMIN_NAME', 'Roberto Hernández'),
                'password'       => Hash::make(env('HERNANDEZ_ADMIN_PASSWORD', 'cambia-esta-clave-en-produccion')),
                'is_super_admin' => false,
            ],
        );

        TenantUser::firstOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $user->id],
            ['role' => UserRole::Admin->value],
        );

        return $user;
    }

    // ─── Categoría y sucursal ─────────────────────────────────────────────────

    private function ensureCategory(Tenant $tenant): ProductCategory
    {
        $cat = ProductCategory::firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'residencial'],
            [
                'status'       => ContentStatus::Published,
                'sort_order'   => 0,
                'published_at' => now(),
            ],
        );

        ProductCategoryTranslation::firstOrCreate(
            ['product_category_id' => $cat->id, 'lang_code' => 'es'],
            ['name' => 'Residencial', 'description' => 'Inmuebles residenciales: casas, departamentos y terrenos.'],
        );

        return $cat;
    }

    private function ensureLocation(Tenant $tenant, User $admin): Location
    {
        $loc = Location::firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'oficina-ajijic'],
            [
                'address'      => 'Carretera Oriente 100, Ajijic',
                'city'         => 'Ajijic',
                'state'        => 'Jalisco',
                'country_code' => 'MX',
                'lat'          => 20.302867,
                'lng'          => -103.260553,
                'phone'        => '+52 376 766 0000',
                'email'        => 'contacto@hernandezhernandez.test',
                'is_primary'   => true,
                'status'       => ContentStatus::Published,
                'sort_order'   => 0,
                'published_at' => now(),
                'created_by'   => $admin->id,
            ],
        );

        LocationTranslation::firstOrCreate(
            ['location_id' => $loc->id, 'lang_code' => 'es'],
            [
                'name'        => 'Oficina Ajijic',
                'description' => 'Oficina principal de Hernández Hernández en Ajijic, frente al lago de Chapala.',
                'hours_text'  => 'Lun-Vie 9:00-18:00, Sáb 10:00-14:00',
            ],
        );

        return $loc;
    }

    // ─── Productos (snapshot real de Chapala MLS, 2026-04-28) ────────────────

    /** @return list<Product> */
    private function seedProducts(Tenant $tenant, ProductType $type, ProductCategory $category, User $admin): array
    {
        $products = [];

        foreach ($this->mlsListings() as $i => $listing) {
            $product = Product::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $listing['pro_alias']],
                [
                    'product_category_id' => $category->id,
                    'product_type_id'     => $type->id,
                    'sku'                 => $listing['ref'],
                    'price'               => (float) ($listing['price'] ?? 0),
                    'status'              => ContentStatus::Published,
                    'sort_order'          => $i,
                    'published_at'        => now(),
                    'image_path'          => $listing['photos'][0]['url'] ?? null,
                    'attributes'          => $this->mapAttributes($listing),
                ],
            );

            ProductTranslation::firstOrCreate(
                ['product_id' => $product->id, 'lang_code' => 'es'],
                [
                    'name'        => $listing['pro_name'],
                    'description' => $this->buildDescription($listing),
                ],
            );

            $products[] = $product;
        }

        return $products;
    }

    /** Mapea un listing de Chapala MLS → array de attributes del ProductType. */
    private function mapAttributes(array $l): array
    {
        return [
            'ref'               => (string) ($l['ref'] ?? ''),
            'property_type'     => (string) ($l['property_type'] ?? ''),
            'subdivision'       => (string) ($l['subdivision'] ?? ''),
            'original_currency' => (string) ($l['currency_code'] ?? 'USD'),

            'bedrooms'        => $this->toInt($l['bed_room'] ?? 0),
            'bathrooms'       => $this->toFloat($l['bath_room'] ?? 0),
            'area_built_sqft' => $this->toFloat($l['square_feet'] ?? 0),
            'lot_size_sqft'   => $this->toFloat($l['lot_size'] ?? 0),
            'floors'          => $this->toInt($l['number_of_floors'] ?? 0),
            'parking'         => $this->toInt($l['parking'] ?? 0),

            'address' => (string) ($l['address']    ?? ''),
            'city'    => (string) ($l['city_name']  ?? ''),
            'state'   => (string) ($l['state_name'] ?? ''),
            'region'  => (string) ($l['region']     ?? ''),
            'lat'     => $this->toFloat($l['lat_add']  ?? 0),
            'lng'     => $this->toFloat($l['long_add'] ?? 0),

            'pool'       => $this->toBool($l['pool']       ?? ''),
            'furnished'  => $this->toBool($l['furnished']  ?? ''),
            'gated'      => $this->toBool($l['gated_comm'] ?? ''),
            'with_view'  => (string) ($l['with_view']  ?? ''),
            'built_year' => (string) ($l['built_on']   ?? ''),
        ];
    }

    private function buildDescription(array $l): string
    {
        $intro = "{$l['pro_name']} ubicada en {$l['city_name']}, {$l['region']}.";

        $details = [];
        if ($this->toInt($l['bed_room'] ?? 0) > 0)         $details[] = "{$l['bed_room']} recámaras";
        if ($this->toFloat($l['bath_room'] ?? 0) > 0)      $details[] = "{$l['bath_room']} baños";
        if ($this->toFloat($l['lot_size'] ?? 0) > 0)       $details[] = 'Terreno de '.number_format((float) $l['lot_size']).' m²';
        if ($this->toFloat($l['square_feet'] ?? 0) > 0)    $details[] = 'Construcción de '.number_format((float) $l['square_feet']).' sqft';

        $extras = [];
        if (! empty($l['with_view']))                       $extras[] = "Vista: {$l['with_view']}.";
        if (($l['pool']       ?? '') === 'yes')             $extras[] = 'Cuenta con alberca privada.';
        if (($l['furnished']  ?? '') === 'yes')             $extras[] = 'Propiedad amueblada.';
        if (($l['gated_comm'] ?? '') === 'yes')             $extras[] = 'Ubicada en coto cerrado con seguridad.';

        $parts = [$intro];
        if (! empty($details)) $parts[] = implode(', ', $details).'.';
        $parts = array_merge($parts, $extras);
        $parts[] = 'Listing referencia '.$l['ref'].'. Fuente: Chapala MLS.';

        return implode(' ', $parts);
    }

    private function toInt(mixed $v): int { return (int) (is_numeric($v) ? $v : 0); }
    private function toFloat(mixed $v): float { return (float) (is_numeric($v) ? $v : 0); }
    private function toBool(mixed $v): bool { return strtolower((string) $v) === 'yes'; }

    // ─── Leads (sobre productos seleccionados) ────────────────────────────────

    /** @param list<Product> $products */
    private function seedLeads(Tenant $tenant, array $products): void
    {
        if (count($products) < 2) return;

        // Lead 1: nuevo, sobre el primer producto.
        Lead::firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'email'     => 'lucia.castro@example.test',
            ],
            [
                'product_id' => $products[0]->id,
                'name'       => 'Lucía Castro',
                'phone'      => '+52 33 1122 3344',
                'message'    => 'Estoy interesada en agendar una visita el próximo fin de semana. ¿Hay disponibilidad?',
                'status'     => LeadStatus::New_,
                'meta'       => ['ip' => '127.0.0.1', 'source' => 'seeder'],
            ],
        );

        // Lead 2: ya contactado, sobre el cuarto (residencial: San Cristóbal).
        $secondProduct = $products[3] ?? $products[1];
        Lead::firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'email'     => 'mark.olson@example.test',
            ],
            [
                'product_id'   => $secondProduct->id,
                'name'         => 'Mark Olson',
                'phone'        => '+1 415 555 8721',
                'message'      => 'Looking to retire near Lake Chapala. Could you send more photos and pricing details?',
                'status'       => LeadStatus::Contacted,
                'contacted_at' => now()->subDays(2),
                'meta'         => ['ip' => '127.0.0.1', 'source' => 'seeder', 'language' => 'en'],
            ],
        );
    }

    // ─── Cita pendiente ───────────────────────────────────────────────────────

    private function seedAppointments(Tenant $tenant): void
    {
        Appointment::firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'email'     => 'familia.lopez@example.test',
            ],
            [
                'name'         => 'Familia López',
                'phone'        => '+52 33 9988 7766',
                'topic'        => 'Asesoría general sobre opciones de inversión en la Ribera del Lago.',
                'requested_at' => now()->addDays(5)->setTime(11, 0),
                'status'       => AppointmentStatus::Pending,
                'meta'         => ['source' => 'seeder'],
            ],
        );
    }

    // ─── Blogs ────────────────────────────────────────────────────────────────

    private function seedBlogPosts(Tenant $tenant, User $author): void
    {
        $posts = [
            [
                'slug'     => 'invertir-en-bienes-raices-chapala-2026',
                'title'    => 'Por qué invertir en bienes raíces en Chapala en 2026',
                'subtitle' => 'Plusvalía, comunidad y calidad de vida en la Ribera del Lago.',
                'body'     => "<p>La región de Chapala continúa siendo uno de los destinos preferidos para retiros y segundas residencias en México. En este artículo analizamos los factores que sostienen la plusvalía: clima estable, comunidad expat consolidada, y conectividad con Guadalajara.</p><p>Si estás considerando comprar este año, aquí van tres puntos clave a evaluar antes de cerrar.</p>",
            ],
            [
                'slug'     => 'guia-comprar-casa-extranjero-mexico',
                'title'    => 'Guía rápida: comprar tu primera casa en México siendo extranjero',
                'subtitle' => 'Fideicomiso, RFC, escrituración: lo que tienes que entender antes de firmar.',
                'body'     => "<p>Comprar inmueble en México como extranjero requiere entender el fideicomiso bancario, la zona restringida costera y fronteriza, y los pasos de escrituración ante notario público.</p><p>Te explicamos paso a paso qué documentos necesitas y cuánto tarda en promedio cada etapa.</p>",
            ],
            [
                'slug'     => 'zonas-de-moda-jalisco-inversion',
                'title'    => '5 zonas de moda en Jalisco para inversión inmobiliaria',
                'subtitle' => 'De Ajijic a la costa Alegre, dónde está apreciándose el m².',
                'body'     => "<p>Jalisco no se reduce a Guadalajara. La costa Alegre, San Juan Cosalá, San Antonio Tlay., Tuxcueca y Jocotepec están viendo crecimientos sostenidos en plusvalía.</p><p>Comparamos precio promedio por m² en cada una y proyectamos hacia 2027.</p>",
            ],
        ];

        foreach ($posts as $i => $p) {
            $post = BlogPost::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $p['slug']],
                [
                    'status'       => ContentStatus::Published,
                    'published_at' => now()->subDays($i * 3),
                    'author_id'    => $author->id,
                    'created_by'   => $author->id,
                ],
            );

            BlogPostTranslation::firstOrCreate(
                ['blog_post_id' => $post->id, 'lang_code' => 'es'],
                [
                    'title'            => $p['title'],
                    'subtitle'         => $p['subtitle'],
                    'body'             => $p['body'],
                    'meta_title'       => $p['title'].' — Hernández Hernández',
                    'meta_description' => $p['subtitle'],
                ],
            );
        }
    }

    // ─── Testimonios ──────────────────────────────────────────────────────────

    private function seedTestimonials(Tenant $tenant, User $admin): void
    {
        $items = [
            [
                'name'   => 'Patricia Reynolds',
                'title'  => 'Compradora — Ajijic, 2025',
                'rating' => 5,
                'body'   => 'El equipo de Hernández Hernández nos guió en cada paso del fideicomiso. Cerramos sin sorpresas y nos sentimos en casa desde el primer día.',
            ],
            [
                'name'   => 'Francisco Galván',
                'title'  => 'Inversionista — Tuxcueca, 2024',
                'rating' => 5,
                'body'   => 'Encontraron exactamente el terreno que buscaba para mi proyecto. Profesionalismo y honestidad poco comunes en el ramo.',
            ],
            [
                'name'   => 'Sandra Müller',
                'title'  => 'Compradora — Jocotepec, 2024',
                'rating' => 5,
                'body'   => 'Atención bilingüe impecable. Negociaron de forma transparente y entregaron a tiempo. 100% recomendados.',
            ],
            [
                'name'   => 'Jorge Velázquez',
                'title'  => 'Vendedor — San Antonio Tlay., 2023',
                'rating' => 4,
                'body'   => 'Vendieron mi propiedad en menos de 4 meses con un precio justo. El proceso fue claro de principio a fin.',
            ],
        ];

        foreach ($items as $i => $t) {
            $testimonial = Testimonial::firstOrCreate(
                [
                    'tenant_id'     => $tenant->id,
                    'customer_name' => $t['name'],
                ],
                [
                    'customer_title' => $t['title'],
                    'rating'         => $t['rating'],
                    'status'         => ContentStatus::Published,
                    'sort_order'     => $i,
                    'published_at'   => now()->subDays($i * 7),
                    'created_by'     => $admin->id,
                ],
            );

            TestimonialTranslation::firstOrCreate(
                ['testimonial_id' => $testimonial->id, 'lang_code' => 'es'],
                ['body' => $t['body']],
            );
        }
    }

    // ─── Colaboradores ────────────────────────────────────────────────────────

    private function seedCollaborators(Tenant $tenant, User $admin): void
    {
        $items = [
            [
                'slug'  => 'roberto-hernandez',
                'name'  => 'Roberto Hernández',
                'role'  => 'Director Comercial',
                'email' => 'roberto@hernandezhernandez.test',
                'phone' => '+52 33 1234 5678',
                'bio'   => '20 años de experiencia en inmuebles residenciales en la Ribera del Lago. Especialista en clientes internacionales y procesos de fideicomiso.',
                'social'=> ['linkedin' => 'https://linkedin.com/in/roberto-hernandez', 'facebook' => 'https://facebook.com/roberto.hernandez'],
            ],
            [
                'slug'  => 'maria-elena-hernandez',
                'name'  => 'María Elena Hernández',
                'role'  => 'Asesora Senior',
                'email' => 'maelena@hernandezhernandez.test',
                'phone' => '+52 33 8765 4321',
                'bio'   => 'Co-fundadora. Especialista en negociación, valuaciones y trato a vendedores. Bilingüe español/inglés.',
                'social'=> ['linkedin' => 'https://linkedin.com/in/maelena-hernandez', 'instagram' => 'https://instagram.com/maelena.realestate'],
            ],
            [
                'slug'  => 'andres-flores',
                'name'  => 'Andrés Flores',
                'role'  => 'Asesor Inmobiliario',
                'email' => 'andres@hernandezhernandez.test',
                'phone' => '+52 33 5555 9090',
                'bio'   => '5 años acompañando a familias en su búsqueda de hogar en Ajijic, Chapala y Jocotepec. Apasionado del retrato comunitario y la fotografía de propiedades.',
                'social'=> ['instagram' => 'https://instagram.com/andres.flores.re'],
            ],
        ];

        foreach ($items as $i => $c) {
            $collab = Collaborator::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $c['slug']],
                [
                    'full_name'    => $c['name'],
                    'role_label'   => $c['role'],
                    'email'        => $c['email'],
                    'phone'        => $c['phone'],
                    'social'       => $c['social'],
                    'status'       => ContentStatus::Published,
                    'sort_order'   => $i,
                    'published_at' => now(),
                    'created_by'   => $admin->id,
                ],
            );

            CollaboratorTranslation::firstOrCreate(
                ['collaborator_id' => $collab->id, 'lang_code' => 'es'],
                ['bio' => $c['bio']],
            );
        }
    }

    // ─── Snapshot real de Chapala MLS (2026-04-28) ────────────────────────────

    /**
     * 10 listings reales obtenidos del endpoint
     * `GET https://chapalamls.net/api/v2/getpropertieslist?items_per_page=10&page=1`.
     *
     * Snapshot estático para que el seed funcione sin conexión al MLS y sin
     * exponer el token. Cuando se implemente el módulo de integración API,
     * estos productos se mantienen como "datos de prueba locales" y la
     * integración real traerá los listings actualizados desde MLS.
     */
    private function mlsListings(): array
    {
        return [
            [
                'ref' => 'CAR11815', 'pro_name' => 'Costa 1,000', 'pro_alias' => 'costa-1000-11815',
                'price' => '20000000.00', 'currency_code' => 'USD', 'property_status' => 'For Sale',
                'lat_add' => '19.69791', 'long_add' => '-105.26307',
                'address' => 'Chalacaltepec S/N, Costa Alegre, Tomatán', 'city_name' => 'Campo Acosta',
                'state_name' => 'Jalisco', 'region' => 'Tomatlan', 'country_name' => 'Mexico', 'postcode' => '48495',
                'bed_room' => '0', 'bath_room' => '0.00', 'rooms' => '0', 'parking' => '',
                'square_feet' => '0.00', 'lot_size' => '1000000.00', 'number_of_floors' => '0',
                'built_on' => '0', 'subdivision' => '', 'furnished' => '', 'gated_comm' => '',
                'pool' => '', 'with_view' => 'Lake and Mountain', 'property_type' => 'Land and Lots',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/11815/medium/11815_3_costa_1000.jpg'],
                    ['ordering' => 2, 'url' => 'https://cdn.chapalamls.net/properties/11815/medium/11815_costa_1000_1754596106.jpg'],
                    ['ordering' => 3, 'url' => 'https://cdn.chapalamls.net/properties/11815/medium/11815_1_costa_1000.jpg'],
                ],
            ],
            [
                'ref' => 'CAR12508', 'pro_name' => 'Pensando en Grande', 'pro_alias' => 'pensando-en-grande-12508',
                'price' => '189000000.00', 'currency_code' => 'MXN', 'property_status' => 'For Sale',
                'lat_add' => '20.32054', 'long_add' => '-103.22537',
                'address' => 'Libramiento Ajijic-Chapala S/N', 'city_name' => 'Chapala',
                'state_name' => 'Jalisco', 'region' => 'San Antonio Tlay.', 'country_name' => 'Mexico', 'postcode' => '45904',
                'bed_room' => '0', 'bath_room' => '0.00', 'rooms' => '0', 'parking' => '',
                'square_feet' => '0.00', 'lot_size' => '270000.00', 'number_of_floors' => '0',
                'built_on' => '0', 'subdivision' => '', 'furnished' => '', 'gated_comm' => '',
                'pool' => '', 'with_view' => '', 'property_type' => 'Land and Lots',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/12508/medium/12508_pensando_en_grande_1774047344.jpg'],
                    ['ordering' => 2, 'url' => 'https://cdn.chapalamls.net/properties/12508/medium/12508_pensando_en_grande_1774047345.jpg'],
                ],
            ],
            [
                'ref' => 'CAR11894', 'pro_name' => 'Lote Tuito Paradise', 'pro_alias' => 'lote-tuito-paradise-11894',
                'price' => '152000000.00', 'currency_code' => 'MXN', 'property_status' => 'For Sale',
                'lat_add' => '20.31669', 'long_add' => '-105.32560',
                'address' => 'Pedro Moreno, El Tuito, Puerto Vallarta', 'city_name' => 'Puerto Vallarta',
                'state_name' => 'Jalisco', 'region' => 'Bucerias', 'country_name' => 'Mexico', 'postcode' => '48400',
                'bed_room' => '0', 'bath_room' => '0.00', 'rooms' => '0', 'parking' => '',
                'square_feet' => '0.00', 'lot_size' => '760000.00', 'number_of_floors' => '0',
                'built_on' => '0', 'subdivision' => '', 'furnished' => '', 'gated_comm' => 'no',
                'pool' => '', 'with_view' => 'Ocean', 'property_type' => 'Land and Lots',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/11894/medium/11894_lote_tuito_paradise__1757446758.jpeg'],
                    ['ordering' => 2, 'url' => 'https://cdn.chapalamls.net/properties/11894/medium/11894_1_lote_tuito_paradise_.jpeg'],
                ],
            ],
            [
                'ref' => 'CAR11902', 'pro_name' => 'San Cristóbal Reserva del Lago', 'pro_alias' => 'san-cristobal-reserva-del-lago-11902',
                'price' => '106060200.00', 'currency_code' => 'MXN', 'property_status' => 'For Sale',
                'lat_add' => '20.22511', 'long_add' => '-103.36729',
                'address' => 'RAMON CORONA ORIENTE ESQUINA ALLENDE', 'city_name' => 'Chapala',
                'state_name' => 'Jalisco', 'region' => 'San Cristobal Zapotitlan', 'country_name' => 'Mexico', 'postcode' => '45800',
                'bed_room' => '3', 'bath_room' => '4.00', 'rooms' => '0', 'parking' => '30',
                'square_feet' => '0.00', 'lot_size' => '22566.00', 'number_of_floors' => '2',
                'built_on' => '2022', 'subdivision' => '', 'furnished' => 'no', 'gated_comm' => 'yes',
                'pool' => '', 'with_view' => 'Lake and Mountain', 'property_type' => 'Residential',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/11902/medium/11902_san_cristbal_reserva_del_lago__1757606971.jpg'],
                    ['ordering' => 2, 'url' => 'https://cdn.chapalamls.net/properties/11902/medium/11902_1_san_cristbal_reserva_del_lago_.jpg'],
                ],
            ],
            [
                'ref' => 'CAR11344', 'pro_name' => 'Terreno con vista al lago TUXCUECA', 'pro_alias' => 'terreno-con-vista-al-lago-tuxcueca-11344',
                'price' => '91450000.00', 'currency_code' => 'MXN', 'property_status' => 'For Sale',
                'lat_add' => '20.13564', 'long_add' => '-103.17157',
                'address' => 'Tuxcueca - Mazamitla, Tuxcueca, Jalisco S/N', 'city_name' => 'Jocotepec',
                'state_name' => 'Jalisco', 'region' => 'Tuxcueca', 'country_name' => 'Mexico', 'postcode' => '49430',
                'bed_room' => '0', 'bath_room' => '0.00', 'rooms' => '0', 'parking' => '',
                'square_feet' => '0.00', 'lot_size' => '310000.00', 'number_of_floors' => '0',
                'built_on' => '0', 'subdivision' => '', 'furnished' => '', 'gated_comm' => 'no',
                'pool' => '', 'with_view' => 'Lake and Mountain', 'property_type' => 'Land and Lots',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/11344/medium/11344_terreno_con_vista_al_lago_tuxcueca_1744306421.jpeg'],
                ],
            ],
            [
                'ref' => 'CAR11670', 'pro_name' => 'Las Clavellinas', 'pro_alias' => 'las-clavellinas-11670',
                'price' => '87371460.00', 'currency_code' => 'MXN', 'property_status' => 'For Sale',
                'lat_add' => '20.29792', 'long_add' => '-103.24050',
                'address' => 'Carretera Chapala-Jocotepec', 'city_name' => 'Chapala',
                'state_name' => 'Jalisco', 'region' => 'San Antonio Tlay.', 'country_name' => 'Mexico', 'postcode' => '45920',
                'bed_room' => '0', 'bath_room' => '0.00', 'rooms' => '0', 'parking' => '',
                'square_feet' => '0.00', 'lot_size' => '3971.43', 'number_of_floors' => '0',
                'built_on' => '0', 'subdivision' => '', 'furnished' => '', 'gated_comm' => '',
                'pool' => '', 'with_view' => '', 'property_type' => 'Land and Lots',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/11670/medium/11670_las_clavellinas_1750878146.jpg'],
                ],
            ],
            [
                'ref' => 'CAR11342', 'pro_name' => 'Macrolot for Developers La Mojonera', 'pro_alias' => 'macrolote-en-la-coronilla-11342',
                'price' => '82000000.00', 'currency_code' => 'MXN', 'property_status' => 'For Sale',
                'lat_add' => '20.29609', 'long_add' => '-103.30702',
                'address' => 'Calle La Mojonera Nte, La Coronilla, Jocotepec, Jalisco', 'city_name' => 'Jocotepec',
                'state_name' => 'Jalisco', 'region' => 'Jocotepec', 'country_name' => 'Mexico', 'postcode' => '45822',
                'bed_room' => '0', 'bath_room' => '0.00', 'rooms' => '0', 'parking' => '',
                'square_feet' => '0.00', 'lot_size' => '88100.00', 'number_of_floors' => '0',
                'built_on' => '0', 'subdivision' => '', 'furnished' => '', 'gated_comm' => '',
                'pool' => '', 'with_view' => 'Lake and Mountain', 'property_type' => 'Land and Lots',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/11342/medium/11342_macrolote_semiurbanizado_mojonera_1745519414.jpg'],
                ],
            ],
            [
                'ref' => 'CAR11341', 'pro_name' => 'Joya del Lago & DShanti', 'pro_alias' => 'dshanti-11341',
                'price' => '72000000.00', 'currency_code' => 'MXN', 'property_status' => 'For Sale',
                'lat_add' => '20.29785', 'long_add' => '-103.27557',
                'address' => 'Rio zula #7', 'city_name' => 'Chapala',
                'state_name' => 'Jalisco', 'region' => 'Ajijic', 'country_name' => 'Mexico', 'postcode' => '45920',
                'bed_room' => '20', 'bath_room' => '15.00', 'rooms' => '10', 'parking' => '',
                'square_feet' => '2403.00', 'lot_size' => '9037.00', 'number_of_floors' => '2',
                'built_on' => '0', 'subdivision' => '', 'furnished' => '', 'gated_comm' => '',
                'pool' => '', 'with_view' => 'Mountain', 'property_type' => 'Commercial',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/11341/medium/11341_emblemtica_propiedad_de_ajijic_1743450858.jpg'],
                ],
            ],
            [
                'ref' => 'CAR5334', 'pro_name' => 'El Sauz Views, San Cristobal', 'pro_alias' => 'el-sauz-5334',
                'price' => '69745500.00', 'currency_code' => 'MXN', 'property_status' => 'For Sale',
                'lat_add' => '20.20534', 'long_add' => '-103.38179',
                'address' => 'Camino al Sauz a 4 mins de Carretera Guadalajara-Morelia', 'city_name' => 'Jocotepec',
                'state_name' => 'Jalisco', 'region' => 'San Cristobal Zapotitlan', 'country_name' => 'Mexico', 'postcode' => '45840',
                'bed_room' => '0', 'bath_room' => '0.00', 'rooms' => '0', 'parking' => '',
                'square_feet' => '0.00', 'lot_size' => '126810.00', 'number_of_floors' => '0',
                'built_on' => '0', 'subdivision' => '', 'furnished' => '', 'gated_comm' => '',
                'pool' => '', 'with_view' => 'Lake and Mountain', 'property_type' => 'Land and Lots',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/5334/medium/5334_el_sauz_views_san_cristobal__1777319123.jpg'],
                ],
            ],
            [
                'ref' => 'CAR12606', 'pro_name' => 'Rancho Ahuilote', 'pro_alias' => 'rancho-ahuilote-12606',
                'price' => '3900000.00', 'currency_code' => 'USD', 'property_status' => 'For Sale',
                'lat_add' => '20.30439', 'long_add' => '-103.23791',
                'address' => 'Arroyo del Callejón S/N', 'city_name' => 'Chapala',
                'state_name' => 'Jalisco', 'region' => 'San Antonio Tlay.', 'country_name' => 'Mexico', 'postcode' => '45907',
                'bed_room' => '5', 'bath_room' => '6.00', 'rooms' => '3', 'parking' => '10',
                'square_feet' => '1158.00', 'lot_size' => '15475.00', 'number_of_floors' => '2',
                'built_on' => '2004', 'subdivision' => '', 'furnished' => 'yes', 'gated_comm' => 'yes',
                'pool' => 'yes', 'with_view' => 'Lake and Mountain', 'property_type' => 'Residential',
                'photos' => [
                    ['ordering' => 1, 'url' => 'https://cdn.chapalamls.net/properties/12606/medium/12606_rancho_ahuilote_1776357091.jpg'],
                    ['ordering' => 2, 'url' => 'https://cdn.chapalamls.net/properties/12606/medium/12606_1_rancho_ahuilote.jpg'],
                ],
            ],
        ];
    }
}
