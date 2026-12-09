<?php

namespace App\Http\Controllers;

use App\Mail\ServiceInquiryMail;
use App\Models\Project;
use App\Models\ServiceSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/**
 * ServiceController:
 * Controla la vista de bienvenida split-screen estilo Dior ('welcome'),
 * la tienda y catálogo de servicios freelance ('servicios'),
 * y el procesamiento de solicitudes de clientes con notificación a rogeriolucas14698@gmail.com.
 */
class ServiceController extends Controller
{
    /**
     * Landing split-screen estilo Dior:
     * Divide la pantalla en Portfolio (imgPortfolio.jpg) y Estudio Freelance (imgFreelance.jpg).
     */
    public function welcome()
    {
        $settings = ServiceSetting::current();

        $titles = [
            'es' => 'Programador web freelance en Gijón | RogerLab',
            'en' => 'Freelance web developer in Gijón, Spain | RogerLab',
            'pt' => 'Programador web freelancer em Gijón | RogerLab',
        ];

        $descs = [
            'es' => 'Webs a medida, mantenimiento web y automatización de tareas para pymes y autónomos en Gijón y Asturias. Pide un diagnóstico web gratuito.',
            'en' => 'Custom websites, website maintenance and task automation for small businesses in Gijón, Asturias and remote. Get a free website review.',
            'pt' => 'Sites sob medida, manutenção de sites e automação de tarefas para pequenas empresas em Gijón e remoto. Peça um diagnóstico gratuito.',
        ];

        $locale = app()->getLocale();
        $pageTitle = $titles[$locale] ?? $titles['es'];
        $pageDesc = $descs[$locale] ?? $descs['es'];

        return renderSection(
            'welcomeDior',
            $pageTitle,
            $pageDesc,
            200,
            null,
            [
                'settings' => $settings,
                'featuredProjects' => Project::published()->orderBy('position')->orderBy('id')->limit(3)->get(),
                'ogImage' => asset('img/referencia4.jpeg'),
                ...$this->alternates('welcome'),
            ]
        );
    }

    /**
     * Tienda y catálogo completo de servicios freelance DAW.
     */
    public function index()
    {
        $settings = ServiceSetting::current();

        $pageTitle = $settings->text('seo_title') ?: 'Desarrollo y mantenimiento web en Gijón | RogerLab';
        $pageDesc = $settings->text('seo_description') ?: 'Webs a medida, tienda online, mantenimiento web desde 79 €/mes, automatización con n8n y auditoría SEO. Presupuesto sin compromiso en Gijón y remoto.';

        return renderSection(
            'servicesStore',
            $pageTitle,
            $pageDesc,
            200,
            null,
            [
                'settings' => $settings,
                'services' => $settings->services_catalog ?? [],
                'plans' => $settings->pricing_plans ?? [],
                'ogImage' => asset('img/referencia4.jpeg'),
                'schemaJsonLd' => $this->servicesSchema($settings, $pageDesc),
                ...$this->alternates('services.index'),
            ]
        );
    }

    /**
     * Procesa la solicitud o consulta de contratación de un servicio,
     * enviando notificación inmediata al correo de Rogerio y permitiendo contacto por WhatsApp.
     */
    public function submitInquiry(Request $request): RedirectResponse
    {
        // Validación de seguridad Cloudflare Turnstile anti-spam
        if (! $this->turnstilePassed($request)) {
            return back()
                ->withErrors(['security' => __('services.security_error')])
                ->withInput($request->except('cf-turnstile-response'))
                ->withFragment('contacto-servicios');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'service_id' => ['nullable', 'string', 'max:60'],
            'service_name' => ['nullable', 'string', 'max:150'],
            'plan_name' => ['nullable', 'string', 'max:100'],
            'budget' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'website_url' => ['nullable', 'string', 'max:250'], // Para clientes con webs existentes
        ]);

        $settings = ServiceSetting::current();
        $targetEmail = $settings->notification_email ?: 'rogeriolucas14698@gmail.com';

        $inquiryData = array_merge($validated, [
            'notification_email' => $targetEmail,
        ]);

        try {
            Mail::send(new ServiceInquiryMail($inquiryData));
        } catch (\Throwable $e) {
            // Se registra en logs pero no detiene la experiencia del usuario
            report($e);
        }

        return redirect()
            ->route('services.index', ['lang' => app()->getLocale()])
            ->with('service_success', __('services.alert_success_body'))
            ->withFragment('contacto-servicios');
    }

    /**
     * Valida el token de Cloudflare Turnstile para evitar bots y spam.
     */
    protected function turnstilePassed(Request $request): bool
    {
        if (app()->environment('testing')) {
            return true;
        }

        if (app()->isLocal() && blank(config('services.turnstile.secret_key'))) {
            return true;
        }

        $token = $request->string('cf-turnstile-response')->toString();
        if (blank($token)) {
            return false;
        }

        $response = Http::asForm()
            ->timeout(10)
            ->post(config('services.turnstile.verify_url'), [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);

        if (! $response->ok()) {
            return false;
        }

        $result = $response->json();
        $expectedHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        return (bool) data_get($result, 'success')
            && (! $expectedHost || data_get($result, 'hostname') === $expectedHost);
    }

    /**
     * Genera datos estructurados Schema.org para SEO profesional de servicios.
     */
    private function servicesSchema(ServiceSetting $settings, string $description): array
    {
        $profile = config('seo.profile');
        $siteUrl = config('seo.site_url');
        $locale = app()->getLocale();
        $url = localizedRouteUrl('services.index', $locale);

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    '@id' => $siteUrl.'#website',
                    'name' => 'RogerLab',
                    'url' => $siteUrl,
                    'inLanguage' => config('blog.locales'),
                ],
                [
                    '@type' => 'ProfessionalService',
                    '@id' => $siteUrl.'#business',
                    'name' => 'RogerLab',
                    'url' => $url,
                    'image' => asset($profile['image'] ?? 'img/cv-foto.jpeg'),
                    'description' => $description,
                    'telephone' => $profile['telephone'],
                    'email' => $profile['email'],
                    'founder' => ['@type' => 'Person', 'name' => $profile['name'], 'url' => $profile['portfolio']],
                    'address' => [
                        '@type' => 'PostalAddress',
                        'addressLocality' => config('seo.city'),
                        'addressRegion' => config('seo.region'),
                        'addressCountry' => 'ES',
                    ],
                    'areaServed' => [
                        ['@type' => 'City', 'name' => config('seo.city')],
                        ['@type' => 'AdministrativeArea', 'name' => config('seo.region')],
                        ['@type' => 'Country', 'name' => 'España'],
                    ],
                    'availableLanguage' => config('blog.locales'),
                    'sameAs' => [$profile['linkedin'], $profile['github']],
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'hasOfferCatalog' => [
                        '@type' => 'OfferCatalog',
                        'name' => 'RogerLab',
                        'itemListElement' => collect($settings->services_catalog ?? [])->map(fn ($item) => [
                            '@type' => 'Offer',
                            'itemOffered' => [
                                '@type' => 'Service',
                                'name' => $item['title'] ?? '',
                                'description' => $item['short_desc'] ?? '',
                            ],
                        ])->values()->all(),
                    ],
                ],
            ],
        ];
    }

    /**
     * Genera enlaces canónicos y de idiomas alternativos (es, en, pt).
     * El español usa la URL limpia sin ?lang.
     */
    private function alternates(string $route): array
    {
        $links = [];
        foreach (config('blog.locales') as $locale) {
            $links[$locale] = localizedRouteUrl($route, $locale);
        }
        $links['x-default'] = $links['es'];

        return [
            'canonicalUrl' => $links[app()->getLocale()],
            'hreflangLinks' => $links,
        ];
    }
}
