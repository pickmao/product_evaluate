<x-app-layout>
@section('title', '基础数据')

@section('content')
@php
    $selectedPeriod = (string) ($filters['year_month'] ?? ($filters['year'] ?? now()->format('Y')));
    $isNewMode = (int) substr($selectedPeriod, 0, 4) >= 2026;
    $money = static fn ($value) => $value === null || $value === '' ? '' : number_format((float) $value, 2);
    $date = static fn ($value) => $value ? $value->format('Y-m-d') : '';
@endphp
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="mb-1">基础数据</h1>
            <div class="text-muted">
                {{ $isNewMode ? '2026 年及以后：新版基础数据结构' : '2025 年及以前：保持原基础数据结构' }}
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('data.import.form', request()->query()) }}" class="btn btn-warning">上传导入</a>
            <a href="{{ route('data.create', request()->query()) }}" class="btn btn-success">新增数据</a>
            <a href="{{ route('data.export', request()->query()) }}" class="btn btn-outline-primary">
                导出{{ $isNewMode ? '新版 Excel' : '原数据' }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('import_warnings'))
        <div class="alert alert-warning">
            <div class="fw-semibold mb-2">导入提示</div>
            <ul class="mb-0">
                @foreach(session('import_warnings') as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <form action="{{ route('data.index') }}" method="GET">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="yearMonth" class="form-label">年月</label>
                        <input type="month" id="yearMonth" name="year_month" class="form-control"
                               value="{{ $filters['year_month'] ?? now()->format('Y-m') }}">
                    </div>
                    <div class="col-md-3">
                        <label for="plant" class="form-label">分厂</label>
                        <select id="plant" name="plant_id" class="form-select">
                            <option value="">全部分厂</option>
                            @foreach($plants as $plant)
                                <option value="{{ $plant->id }}" @selected(($filters['plant_id'] ?? null) == $plant->id)>
                                    {{ $plant->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="project" class="form-label">客户</label>
                        <select id="project" name="project_id" class="form-select">
                            <option value="">全部客户</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}" @selected(($filters['project_id'] ?? null) == $project->id)>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="customerCode" class="form-label">客户编号</label>
                        <input id="customerCode" name="customer_code" class="form-control"
                               value="{{ $filters['customer_code'] ?? '' }}" placeholder="输入客户编号">
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill">查询</button>
                            <a href="{{ route('data.index') }}" class="btn btn-outline-secondary flex-fill">重置</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>数据列表</strong>
            <span class="badge bg-primary">共 {{ $data->count() }} 条</span>
        </div>
        <div class="table-responsive basic-data-table-wrap">
            @if($isNewMode)
                <table class="table table-bordered table-hover table-sm mb-0 align-middle text-nowrap" id="dataTable">
                    <thead class="table-dark text-center align-middle">
                    <tr>
                        <th rowspan="2">年月</th>
                        <th rowspan="2">分厂</th>
                        <th rowspan="2">客户编号</th>
                        <th rowspan="2">客户</th>
                        <th colspan="3">备案表</th>
                        <th colspan="3">结算凭证</th>
                        <th colspan="5">应收账款</th>
                        <th colspan="7">合同结算</th>
                        <th colspan="3">电费结算</th>
                        <th colspan="6">履约保证金</th>
                        <th colspan="2">评分</th>
                        <th rowspan="2">操作</th>
                    </tr>
                    <tr>
                        <th>应到日期</th><th>实际日期</th><th>超期天数</th>
                        <th>应到日期</th><th>实际日期</th><th>超期天数</th>
                        <th>入账日期</th><th>到期日期</th><th>回收日期</th><th>回收周期</th><th>超期天数</th>
                        <th>人数</th><th>计价方式</th><th>保底计件</th><th>停工补偿</th>
                        <th>开工天数</th><th>预估产值</th><th>实际产值</th>
                        <th>收取阈值</th><th>实收电费</th><th>实际人均产值</th>
                        <th>应收期限</th><th>应收金额</th><th>实收日期</th><th>实收金额</th>
                        <th>超期天数</th><th>未收金额</th>
                        <th>偏离值</th><th>评级</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($data as $item)
                        <tr>
                            <td>{{ $item->year_month }}</td>
                            <td>{{ $item->plant->name ?? '-' }}</td>
                            <td>{{ $item->customer_code ?? '' }}</td>
                            <td>{{ $item->project->name ?? '-' }}</td>
                            <td>{{ $date($item->record_due_at) }}</td>
                            <td>{{ $date($item->record_at) }}</td>
                            <td>{{ $item->effective_record_overdue_days }}</td>
                            <td>{{ $date($item->pay_due_at) }}</td>
                            <td>{{ $date($item->pay_at) }}</td>
                            <td>{{ $item->effective_pay_overdue_days }}</td>
                            <td>{{ $date($item->receivable_entry_at) }}</td>
                            <td>{{ $date($item->receivable_due_at) }}</td>
                            <td>{{ $date($item->receivable_recovered_at) }}</td>
                            <td>{{ $item->effective_receivable_cycle_days }}</td>
                            <td>{{ $item->effective_receivable_overdue_days }}</td>
                            <td>{{ $item->contract_headcount }}</td>
                            <td>{{ ['piece_rate' => '保底计件', 'piece_and_shutdown' => '计件＋停工补偿'][$item->pricing_mode] ?? $item->pricing_mode }}</td>
                            <td>{{ $money($item->piece_rate_per_day) }}</td>
                            <td>{{ $money($item->shutdown_compensation_per_hour) }}</td>
                            <td>{{ $item->monthly_work_days }}</td>
                            <td>{{ $money($item->estimated_output) }}</td>
                            <td>{{ $money($item->actual_output) }}</td>
                            <td>{{ $money($item->electricity_collection_threshold) }}</td>
                            <td>{{ $money($item->actual_electricity_fee) }}</td>
                            <td>{{ $money($item->actual_output_per_capita) }}</td>
                            <td>{{ $date($item->guarantee_due_at) }}</td>
                            <td>{{ $money($item->guarantee_receivable_amount) }}</td>
                            <td>{{ $date($item->guarantee_received_at) }}</td>
                            <td>{{ $money($item->guarantee_received_amount) }}</td>
                            <td>{{ $item->effective_guarantee_overdue_days }}</td>
                            <td>{{ $money($item->guarantee_unreceived_amount) }}</td>
                            <td>{{ $item->deviation_rate === null ? '' : number_format($item->deviation_rate, 2).'%' }}</td>
                            <td>{{ $item->rank ?? '' }}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('data.edit', $item) }}" class="btn btn-sm btn-outline-primary">编辑</a>
                                    <form action="{{ route('data.destroy', $item) }}" method="POST"
                                          onsubmit="return confirm('确定要删除这条数据吗？');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="33" class="text-center text-muted py-5">暂无数据</td></tr>
                    @endforelse
                    </tbody>
                </table>
            @else
                <table class="table table-striped table-hover mb-0 text-nowrap" id="dataTable">
                    <thead class="table-dark">
                    <tr>
                        <th>年月</th><th>分厂</th><th>客户编号</th><th>客户</th><th>备案时间</th><th>备案天数</th>
                        <th>备案结果</th><th>结算时间</th><th>结算天数</th><th>结算结果</th>
                        <th>回收时间</th><th>回收天数</th><th>应收</th><th>实收</th><th>合作规模</th>
                        <th>得分</th><th>评级</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($data as $item)
                        <tr>
                            <td>{{ $item->year_month }}</td>
                            <td>{{ $item->plant->name ?? '-' }}</td>
                            <td>{{ $item->customer_code ?? '' }}</td>
                            <td>{{ $item->project->name ?? '-' }}</td>
                            <td>{{ $item->record_at ? $item->record_at->format('Y-m-d H:i') : '' }}</td>
                            <td>{{ $item->record_day }}</td>
                            <td>{{ $item->is_recorded ? '正确' : '错误' }}</td>
                            <td>{{ $item->pay_at ? $item->pay_at->format('Y-m-d H:i') : '' }}</td>
                            <td>{{ $item->pay_day }}</td>
                            <td>{{ $item->is_pay ? '正确' : '错误' }}</td>
                            <td>{{ $item->loan_at ? $item->loan_at->format('Y-m-d H:i') : '' }}</td>
                            <td>{{ $item->loan_day }}</td>
                            <td>{{ $item->origin_money }}</td>
                            <td>{{ $item->actual_money }}</td>
                            <td>{{ $item->cooperation_volume }}</td>
                            <td>{{ $item->score ?? '-' }}</td>
                            <td>{{ $item->rank ?? '' }}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('data.edit', $item) }}" class="btn btn-sm btn-outline-primary">编辑</a>
                                    <form action="{{ route('data.destroy', $item) }}" method="POST"
                                          onsubmit="return confirm('确定要删除这条数据吗？');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="17" class="text-center text-muted py-5">暂无数据</td></tr>
                    @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    @push('styles')
        <style>
            .basic-data-table-wrap { max-height: 68vh; }
            .basic-data-table-wrap thead { position: sticky; top: 0; z-index: 2; }
            .basic-data-table-wrap th, .basic-data-table-wrap td { padding: .55rem .7rem; }
        </style>
    @endpush
@endsection
</x-app-layout>
