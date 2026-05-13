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
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\GalleryTranslation;
use App\Models\Lead;
use App\Models\Location;
use App\Models\LocationTranslation;
use App\Models\MediaAsset;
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
 *   - 2 blogs publicados (basados en "About the Area" de hernandezrg.com).
 *   - 4 testimonios.
 *   - 12 colaboradores REALES (snapshot del equipo de Hernandez Realty Group
 *     extraído de hernandezrg.com/agents el 2026-05-13). Las fotos se
 *     referencian al CDN externo (cdn.chapalamls.net) vía MediaAsset
 *     `disk=external`, evitando duplicar binarios.
 *   - 1 galería "Lakeside Chapala" con ~10 imágenes del sitio actual
 *     (CDN externo, mismo mecanismo que las fotos de colaboradores).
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
        $this->seedGalleries($tenant, $admin);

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

    // ─── Blogs (basados en "About the Area" de hernandezrg.com) ──────────────

    /**
     * 2 posts editoriales construidos a partir del contenido público de
     * https://hernandezrg.com/about-the-area, complementados con su sección
     * de actividades / Lake Chapala Society. Cada post trae traducción ES y EN,
     * y una imagen de portada referenciada al CDN externo via MediaAsset.
     */
    private function seedBlogPosts(Tenant $tenant, User $author): void
    {
        $posts = [
            [
                'slug'      => 'lake-chapala-one-of-the-best-climates-in-the-world',
                'cover_url' => 'https://storage.googleapis.com/cdn-advantagemls-com/Vanity%20Sites/Chapala/chapala-arieal-web.png',
                'es' => [
                    'title'    => 'Lake Chapala: uno de los mejores climas del mundo y un destino consolidado para vivir',
                    'subtitle' => 'A 40 minutos de Guadalajara, la ribera norte del lago acoge a más de 20,000 expatriados. Esto es lo que la sostiene.',
                    'body'     => "<p>El Lago de Chapala se encuentra enclavado en la Sierra Madre, a tan solo 40 minutos al sur de Guadalajara, la segunda ciudad más grande de México. A una altitud aproximada de 1,500 metros (5,000 pies) y rodeado por montañas, su clima ha sido citado por <em>National Geographic</em> como uno de los mejores del mundo.</p>".
                                  "<p>La región atrae entre <strong>20,000 y 30,000 estadounidenses y canadienses</strong>. La comunidad expatriada incluye residentes de tiempo completo, visitantes de temporada (de uno a seis meses) y, recientemente, visitantes de verano provenientes del sur de Estados Unidos. La mayoría se establece en la Ribera Norte por la cercanía con el aeropuerto y con las amenidades comerciales y culturales de Guadalajara.</p>".
                                  "<h2>Una vida social abundante</h2>".
                                  "<p>Debido a esta gran concentración de extranjeros, la vida social es muy activa. Hay innumerables actividades culturales, una amplia oferta de galerías de arte, tiendas de regalos y restaurantes, ya sea a distancia caminable o a pocos minutos en auto.</p>".
                                  "<p>Existen más de 40 clubes y organizaciones de caridad en inglés en la zona: clubes de bridge, jardinería, sociedad de artes culinarias, American Legion, grupo de escritores, club de genealogía, club de cómputo, club de ajedrez, Lakeside Little Theater y dos clubes de yates, entre muchos otros. Es fácil hacer amigos, encontrar comunidad y participar.</p>".
                                  "<h2>Actividades, clases y deportes</h2>".
                                  "<p>Hay clases de arte, artesanías, música, computación y español (conversacional y estructurado). Para los deportes y la recreación: tenis, golf, caminata, jogging, equitación, navegación, pesca, ciclismo de montaña, Tai Chi y diversos grupos de ejercicio. Conciertos, galerías y museos completan la oferta cultural.</p>".
                                  "<h2>La Lake Chapala Society</h2>".
                                  "<p>En la cima de las organizaciones activas está la <strong>Lake Chapala Society (LCS)</strong>, con más de 3,000 miembros y una biblioteca bien surtida con 20,000 volúmenes en inglés, periódicos, revistas y una sala de lectura. Es la única organización civil fuera de Estados Unidos honrada con un acuerdo de \"talking books\" provenientes de la Biblioteca del Congreso en Washington.</p>".
                                  "<p>La LCS es el lugar para conocerse. Sus jardines, bellamente paisajísticos, son escenario de eventos como las celebraciones anuales del Día de la Independencia de Estados Unidos y Canadá en julio, y la fiesta del Día de la Independencia de México el 16 de septiembre.</p>".
                                  "<h2>Salud y seguridad</h2>".
                                  "<p>La zona cuenta con varias clínicas: Clínica Ajijic, Clínica San Andrés en La Floresta y Clínica San José de la Ribera en Plaza Maskaras (Chapala). La mayoría tiene médicos bilingües. Hay servicio de ambulancia local y de evacuación aérea hacia Estados Unidos. La Cruz Roja en Chapala responde gratuitamente a accidentes viales.</p>".
                                  "<p>En cuanto a seguridad, <strong>Ajijic y la Ribera en general tienen un bajo índice de criminalidad</strong>. Hay pocos lugares en el mundo más seguros donde vivir.</p>".
                                  "<p>Si estás considerando mudarte a la Ribera del Lago, en Hernández Realty Group llevamos casi tres décadas acompañando a familias mexicanas, estadounidenses y canadienses en ese paso. Conocemos cada colonia, cada notaría y cada matiz del proceso.</p>",
                ],
                'en' => [
                    'title'    => 'Lake Chapala: one of the world\'s best climates, and a proven destination to call home',
                    'subtitle' => '40 minutes south of Guadalajara, the lake\'s north shore is home to 20,000+ expats. Here is what holds it together.',
                    'body'     => "<p>Lake Chapala is nestled in the beautiful Sierra Madre mountains just 40 minutes south of Guadalajara, Mexico's second largest city. At an elevation of approximately 5,000 feet and ringed by mountains, Lakeside has a climate cited by <em>National Geographic</em> as one of the best in the world.</p>".
                                  "<p>The region draws between <strong>20,000 and 30,000 Americans and Canadians</strong>. The expatriate community includes year-round residents, seasonal visitors staying one to six months, and — more recently — summertime visitors from the southern U.S. Most North Americans settle on the North Shore for the easy airport access and proximity to Guadalajara's shopping and cultural amenities.</p>".
                                  "<h2>An abundant social life</h2>".
                                  "<p>Because of this large concentration of expats, social life is rich. There are countless cultural activities, a wide range of art galleries, gift shops and restaurants either within walking distance or just a short drive away.</p>".
                                  "<p>More than 40 English-language clubs and charitable organizations operate Lakeside: Duplicate and Progressive Bridge clubs, several Garden clubs, Culinary Arts Society, The American Legion, The Writer's Group, Daughters of the American Revolution, Genealogy Club, Computer Club, Chess Club, Lakeside Little Theater and two Yacht clubs, to name a few. Meeting people and finding community is effortless here.</p>".
                                  "<h2>Activities, classes and sports</h2>".
                                  "<p>Available classes include art, handicrafts, music, computers and Spanish (both conversational and structured). Sports and recreation include tennis, golf, walking, jogging, horseback riding, boating, fishing, mountain biking, Tai Chi and several exercise groups. Concerts, galleries and museums round out the cultural offering.</p>".
                                  "<h2>The Lake Chapala Society</h2>".
                                  "<p>At the top of the active organizations sits the <strong>Lake Chapala Society (LCS)</strong>, with 3,000+ members and a well-stocked library of 20,000 English-language books, periodicals, videos and a reading room. The LCS is the only civilian organization outside the U.S. honored with a \"talking books\" arrangement with the U.S. Library of Congress in Washington, D.C.</p>".
                                  "<p>The LCS is <em>the</em> place to meet. Its extensive, beautifully landscaped grounds host annual celebrations for both the United States and Canada in early July, plus a fiesta for Mexico's Independence Day on September 16.</p>".
                                  "<h2>Healthcare and safety</h2>".
                                  "<p>Several clinics serve the area, including Clinica Ajijic, San Andrés Clinic in La Floresta and Clinica San Jose de la Ribera in Plaza Maskaras (Chapala). Most have bilingual doctors on staff. Ambulance service connects to large modern medical centers in Guadalajara, and medical air evacuation services are available to the United States. The Red Cross in Chapala responds free of charge to all traffic-accident injuries.</p>".
                                  "<p>On safety, <strong>Ajijic and Lakeside in general have a very low crime rate</strong>. There are few safer places in the world to live.</p>".
                                  "<p>If you're considering a move to Lakeside, Hernandez Realty Group has spent nearly three decades guiding Mexican, American and Canadian families through this very transition. We know every neighborhood, every notary and every subtlety of the process.</p>",
                ],
            ],
            [
                'slug'      => 'guide-to-lake-chapala-villages-and-neighborhoods',
                'cover_url' => 'https://storage.googleapis.com/cdn-advantagemls-com/Vanity%20Sites/Chapala/ajijic-malecon.jpg',
                'es' => [
                    'title'    => 'Pueblos y colonias de Lake Chapala: la guía para elegir dónde vivir',
                    'subtitle' => 'De Ajijic a Jocotepec, pasando por San Antonio, San Juan Cosalá y La Floresta. Esto debes saber antes de elegir.',
                    'body'     => "<p>La Ribera Norte del Lago de Chapala no es un solo lugar: es una sucesión de pueblos y colonias con personalidades muy distintas. Saber dónde aterrizas determina tu estilo de vida más que ninguna otra decisión.</p>".
                                  "<h2>Los pueblos principales</h2>".
                                  "<h3>Ajijic</h3>".
                                  "<p>Ajijic es, sin duda, el pueblo más popular del Lago para los expatriados. Encanto colonial, villas de lujo, una comunidad artística vibrante, vistas espectaculares al lago y cocina internacional atraen a personas de todo el mundo a este antiguo pueblo pesquero. Se estima que <strong>7,000 ciudadanos estadounidenses y canadienses</strong> residen aquí. Su centro concentra restaurantes, galerías y tiendas artesanales, mientras que sobre la carretera están los supermercados, gasolineras y servicios. Es, normalmente, el \"aterrizaje\" cuando alguien da el salto a la Ribera.</p>".
                                  "<h3>Chapala</h3>".
                                  "<p>Chapala es la ciudad más grande de la Ribera Norte, con más de <strong>40,000 habitantes</strong>. Fue el primer lugar en volverse popular como destino vacacional. Es más bulliciosa que Ajijic y concentra mucho comercio. Se extiende desde Riberas del Pilar al oeste hasta Chapala Country Club (Vista del Lago) al este.</p>".
                                  "<h3>San Antonio Tlayacapan</h3>".
                                  "<p>Uno de los pueblos más pequeños de la Ribera Norte, San Antonio tiene un peso comercial enorme: alberga Centro Laguna, Plaza Interlago y el Walmart, además del Chula Vista Country Club & Golf Course. Su centro mantiene encanto colonial y tiene reputación de ser el pueblo más tranquilo y amigable del Lago.</p>".
                                  "<h3>San Juan Cosalá</h3>".
                                  "<p>El más rústico de los pueblos de la Ribera, San Juan Cosalá se ubica sobre aguas termales minerales. Aunque conserva su esencia tradicional, en las colinas hay desarrollos modernos con vistas, spas y excelentes instalaciones deportivas. La gastronomía es más auténticamente mexicana que en Ajijic, con restaurantes frente al lago y música en vivo los fines de semana.</p>".
                                  "<h3>Jocotepec</h3>".
                                  "<p>Jocotepec es \"la ventana al resto de México\". Segunda ciudad más grande de la Ribera Norte, mantiene importancia económica más allá del turismo y es un polo agrícola (frutas, berries, jitomate de exportación). Tiene plaza colonial, áreas comerciales, desarrollos residenciales y un hospital moderno.</p>".
                                  "<h2>Las colonias y fraccionamientos clave</h2>".
                                  "<h3>La Floresta</h3>".
                                  "<p>En la entrada este de Ajijic, La Floresta es un fraccionamiento residencial arbolado y elegante, dividido entre el norte y sur de la Carretera. Asociación de colonos con vigilancia, casas de diversos estilos arquitectónicos, restaurantes, el Hotel Real de Chapala junto al lago y el Auditorio Municipal de 465 asientos. Caminable a todo Ajijic.</p>".
                                  "<h3>Chula Vista</h3>".
                                  "<p>Comunidad residencial establecida y de alto nivel sobre la Carretera en San Antonio. Asciende por las montañas e incluye Chula Vista Country Club, con un campo de golf de 9 hoyos. Asociación fuerte que mantiene servicios premium, incluyendo agua potable —un lujo en México—.</p>".
                                  "<h3>Riberas del Pilar y Mirasol</h3>".
                                  "<p>Entre San Antonio y Chapala, Riberas ofrece las opciones más accesibles de la Ribera —incluyendo lotes para construir— con conveniencias como Pancho's (supermercado), Bare Stage Theatre y restaurantes en expansión. Mirasol, dentro del extremo oeste de Riberas, mantiene un ambiente auténticamente mexicano con acceso a todo.</p>".
                                  "<h3>Vista del Lago y Chapala Haciendas</h3>".
                                  "<p>Vista del Lago alberga el Chapala Country Club (golf de 9 hoyos par 36, club house), 15 minutos al este de Chapala — ideal para quien busca golf privado y discreción. Chapala Haciendas, a 3 minutos de Chapala rumbo a Guadalajara, ofrece casas en ambiente tropical con vistas al lago, árboles de sombra y buganvillas.</p>".
                                  "<h3>Las Salvias, Rancho del Oro y Villa Nova</h3>".
                                  "<p>Las Salvias es probablemente el barrio más prestigioso de la Ribera: vistas panorámicas, vegetación tropical y casas de alto nivel sobre las montañas al oeste de Ajijic. Rancho del Oro y Villa Nova, vecinos entre sí a 2 km de la plaza de Ajijic, forman un continuo empedrado de villas elegantes (algunas con vistas de millones de dólares). En Rancho del Oro aún son visibles las entradas de las antiguas minas de oro de los años 20.</p>".
                                  "<h3>Los Sabinos, La Reserva y La Canacinta</h3>".
                                  "<p>Tres comunidades cerradas premium. Los Sabinos sobre la montaña, La Reserva más al oeste y debajo de la Carretera (hotel boutique, restaurante, canchas de tenis, muelle), y La Canacinta entre ambas (estilo mexicano tradicional, casas grandes y pequeñas, casa de retiro frente al lago).</p>".
                                  "<h3>Natura Village, Las Fuentes y Roca Azul</h3>".
                                  "<p>Natura Village, 3 millas al oeste de Ajijic: 28 casas ecológicas con paneles solares y reúso de agua, alberca temperada compartida. Las Fuentes, cinco minutos al oeste de San Juan Cosalá: privacidad, materiales de primera, estilo USA y precios más accesibles que en Ajijic. Roca Azul, al oeste del lago al sur de Jocotepec: casas familiares y Roca Azul Country Club con alberca de aguas termales.</p>".
                                  "<p>¿No sabes por dónde empezar? Llámanos o escríbenos. Llevamos casi tres décadas ayudando a familias a encontrar el lugar correcto en la Ribera — y eso empieza por entender tu vida, no solo tu presupuesto.</p>",
                ],
                'en' => [
                    'title'    => 'A guide to Lake Chapala\'s villages and neighborhoods',
                    'subtitle' => 'From Ajijic to Jocotepec — including San Antonio, San Juan Cosala and La Floresta. What you should know before choosing.',
                    'body'     => "<p>Lake Chapala's North Shore isn't a single place — it's a chain of villages and neighborhoods with very different personalities. Where you land shapes your lifestyle more than any other decision.</p>".
                                  "<h2>The main villages</h2>".
                                  "<h3>Ajijic</h3>".
                                  "<p>Ajijic is, hands down, the most popular village at Lake Chapala for expats. Unfaltering colonial charm, impressive luxury villas, a thriving artist community, awesome lake views and international cuisine draw people from all over the world to this formerly quiet fishing village. An estimated <strong>7,000 U.S. citizens and Canadians</strong> reside in Ajijic. Downtown caters to restaurants, galleries and artisan shops; the highway provides first-world services, supermarkets and gas stations. This will likely be your \"landing pad\" when you first make the jump to Lake Chapala.</p>".
                                  "<h3>Chapala</h3>".
                                  "<p>Chapala is the largest city on the popular North Shore, with more than <strong>40,000 inhabitants</strong>. It was the first place to become popular as a vacation paradise. It is busier than Ajijic and offers more commerce. The city extends from Riberas del Pilar in the west to Chapala Country Club (Vista del Lago) in the east.</p>".
                                  "<h3>San Antonio Tlayacapan</h3>".
                                  "<p>One of the smallest villages on the North Shore, San Antonio is commercially huge: home to Centro Laguna, Plaza Interlago, the Walmart Shopping Center and the Chula Vista Country Club & Golf Course. Its downtown has colonial charm and a reputation as the calmest and friendliest village on Lake Chapala.</p>".
                                  "<h3>San Juan Cosala</h3>".
                                  "<p>The most \"rustic\" of the North Shore villages, San Juan Cosala sits on top of thermal mineral hotsprings. While the village remains much as it was decades ago, modern subdivisions dot the hills with great lake views, spa amenities and athletic facilities unrivaled at Lakeside. The food is more authentically Mexican than in Ajijic, with lakefront weekend venues and small typical diners.</p>".
                                  "<h3>Jocotepec</h3>".
                                  "<p>Jocotepec is \"a window to the rest of Mexico\". The second largest city on the North Shore, it holds economic importance beyond tourism and is a key agricultural hub (high-quality fruit, berries and tomatoes for export). It features a colonial square, commercial areas, residential developments and a modern hospital.</p>".
                                  "<h2>Key neighborhoods and developments</h2>".
                                  "<h3>La Floresta</h3>".
                                  "<p>At Ajijic's east entrance, La Floresta is an upscale, tree-lined residential neighborhood running both north and south of the Carretera. A homeowner's association provides security patrols. You'll find stately homes in many architectural styles, several fine restaurants, the lakefront Hotel Real de Chapala, and the 465-seat Lake Chapala Municipal Auditorium. Walking distance to all of Ajijic.</p>".
                                  "<h3>Chula Vista</h3>".
                                  "<p>An established, upscale residential community along the Carretera in San Antonio. It climbs into the mountains and features some of the area's grandest homes plus the Chula Vista Country Club's nine-hole golf course. A strong association maintains high quality services — including potable water, a luxury in Mexico.</p>".
                                  "<h3>Riberas del Pilar and Mirasol</h3>".
                                  "<p>Between San Antonio and Chapala, Riberas offers some of the most affordable options at Lakeside — including many buildable lots — and conveniences like Pancho's upscale market, the Bare Stage Theatre and a growing restaurant scene. Mirasol, on the western end of Riberas, keeps a quiet, authentic Mexican feel with easy access to everything.</p>".
                                  "<h3>Vista del Lago and Chapala Haciendas</h3>".
                                  "<p>Vista del Lago hosts the private Chapala Country Club (well-maintained 9-hole, par 36 course; clubhouse with lunch and dinner) — 15 minutes east of Chapala, ideal for those seeking a private, secluded golf-course setting. Chapala Haciendas, 3 minutes from Chapala on the Guadalajara highway, offers tropical settings with lake views, shade trees and bougainvillea.</p>".
                                  "<h3>Las Salvias, Rancho del Oro and Villa Nova</h3>".
                                  "<p>Las Salvias is perhaps the most prestigious Lakeside neighborhood — panoramic lake views, spectacular tropical growth and beautiful homes on the upper side of western Ajijic. Rancho del Oro and Villa Nova, two well-maintained neighborhoods side by side about 2 km from Ajijic's central plaza, form a seamless cobblestone area of well-manicured villas (some with million-dollar views). Rancho del Oro was a gold mining area in the 1920s and entrances to the now-closed goldmines are still visible.</p>".
                                  "<h3>Los Sabinos, La Reserva and La Canacinta</h3>".
                                  "<p>Three premium gated communities. Los Sabinos on the mountainside, La Reserva (larger, with boutique hotel, restaurant, tennis courts and boat dock) further west and below the Carretera, and La Canacinta between them — traditional Mexican-style homes, both large and small, on cobblestone streets.</p>".
                                  "<h3>Natura Village, Las Fuentes and Roca Azul</h3>".
                                  "<p>Natura Village, about 3 miles west of Ajijic: 28 ecological homes with solar panels, water reuse, a shared heated pool. Las Fuentes, five minutes west of San Juan Cosalá: privacy, top-quality materials, USA-style construction at lower prices than Ajijic. Roca Azul, at the lake's west end south of Jocotepec: family-oriented, with a country club featuring large pools — one with thermal water.</p>".
                                  "<p>Not sure where to start? Call us or send a message. We've spent nearly three decades helping families find the right spot on Lakeside — and that starts by understanding your life, not just your budget.</p>",
                ],
            ],
        ];

        foreach ($posts as $i => $p) {
            // Imagen de portada: MediaAsset 'external' apuntando al CDN del sitio actual.
            $cover = MediaAsset::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'path'      => $p['cover_url'],
                ],
                [
                    'disk'        => 'external',
                    'kind'        => 'image',
                    'filename'    => basename(parse_url($p['cover_url'], PHP_URL_PATH) ?: 'cover.jpg'),
                    'mime_type'   => 'image/jpeg',
                    'size'        => 0,
                    'alt_text'    => $p['es']['title'],
                    'uploaded_by' => $author->id,
                ],
            );

            $post = BlogPost::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $p['slug']],
                [
                    'status'            => ContentStatus::Published,
                    'published_at'      => now()->subDays($i * 7),
                    'author_id'         => $author->id,
                    'featured_media_id' => $cover->id,
                    'created_by'        => $author->id,
                ],
            );

            BlogPostTranslation::firstOrCreate(
                ['blog_post_id' => $post->id, 'lang_code' => 'es'],
                [
                    'title'            => $p['es']['title'],
                    'subtitle'         => $p['es']['subtitle'],
                    'body'             => $p['es']['body'],
                    'meta_title'       => $p['es']['title'].' — Hernandez Realty Group',
                    'meta_description' => $p['es']['subtitle'],
                ],
            );

            BlogPostTranslation::firstOrCreate(
                ['blog_post_id' => $post->id, 'lang_code' => 'en'],
                [
                    'title'            => $p['en']['title'],
                    'subtitle'         => $p['en']['subtitle'],
                    'body'             => $p['en']['body'],
                    'meta_title'       => $p['en']['title'].' — Hernandez Realty Group',
                    'meta_description' => $p['en']['subtitle'],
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

    // ─── Colaboradores (snapshot real de hernandezrg.com/agents, 2026-05-13) ──

    /**
     * Cada colaborador trae:
     *   - bio_en: párrafo verbatim de su /mls-agent/{slug}
     *   - bio_es: traducción al español hecha en el seeder (la audiencia del
     *             SaaS es bilingüe; el sitio fuente está en inglés).
     *   - photo: URL absoluta del CDN externo (cdn.chapalamls.net). Se crea
     *            un MediaAsset con `disk=external` para que `Collaborator.photo`
     *            resuelva la URL sin descargar el binario.
     *   - social: shared facebook/twitter/instagram de la marca + wa.me personal.
     */
    private function seedCollaborators(Tenant $tenant, User $admin): void
    {
        $sharedSocial = [
            'facebook'  => 'https://www.facebook.com/Hernandez-Bienes-Raices-Asesores-279199769110711',
            'twitter'   => 'https://twitter.com/Hrealtygroup1',
            'instagram' => 'https://www.instagram.com/hrealtyg/',
        ];

        $items = [
            [
                'slug'      => 'manuel-hernandez',
                'name'      => 'Manuel Hernández',
                'role'      => 'Broker',
                'email'     => 'manuel@hernandezrg.com',
                'phone'     => '+52 376 766 2103',
                'whatsapp'  => '+523314000035',
                'photo_url' => 'https://cdn.chapalamls.net/agent/68dd71997cb03_Manuel.jpg',
                'bio_en'    => 'Born and raised in Guadalajara, spent every summer I can remember in Chapala, went to school for 5 years in Santa Barbara, California. Studied Business Administration at the Monterrey TEC in GDL, went on to get Diploma in Real Estate Consulting, have CIPS (Certified International Property Specialist) designation from NAR (USA), have headed Hernandez Realty Group for 28 years, proud father and husband.',
                'bio_es'    => 'Nacido y criado en Guadalajara, pasé cada verano de mi infancia en Chapala y estudié 5 años en Santa Bárbara, California. Estudié Administración de Empresas en el TEC de Monterrey campus GDL, después obtuve un Diploma en Consultoría Inmobiliaria y tengo la certificación CIPS (Certified International Property Specialist) de la NAR (USA). He dirigido Hernandez Realty Group durante 28 años. Padre y esposo orgulloso.',
                'social'    => $sharedSocial,
            ],
            [
                'slug'      => 'paola-contreras',
                'name'      => 'Paola Contreras',
                'role'      => 'Asesora Inmobiliaria',
                'email'     => 'paola@hernandezrg.com',
                'phone'     => '+52 376 766 2103',
                'whatsapp'  => '+523332019100',
                'photo_url' => 'https://cdn.chapalamls.net/agent/61b286c89cde8_PaolaNuevaFoto.jpg',
                'bio_en'    => 'I was born in Guadalajara, I went to the bilingual school Instituto Alpes. I have been living in this area more than 28 years, and I have more than 10 years of experience in real estate. I love to help my clients find the house of their dreams. I have Mexican, Canadian and US contacts so it is easy for me to find the house that you are looking for.',
                'bio_es'    => 'Nací en Guadalajara y estudié en la escuela bilingüe Instituto Alpes. He vivido en esta zona por más de 28 años y tengo más de 10 años de experiencia en bienes raíces. Me encanta ayudar a mis clientes a encontrar la casa de sus sueños. Tengo contactos mexicanos, canadienses y estadounidenses, lo que me facilita encontrar la propiedad que buscas.',
                'social'    => array_merge($sharedSocial, ['whatsapp' => 'https://wa.me/523332019100']),
            ],
            [
                'slug'      => 'don-wright',
                'name'      => 'Don Wright',
                'role'      => 'Asesor Inmobiliario',
                'email'     => 'wrightteammexico@yahoo.com',
                'phone'     => '+52 376 766 2103',
                'whatsapp'  => '+523310517350',
                'photo_url' => 'https://cdn.chapalamls.net/agent/don_wright_5b74ef2fc443c.jpg',
                'bio_en'    => "Don & Linda have always worked as a team — at work, at home and at play. Searching for our Place in the Sun began with the purchase of a promising piece of desert in Arizona (bought while in Rome) while they were spending a joyful 4 months touring Europe a year after they married. They bought their home in Ajijic/Chapala in 1996 after investigating and comparing many retirement havens over the years. They combine their corporate and medical experience, plus many years of sales, marketing and customer service and love of people to introduce visitors to the many pleasures of Lakeside Living. Don is a Professional Engineer (Queen's University, Kingston, Ontario); Linda holds a Bachelor of Nursing (McGill University, Montreal).",
                'bio_es'    => 'Don y Linda siempre han trabajado en equipo: en el trabajo, en casa y en el ocio. Compraron su casa en Ajijic/Chapala en 1996 después de comparar varios destinos para retirados. Combinan su experiencia corporativa y médica, sumada a años de ventas, marketing y servicio al cliente, para acompañar a quienes descubren la vida en la Ribera del Lago. Don es Ingeniero Profesional egresado de Queen\'s University; Linda es Licenciada en Enfermería por McGill University.',
                'social'    => $sharedSocial,
            ],
            [
                'slug'      => 'lourdes-aceves',
                'name'      => 'Lourdes Aceves',
                'role'      => 'Asesora Inmobiliaria',
                'email'     => 'luluaceves7@gmail.com',
                'phone'     => '+52 376 766 2103',
                'whatsapp'  => '+523338423664',
                'photo_url' => 'https://cdn.chapalamls.net/agent/lourdes_aceves_5b74ec3d9e45b.jpg',
                'bio_en'    => 'Lourdes was born in Mexico City but considers herself a native of Chapala after 20 years of residency here. She lived for 6 years in Los Angeles, California. She is very familiar with the American culture in Chapala and volunteers at the American Legion in Chapala. She is the mother of 3 daughters. Lourdes has enjoyed the real estate business since 2004, with 24 years at Hernandez R.G. and excellent results. Lourdes always wears a large smile and you will enjoy her upbeat "can do" attitude. Call Lourdes, better known as Lulu!',
                'bio_es'    => 'Lourdes nació en la Ciudad de México pero se considera chapalence después de 20 años viviendo aquí. Vivió 6 años en Los Ángeles, California, y conoce a fondo la comunidad expat de Chapala (es voluntaria en la American Legion). Madre de 3 hijas, trabaja en bienes raíces desde 2004, 24 de ellos en Hernández R.G., siempre con excelentes resultados. Lourdes —mejor conocida como "Lulu"— recibe a sus clientes con una sonrisa enorme y una actitud resolutiva contagiosa.',
                'social'    => $sharedSocial,
            ],
            [
                'slug'      => 'paty-becerra',
                'name'      => 'Patricia "Paty" Becerra',
                'role'      => 'Asesora Inmobiliaria',
                'email'     => 'patriciabecerra30@yahoo.com',
                'phone'     => '+52 376 766 2103',
                'whatsapp'  => '+523338144663',
                'photo_url' => 'https://cdn.chapalamls.net/agent/66c8efd515726_PATY.jpg',
                'bio_en'    => "Patricia Becerra, born and raised at Lake Chapala, has been involved in Real Estate for the past 18 years — starting as a receptionist, progressing to Office Manager, and currently a Realtor at Hernandez Real Estate. Her favorite studies are archaeology and history. She loves traveling and has been to Paris, Italy, Spain, Brazil, Canada, California, El Salvador, Guatemala and, of course, throughout Mexico. Her next trips will be to Germany and Switzerland, plus a return to Brazil where she's made many friends. She looks forward to a long, prosperous career in Real Estate serving both buyers finding their dream home and sellers who want to upgrade or downsize.",
                'bio_es'    => 'Patricia Becerra nació y se crió a orillas del Lago de Chapala y lleva 18 años en bienes raíces: empezó como recepcionista, pasó a Office Manager y hoy es asesora en Hernandez Real Estate. Le apasionan la arqueología y la historia, y viajar (París, Italia, España, Brasil, Canadá, California, El Salvador, Guatemala y todo México). Próximamente irá a Alemania y Suiza. Disfruta acompañar tanto a compradores que buscan su casa ideal como a vendedores en procesos de cambio. Su trato amable y siempre positivo hacen que comprar o vender con Paty Becerra sea una experiencia agradable.',
                'social'    => array_merge($sharedSocial, ['whatsapp' => 'https://wa.me/523338144663']),
            ],
            [
                'slug'      => 'veronica-ortiz-castaneda',
                'name'      => 'Verónica Ortiz Castañeda',
                'role'      => 'Asesora Inmobiliaria',
                'email'     => 'verortizc7@gmail.com',
                'phone'     => '+52 376 766 2103',
                'whatsapp'  => '+523310175482',
                'photo_url' => 'https://cdn.chapalamls.net/agent/veronica_ortiz_castañeda_5dcc5a0e43181.jpg',
                'bio_en'    => 'Verónica Ortiz Castañeda is an entrepreneur with a degree in Law, born in Ajijic, so she knows the Chapala Riviera perfectly and everything it has to offer her clients. She is also an expert in solving real estate problems — administration, maintenance, probates and listing properties for sale. Before starting her own property management business, "Vero" worked 15 years across the administrative areas of Hernández Realty Group, becoming coordinator of closing sales, and then 1 year as an intern at a Notary Public office. With a strong legal background and a successful independent career, she is once again part of Hernández as a Real Estate Sales Advisor.',
                'bio_es'    => 'Verónica Ortiz Castañeda es emprendedora, licenciada en Derecho y nacida en Ajijic, por lo que conoce perfectamente la Ribera de Chapala. Es experta en resolver problemas inmobiliarios: administración, mantenimiento, sucesiones y listado de propiedades. Antes de fundar su propia empresa de administración de propiedades, "Vero" trabajó 15 años en distintas áreas administrativas de Hernández Realty Group, llegando a ser coordinadora de cierres, y un año más como pasante en una Notaría Pública. Con su sólida formación legal y una exitosa carrera independiente, regresa a Hernández como Asesora de Ventas Inmobiliarias.',
                'social'    => $sharedSocial,
            ],
            [
                'slug'      => 'nadia-torres-segura',
                'name'      => 'Nadia Torres Segura',
                'role'      => 'Asesora Inmobiliaria',
                'email'     => 'nadia@hernandezrg.com',
                'phone'     => '+52 376 766 2103',
                'whatsapp'  => '+523318949026',
                'photo_url' => 'https://cdn.chapalamls.net/agent/1588701630_NADIAACT.jpg',
                'bio_en'    => 'My name is Nadia Torres Segura. I was born and raised in Chapala, Jalisco — it is a pleasure to live in such a beautiful place. I have a degree in International Business from the University of Guadalajara. I lived six years in Guadalajara for school and did my professional practice at SANMINA-SCI, a company dedicated to electronic manufacturing services. I grew up watching the real estate sector, which is why I am drawn to develop myself as a Sales Agent. It would be a pleasure to advise clients on finding their dream home.',
                'bio_es'    => 'Mi nombre es Nadia Torres Segura. Nací y crecí en Chapala, Jalisco — es un privilegio vivir en un lugar tan hermoso. Soy Licenciada en Negocios Internacionales por la Universidad de Guadalajara y viví seis años en GDL durante mis estudios; hice mis prácticas profesionales en SANMINA-SCI, empresa dedicada a la manufactura electrónica. Crecí escuchando hablar de bienes raíces, por eso decidí desarrollarme como Asesora de Ventas. Será un gusto acompañarte en la búsqueda de tu hogar.',
                'social'    => $sharedSocial,
            ],
            [
                'slug'      => 'jorge-torres',
                'name'      => 'Jorge Torres',
                'role'      => 'Gerente de Rentas',
                'email'     => 'jorge@hernandezrg.com',
                'phone'     => '+52 376 766 3737',
                'whatsapp'  => '+523310550994',
                'photo_url' => 'https://cdn.chapalamls.net/agent/60df6e99ce317_JORGETORRES.jpg',
                'bio_en'    => 'Jorge has been the Rental Manager of HRG since 1998. He loves photography as a hobby and enjoys exercising and playing basketball in his spare time. With many years of experience, he would love the chance to help you find the best rental for your visit to the best climate in the entire world.',
                'bio_es'    => 'Jorge es el Gerente de Rentas de HRG desde 1998. La fotografía es su hobby y en su tiempo libre disfruta hacer ejercicio y jugar basquetbol. Con muchos años de experiencia, le encantará ayudarte a encontrar la mejor renta para tu visita al mejor clima del mundo.',
                'social'    => [],
            ],
            [
                'slug'      => 'laura-diaz',
                'name'      => 'Laura Díaz',
                'role'      => 'Asesora Inmobiliaria',
                'email'     => 'laura@hernandezrg.com',
                'phone'     => '+52 376 766 2103',
                'whatsapp'  => '+523331074874',
                'photo_url' => 'https://cdn.chapalamls.net/agent/628565a17ad06_Laura.jpeg',
                'bio_en'    => 'Laura Díaz is originally from Ajijic. As a local, she knows the area and the regional culture deeply. From the age of 20 she lived between Mexico and the United States — Fort Myers (Florida), Las Vegas (Nevada), Orange County (California), Lewiston (Idaho) and Hawaii, among other places. Her specialty is dealing with people. Her passions are art, reading and journalism. She managed an Art Gallery in Ajijic for several years, and in Hawaii worked as editor-in-chief of a local Spanish-language newspaper for the Latino community, and as a Spanish-language radio producer. She returned permanently to Mexico in 2001 and went back to real estate — joining Hernández is a privilege. Her goal is to help every person who approaches her for advice on buying or selling, turning what can be a stressful process into a pleasant new chapter.',
                'bio_es'    => 'Laura Díaz es originaria de Ajijic. Como nativa del lugar, conoce las zonas y la cultura local. Desde los 20 años vivió entre México y Estados Unidos: Fort Myers (Florida), Las Vegas (Nevada), Orange County (California), Lewiston (Idaho) y Hawái, por mencionar algunos lugares. Su especialidad es el trato con la gente. Sus pasiones son el arte, la lectura y el periodismo: fue gerente de una Galería de Arte en Ajijic durante varios años y, en Hawái, fue editora en jefe de un periódico local en español para la comunidad latina y productora de un programa de radio en español. Regresó a México de forma permanente en 2001 y volvió a Bienes Raíces. Hoy ser parte de Hernández es un privilegio para ella. Su meta es ayudar a cada persona que se acerque por asesoría —ya sea para comprar o vender su patrimonio— y acompañarla en un trayecto que puede ser estresante, pero que con el acompañamiento adecuado se vuelve una nueva etapa placentera y libre de estrés.',
                'social'    => ['whatsapp' => 'https://wa.me/523331074874'],
            ],
            [
                'slug'      => 'rogelio-laureano',
                'name'      => 'Rogelio Laureano García',
                'role'      => 'Asesor Inmobiliario',
                'email'     => 'rogelio@hernandezrg.com',
                'phone'     => '+52 376 766 2103',
                'whatsapp'  => '+523334686116',
                'photo_url' => 'https://cdn.chapalamls.net/agent/64ff3d90ed94f_IMG_4703.jpeg',
                'bio_en'    => "Rogelio Laureano García, a passionate civil engineer, is venturing into real estate sales with a construction background that offers a unique property perspective. His civil engineering experience — notably in Ajijic, Jalisco real estate development — deepens his market understanding. He emphasizes customer care and tailored solutions. AMPI-certified, he's committed to industry growth. As a local, his friendly demeanor builds client trust. He's excited to apply his sales and real estate knowledge to help clients find their ideal properties.",
                'bio_es'    => 'Rogelio Laureano García es ingeniero civil de profesión y se incorpora a la venta inmobiliaria con un trasfondo en construcción que aporta una perspectiva única sobre las propiedades. Su experiencia como ingeniero civil —especialmente en desarrollo inmobiliario en Ajijic, Jalisco— profundiza su entendimiento del mercado. Está certificado por AMPI y comprometido con la profesionalización del gremio. Su cercanía como local genera confianza inmediata con los clientes. Le entusiasma poner sus conocimientos de ventas y bienes raíces al servicio de quienes buscan la propiedad ideal.',
                'social'    => ['whatsapp' => 'https://wa.me/523334686116'],
            ],
            [
                'slug'      => 'lia-velazquez',
                'name'      => 'Lia Velázquez',
                'role'      => 'Asesora Inmobiliaria',
                'email'     => 'liafervr@gmail.com',
                'phone'     => '+52 33 1804 3808',
                'whatsapp'  => null,
                'photo_url' => 'https://cdn.chapalamls.net/agent/6792a827662dd_1620ddb9-277e-484b-ac48-ac891597e94d.jpg',
                'bio_en'    => "Hello, I'm Lia, a dedicated real estate professional in the beautiful Chapala area. With a strong foundation in law — having earned my degree as a lawyer — I bring a unique perspective to the real estate market. My legal expertise allows me to provide my clients with insightful guidance on contracts, property rights and transactions, ensuring that each step of the buying or selling process is handled with care and precision. Whether you're looking for your dream home by the lake or seeking to invest in Chapala's growing community, I am here to offer professional, trustworthy service with a focus on your needs and peace of mind.",
                'bio_es'    => 'Hola, soy Lia, una profesional inmobiliaria dedicada al hermoso lago de Chapala. Con una sólida formación en Derecho —soy abogada de profesión— aporto una perspectiva distinta al mercado inmobiliario. Mi experiencia jurídica me permite asesorar a mis clientes en contratos, derechos de propiedad y transacciones, asegurando que cada paso del proceso de compra o venta se maneje con cuidado y precisión. Ya sea que busques tu casa soñada a orillas del lago o invertir en la creciente comunidad de Chapala, estoy aquí para ofrecerte un servicio profesional y confiable enfocado en tus necesidades y tu tranquilidad.',
                'social'    => [],
            ],
            [
                'slug'      => 'scott-berkovitz',
                'name'      => 'Scott Berkovitz',
                'role'      => 'Asesor Inmobiliario (bilingüe)',
                'email'     => 'scott@hernandezrg.com',
                'phone'     => '+52 33 1071 9401',
                'whatsapp'  => '+14693601299',
                'photo_url' => 'https://cdn.chapalamls.net/agent/6994a0ce29f86_SCOTT.jpg',
                'bio_en'    => "Scott is bilingual and a trusted, experienced real estate professional specializing in lakeside living and relocation. Originally from Massachusetts, he spent five years in Guatemala before he and his wife, Tiffany, raised their three children near Dallas, Texas. An entrepreneur at heart, Scott has owned and operated multiple businesses over the years — including cell phone stores and a teeth whitening business — developing strong negotiation and client service skills. With nearly twenty years of lakeside homeownership, he brings firsthand market knowledge and understands that a move is more than a transaction — it's a major life transition. He is committed to making every step smooth, informed and confident.",
                'bio_es'    => 'Scott es bilingüe y un profesional inmobiliario de confianza, especializado en vida en la ribera del lago y mudanzas internacionales. Originario de Massachusetts, vivió cinco años en Guatemala antes de criar a sus tres hijos junto a su esposa Tiffany cerca de Dallas, Texas. Emprendedor de corazón, ha sido dueño y operador de varios negocios —incluyendo tiendas de telefonía celular y una empresa de blanqueamiento dental— donde desarrolló sólidas habilidades de negociación y servicio al cliente. Con casi veinte años como propietario en la zona del lago, aporta conocimiento de mercado de primera mano y entiende que mudarse es mucho más que una transacción: es una transición de vida. Su compromiso es hacer que cada paso del proceso sea claro, informado y seguro.',
                'social'    => $sharedSocial,
            ],
        ];

        foreach ($items as $i => $c) {
            // 1. Crear MediaAsset 'external' para la foto (idempotente por path).
            $photo = MediaAsset::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'path'      => $c['photo_url'],
                ],
                [
                    'disk'      => 'external',
                    'kind'      => 'image',
                    'filename'  => basename(parse_url($c['photo_url'], PHP_URL_PATH) ?: 'photo.jpg'),
                    'mime_type' => 'image/jpeg',
                    'size'      => 0,
                    'alt_text'  => $c['name'].' — '.$c['role'],
                    'uploaded_by' => $admin->id,
                ],
            );

            // 2. Componer social (incluye whatsapp explícito si existe).
            $social = $c['social'];
            if (! empty($c['whatsapp']) && empty($social['whatsapp'])) {
                $social['whatsapp'] = 'https://wa.me/'.ltrim($c['whatsapp'], '+');
            }

            $collab = Collaborator::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $c['slug']],
                [
                    'full_name'      => $c['name'],
                    'role_label'     => $c['role'],
                    'photo_media_id' => $photo->id,
                    'email'          => $c['email'],
                    'phone'          => $c['phone'],
                    'social'         => $social,
                    'status'         => ContentStatus::Published,
                    'sort_order'     => $i,
                    'published_at'   => now(),
                    'created_by'     => $admin->id,
                ],
            );

            CollaboratorTranslation::firstOrCreate(
                ['collaborator_id' => $collab->id, 'lang_code' => 'es'],
                ['bio' => $c['bio_es']],
            );

            CollaboratorTranslation::firstOrCreate(
                ['collaborator_id' => $collab->id, 'lang_code' => 'en'],
                ['bio' => $c['bio_en']],
            );
        }
    }

    // ─── Galerías (imágenes referenciadas al sitio actual del cliente) ───────

    /**
     * Crea una galería "Lakeside Chapala" con 10 imágenes representativas
     * extraídas de hernandezrg.com/about-the-area (vistas aéreas, malecones,
     * pueblos y desarrollos). Las imágenes NO se duplican: se referencia su
     * URL absoluta mediante MediaAsset `disk=external`.
     */
    private function seedGalleries(Tenant $tenant, User $admin): void
    {
        $items = [
            [
                'url'        => 'https://storage.googleapis.com/cdn-advantagemls-com/Vanity%20Sites/Chapala/chapala-arieal-web.png',
                'mime'       => 'image/png',
                'caption_es' => 'Vista aérea de Chapala y la ribera norte del lago.',
                'caption_en' => 'Aerial view of Chapala and the lake\'s north shore.',
            ],
            [
                'url'        => 'https://storage.googleapis.com/cdn-advantagemls-com/Vanity%20Sites/Chapala/Chapala-malecom.jpg',
                'mime'       => 'image/jpeg',
                'caption_es' => 'Malecón de Chapala.',
                'caption_en' => 'Chapala malecón.',
            ],
            [
                'url'        => 'https://storage.googleapis.com/cdn-advantagemls-com/Vanity%20Sites/Chapala/ajijic-malecon.jpg',
                'mime'       => 'image/jpeg',
                'caption_es' => 'Malecón de Ajijic.',
                'caption_en' => 'Ajijic malecón.',
            ],
            [
                'url'        => 'https://storage.googleapis.com/cdn-advantagemls-com/Vanity%20Sites/Chapala/san%20antonio.jpg',
                'mime'       => 'image/jpeg',
                'caption_es' => 'San Antonio Tlayacapan.',
                'caption_en' => 'San Antonio Tlayacapan.',
            ],
            [
                'url'        => 'https://storage.googleapis.com/cdn-advantagemls-com/Vanity%20Sites/Chapala/san%20juan%20cosala.jpg',
                'mime'       => 'image/jpeg',
                'caption_es' => 'San Juan Cosalá sobre aguas termales.',
                'caption_en' => 'San Juan Cosalá over its thermal hotsprings.',
            ],
            [
                'url'        => 'https://storage.googleapis.com/cdn-advantagemls-com/Vanity%20Sites/Chapala/jocotepec.jpg',
                'mime'       => 'image/jpeg',
                'caption_es' => 'Jocotepec, en el extremo oeste del lago.',
                'caption_en' => 'Jocotepec, at the western end of the lake.',
            ],
            [
                'url'        => 'https://hernandezrg.com/wp-content/uploads/sites/37/2021/11/la-floresta.jpg',
                'mime'       => 'image/jpeg',
                'caption_es' => 'La Floresta: fraccionamiento arbolado en Ajijic.',
                'caption_en' => 'La Floresta: tree-lined neighborhood in Ajijic.',
            ],
            [
                'url'        => 'https://hernandezrg.com/wp-content/uploads/sites/37/2021/11/chula-vista.jpg',
                'mime'       => 'image/jpeg',
                'caption_es' => 'Chula Vista y su country club.',
                'caption_en' => 'Chula Vista and its country club.',
            ],
            [
                'url'        => 'https://hernandezrg.com/wp-content/uploads/sites/37/2021/11/vistadellago.jpg',
                'mime'       => 'image/jpeg',
                'caption_es' => 'Vista del Lago: vistas y golf privado.',
                'caption_en' => 'Vista del Lago: lake views and private golf.',
            ],
            [
                'url'        => 'https://hernandezrg.com/wp-content/uploads/sites/37/2021/11/Natura-village-300x211.jpg',
                'mime'       => 'image/jpeg',
                'caption_es' => 'Natura Village: comunidad ecológica al oeste de Ajijic.',
                'caption_en' => 'Natura Village: ecological community west of Ajijic.',
            ],
        ];

        // 1. Crear (o recuperar) la galería con su traducción ES y EN.
        $gallery = Gallery::firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'lakeside-chapala'],
            [
                'status'       => ContentStatus::Published,
                'sort_order'   => 0,
                'published_at' => now(),
                'created_by'   => $admin->id,
            ],
        );

        GalleryTranslation::firstOrCreate(
            ['gallery_id' => $gallery->id, 'lang_code' => 'es'],
            [
                'name'        => 'Ribera del Lago de Chapala',
                'description' => 'Selección de imágenes de los pueblos y colonias clave de la Ribera Norte: Ajijic, Chapala, San Antonio, San Juan Cosalá, Jocotepec y los fraccionamientos más solicitados.',
            ],
        );

        GalleryTranslation::firstOrCreate(
            ['gallery_id' => $gallery->id, 'lang_code' => 'en'],
            [
                'name'        => 'Lakeside Chapala',
                'description' => 'A visual tour of the main villages and neighborhoods on the North Shore: Ajijic, Chapala, San Antonio, San Juan Cosalá, Jocotepec, and the most sought-after subdivisions.',
            ],
        );

        // 2. Crear MediaAssets y vincularlos via gallery_items.
        foreach ($items as $i => $img) {
            $asset = MediaAsset::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'path'      => $img['url'],
                ],
                [
                    'disk'        => 'external',
                    'kind'        => 'image',
                    'filename'    => basename(parse_url($img['url'], PHP_URL_PATH) ?: 'gallery.jpg'),
                    'mime_type'   => $img['mime'],
                    'size'        => 0,
                    'alt_text'    => $img['caption_es'],
                    'uploaded_by' => $admin->id,
                ],
            );

            GalleryItem::firstOrCreate(
                ['gallery_id' => $gallery->id, 'media_asset_id' => $asset->id],
                [
                    'tenant_id'  => $tenant->id,
                    'sort_order' => $i,
                    'caption'    => $img['caption_es'].' — '.$img['caption_en'],
                ],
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
