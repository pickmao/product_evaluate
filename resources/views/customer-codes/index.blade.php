<x-app-layout>
@section('title', '客户编号管理')

@section('content')
<div class="customer-code-page">
    <div class="d-flex justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="text-uppercase text-success fw-bold small mb-1">管理员维护</div>
            <h1 class="mb-1">客户编号管理</h1>
            <div class="text-muted">新增编号会沿用所选分厂当前前缀，并从现有最大编号自动加一。</div>
        </div>
        <a href="{{ route('data.index') }}" class="btn btn-outline-dark">返回基础数据</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header"><strong>新增客户编号</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('customer-codes.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-2">
                    <label class="form-label">分厂</label>
                    <select id="newCodePlant" name="plant_id" class="form-select" required>
                        <option value="">请选择</option>
                        @foreach($plants as $plant)
                            <option value="{{ $plant->id }}" @selected(old('plant_id') == $plant->id)>{{ $plant->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">客户名称</label>
                    <select name="project_id" class="form-select" required>
                        <option value="">请选择</option>
                        @foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">客户编号</label>
                    <input id="nextCustomerCode" class="form-control code-input" value="" readonly
                           placeholder="选择分厂后自动生成">
                    <div id="nextCodeHint" class="form-text">系统按该分厂现有最大编号自动加一。</div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">简称</label>
                    <input name="short_name" class="form-control" maxlength="64" placeholder="例如 京泉华">
                </div>
                <div class="col-md-2"><button class="btn btn-success w-100">新增编号</button></div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('customer-codes.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">分厂</label>
                    <select name="plant_id" class="form-select">
                        <option value="">全部分厂</option>
                        @foreach($plants as $plant)
                            <option value="{{ $plant->id }}" @selected(($filters['plant_id'] ?? '') == $plant->id)>{{ $plant->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">编号、客户或简称</label>
                    <input name="keyword" class="form-control" value="{{ $filters['keyword'] ?? '' }}" placeholder="输入关键字">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button class="btn btn-dark flex-fill">查询</button>
                    <a href="{{ route('customer-codes.index') }}" class="btn btn-outline-secondary flex-fill">重置</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>编号明细</strong><span class="badge bg-dark">共 {{ $codes->total() }} 条</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark"><tr><th>分厂</th><th>客户名称</th><th>客户编号</th><th>简称</th><th style="width:110px">操作</th></tr></thead>
                <tbody>
                @forelse($codes as $code)
                    <tr>
                        <td>{{ $code->plant?->name }}</td>
                        <td>{{ $code->project?->name }}</td>
                        <td colspan="3" class="p-0">
                            <form method="POST" action="{{ route('customer-codes.update', $code) }}" class="row g-0 align-items-center">
                                @csrf
                                @method('PUT')
                                <div class="col-4 p-2"><input name="customer_code" class="form-control code-input" value="{{ $code->customer_code }}" maxlength="5" pattern="\d{5}" required></div>
                                <div class="col-5 p-2"><input name="short_name" class="form-control" value="{{ $code->short_name }}" maxlength="64"></div>
                                <div class="col-3 p-2"><button class="btn btn-sm btn-outline-primary w-100">保存修改</button></div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5">暂无客户编号</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($codes->hasPages())<div class="card-footer">{{ $codes->links() }}</div>@endif
    </div>
</div>

@push('styles')
<style>
    .customer-code-page .card { border: 1px solid rgba(29,42,47,.1); border-radius: 16px; box-shadow: 0 8px 24px rgba(36,55,70,.06); }
    .customer-code-page .card:hover { transform: none; }
    .customer-code-page th { white-space: nowrap; }
    .customer-code-page .code-input { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700; letter-spacing: .08em; }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const plantSelect = document.getElementById('newCodePlant');
        const codeInput = document.getElementById('nextCustomerCode');
        const codeHint = document.getElementById('nextCodeHint');
        const nextCodes = @json($nextCodes ?? []);

        function syncNextCode() {
            const nextCode = nextCodes[String(plantSelect.value || '')] || '';
            codeInput.value = nextCode;
            codeHint.textContent = nextCode
                ? `将自动生成：${nextCode}`
                : (plantSelect.value ? '该分厂暂无可延续编号，请先检查现有编号。' : '系统按该分厂现有最大编号自动加一。');
            codeHint.classList.toggle('text-danger', Boolean(plantSelect.value && !nextCode));
        }

        plantSelect.addEventListener('change', syncNextCode);
        syncNextCode();
    });
</script>
@endpush
@endsection
</x-app-layout>
