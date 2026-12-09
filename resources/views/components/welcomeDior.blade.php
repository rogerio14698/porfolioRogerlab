{{-- 
    Vista: components/welcomeDior.blade.php
    Descripción: Landing dividida estilo Dior (Split-Screen High-End)
    Combina las dos imágenes exclusivas (imgPortfolio y imgFreelance) con hover orgánico interactivo,
    tipografía editorial de lujo y llamadas a la acción claras para guiar al usuario
    entre el Portfolio y el Estudio de Servicios Freelance.
--}}
<section class="dior-split-portal" id="diorPortal" aria-label="Portal de entrada RogerLab">
    {{-- Barra superior flotante minimalista --}}
    <header class="dior-topbar">
        <a href="{{ localizedRouteUrl('welcome', app()->getLocale()) }}" class="dior-brand" aria-label="{{ __('services.portal_brand') }}">
            {{ __('services.portal_brand') }}
        </a>
        <div class="dior-topbar-actions">
            @include('components.secltLanguage')
            <a href="{{ route('contact', ['lang' => app()->getLocale()]) }}" class="dior-pill-link">{{ __('services.contact') }}</a>
        </div>
    </header>

    {{-- Contenedor dividido 50/50 con expansión al cursor --}}
    <div class="dior-split-container">
        {{-- Lado 1: Portfolio (imgPortfolio.jpg) --}}
        <article class="dior-split-panel dior-panel-portfolio" id="panelPortfolio" tabindex="0" role="region" aria-label="{{ __('services.portfolio_title') }}">
            <div class="dior-bg-wrapper">
                <img src="{{ asset('img/imgPortfolio.jpg') }}" alt="RogerLab Portfolio" class="dior-bg-image" loading="eager" />
                <div class="dior-overlay"></div>
            </div>

            <div class="dior-content-box">
                <span class="dior-kicker">{{ __('services.portfolio_kicker') }}</span>
                <p class="dior-title">{{ __('services.portfolio_title') }}</p>
                <p class="dior-description">
                    {{ __('services.portfolio_desc') }}
                </p>
                <div class="dior-btn-wrapper">
                    <a href="{{ route('home', ['lang' => app()->getLocale()]) }}" class="dior-btn dior-btn-primary">
                        <span>{{ __('services.portfolio_cta') }}</span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </article>

        {{-- Divisor central con insignia monograma --}}
        <div class="dior-divider" aria-hidden="true">
            <span class="dior-monogram">R_L</span>
        </div>

        {{-- Lado 2: Estudio Freelance y Servicios DAW (imgFreelance.jpg) --}}
        <article class="dior-split-panel dior-panel-freelance" id="panelFreelance" tabindex="0" role="region" aria-label="{{ __('services.services_title') }}">
            <div class="dior-bg-wrapper">
                <img src="{{ asset('img/imgFreelance.jpg') }}" alt="RogerLab Freelance Services" class="dior-bg-image" loading="eager" />
                <div class="dior-overlay"></div>
            </div>

            <div class="dior-content-box">
                <span class="dior-kicker">{{ __('services.services_kicker') }}</span>
                <p class="dior-title">{{ __('services.services_title') }}</p>
                <p class="dior-description">
                    {{ __('services.services_desc') }}
                </p>
                <div class="dior-btn-wrapper">
                    <a href="{{ localizedRouteUrl('services.index', app()->getLocale()) }}" class="dior-btn dior-btn-gold">
                        <span>{{ __('services.services_cta') }}</span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </article>
    </div>

    {{-- Pie minimalista de la landing con señal para bajar al contenido comercial --}}
    <footer class="dior-bottom-footer">
        <p>{{ __('services.portal_footer') }}</p>
        <a class="dior-scroll-cue" href="#commercial-landing">{{ __('services.landing_scroll') }} <span aria-hidden="true">↓</span></a>
    </footer>
</section>

{{-- Contenido comercial indexable: H1 único, propuesta de valor, servicios, proceso y pruebas reales --}}
@php
    $locale = app()->getLocale();
    $seoProfile = config('seo.profile');
    $featuredProjects = $featuredProjects ?? collect();
@endphp
<section class="commercial-landing" id="commercial-landing" aria-labelledby="commercial-landing-title">
    <div class="commercial-landing-inner">
        <header class="commercial-landing-hero">
            <h1 id="commercial-landing-title">{{ __('services.landing_h1') }}</h1>
            <p>{{ __('services.landing_intro') }}</p>
            <div class="commercial-landing-actions">
                <a href="{{ localizedRouteUrl('services.index', $locale) }}#contacto-servicios" class="landing-btn landing-btn-primary">{{ __('services.landing_cta') }}</a>
                <a href="{{ localizedRouteUrl('services.index', $locale) }}" class="landing-btn landing-btn-outline">{{ __('services.landing_cta_secondary') }}</a>
            </div>
        </header>

        <section aria-labelledby="commercial-landing-services">
            <h2 id="commercial-landing-services">{{ __('services.landing_services_title') }}</h2>
            <div class="commercial-landing-grid">
                @foreach (__('services.landing_items') as $item)
                    <article>
                        <h3>{{ $item['title'] }}</h3>
                        <p>{{ $item['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="commercial-landing-process">
            <h2 id="commercial-landing-process">{{ __('services.landing_process_title') }}</h2>
            <ol class="commercial-landing-grid commercial-landing-steps">
                @foreach (__('services.landing_steps') as $step)
                    <li>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <section aria-labelledby="commercial-landing-proof">
            <h2 id="commercial-landing-proof">{{ __('services.landing_proof_title') }}</h2>
            <p>{{ __('services.landing_proof_text') }}</p>
            @if ($featuredProjects->isNotEmpty())
                <ul class="commercial-landing-projects">
                    @foreach ($featuredProjects as $project)
                        <li>
                            <a href="{{ route('projects.show', ['project' => $project->slug, 'lang' => $locale]) }}">{{ $project->localized('title') }}</a>
                            @if ($project->localized('summary') !== '')
                                <span>{{ \Illuminate\Support\Str::limit($project->localized('summary'), 140) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <p>
                <a href="{{ route('projects', ['lang' => $locale]) }}">{{ __('services.landing_projects_link') }}</a>
                ·
                <a href="{{ route('blog', ['lang' => $locale]) }}">{{ __('services.landing_blog_link') }}</a>
            </p>
            <p>{{ __('services.landing_blog_text') }}</p>
        </section>

        <p class="commercial-landing-contact">
            {{ __('services.landing_contact', ['email' => $seoProfile['email'], 'phone' => $seoProfile['telephone']]) }}
        </p>
    </div>
</section>
