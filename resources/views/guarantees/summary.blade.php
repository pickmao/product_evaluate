<x-app-layout>
@section('title', '超期回收履约保证金汇总')
@section('content')
<div class="guarantee-summary">
    <div class="page-heading">
        <div>
            <span class="page-kicker">履约保证金</span>
            <h1>超期回收汇总</h1>
            <p>按应收期限所属年份，统计实收日期晚于应收期限的记录。</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('guarantees.reminders') }}" class="btn btn-outline-dark"><i class="bi bi-bell"></i> 回收提醒</a>
            <a href="{{ route('guarantees.summary.export', request()->query()) }}" class="btn btn-dark"><i class="bi bi-download"></i> 导出明细</a>
        </div>
    </div>

    <form method="GET" action="{{ route('guarantees.summary') }}" class="filter-card">
        <div><label class="form-label">年份</label><input type="number" name="year" class="form-control" min="2000" max="2100" value="{{ $filters['year'] }}"></div>
        <div>
            <label class="form-label">项目名称</label>
            <select name="project_id" class="form-select"><option value="">全部项目</option>
                @foreach($projects as $project)<option value="{{ $project->id }}" @selected(($filters['project_id'] ?? '') == $project->id)>{{ $project->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label">厂别</label>
            <select name="plant_id" class="form-select"><option value="">全部厂别</option>
                @foreach($plants as $plant)<option value="{{ $plant->id }}" @selected(($filters['plant_id'] ?? '') == $plant->id)>{{ $plant->name }}</option>@endforeach
            </select>
        </div>
        <div><label class="form-label">最少超期天数</label><input type="number" name="min_days" min="1" class="form-control" value="{{ $filters['min_days'] ?? '' }}"></div>
        <div><label class="form-label">最多超期天数</label><input type="number" name="max_days" min="1" class="form-control" value="{{ $filters['max_days'] ?? '' }}"></div>
        <div class="filter-actions"><button type="submit" class="btn btn-dark">查询</button><a href="{{ route('guarantees.summary') }}" class="btn btn-outline-secondary">重置</a></div>
    </form>

    <div class="metric-grid">
        <article><span>超期回收笔数</span><strong>{{ $summary['count'] }}</strong></article>
        <article><span>超期应收金额</span><strong>¥{{ number_format($summary['receivable_amount'], 2) }}</strong></article>
        <article><span>超期实收金额</span><strong>¥{{ number_format($summary['received_amount'], 2) }}</strong></article>
        <article><span>平均超期天数</span><strong>{{ $summary['average_days'] }} 天</strong></article>
        <article><span>最大超期天数</span><strong>{{ $summary['maximum_days'] }} 天</strong></article>
    </div>

    <div class="table-card"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>项目名称</th><th>厂别</th><th>应收期限</th><th class="text-end">应收金额</th><th>实收日期</th><th class="text-end">实收金额</th><th>超期天数</th><th>操作</th></tr></thead>
            <tbody>
                @forelse($records as $record)
                    <tr>
                        <td>{{ $record->project?->name ?: '-' }}</td><td>{{ $record->plant?->name ?: '-' }}</td>
                        <td>{{ $record->guarantee_due_at?->format('Y-m-d') }}</td>
                        <td class="text-end">{{ $record->guarantee_receivable_amount === null ? '-' : number_format((float) $record->guarantee_receivable_amount, 2) }}</td>
                        <td>{{ $record->guarantee_received_at?->format('Y-m-d') }}</td>
                        <td class="text-end">{{ $record->guarantee_received_amount === null ? '-' : number_format((float) $record->guarantee_received_amount, 2) }}</td>
                        <td><span class="overdue-days">{{ $record->calculated_overdue_days }} 天</span></td>
                        <td><a href="{{ route('data.edit', $record) }}" class="btn btn-sm btn-outline-dark">查看</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-cell">当前筛选条件下没有超期回收记录</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="mt-3">{{ $records->links() }}</div>
</div>

@push('styles')
<style>
    .guarantee-summary { display: grid; gap: 1.25rem; }
    .page-heading { display: flex; justify-content: space-between; align-items: end; gap: 1rem; }
    .page-heading h1 { margin: .25rem 0; font-size: 2rem; font-weight: 800; color: #1d2a2f; }
    .page-heading p { margin: 0; color: #6e7572; }
    .page-kicker { color: #136f63; font-size: .76rem; font-weight: 800; letter-spacing: .14em; }
    .filter-card { display: grid; grid-template-columns: .7fr 1.35fr 1.1fr .9fr .9fr auto; gap: .8rem; align-items: end; padding: 1rem; border: 1px solid #e3ded4; border-radius: 16px; background: #fff; }
    .filter-card label { color: #697174; font-size: .78rem; font-weight: 700; }
    .filter-actions { display: flex; gap: .45rem; }
    .metric-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: .8rem; }
    .metric-grid article { padding: 1rem; border: 1px solid rgba(29,42,47,.08); border-radius: 16px; background: #f7f4ed; }
    .metric-grid span { display: block; margin-bottom: .4rem; color: #6e7572; font-size: .78rem; }
    .metric-grid strong { color: #243746; font-size: 1.25rem; }
    .table-card { overflow: hidden; border: 1px solid rgba(29,42,47,.1); border-radius: 18px; background: #fff; box-shadow: 0 12px 32px rgba(36,55,70,.08); }
    .table-card thead th { padding: .9rem .8rem; white-space: nowrap; color: #647074; background: #f7f4ed; font-size: .78rem; }
    .table-card tbody td { padding: .9rem .8rem; white-space: nowrap; }
    .overdue-days { display: inline-flex; padding: .3rem .6rem; border-radius: 999px; color: #902f28; background: #fde1de; font-size: .78rem; font-weight: 700; }
    .empty-cell { padding: 3rem !important; text-align: center; color: #6e7572; }
    @media (max-width: 1100px) { .filter-card { grid-template-columns: repeat(3, 1fr); } .metric-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 768px) { .page-heading { align-items: stretch; flex-direction: column; } .filter-card, .metric-grid { grid-template-columns: 1fr; } }
</style>
@endpush
@endsection
</x-app-layout>
