<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PLACEHOLDER_WHATSAPP = '+34600000000';

    private const PROFESSIONAL_PHONE = '+34629948107';

    /**
     * Sustituye los textos SEO sembrados por otros orientados a búsquedas de cliente.
     * Solo toca los campos que siguen con el valor original, para no pisar ediciones hechas desde /admin.
     */
    public function up(): void
    {
        $row = DB::table('service_settings')->where('id', 1)->first();
        if (! $row) {
            return;
        }

        $translations = json_decode($row->translations, true) ?: [];
        foreach ($this->copy() as $locale => $fields) {
            foreach ($fields as $field => [$original, $replacement]) {
                if (($translations[$locale][$field] ?? null) === $original) {
                    $translations[$locale][$field] = $replacement;
                }
            }
        }

        DB::table('service_settings')->where('id', 1)->update([
            'translations' => json_encode($translations),
            'whatsapp_number' => $row->whatsapp_number === self::PLACEHOLDER_WHATSAPP
                ? self::PROFESSIONAL_PHONE
                : $row->whatsapp_number,
        ]);
    }

    public function down(): void
    {
        // Los textos anteriores eran valores sembrados; no se restauran.
    }

    /**
     * @return array<string, array<string, array{0: string, 1: string}>>
     */
    private function copy(): array
    {
        return [
            'es' => [
                'hero_eyebrow' => ['ROGERLAB • ESTUDIO DE INGENIERÍA & DESARROLLO WEB', 'ROGERLAB • DESARROLLO WEB EN GIJÓN Y REMOTO'],
                'hero_title' => ['Soluciones Web Exclusivas & Mantenimiento Especializado', 'Servicios de desarrollo y mantenimiento web para pymes y autónomos'],
                'hero_subtitle' => [
                    'Diseño y desarrollo de sitios web de alto rendimiento, optimización técnica, automatizaciones inteligentes con n8n y soporte continuo para negocios y profesionales exigentes.',
                    'Creo webs a medida, tiendas online y automatizaciones, y me encargo del mantenimiento de la tuya si ya tienes una. Trato directo, presupuesto claro y sin permanencia.',
                ],
                'seo_title' => ['Servicios Freelance de Desarrollo Web y Mantenimiento | RogerLab', 'Desarrollo y mantenimiento web en Gijón | RogerLab'],
                'seo_description' => [
                    'Contrata servicios profesionales de desarrollo web a medida con Laravel, mantenimiento de páginas existentes, automatización con n8n y e-commerce de alto nivel en Gijón y remoto.',
                    'Webs a medida, tienda online, mantenimiento web desde 79 €/mes, automatización con n8n y auditoría SEO. Presupuesto sin compromiso en Gijón y remoto.',
                ],
            ],
            'en' => [
                'hero_eyebrow' => ['ROGERLAB • WEB ENGINEERING & CRAFT DEVELOPMENT', 'ROGERLAB • WEB DEVELOPMENT IN GIJÓN & REMOTE'],
                'hero_title' => ['Bespoke Web Solutions & Dedicated Maintenance', 'Web development and maintenance services for small businesses and freelancers'],
                'hero_subtitle' => [
                    'High-performance web design and engineering, technical optimization, intelligent workflows with n8n, and ongoing support for ambitious businesses.',
                    'I build custom websites, online shops and automations, and look after your existing site. Direct contact, clear quotes and no lock-in.',
                ],
                'seo_title' => ['Freelance Web Development & Maintenance Services | RogerLab', 'Web development and maintenance in Gijón | RogerLab'],
                'seo_description' => [
                    'Hire bespoke web development, maintenance for existing sites, n8n automations, and custom e-commerce by a dedicated full-stack engineer.',
                    'Custom websites, online shops, website maintenance from €79/month, n8n automation and SEO audits. No-obligation quote in Gijón and remote.',
                ],
            ],
            'pt' => [
                'hero_eyebrow' => ['ROGERLAB • ENGENHARIA & DESENVOLVIMENTO WEB', 'ROGERLAB • DESENVOLVIMENTO WEB EM GIJÓN E REMOTO'],
                'hero_title' => ['Soluções Web Exclusivas & Manutenção Dedicada', 'Serviços de desenvolvimento e manutenção web para pequenas empresas e autónomos'],
                'hero_subtitle' => [
                    'Desenvolvimento de sites de alta performance, otimização técnica, automações com n8n e suporte contínuo para negócios exigentes.',
                    'Crio sites sob medida, lojas online e automações, e cuido do seu site se já tiver um. Contacto direto, orçamento claro e sem fidelização.',
                ],
                'seo_title' => ['Serviços Freelance de Desenvolvimento Web e Manutenção | RogerLab', 'Desenvolvimento e manutenção web em Gijón | RogerLab'],
                'seo_description' => [
                    'Contrate desenvolvimento web sob medida com Laravel, manutenção de sites, automações n8n e e-commerce avançado.',
                    'Sites sob medida, loja online, manutenção web desde 79 €/mês, automação com n8n e auditoria SEO. Orçamento sem compromisso em Gijón e remoto.',
                ],
            ],
        ];
    }
};
