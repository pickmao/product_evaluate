<x-app-layout>
@section('title', $mode === 'plant' ? '同一分厂不同客户偏离分析' : '同一客户不同分厂偏离分析')

@section('content')
@php
    $isPlantMode = $mode === 'plant';
    $pageTitle = $isPlantMode ? '同一分厂不同客户偏离分析' : '同一客户不同分厂偏离分析';
@endphp
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="mb-1">{{ $pageTitle }}</h1>
            <div class="text-muted">偏离值使用左轴（%），实际产值使用右轴（元）；无数据月份保持断线。</div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form id="chartFilters" class="row g-3 align-items-end">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <div class="col-md-2">
                    <label class="form-label">年份</label>
                    <select name="year" class="form-select">
                        @foreach($years as $year)
                            <option value="{{ $year }}" @selected($year === max($years))>{{ $year }} 年</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">截至月份</label>
                    <select name="end_month" class="form-select">
                        @for($month = 1; $month <= 12; $month++)
                            <option value="{{ $month }}" @selected($month === (int) date('n'))>{{ $month }} 月</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ $isPlantMode ? '分厂' : '客户' }}</label>
                    @if($isPlantMode)
                        <select name="plant_id" class="form-select" required>
                            <option value="">请选择分厂</option>
                            @foreach($plants as $plant)
                                <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <select name="project_id" class="form-select" required>
                            <option value="">请选择客户</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="col-md-4">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill">生成图表</button>
                        <button type="button" id="exportImage" class="btn btn-outline-primary" disabled>导出图表</button>
                        <button type="button" id="exportDetail" class="btn btn-outline-success" disabled>导出明细</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="chartMessage" class="alert alert-secondary">请选择条件后生成图表。</div>
    <div class="card">
        <div class="card-body">
            <div id="deviationChart" style="height: 620px;"></div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('vendor/echarts/echarts.min.js') }}"></script>
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('chartFilters');
            const chart = echarts.init(document.getElementById('deviationChart'));
            const message = document.getElementById('chartMessage');
            const exportImage = document.getElementById('exportImage');
            const exportDetail = document.getElementById('exportDetail');
            const colors = ['#2E74B5', '#ED7D31', '#70AD47', '#A5A5A5', '#5B9BD5', '#FFC000', '#8064A2', '#00B0F0'];
            let lastPayload = null;

            const queryString = () => new URLSearchParams(new FormData(form)).toString();

            form.addEventListener('submit', async event => {
                event.preventDefault();
                message.className = 'alert alert-info';
                message.textContent = '正在生成图表…';
                exportImage.disabled = true;
                exportDetail.disabled = true;

                try {
                    const response = await fetch(`{{ route('charts.deviation.data') }}?${queryString()}`, {
                        headers: {'Accept': 'application/json'},
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || '图表数据读取失败');
                    }
                    lastPayload = result.data;
                    render(result.data);
                    const hasData = result.data.entities.length > 0;
                    message.className = `alert ${hasData ? 'alert-success' : 'alert-warning'}`;
                    message.textContent = hasData
                        ? `已生成：${result.data.scope_name}，${result.data.period_label}`
                        : '所选范围没有可展示的数据。';
                    exportImage.disabled = !hasData;
                    exportDetail.disabled = !hasData;
                } catch (error) {
                    message.className = 'alert alert-danger';
                    message.textContent = error.message;
                    chart.clear();
                }
            });

            function render(data) {
                const series = [];
                data.entities.forEach((entity, index) => {
                    const color = colors[index % colors.length];
                    series.push({
                        name: `${entity.name}｜偏离值`,
                        type: 'line',
                        yAxisIndex: 0,
                        data: entity.deviation,
                        connectNulls: false,
                        symbol: 'circle',
                        symbolSize: 8,
                        itemStyle: {color},
                        lineStyle: {color, width: 3},
                    });
                    series.push({
                        name: `${entity.name}｜实际产值`,
                        type: 'line',
                        yAxisIndex: 1,
                        data: entity.actual_output,
                        connectNulls: false,
                        symbol: 'diamond',
                        symbolSize: 7,
                        itemStyle: {color},
                        lineStyle: {color, width: 2, type: 'dashed'},
                    });
                });

                chart.setOption({
                    title: {
                        text: `${data.scope_name}偏离值与实际产值`,
                        subtext: data.period_label,
                        left: 'center',
                    },
                    tooltip: {
                        trigger: 'axis',
                        valueFormatter: value => value == null ? '-' : Number(value).toLocaleString('zh-CN', {maximumFractionDigits: 2}),
                    },
                    legend: {type: 'scroll', top: 55, left: 30, right: 30},
                    grid: {top: 115, left: 80, right: 100, bottom: 70},
                    xAxis: {
                        type: 'category',
                        boundaryGap: false,
                        data: data.months.map(month => `${Number(month.slice(5))}月`),
                    },
                    yAxis: [
                        {
                            type: 'value',
                            name: '偏离值（%）',
                            axisLabel: {formatter: '{value}%'},
                            splitLine: {lineStyle: {color: '#E5E7EB'}},
                        },
                        {
                            type: 'value',
                            name: '实际产值（元）',
                            axisLabel: {
                                formatter: value => Number(value).toLocaleString('zh-CN', {notation: 'compact'}),
                            },
                            splitLine: {show: false},
                        },
                    ],
                    series,
                }, true);
            }

            exportImage.addEventListener('click', () => {
                if (!lastPayload) return;
                const link = document.createElement('a');
                link.download = `${lastPayload.scope_name}_${lastPayload.period_label}_偏离分析.png`;
                link.href = chart.getDataURL({type: 'png', pixelRatio: 2, backgroundColor: '#fff'});
                link.click();
            });

            exportDetail.addEventListener('click', () => {
                window.location.href = `{{ route('charts.deviation.export') }}?${queryString()}`;
            });

            window.addEventListener('resize', () => chart.resize());
        });
        </script>
    @endpush
@endsection
</x-app-layout>
