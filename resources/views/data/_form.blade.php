@php
    $fieldValue = static fn (string $key, $default = null) => old($key, $defaults[$key] ?? $default);
    $selectedYearMonth = (string) $fieldValue('year_month', now()->format('Y-m'));
    $initialNewMode = (int) substr($selectedYearMonth, 0, 4) >= 2026;
@endphp

<form method="POST" action="{{ $formAction }}" id="basicDataForm">
    @csrf
    @if($editing)
        @method('PUT')
    @endif

    <div class="card mb-4">
        <div class="card-header"><strong>基础信息</strong></div>
        <div class="card-body">
            <div class="alert alert-info py-2" id="yearModeNotice"></div>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">年月</label>
                    <input id="yearMonth" type="month" name="year_month" class="form-control"
                           value="{{ $selectedYearMonth }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">分厂</label>
                    <select id="plantId" name="plant_id" class="form-select" required>
                        <option value="">请选择分厂</option>
                        @foreach($plants as $plant)
                            <option value="{{ $plant->id }}" @selected($fieldValue('plant_id') == $plant->id)>
                                {{ $plant->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">客户名称</label>
                    <input type="hidden" name="project_id" value="{{ $fieldValue('project_id') }}">
                    <input id="projectName" type="text" name="project_name" class="form-control"
                           list="projectOptions" value="{{ $fieldValue('project_name') }}"
                           placeholder="选择或输入客户名称" required>
                    <datalist id="projectOptions">
                        @foreach($projects as $project)
                            <option value="{{ $project->name }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="col-md-2 legacy-basic-fields">
                    <label class="form-label">合作规模</label>
                    <input type="number" name="cooperation_volume" class="form-control"
                           value="{{ $fieldValue('cooperation_volume', 0) }}" min="0">
                </div>
            </div>
        </div>
    </div>

    <div class="legacy-basic-fields">
        <div class="card mb-4">
            <div class="card-header"><strong>2025 年及以前基础数据（保持现有结构）</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">备案时间</label>
                        <input type="datetime-local" name="record_at" class="form-control"
                               value="{{ $fieldValue('record_at', now()->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">备案天数</label>
                        <input type="number" name="record_day" class="form-control"
                               value="{{ $fieldValue('record_day', 0) }}" min="0">
                    </div>
                    <div class="col-md-2">
                        <input type="hidden" name="is_recorded" value="0">
                        <div class="form-check mt-4 pt-2">
                            <input type="checkbox" name="is_recorded" value="1" class="form-check-input"
                                   id="legacyIsRecorded" @checked($fieldValue('is_recorded', true))>
                            <label class="form-check-label" for="legacyIsRecorded">备案正确</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">结算凭证时间</label>
                        <input type="datetime-local" name="pay_at" class="form-control"
                               value="{{ $fieldValue('pay_at') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">结算天数</label>
                        <input type="number" name="pay_day" class="form-control"
                               value="{{ $fieldValue('pay_day', 0) }}" min="0">
                    </div>
                    <div class="col-md-2">
                        <input type="hidden" name="is_pay" value="0">
                        <div class="form-check mt-4 pt-2">
                            <input type="checkbox" name="is_pay" value="1" class="form-check-input"
                                   id="legacyIsPay" @checked($fieldValue('is_pay', true))>
                            <label class="form-check-label" for="legacyIsPay">结算正确</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">回收时间</label>
                        <input type="datetime-local" name="loan_at" class="form-control"
                               value="{{ $fieldValue('loan_at') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">回收天数</label>
                        <input type="number" name="loan_day" class="form-control"
                               value="{{ $fieldValue('loan_day', 0) }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">应收保证金</label>
                        <input type="number" step="0.01" name="origin_money" class="form-control"
                               value="{{ $fieldValue('origin_money', 0) }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">实收保证金</label>
                        <input type="number" step="0.01" name="actual_money" class="form-control"
                               value="{{ $fieldValue('actual_money', 0) }}" min="0">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="new-basic-fields">
        <div class="card mb-4">
            <div class="card-header"><strong>备案表与结算凭证</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">备案表实际提交日期</label>
                        <input type="datetime-local" name="record_at" class="form-control"
                               value="{{ $fieldValue('record_at', now()->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">备案表应到日期</label>
                        <input type="date" name="record_due_at" class="form-control"
                               value="{{ $fieldValue('record_due_at') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">备案表超期天数（可覆盖）</label>
                        <input type="number" name="record_day" class="form-control"
                               value="{{ $fieldValue('record_day') }}" min="0"
                               placeholder="留空则系统计算">
                    </div>
                    <div class="col-md-3">
                        <input type="hidden" name="is_recorded" value="0">
                        <div class="form-check mt-4 pt-2">
                            <input type="checkbox" name="is_recorded" value="1" class="form-check-input"
                                   id="newIsRecorded" @checked($fieldValue('is_recorded', true))>
                            <label class="form-check-label" for="newIsRecorded">备案正确</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">结算凭证实际提交日期</label>
                        <input type="datetime-local" name="pay_at" class="form-control"
                               value="{{ $fieldValue('pay_at') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">结算凭证应到日期</label>
                        <input type="date" name="pay_due_at" class="form-control"
                               value="{{ $fieldValue('pay_due_at') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">结算凭证超期天数（可覆盖）</label>
                        <input type="number" name="pay_day" class="form-control"
                               value="{{ $fieldValue('pay_day') }}" min="0"
                               placeholder="留空则系统计算">
                    </div>
                    <div class="col-md-3">
                        <input type="hidden" name="is_pay" value="0">
                        <div class="form-check mt-4 pt-2">
                            <input type="checkbox" name="is_pay" value="1" class="form-check-input"
                                   id="newIsPay" @checked($fieldValue('is_pay', true))>
                            <label class="form-check-label" for="newIsPay">结算正确</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><strong>应收账款</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">入账日期</label>
                        <input type="date" name="receivable_entry_at" class="form-control"
                               value="{{ $fieldValue('receivable_entry_at') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">到期日期</label>
                        <input type="date" name="receivable_due_at" class="form-control"
                               value="{{ $fieldValue('receivable_due_at') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">回收日期</label>
                        <input type="date" name="receivable_recovered_at" class="form-control"
                               value="{{ $fieldValue('receivable_recovered_at') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">回收周期天数（可覆盖）</label>
                        <input type="number" name="receivable_cycle_days" class="form-control"
                               value="{{ $fieldValue('receivable_cycle_days') }}" min="0"
                               placeholder="留空则系统计算">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">超期天数（可覆盖）</label>
                        <input type="number" name="receivable_overdue_days" class="form-control"
                               value="{{ $fieldValue('receivable_overdue_days') }}" min="0"
                               placeholder="留空则系统计算">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><strong>合同结算</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">合同人数</label>
                        <input data-inherited type="number" name="contract_headcount" class="form-control"
                               value="{{ $fieldValue('contract_headcount') }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">计价方式</label>
                        <select data-inherited name="pricing_mode" class="form-select">
                            <option value="">请选择</option>
                            <option value="piece_rate" @selected($fieldValue('pricing_mode') === 'piece_rate')>保底计件</option>
                            <option value="piece_and_shutdown" @selected($fieldValue('pricing_mode') === 'piece_and_shutdown')>计件＋停工补偿</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">保底计件（元/天/人）</label>
                        <input data-inherited type="number" step="0.01" name="piece_rate_per_day" class="form-control"
                               value="{{ $fieldValue('piece_rate_per_day') }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">停工补偿（元/小时/人）</label>
                        <input data-inherited type="number" step="0.01" name="shutdown_compensation_per_hour"
                               class="form-control" value="{{ $fieldValue('shutdown_compensation_per_hour') }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">月开工天数</label>
                        <input data-inherited type="number" step="0.01" name="monthly_work_days" class="form-control"
                               value="{{ $fieldValue('monthly_work_days') }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">预估月产值</label>
                        <input data-inherited id="estimatedOutput" type="number" step="0.01" name="estimated_output"
                               class="form-control" value="{{ $fieldValue('estimated_output') }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">实际产值（每月录入，可空）</label>
                        <input id="actualOutput" type="number" step="0.01" name="actual_output" class="form-control"
                               value="{{ $fieldValue('actual_output') }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">偏离值</label>
                        <input id="deviationPreview" type="text" class="form-control" readonly
                               value="{{ isset($record) && $record?->deviation_rate !== null ? number_format($record->deviation_rate, 2).'%' : '' }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><strong>电费结算</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">收取条款（人均产值阈值）</label>
                        <input data-inherited type="number" step="0.01" name="electricity_collection_threshold"
                               class="form-control" value="{{ $fieldValue('electricity_collection_threshold') }}" min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">实收电费（每月录入，可空）</label>
                        <input id="actualElectricityFee" type="number" step="0.01" name="actual_electricity_fee"
                               class="form-control" value="{{ $fieldValue('actual_electricity_fee') }}" min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">实际人均产值</label>
                        <input id="perCapitaPreview" type="text" class="form-control" readonly
                               value="{{ isset($record) && $record?->actual_output_per_capita !== null ? number_format($record->actual_output_per_capita, 2) : '' }}">
                        <div class="form-text">（实际产值－实收电费）÷合同人数；实收电费为空按 0。</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><strong>履约保证金</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">应收期限</label>
                        <input data-inherited type="date" name="guarantee_due_at" class="form-control"
                               value="{{ $fieldValue('guarantee_due_at') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">应收金额</label>
                        <input data-inherited id="guaranteeReceivable" type="number" step="0.01"
                               name="guarantee_receivable_amount" class="form-control"
                               value="{{ $fieldValue('guarantee_receivable_amount') }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">实收日期</label>
                        <input data-inherited type="date" name="guarantee_received_at" class="form-control"
                               value="{{ $fieldValue('guarantee_received_at') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">实收金额</label>
                        <input data-inherited id="guaranteeReceived" type="number" step="0.01"
                               name="guarantee_received_amount" class="form-control"
                               value="{{ $fieldValue('guarantee_received_amount') }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">超期天数（可覆盖）</label>
                        <input data-inherited type="number" name="guarantee_overdue_days" class="form-control"
                               value="{{ $fieldValue('guarantee_overdue_days') }}" min="0"
                               placeholder="留空则系统计算">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">未收金额</label>
                        <input id="guaranteeUnreceivedPreview" type="text" class="form-control" readonly
                               value="{{ isset($record) && $record?->guarantee_unreceived_amount !== null ? number_format($record->guarantee_unreceived_amount, 2) : '' }}">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
        <a href="{{ route('data.index', ['year_month' => $selectedYearMonth]) }}"
           class="btn btn-outline-secondary">取消</a>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('basicDataForm');
    const yearMonth = document.getElementById('yearMonth');
    const plantId = document.getElementById('plantId');
    const projectName = document.getElementById('projectName');
    const projectId = form.querySelector('[name="project_id"]');
    const initialProjectName = projectName.value.trim();
    const notice = document.getElementById('yearModeNotice');
    let inheritanceRequest = 0;

    const setSectionEnabled = (selector, enabled) => {
        document.querySelectorAll(selector).forEach(section => {
            section.style.display = enabled ? '' : 'none';
            section.querySelectorAll('input, select, textarea').forEach(input => {
                input.disabled = !enabled;
            });
        });
    };

    const isNewMode = () => Number((yearMonth.value || '').slice(0, 4)) >= 2026;

    const refreshMode = () => {
        const newMode = isNewMode();
        setSectionEnabled('.legacy-basic-fields', !newMode);
        setSectionEnabled('.new-basic-fields', newMode);
        notice.textContent = newMode
            ? '当前使用 2026 年及以后新版基础数据结构。'
            : '当前使用 2025 年及以前原基础数据结构，字段和计算保持不变。';
        notice.className = `alert py-2 ${newMode ? 'alert-primary' : 'alert-secondary'}`;
        calculatePreviews();
        if (newMode) loadInheritance();
    };

    const loadInheritance = async () => {
        const requestId = ++inheritanceRequest;
        if (!isNewMode() || !yearMonth.value || !plantId.value || !projectName.value.trim()) {
            form.querySelectorAll('[data-inherited][data-auto-inherited="1"]').forEach(input => {
                input.value = '';
            });
            calculatePreviews();
            return;
        }
        const params = new URLSearchParams({
            year_month: yearMonth.value,
            plant_id: plantId.value,
            project_name: projectName.value.trim(),
        });

        try {
            const response = await fetch(`{{ route('data.inheritance-defaults') }}?${params}`, {
                headers: {'Accept': 'application/json'},
            });
            if (!response.ok || requestId !== inheritanceRequest) return;
            const payload = await response.json();
            const inheritedData = payload.data || {};
            form.querySelectorAll('[data-inherited][data-auto-inherited="1"]').forEach(input => {
                if (!Object.prototype.hasOwnProperty.call(inheritedData, input.name)) {
                    input.value = '';
                }
            });
            Object.entries(inheritedData).forEach(([name, value]) => {
                const input = form.querySelector(`[name="${name}"][data-inherited]`);
                if (input && (input.value === '' || input.dataset.autoInherited === '1')) {
                    input.value = value ?? '';
                    input.dataset.autoInherited = '1';
                }
            });
            calculatePreviews();
        } catch (error) {
            console.warn('无法读取上月继承值', error);
        }
    };

    const numberValue = id => {
        const value = document.getElementById(id)?.value;
        return value === '' || value == null ? null : Number(value);
    };

    function calculatePreviews() {
        if (!isNewMode()) return;
        const estimated = numberValue('estimatedOutput');
        const actual = numberValue('actualOutput');
        const headcountInput = form.querySelector('[name="contract_headcount"]');
        const headcount = headcountInput?.value ? Number(headcountInput.value) : null;
        const electricityFee = numberValue('actualElectricityFee') ?? 0;
        const receivable = numberValue('guaranteeReceivable');
        const received = numberValue('guaranteeReceived') ?? 0;

        document.getElementById('deviationPreview').value =
            estimated && actual !== null ? `${(((actual - estimated) / estimated) * 100).toFixed(2)}%` : '';
        document.getElementById('perCapitaPreview').value =
            headcount && actual !== null ? ((actual - electricityFee) / headcount).toFixed(2) : '';
        document.getElementById('guaranteeUnreceivedPreview').value =
            receivable !== null ? (receivable - received).toFixed(2) : '';
    }

    yearMonth.addEventListener('change', refreshMode);
    plantId.addEventListener('change', loadInheritance);
    projectName.addEventListener('change', loadInheritance);
    form.addEventListener('input', event => {
        if (event.target === projectName && projectId && projectName.value.trim() !== initialProjectName) {
            projectId.value = '';
        }
        if (event.target.matches('[data-inherited]')) {
            event.target.dataset.autoInherited = '0';
        }
        calculatePreviews();
    });

    refreshMode();
});
</script>
@endpush
