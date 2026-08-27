<x-app-layout>
@section('title', '履约保证金回收提醒')
@section('content')
<div class="guarantee-page">
    <div class="page-heading">
        <div>
            <span class="page-kicker">履约保证金</span>
            <h1>回收提醒</h1>
            <p>展示未来 2 天内到期及已经逾期、尚未足额回收的保证金。</p>
        </div>
        <a href="{{ route('guarantees.summary') }}" class="btn btn-outline-dark">
            <i class="bi bi-bar-chart"></i> 超期回收汇总
        </a>
    </div>

    <div class="status-tabs">
        <a href="{{ route('guarantees.reminders') }}" class="status-tab {{ $status === '' ? 'active' : '' }}">
            全部 <strong>{{ $counts['due_soon'] + $counts['overdue'] }}</strong>
        </a>
        <a href="{{ route('guarantees.reminders', ['status' => 'due_soon']) }}" class="status-tab warning {{ $status === 'due_soon' ? 'active' : '' }}">
            即将到期 <strong>{{ $counts['due_soon'] }}</strong>
        </a>
        <a href="{{ route('guarantees.reminders', ['status' => 'overdue']) }}" class="status-tab danger {{ $status === 'overdue' ? 'active' : '' }}">
            已逾期未收 <strong>{{ $counts['overdue'] }}</strong>
        </a>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>状态</th><th>项目名称</th><th>厂别</th><th>数据月份</th>
                    <th>应收期限</th><th class="text-end">应收金额</th><th>实收日期</th>
                    <th class="text-end">实收金额</th><th class="text-end">未收金额</th>
                    <th>到期/逾期</th><th>操作</th>
                </tr></thead>
                <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td>
                                <span class="state-badge {{ $record->reminder_status === 'overdue' ? 'state-danger' : 'state-warning' }}">
                                    {{ $record->reminder_status === 'overdue' ? '已逾期未收' : '即将到期' }}
                                </span>
                            </td>
                            <td>{{ $record->project?->name ?: '-' }}</td>
                            <td>{{ $record->plant?->name ?: '-' }}</td>
                            <td>{{ $record->year_month }}</td>
                            <td>{{ $record->guarantee_due_at?->format('Y-m-d') }}</td>
                            <td class="text-end">{{ $record->guarantee_receivable_amount === null ? '-' : number_format((float) $record->guarantee_receivable_amount, 2) }}</td>
                            <td>{{ $record->guarantee_received_at?->format('Y-m-d') ?: '-' }}</td>
                            <td class="text-end">{{ $record->guarantee_received_amount === null ? '-' : number_format((float) $record->guarantee_received_amount, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $record->guarantee_unreceived_amount, 2) }}</td>
                            <td>
                                @if($record->reminder_status === 'overdue')
                                    <span class="days-danger">已逾期 {{ $record->reminder_days }} 天</span>
                                @elseif($record->reminder_days === 0)
                                    <span class="days-warning">今天到期</span>
                                @else
                                    <span class="days-warning">还有 {{ $record->reminder_days }} 天</span>
                                @endif
                            </td>
                            <td><a href="{{ route('data.edit', $record) }}" class="btn btn-sm btn-dark">查看/编辑</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="empty-cell"><i class="bi bi-check-circle"></i> 当前没有需要处理的履约保证金提醒</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $records->links() }}</div>
</div>

@push('styles')
<style>
    .guarantee-page { display: grid; gap: 1.25rem; }
    .page-heading { display: flex; justify-content: space-between; align-items: end; gap: 1rem; }
    .page-heading h1 { margin: .25rem 0; font-size: 2rem; font-weight: 800; color: #1d2a2f; }
    .page-heading p { margin: 0; color: #6e7572; }
    .page-kicker { color: #136f63; font-size: .76rem; font-weight: 800; letter-spacing: .14em; }
    .status-tabs { display: flex; flex-wrap: wrap; gap: .75rem; }
    .status-tab { padding: .7rem 1rem; border: 1px solid #ddd8cd; border-radius: 999px; color: #4b5557; text-decoration: none; background: #fff; }
    .status-tab strong { margin-left: .35rem; }
    .status-tab.active { color: #fff; background: #243746; border-color: #243746; }
    .status-tab.warning.active { background: #b56820; border-color: #b56820; }
    .status-tab.danger.active { background: #a33b32; border-color: #a33b32; }
    .table-card { overflow: hidden; border: 1px solid rgba(29,42,47,.1); border-radius: 18px; background: #fff; box-shadow: 0 12px 32px rgba(36,55,70,.08); }
    .table-card thead th { padding: .9rem .75rem; white-space: nowrap; color: #647074; background: #f7f4ed; font-size: .78rem; }
    .table-card tbody td { padding: .9rem .75rem; white-space: nowrap; }
    .state-badge { display: inline-flex; padding: .3rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 700; }
    .state-warning { color: #8a4d14; background: #fff0d6; }
    .state-danger { color: #902f28; background: #fde1de; }
    .days-warning { color: #9a5c1e; font-weight: 700; }
    .days-danger { color: #a33b32; font-weight: 700; }
    .empty-cell { padding: 3rem !important; text-align: center; color: #6e7572; }
    @media (max-width: 768px) { .page-heading { align-items: stretch; flex-direction: column; } }
</style>
@endpush
@endsection
</x-app-layout>
