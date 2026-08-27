<x-app-layout>
@section('title', '上传导入')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="mb-1">上传导入</h1>
            <div class="text-muted">系统根据导入数据年份自动识别新旧模板</div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('data.import.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">导入文件</label>
                        <input type="file" name="source_file" class="form-control" accept=".csv,.txt,.xlsx,.xls" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">默认年月</label>
                        <input type="month" name="year_month" class="form-control" value="{{ old('year_month', $defaultYearMonth) }}">
                    </div>
                    <div class="col-md-3">
                        <div class="form-check mt-4 pt-2">
                            <input type="hidden" name="replace" value="0">
                            <input type="checkbox" name="replace" value="1" class="form-check-input" id="replaceExisting" checked>
                            <label class="form-check-label" for="replaceExisting">覆盖同年月的已有数据</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info mb-0">
                            <div class="fw-semibold mb-1">支持的字段</div>
                            <div class="small">
                                2025 年及以前继续使用原模板；2026 年及以后使用新版分组表头 Excel。
                                系统导出的文件可以直接再次导入。
                                如果文件里只有“客户名称”或“项目名称”，系统会自动匹配项目；如果找不到对应项目，会直接创建新项目。
                                若文件里有“分厂/一厂/二厂”这类分组行，会自动继承为工厂。
                                超期天数、回收周期天数如在文件中填写，则以导入值为准；留空时由系统按日期计算。
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">开始导入</button>
                        <a href="{{ route('data.export', ['year_month' => old('year_month', $defaultYearMonth)]) }}"
                           class="btn btn-outline-primary ms-2">下载当前年度模板</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
</x-app-layout>
