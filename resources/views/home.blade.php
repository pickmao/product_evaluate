<x-app-layout>
@section('title', '首页')

@section('content')
@php
    $stats = $dashboardStats ?? [];
    $latestPeriod = $stats['latest_period'] ?? null;

    $summaryCards = [
        ['label' => '分厂数量', 'value' => $stats['plants'] ?? 0, 'icon' => 'bi-buildings', 'tone' => 'sand'],
        ['label' => '客户数量', 'value' => $stats['projects'] ?? 0, 'icon' => 'bi-people', 'tone' => 'teal'],
        ['label' => '基础记录', 'value' => $stats['records'] ?? 0, 'icon' => 'bi-database-check', 'tone' => 'amber'],
        ['label' => '覆盖年份', 'value' => $stats['active_years'] ?? 0, 'icon' => 'bi-calendar3', 'tone' => 'ink'],
    ];

    $coreModules = [
        [
            'eyebrow' => '基础底座',
            'title' => '基础数据',
            'description' => '录入、导入与维护每月评分底表，是整个系统的源头数据面板。',
            'icon' => 'bi-database-gear',
            'route' => route('data.index'),
            'action' => '进入基础数据',
            'tone' => 'sand',
        ],
        [
            'eyebrow' => '经营复盘',
            'title' => '评级结果汇总',
            'description' => '按分厂和客户查看全年评分分布、平均等级与汇总结果。',
            'icon' => 'bi-kanban',
            'route' => route('data.stat'),
            'action' => '查看汇总结果',
            'tone' => 'teal',
        ],
    ];

    $analysisModules = [
        [
            'title' => '同一客户不同分厂评级对比',
            'description' => '横向比较同一客户在不同分厂的评级变化。',
            'icon' => 'bi-bar-chart-line',
            'route' => route('charts.index'),
            'tone' => 'teal',
        ],
        [
            'title' => '同一分厂不同客户评级对比',
            'description' => '观察单个分厂下客户评级的结构和波动。',
            'icon' => 'bi-bar-chart-steps',
            'route' => route('charts.index2'),
            'tone' => 'amber',
        ],
        [
            'title' => '同一分厂不同客户偏离分析',
            'description' => '从偏离值和产值趋势识别分厂内部客户差异。',
            'icon' => 'bi-graph-up-arrow',
            'route' => route('charts.deviation.by-plant'),
            'tone' => 'sand',
        ],
        [
            'title' => '同一客户不同分厂偏离分析',
            'description' => '查看客户在不同分厂之间的偏离值表现差异。',
            'icon' => 'bi-bezier2',
            'route' => route('charts.deviation.by-project'),
            'tone' => 'ink',
        ],
    ];

    $riskModules = [
        [
            'title' => '4次及以上 A 级客户',
            'description' => '快速锁定长期稳定高评级客户，用于复盘和优秀案例沉淀。',
            'icon' => 'bi-stars',
            'route' => route('data.a'),
            'tone' => 'teal',
        ],
        [
            'title' => 'D 级客户汇总',
            'description' => '聚焦低评级客户，作为风险排查和专项跟进的起点。',
            'icon' => 'bi-exclamation-triangle',
            'route' => route('data.d'),
            'tone' => 'amber',
        ],
    ];
@endphp

<div class="dashboard-shell">
    <section class="hero-panel">
        <div class="hero-copy">
            <div class="eyebrow-pill">运营总览</div>
            <h1 class="hero-title">财务评分驾驶舱</h1>
            <p class="hero-text">
                把基础数据、评级分析、偏离趋势和客户风险放到一个入口里，进入系统后第一眼就能知道该看什么。
            </p>

            <div class="hero-actions">
                <a href="{{ route('data.index') }}" class="hero-btn hero-btn-primary" target="_blank">
                    <i class="bi bi-arrow-up-right-circle"></i>
                    打开基础数据
                </a>
                <a href="{{ route('data.stat') }}" class="hero-btn hero-btn-secondary" target="_blank">
                    <i class="bi bi-grid-1x2"></i>
                    查看评级汇总
                </a>
            </div>

            <div class="hero-meta">
                <span><i class="bi bi-clock-history"></i> 最新期间：{{ $latestPeriod ?: '暂无数据' }}</span>
                <span><i class="bi bi-folder-check"></i> 当前已恢复业务数据，可直接继续录入和分析</span>
            </div>
        </div>

        <div class="hero-rail">
            @foreach($summaryCards as $card)
                <article class="summary-card tone-{{ $card['tone'] }}">
                    <div class="summary-icon">
                        <i class="bi {{ $card['icon'] }}"></i>
                    </div>
                    <div class="summary-label">{{ $card['label'] }}</div>
                    <div class="summary-value">{{ $card['value'] }}</div>
                </article>
            @endforeach
        </div>
    </section>

    @if(($stats['records'] ?? 0) === 0)
        <section class="empty-banner">
            <i class="bi bi-info-circle"></i>
            当前库里还没有基础记录，建议先进入“基础数据”导入或录入当月数据。
        </section>
    @endif

    @php
        $guaranteeCounts = $guaranteeReminderCounts ?? ['due_soon' => 0, 'overdue' => 0];
        $guaranteeTotal = $guaranteeCounts['due_soon'] + $guaranteeCounts['overdue'];
    @endphp
    <section class="guarantee-alert {{ $guaranteeCounts['overdue'] > 0 ? 'has-overdue' : '' }}">
        <div class="guarantee-alert-icon">
            <i class="bi {{ $guaranteeTotal > 0 ? 'bi-bell-fill' : 'bi-bell' }}"></i>
        </div>
        <div class="guarantee-alert-copy">
            <div class="section-kicker">Guarantee Watch</div>
            <h2>履约保证金回收提醒</h2>
            @if($guaranteeTotal > 0)
                <p>即将到期 <strong>{{ $guaranteeCounts['due_soon'] }}</strong> 条，已逾期未收 <strong>{{ $guaranteeCounts['overdue'] }}</strong> 条。</p>
            @else
                <p>当前没有即将到期或已经逾期未收的履约保证金。</p>
            @endif
        </div>
        <div class="guarantee-alert-actions">
            <a href="{{ route('guarantees.reminders') }}" class="hero-btn hero-btn-primary">查看详情 <i class="bi bi-arrow-right"></i></a>
            <a href="{{ route('guarantees.summary') }}" class="guarantee-summary-link">超期回收汇总</a>
        </div>
    </section>

    <section class="dashboard-section">
        <div class="section-head">
            <div>
                <div class="section-kicker">Core</div>
                <h2>核心工作台</h2>
            </div>
            <p>高频入口放在第一屏，录数、查汇总、看结构不用来回找菜单。</p>
        </div>

        <div class="core-grid">
            @foreach($coreModules as $module)
                <article class="feature-card tone-{{ $module['tone'] }}">
                    <div class="feature-head">
                        <span class="feature-eyebrow">{{ $module['eyebrow'] }}</span>
                        <span class="feature-icon"><i class="bi {{ $module['icon'] }}"></i></span>
                    </div>
                    <h3>{{ $module['title'] }}</h3>
                    <p>{{ $module['description'] }}</p>
                    <a href="{{ $module['route'] }}" class="feature-link" target="_blank">
                        {{ $module['action'] }}
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </article>
            @endforeach
        </div>
    </section>

    <section class="dashboard-section">
        <div class="section-head">
            <div>
                <div class="section-kicker">Analysis</div>
                <h2>对比分析</h2>
            </div>
            <p>把评级对比和偏离分析拆开排布，页面节奏更清晰，选择路径也更直观。</p>
        </div>

        <div class="analysis-grid">
            @foreach($analysisModules as $module)
                <article class="analysis-card tone-{{ $module['tone'] }}">
                    <div class="analysis-badge">
                        <i class="bi {{ $module['icon'] }}"></i>
                    </div>
                    <h3>{{ $module['title'] }}</h3>
                    <p>{{ $module['description'] }}</p>
                    <a href="{{ $module['route'] }}" target="_blank">
                        进入分析
                        <i class="bi bi-arrow-up-right"></i>
                    </a>
                </article>
            @endforeach
        </div>
    </section>

    <section class="dashboard-section risk-section">
        <div class="section-head">
            <div>
                <div class="section-kicker">Watchlist</div>
                <h2>风险与亮点</h2>
            </div>
            <p>一边看优秀客户沉淀，一边追踪低评级客户，把首页变成日常复盘起点。</p>
        </div>

        <div class="risk-grid">
            @foreach($riskModules as $module)
                <article class="risk-card tone-{{ $module['tone'] }}">
                    <div class="risk-icon"><i class="bi {{ $module['icon'] }}"></i></div>
                    <div class="risk-body">
                        <h3>{{ $module['title'] }}</h3>
                        <p>{{ $module['description'] }}</p>
                    </div>
                    <a href="{{ $module['route'] }}" class="risk-link" target="_blank">立即查看</a>
                </article>
            @endforeach
        </div>
    </section>
</div>

@push('styles')
    <style>
        :root {
            --dash-bg: #f3efe6;
            --dash-surface: #fffdf8;
            --dash-ink: #1d2a2f;
            --dash-muted: #6e7572;
            --dash-line: rgba(29, 42, 47, 0.08);
            --dash-sand: #d9b67a;
            --dash-sand-deep: #9a6f28;
            --dash-teal: #136f63;
            --dash-amber: #c7782d;
            --dash-ink-deep: #243746;
        }

        .dashboard-shell {
            display: grid;
            gap: 1.75rem;
            color: var(--dash-ink);
        }

        .guarantee-alert {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 1rem;
            align-items: center;
            padding: 1.25rem 1.4rem;
            border: 1px solid rgba(199, 120, 45, 0.24);
            border-radius: 22px;
            background: linear-gradient(135deg, #fff9ed 0%, #fffdf8 72%);
            box-shadow: 0 12px 30px rgba(154, 111, 40, 0.08);
        }

        .guarantee-alert.has-overdue {
            border-color: rgba(163, 59, 50, 0.28);
            background: linear-gradient(135deg, #fff1ef 0%, #fffdf8 72%);
        }

        .guarantee-alert-icon {
            display: grid;
            width: 3.2rem;
            height: 3.2rem;
            place-items: center;
            border-radius: 16px;
            color: #fff;
            background: var(--dash-amber);
            font-size: 1.3rem;
        }

        .has-overdue .guarantee-alert-icon { background: #a33b32; }
        .guarantee-alert-copy h2 { margin: .18rem 0; color: var(--dash-ink); font-size: 1.2rem; font-weight: 800; }
        .guarantee-alert-copy p { margin: 0; color: var(--dash-muted); }
        .guarantee-alert-actions { display: flex; align-items: center; gap: .9rem; }
        .guarantee-summary-link { color: var(--dash-ink-deep); font-size: .86rem; font-weight: 700; text-decoration: none; }

        .hero-panel {
            position: relative;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1.4fr .9fr;
            gap: 1.25rem;
            padding: 2rem;
            border-radius: 28px;
            background:
                radial-gradient(circle at top right, rgba(19, 111, 99, 0.16), transparent 28%),
                radial-gradient(circle at left bottom, rgba(199, 120, 45, 0.16), transparent 26%),
                linear-gradient(135deg, #fffaf0 0%, #f7f4ed 44%, #f1ece2 100%);
            border: 1px solid rgba(19, 111, 99, 0.08);
            box-shadow: 0 24px 50px rgba(36, 55, 70, 0.10);
            animation: rise-in .5s ease-out;
        }

        .hero-panel::after {
            content: "";
            position: absolute;
            inset: auto -12% -35% auto;
            width: 320px;
            height: 320px;
            border-radius: 999px;
            background: linear-gradient(180deg, rgba(19, 111, 99, 0.10), rgba(217, 182, 122, 0.08));
            filter: blur(4px);
        }

        .hero-copy,
        .hero-rail,
        .dashboard-section {
            position: relative;
            z-index: 1;
        }

        .eyebrow-pill {
            display: inline-flex;
            align-items: center;
            padding: .45rem .9rem;
            border-radius: 999px;
            background: rgba(19, 111, 99, 0.09);
            color: var(--dash-teal);
            font-size: .82rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .hero-title {
            margin: 1rem 0 .75rem;
            font-size: clamp(2.4rem, 4vw, 4.2rem);
            line-height: .95;
            font-weight: 800;
            letter-spacing: -.03em;
        }

        .hero-text {
            max-width: 56ch;
            margin: 0;
            font-size: 1.06rem;
            line-height: 1.8;
            color: var(--dash-muted);
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .9rem;
            margin-top: 1.5rem;
        }

        .hero-btn {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            padding: .9rem 1.2rem;
            border-radius: 16px;
            font-weight: 700;
            text-decoration: none;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease;
        }

        .hero-btn:hover {
            transform: translateY(-2px);
        }

        .hero-btn-primary {
            background: var(--dash-ink);
            color: #fff;
            box-shadow: 0 14px 28px rgba(29, 42, 47, 0.18);
        }

        .hero-btn-primary:hover {
            color: #fff;
        }

        .hero-btn-secondary {
            background: rgba(255, 255, 255, 0.86);
            color: var(--dash-ink);
            border: 1px solid var(--dash-line);
        }

        .hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem 1.25rem;
            margin-top: 1.3rem;
            color: var(--dash-muted);
            font-size: .95rem;
        }

        .hero-meta span {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
        }

        .hero-rail {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .9rem;
            align-content: start;
        }

        .summary-card,
        .feature-card,
        .analysis-card,
        .risk-card,
        .empty-banner {
            backdrop-filter: blur(6px);
        }

        .summary-card {
            padding: 1rem;
            border-radius: 22px;
            background: rgba(255, 255, 255, 0.74);
            border: 1px solid rgba(255, 255, 255, 0.72);
            box-shadow: 0 14px 28px rgba(36, 55, 70, 0.08);
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            margin-bottom: .9rem;
            font-size: 1.25rem;
        }

        .summary-label {
            font-size: .9rem;
            color: var(--dash-muted);
        }

        .summary-value {
            margin-top: .3rem;
            font-size: 1.9rem;
            font-weight: 800;
            letter-spacing: -.03em;
        }

        .tone-sand .summary-icon,
        .tone-sand .feature-icon,
        .tone-sand .analysis-badge,
        .tone-sand .risk-icon {
            background: rgba(217, 182, 122, 0.18);
            color: var(--dash-sand-deep);
        }

        .tone-teal .summary-icon,
        .tone-teal .feature-icon,
        .tone-teal .analysis-badge,
        .tone-teal .risk-icon {
            background: rgba(19, 111, 99, 0.14);
            color: var(--dash-teal);
        }

        .tone-amber .summary-icon,
        .tone-amber .feature-icon,
        .tone-amber .analysis-badge,
        .tone-amber .risk-icon {
            background: rgba(199, 120, 45, 0.16);
            color: var(--dash-amber);
        }

        .tone-ink .summary-icon,
        .tone-ink .feature-icon,
        .tone-ink .analysis-badge,
        .tone-ink .risk-icon {
            background: rgba(36, 55, 70, 0.12);
            color: var(--dash-ink-deep);
        }

        .empty-banner {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: 1rem 1.15rem;
            border-radius: 18px;
            background: linear-gradient(135deg, rgba(255, 245, 228, 0.95), rgba(255, 255, 255, 0.88));
            border: 1px solid rgba(199, 120, 45, 0.16);
            color: #82531b;
        }

        .dashboard-section {
            padding: 1.4rem;
            border-radius: 24px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.88), rgba(255, 251, 245, 0.92));
            border: 1px solid var(--dash-line);
            box-shadow: 0 18px 36px rgba(36, 55, 70, 0.06);
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: end;
            margin-bottom: 1.1rem;
        }

        .section-head h2 {
            margin: .2rem 0 0;
            font-size: 1.65rem;
            font-weight: 800;
        }

        .section-head p {
            max-width: 36rem;
            margin: 0;
            color: var(--dash-muted);
            line-height: 1.7;
        }

        .section-kicker {
            color: var(--dash-teal);
            text-transform: uppercase;
            letter-spacing: .1em;
            font-size: .78rem;
            font-weight: 700;
        }

        .core-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
        }

        .feature-card,
        .analysis-card,
        .risk-card {
            height: 100%;
            border-radius: 22px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(29, 42, 47, 0.06);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }

        .feature-card:hover,
        .analysis-card:hover,
        .risk-card:hover {
            transform: translateY(-4px);
            border-color: rgba(19, 111, 99, 0.16);
            box-shadow: 0 18px 34px rgba(36, 55, 70, 0.10);
        }

        .feature-card {
            padding: 1.15rem;
            display: flex;
            flex-direction: column;
            gap: .9rem;
        }

        .feature-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }

        .feature-eyebrow {
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--dash-muted);
            font-weight: 700;
        }

        .feature-icon,
        .analysis-badge,
        .risk-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            font-size: 1.35rem;
            flex: 0 0 auto;
        }

        .feature-card h3,
        .analysis-card h3,
        .risk-card h3 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 800;
        }

        .feature-card p,
        .analysis-card p,
        .risk-card p {
            margin: 0;
            color: var(--dash-muted);
            line-height: 1.7;
        }

        .feature-link,
        .analysis-card a,
        .risk-link {
            margin-top: auto;
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            color: var(--dash-ink);
            font-weight: 700;
            text-decoration: none;
        }

        .analysis-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }

        .analysis-card {
            padding: 1.15rem;
            display: flex;
            flex-direction: column;
            gap: .85rem;
            min-height: 240px;
        }

        .risk-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .risk-card {
            padding: 1rem 1.1rem;
            display: flex;
            align-items: start;
            gap: 1rem;
        }

        .risk-body {
            flex: 1 1 auto;
        }

        .risk-link {
            white-space: nowrap;
            align-self: center;
        }

        @keyframes rise-in {
            from {
                opacity: 0;
                transform: translateY(12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 1199px) {
            .hero-panel,
            .core-grid,
            .analysis-grid,
            .risk-grid {
                grid-template-columns: 1fr;
            }

            .section-head {
                align-items: start;
                flex-direction: column;
            }

            .hero-rail {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 767px) {
            .hero-panel,
            .dashboard-section {
                padding: 1.2rem;
                border-radius: 22px;
            }

            .guarantee-alert {
                grid-template-columns: 1fr;
            }

            .guarantee-alert-actions {
                align-items: stretch;
                flex-direction: column;
            }

            .hero-title {
                font-size: 2.3rem;
            }

            .hero-rail {
                grid-template-columns: 1fr;
            }

            .hero-meta,
            .hero-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .risk-card {
                flex-direction: column;
            }

            .risk-link {
                align-self: flex-start;
            }
        }
    </style>
@endpush
@endsection
</x-app-layout>
