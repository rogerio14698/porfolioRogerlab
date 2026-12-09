<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Project;
use App\Models\ServiceSetting;
use App\Models\SiteProfile;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class SitemapController extends Controller
{
    public function index()
    {
        $locales = config('blog.locales');
        $profileModified = SiteProfile::current()->updated_at;
        $servicesModified = ServiceSetting::current()->updated_at;
        $projectsModified = $this->latest(Project::published()->max('updated_at'));
        $blogModified = $this->latest(Blog::published()->max('updated_at'));
        $landingModified = collect([$servicesModified, $projectsModified])->filter()->max();

        // Solo se declara lastmod donde existe una fecha real de edición.
        $urls = [];
        foreach ($locales as $locale) {
            $urls[] = $this->entry(localizedRouteUrl('welcome', $locale), $landingModified);
            $urls[] = $this->entry(localizedRouteUrl('services.index', $locale), $servicesModified);
        }

        foreach (['mi-periodo-practicas', 'contact', 'privacy-policy', 'terms-of-service', 'cookies-privacy'] as $route) {
            $urls[] = $this->entry(route($route));
        }

        foreach ($locales as $locale) {
            $urls[] = $this->entry(route('home', ['lang' => $locale]), $profileModified);
            $urls[] = $this->entry(route('about', ['lang' => $locale]), $profileModified);
            $urls[] = $this->entry(route('projects', ['lang' => $locale]), $projectsModified);
            $urls[] = $this->entry(route('blog', ['lang' => $locale]), $blogModified);
        }

        foreach (Project::published()->select(['slug', 'translations', 'updated_at'])->cursor() as $project) {
            foreach ($locales as $locale) {
                if ($locale !== 'es' && empty($project->translations[$locale]['title'])) {
                    continue;
                }
                $urls[] = $this->entry(route('projects.show', ['project' => $project->slug, 'lang' => $locale]), $project->updated_at);
            }
        }

        foreach (Blog::published()->select(['link', 'translations', 'updated_at'])->cursor() as $blog) {
            foreach ($locales as $locale) {
                if ($locale !== 'es' && empty($blog->translations[$locale]['title'])) {
                    continue;
                }
                $urls[] = $this->entry(route('blog.show', ['blog' => $blog->link, 'lang' => $locale]), $blog->updated_at);
            }
        }

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    private function entry(string $loc, ?CarbonInterface $lastmod = null): array
    {
        return ['loc' => $loc, 'lastmod' => $lastmod?->toAtomString()];
    }

    private function latest(?string $date): ?CarbonInterface
    {
        return $date ? Carbon::parse($date) : null;
    }
}
