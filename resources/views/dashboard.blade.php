<x-app-layout title="Panel General | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/dashboard-modern.css') }}?v={{ filemtime(public_path('css/dashboard-modern.css')) }}">
    @endpush

    <x-appbar section="Talento Humano" title="Panel General | Revisión de Desempeño" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="dash-v3">
            {{-- FILA 1: HERO CORPORATIVO CON ANILLO DE PROGRESO NATIVO --}}
            <section class="dash-hero" aria-labelledby="dashboard-hero-title">
                <div class="dash-hero-grid">
                    <div class="dash-hero-copy">
                        <div class="dash-hero-meta">
                            <span class="dash-hero-chip">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2" />
                                    <line x1="16" y1="2" x2="16" y2="6" />
                                    <line x1="8" y1="2" x2="8" y2="6" />
                                    <line x1="3" y1="10" x2="21" y2="10" />
                                </svg>
                                <span>{{ $fechaHoy }}</span>
                            </span>

                            <span class="dash-hero-role">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                    <circle cx="12" cy="7" r="4" />
                                </svg>
                                <span>{{ $roleName }}</span>
                            </span>
                        </div>

                        <h1 id="dashboard-hero-title" class="dash-hero-title">
                            {{ $saludo }}, {{ $user->name ?? 'Usuario' }}
                        </h1>

                        <p class="dash-hero-subtitle">{{ $heroSubtitle }}</p>

                        <div class="dash-hero-actions">
                            @if ($heroCta)
                                <a href="{{ $heroCta['url'] }}" class="dash-hero-cta">
                                    <span>{{ $heroCta['label'] }}</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            @endif

                            @if (!empty($heroQuickLinks))
                                <div class="dash-hero-quick">
                                    @foreach ($heroQuickLinks as $link)
                                        <a href="{{ $link['url'] }}" class="dash-hero-quick-link">{{ $link['label'] }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="dash-hero-visual">
                        @if ($heroRing)
                            <div class="dash-ring-card">
                                <div class="progress-ring-wrapper">
                                    <progress
                                        class="progress-ring"
                                        value="{{ $heroRing['pct'] }}"
                                        max="100"
                                        data-target-value="{{ $heroRing['pct'] }}"
                                        style="--value: {{ $heroRing['pct'] }}"
                                        aria-label="{{ $heroRing['eyebrow'] }}"
                                        aria-valuetext="{{ $heroRing['aria'] }}"
                                    ></progress>
                                    <div class="progress-ring-content" aria-hidden="true">
                                        {{ $heroRing['pct'] }}%
                                    </div>
                                </div>

                                <div class="dash-ring-text">
                                    <span class="dash-ring-eyebrow">{{ $heroRing['eyebrow'] }}</span>
                                    <p class="dash-ring-main">{{ $heroRing['main'] }}</p>
                                    <p class="dash-ring-sub">{{ $heroRing['sub'] }}</p>
                                </div>
                            </div>
                        @else
                            <div class="dash-ring-card dash-ring-card--focused">
                                <span class="dash-focus-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                        <polyline points="22 4 12 14.01 9 11.01" />
                                    </svg>
                                </span>
                                <div class="dash-ring-text">
                                    <p class="dash-ring-main">Acceso enfocado</p>
                                    <p class="dash-ring-sub">Solo ves las acciones habilitadas para tu rol. Ningún dato de terceros es visible.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- MODO GESTOR (sin cifras globales, solo tarjetas directas) --}}
            @if ($viewMode === 'gestor')
                <div class="dash-gestor-grid">
                    @foreach ($gestorCards as $card)
                        <a href="{{ $card['url'] }}" class="dash-card-link-wrap">
                            <article class="dash-glass dash-glass--interactive dash-gestor-card">
                                <header class="dash-card-header">
                                    <span class="dash-icon-box dash-icon-box--{{ $card['pill'] }}" aria-hidden="true">
                                        @include('partials.dashboard-icon', ['icon' => $card['icon']])
                                    </span>
                                    <span class="dash-pill dash-pill--{{ $card['pill'] }}">{{ $card['badge'] }}</span>
                                </header>
                                <div class="dash-gestor-body">
                                    <h2 class="dash-gestor-title">{{ $card['title'] }}</h2>
                                    <p class="dash-card-desc">{{ $card['desc'] }}</p>
                                </div>
                                <footer class="dash-card-footer">
                                    <span class="dash-text-cta">{{ $card['cta'] }} <span aria-hidden="true">→</span></span>
                                </footer>
                            </article>
                        </a>
                    @endforeach
                </div>
            @else
                {{-- FILA 2: BENTO ASIMÉTRICO (7 / 5) --}}
                <div class="dash-bento-main">
                    {{-- PANEL PRINCIPAL IZQUIERDO --}}
                    <article class="dash-glass dash-panel-primary">
                        @if ($mainPanel['type'] === 'pipeline')
                            @php
                                $pipelineTotal = max(1, collect($mainPanel['stages'])->sum('count'));
                            @endphp
                            <header class="dash-panel-header">
                                <div>
                                    <h2 class="dash-panel-title">{{ $mainPanel['title'] }}</h2>
                                    <p class="dash-panel-sub">{{ $mainPanel['sub'] }}</p>
                                </div>
                                <a href="{{ $mainPanel['allUrl'] }}" class="dash-inline-link">
                                    {{ $mainPanel['allLabel'] }} <span aria-hidden="true">→</span>
                                </a>
                            </header>

                            <div class="dash-stage-grid">
                                @foreach ($mainPanel['stages'] as $stage)
                                    <a
                                        href="{{ $stage['url'] }}"
                                        class="dash-stage-card @if ($stage['highlight']) dash-stage-card--active @endif"
                                        aria-label="{{ $stage['label'] }}: {{ $stage['count'] }}. Abrir bandeja filtrada"
                                    >
                                        <span class="dash-stage-label">{{ $stage['label'] }}</span>
                                        <span class="dash-stage-count">{{ $stage['count'] }}</span>
                                        <span class="dash-stage-action">Abrir <span aria-hidden="true">→</span></span>
                                    </a>
                                @endforeach
                            </div>

                            <div class="dash-pipeline-footer">
                                <div class="dash-segmented-bar" aria-hidden="true">
                                    @foreach ($mainPanel['stages'] as $stage)
                                        @if ($stage['count'] > 0)
                                            <span
                                                class="dash-segmented-item"
                                                style="flex-grow: {{ $stage['count'] }}; background: {{ $stage['color'] }};"
                                            ></span>
                                        @endif
                                    @endforeach
                                </div>

                                @if ($mainPanel['banner'])
                                    <div class="dash-otrosi-banner">
                                        <div class="dash-otrosi-copy">
                                            <span class="dash-otrosi-count">{{ $mainPanel['banner']['count'] }}</span>
                                            <span>{{ $mainPanel['banner']['text'] }}</span>
                                        </div>
                                        <a href="{{ $mainPanel['banner']['url'] }}" class="dash-inline-link">
                                            {{ $mainPanel['banner']['btn'] }} <span aria-hidden="true">→</span>
                                        </a>
                                    </div>
                                @endif
                            </div>

                        @elseif ($mainPanel['type'] === 'sparkline')
                            @php
                                $maxBar = max(1, collect($mainPanel['bars'])->max('value'));
                            @endphp
                            <header class="dash-panel-header">
                                <div>
                                    <h2 class="dash-panel-title">{{ $mainPanel['title'] }}</h2>
                                    <p class="dash-panel-sub">{{ $mainPanel['sub'] }}</p>
                                </div>
                            </header>

                            <div class="dash-spark-chart" role="img" aria-label="Actividad de los últimos 6 meses">
                                @foreach ($mainPanel['bars'] as $bar)
                                    @php
                                        $heightPct = $bar['value'] > 0 ? max(16, (int) round(($bar['value'] / $maxBar) * 100)) : 6;
                                    @endphp
                                    <div class="dash-spark-col">
                                        <span class="dash-spark-val">{{ $bar['value'] }}</span>
                                        <div class="dash-spark-track">
                                            <span
                                                class="dash-spark-bar @if ($bar['current']) dash-spark-bar--current @endif @if ($bar['value'] === 0) dash-spark-bar--empty @endif"
                                                style="block-size: {{ $heightPct }}%;"
                                            ></span>
                                        </div>
                                        <span class="dash-spark-label">{{ $bar['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <footer class="dash-pill-row">
                                @foreach ($mainPanel['pills'] as $pill)
                                    <span class="dash-pill dash-pill--{{ $pill['tone'] }}">
                                        {{ $pill['label'] }}: {{ $pill['value'] }}
                                    </span>
                                @endforeach
                            </footer>

                        @elseif ($mainPanel['type'] === 'executive')
                            <header class="dash-panel-header">
                                <div>
                                    <h2 class="dash-panel-title">{{ $mainPanel['title'] }}</h2>
                                    <p class="dash-panel-sub">{{ $mainPanel['sub'] }}</p>
                                </div>
                            </header>

                            <div class="dash-exec-grid">
                                <div class="dash-exec-tile">
                                    <span class="dash-exec-label">Tasa «Sí cumple»</span>
                                    <span class="dash-exec-value dash-exec-value--emerald">{{ $mainPanel['approvalPct'] }}%</span>
                                    <span class="dash-exec-sub">{{ $mainPanel['siCumple'] }} aprobadas</span>
                                </div>
                                <div class="dash-exec-tile">
                                    <span class="dash-exec-label">No cumple</span>
                                    <span class="dash-exec-value dash-exec-value--amber">{{ $mainPanel['noCumple'] }}</span>
                                    <span class="dash-exec-sub">En el mes actual</span>
                                </div>
                                <div class="dash-exec-tile">
                                    <span class="dash-exec-label">Tiempo promedio</span>
                                    <span class="dash-exec-value">{{ $mainPanel['avgDays'] }}</span>
                                    <span class="dash-exec-sub">Creación → Decisión</span>
                                </div>
                            </div>

                            <div class="dash-exec-bar-wrap">
                                <div class="dash-segmented-bar" aria-hidden="true">
                                    @if ($mainPanel['siCumple'] + $mainPanel['noCumple'] > 0)
                                        @if ($mainPanel['siCumple'] > 0)
                                            <span class="dash-segmented-item" style="flex-grow: {{ $mainPanel['siCumple'] }}; background: #175229;"></span>
                                        @endif
                                        @if ($mainPanel['noCumple'] > 0)
                                            <span class="dash-segmented-item" style="flex-grow: {{ $mainPanel['noCumple'] }}; background: #f59e0b;"></span>
                                        @endif
                                    @endif
                                </div>
                                <div class="dash-exec-legend">
                                    <span>Sí cumple ({{ $mainPanel['siCumple'] }})</span>
                                    <span>No cumple ({{ $mainPanel['noCumple'] }})</span>
                                </div>
                            </div>
                        @endif
                    </article>

                    {{-- PANEL DERECHO: PRIORIDADES DE HOY --}}
                    <article class="dash-glass dash-panel-side">
                        <header class="dash-panel-header">
                            <div>
                                <h2 class="dash-panel-title">{{ $priorityTitle }}</h2>
                                <p class="dash-panel-sub">{{ $prioritySub }}</p>
                            </div>
                            <span class="dash-pill dash-pill--emerald">{{ count($priorities) }}</span>
                        </header>

                        @if (empty($priorities))
                            <div class="dash-empty-box">
                                <span class="dash-empty-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                        <polyline points="22 4 12 14.01 9 11.01" />
                                    </svg>
                                </span>
                                <p class="dash-empty-title">Todo al día</p>
                                <p class="dash-empty-sub">No tienes alertas ni pendientes urgentes en este momento.</p>
                            </div>
                        @else
                            <ul class="dash-priority-list">
                                @foreach ($priorities as $item)
                                    <li class="dash-priority-item">
                                        <div class="dash-priority-main">
                                            <span class="dash-dot dash-dot--{{ $item['dot'] }}" aria-hidden="true"></span>
                                            <div class="dash-priority-copy">
                                                <div class="dash-priority-top">
                                                    <span class="dash-priority-title">{{ $item['title'] }}</span>
                                                    <span class="dash-pill dash-pill--{{ $item['pill'] }}">{{ $item['tag'] }}</span>
                                                </div>
                                                <p class="dash-priority-meta">{{ $item['meta'] }}</p>
                                            </div>
                                        </div>
                                        <a
                                            href="{{ $item['url'] }}"
                                            class="dash-priority-btn"
                                            aria-label="{{ $item['btnAria'] ?? ($item['btn'] . ' ' . $item['title']) }}"
                                        >{{ $item['btn'] }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                </div>

                {{-- FILA 3: TARJETAS COMPACTAS POR ROL --}}
                @if (!empty($bottomCards))
                    <div class="dash-bottom-grid dash-bottom-grid--{{ count($bottomCards) }}">
                        @foreach ($bottomCards as $card)
                            @if ($card['type'] === 'segmented')
                                <article class="dash-glass dash-glass--interactive dash-bottom-card">
                                    <header class="dash-card-header">
                                        <div>
                                            <h2 class="dash-card-title">{{ $card['title'] }}</h2>
                                            <p class="dash-card-sub">{{ $card['sub'] }}</p>
                                        </div>
                                        <span class="dash-pill dash-pill--{{ $card['pill'] }}">{{ $card['badge'] }}</span>
                                    </header>

                                    <div class="dash-bottom-content">
                                        <div class="dash-segmented-bar dash-segmented-bar--lg" aria-hidden="true">
                                            @foreach ($card['segments'] as $seg)
                                                @if ($seg['value'] > 0)
                                                    <span class="dash-segmented-item" style="flex-grow: {{ $seg['value'] }}; background: {{ $seg['color'] }};"></span>
                                                @endif
                                            @endforeach
                                        </div>

                                        <ul class="dash-seg-legend">
                                            @foreach ($card['segments'] as $seg)
                                                <li class="dash-seg-item">
                                                    <span class="dash-seg-label">
                                                        <span class="dash-seg-dot" style="background: {{ $seg['color'] }};" aria-hidden="true"></span>
                                                        {{ $seg['label'] }}
                                                    </span>
                                                    <span class="dash-seg-value">{{ $seg['value'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>

                                    <footer class="dash-card-footer">
                                        <a href="{{ $card['url'] }}" class="dash-inline-link">
                                            {{ $card['cta'] }} <span aria-hidden="true">→</span>
                                        </a>
                                    </footer>
                                </article>

                            @elseif ($card['type'] === 'metrics')
                                <article class="dash-glass dash-glass--interactive dash-bottom-card">
                                    <header class="dash-card-header">
                                        <div>
                                            <h2 class="dash-card-title">{{ $card['title'] }}</h2>
                                            <p class="dash-card-sub">{{ $card['sub'] }}</p>
                                        </div>
                                        <span class="dash-pill dash-pill--{{ $card['pill'] }}">{{ $card['badge'] }}</span>
                                    </header>

                                    <div class="dash-metrics-grid">
                                        @foreach ($card['items'] as $metric)
                                            <div class="dash-metric-tile">
                                                <span class="dash-metric-label">{{ $metric['label'] }}</span>
                                                <span class="dash-metric-value">{{ $metric['value'] }}</span>
                                                <span class="dash-metric-note">{{ $metric['note'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>

                                    <footer class="dash-card-footer">
                                        <a href="{{ $card['url'] }}" class="dash-inline-link">
                                            {{ $card['cta'] }} <span aria-hidden="true">→</span>
                                        </a>
                                    </footer>
                                </article>

                            @elseif ($card['type'] === 'wellness')
                                <article class="dash-glass dash-glass--interactive dash-bottom-card">
                                    <header class="dash-card-header">
                                        <div>
                                            <h2 class="dash-card-title">{{ $card['title'] }}</h2>
                                            <p class="dash-card-sub">{{ $card['sub'] }}</p>
                                        </div>
                                        <span class="dash-pill dash-pill--{{ $card['pill'] }}">{{ $card['badge'] }}</span>
                                    </header>

                                    <div class="dash-wellness-body">
                                        <div>
                                            <p class="dash-wellness-big">{{ $card['big'] }}</p>
                                            <p class="dash-wellness-label">{{ $card['bigLabel'] }}</p>
                                        </div>
                                        <div class="dash-pill-row">
                                            <span class="dash-pill dash-pill--emerald">{{ $card['chip1'] }}</span>
                                            <span class="dash-pill dash-pill--sky">{{ $card['chip2'] }}</span>
                                        </div>
                                    </div>

                                    <footer class="dash-card-footer">
                                        <a href="{{ $card['url'] }}" class="dash-inline-link">
                                            {{ $card['cta'] }} <span aria-hidden="true">→</span>
                                        </a>
                                    </footer>
                                </article>

                            @elseif ($card['type'] === 'action')
                                <a href="{{ $card['url'] }}" class="dash-card-link-wrap">
                                    <article class="dash-glass dash-glass--interactive dash-action-card">
                                        <header class="dash-action-head">
                                            <span class="dash-icon-box dash-icon-box--emerald" aria-hidden="true">
                                                @include('partials.dashboard-icon', ['icon' => $card['icon']])
                                            </span>
                                            <h2 class="dash-card-title">{{ $card['title'] }}</h2>
                                        </header>
                                        <p class="dash-card-desc">{{ $card['desc'] }}</p>
                                        <footer class="dash-card-footer">
                                            <span class="dash-text-cta">{{ $card['cta'] }} <span aria-hidden="true">→</span></span>
                                        </footer>
                                    </article>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    </div>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/dashboard-modern.js') }}?v={{ filemtime(public_path('js/dashboard-modern.js')) }}" defer></script>
    @endpush
</x-app-layout>
