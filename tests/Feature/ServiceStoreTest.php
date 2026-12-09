<?php

namespace Tests\Feature;

use App\Mail\ServiceInquiryMail;
use App\Models\ServiceSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Tests de integración y funcionalidad para el Portal Dior y la Tienda de Servicios Freelance.
 */
class ServiceStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * Comprueba que la landing Dior carga correctamente en la raíz con código HTTP 200.
     */
    public function test_dior_welcome_portal_renders_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('El Portfolio');
        $response->assertSee('Servicios Web');
        $response->assertSee('Desarrollo web a medida y mantenimiento en Gijón');
    }

    /**
     * La landing comercial tiene un único H1, enlaces internos y canonical limpio sin ?lang.
     */
    public function test_landing_has_single_client_h1_clean_canonical_and_root_website_schema(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        $this->assertStringContainsString('<title>Programador web freelance en Gijón | RogerLab</title>', $html);
        $this->assertStringContainsString('rel="canonical" href="'.rtrim(url('/'), '/').'/"', $html);
        $this->assertStringContainsString('hreflang="en" href="'.rtrim(url('/'), '/').'/?lang=en"', $html);
        $this->assertStringContainsString('rogeriolucas@rogerlab.es', $html);
        $this->assertStringNotContainsString('gmail.com', $html);
    }

    /**
     * El español de las URL comerciales no depende de la sesión.
     */
    public function test_commercial_pages_ignore_session_language_without_lang_parameter(): void
    {
        $this->withSession(['blog.locale' => 'en'])->get('/servicios')
            ->assertOk()->assertSee('<html lang="es">', false)
            ->assertSee('rel="canonical" href="'.route('services.index').'"', false);
    }

    /**
     * El grafo de /servicios apunta a la raíz, usa el contacto público y declara área de servicio.
     */
    public function test_services_schema_uses_public_contact_and_service_area(): void
    {
        $html = $this->get('/servicios')->assertOk()->getContent();
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
        $schema = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);

        $website = collect($schema['@graph'])->firstWhere('@type', 'WebSite');
        $business = collect($schema['@graph'])->firstWhere('@type', 'ProfessionalService');
        $this->assertSame(config('seo.site_url'), $website['url']);
        $this->assertSame('rogeriolucas@rogerlab.es', $business['email']);
        $this->assertSame(config('seo.city'), $business['areaServed'][0]['name']);
        $this->assertArrayNotHasKey('openingHours', $business);
        $this->assertArrayNotHasKey('priceRange', $business);
        $this->assertStringContainsString('Desarrollo y mantenimiento web en Gijón | RogerLab', $html);
    }

    /**
     * El sitemap incluye las páginas comerciales y solo emite lastmod con fecha real.
     */
    public function test_sitemap_lists_commercial_pages_with_real_lastmod_only(): void
    {
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.rtrim(url('/'), '/').'/</loc>', $sitemap);
        $this->assertStringContainsString('<loc>'.route('services.index').'</loc>', $sitemap);
        $this->assertStringContainsString('<loc>'.route('services.index', ['lang' => 'en']).'</loc>', $sitemap);
        $this->assertStringContainsString('<lastmod>', $sitemap);
        $this->assertStringNotContainsString('<changefreq>', $sitemap);
        $this->assertSame(0, preg_match('/<loc>[^<]*\/contact<\/loc>\s*<lastmod>/', $sitemap));
    }

    /**
     * Comprueba que la tienda y catálogo de servicios freelance carga con sus planes y servicios.
     */
    public function test_services_store_page_renders_with_catalog_and_plans(): void
    {
        $response = $this->get('/servicios');
        $response->assertStatus(200);
        $response->assertSee('Mantenimiento');
        $response->assertSee('Automatización con n8n');
        $response->assertSee('E-Commerce a Medida');
        $response->assertSee('Bolsa de Horas');
    }

    /**
     * Comprueba que el envío del formulario de propuesta envía el correo a rogeriolucas14698@gmail.com.
     */
    public function test_submitting_service_inquiry_sends_email_notification(): void
    {
        Mail::fake();

        $response = $this->post('/servicios/solicitud', [
            'name' => 'Sandra García',
            'email' => 'cliente.prueba@empresa.com',
            'phone' => '+34 611 222 333',
            'service_name' => 'Creación de Web a Medida',
            'plan_name' => 'Presupuesto por Proyecto',
            'description' => 'Necesitamos una web corporativa rápida y optimizada para captar clientes.',
        ]);

        $response->assertRedirect(route('services.index', ['lang' => 'es']) . '#contacto-servicios');
        $response->assertSessionHas('service_success');

        Mail::assertSent(ServiceInquiryMail::class, function ($mail) {
            return $mail->hasTo('rogeriolucas@rogerlab.es')
                && $mail->inquiryData['name'] === 'Sandra García';
        });
    }

    /**
     * Comprueba que desde /admin se puede editar la configuración y textos de la tienda.
     */
    public function test_admin_can_update_service_store_settings(): void
    {
        $owner = User::factory()->create(['email' => config('blog.owner_email')]);

        $response = $this->actingAs($owner)->put('/admin/services', [
            'notification_email' => 'rogeriolucas14698@gmail.com',
            'whatsapp_number' => '+34699887766',
            'translations' => [
                'es' => [
                    'hero_eyebrow' => 'ROGERLAB • ESTUDIO EXCLUSIVO',
                    'hero_title' => 'Nuevas Soluciones Web Premium',
                    'hero_subtitle' => 'Desarrollo artesanal para proyectos exigentes.',
                    'badge_open_stack' => 'Abierto a cualquier tecnología.',
                    'maintenance_section_title' => 'Mantenimiento Experto',
                    'maintenance_section_desc' => 'Cuidamos de tu web existente.',
                    'seo_title' => 'Servicios Web Gijón | RogerLab',
                    'seo_description' => 'Desarrollo web a medida y soporte en Asturias.',
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.services.edit', ['lang' => 'es']));
        $this->assertEquals('Nuevas Soluciones Web Premium', ServiceSetting::current()->text('hero_title'));
    }
}
