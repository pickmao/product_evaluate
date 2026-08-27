<x-app-layout>

@section('title', '工厂信息')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>🏭 工程详细信息</h1>
        <a href="/" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i> 返回首页
        </a>
    </div>

    <!-- 搜索和过滤 -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" id="searchInput" placeholder="搜索工程名称或描述...">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" id="searchBtn">
                        <i class="bi bi-search"></i> 搜索
                    </button>
                </div>
                <div class="col-md-3 text-end">
                    <button class="btn btn-success" id="exportBtn">
                        <i class="bi bi-download"></i> 导出数据
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 工厂信息表格 -->
    <div class="card">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h4 class="mb-0">工程列表</h4>
            <span class="badge bg-primary">共 {{ $projects->count() }} 个工厂</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0" id="projectsTable">
                    <thead class="table-dark">
                    <tr>
                        <th width="60">ID</th>
                        <th>工厂名称</th>
                        <th>描述</th>
                        <th>预算</th>
                        <th>实际成本</th>
                        <th width="150">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($projects as $project)
                        <tr>
                            <td>{{ $project->id }}</td>
                            <td>
                                <strong>{{ $project->name }}</strong>
                            </td>
                            <td>{{ $project->desc ?? '暂无描述' }}</td>
                            <td>
                                {{ $project->budget ?? random_int(50, 500) }}
                            </td>
                            <td>
                                {{ $project->actual_cost ?? random_int(50, 500) }}
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary view-btn" data-id="{{ $project->id }}">
                                        <i class="bi bi-eye">详情</i>
                                    </button>
                                    <button class="btn btn-outline-warning edit-btn" data-id="{{ $project->id }}">
                                        <i class="bi bi-pencil">编辑</i>
                                    </button>
                                    <button class="btn btn-outline-danger delete-btn" data-id="{{ $project->id }}">
                                        <i class="bi bi-trash">删除</i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    显示 1 到 {{ $projects->count() }} 条，共 {{ $projects->count() }} 条记录
                </div>
                <div>
                    <button class="btn btn-sm btn-outline-secondary" id="prevBtn">上一页</button>
                    <span class="mx-2">第 1 页</span>
                    <button class="btn btn-sm btn-outline-secondary" id="nextBtn">下一页</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 工厂详情模态框 -->
    <div class="modal fade" id="projectModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">工厂详情</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="projectDetails">
                    <!-- 详情内容将通过JS动态加载 -->
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">加载中...</span>
                        </div>
                        <p class="mt-2">加载工厂信息...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // 搜索功能
                document.getElementById('searchBtn').addEventListener('click', function() {
                    const searchText = document.getElementById('searchInput').value.toLowerCase();
                    const regionFilter = document.getElementById('regionFilter').value;

                    const rows = document.querySelectorAll('#projectsTable tbody tr');
                    rows.forEach(row => {
                        const name = row.cells[1].textContent.toLowerCase();
                        const desc = row.cells[2].textContent.toLowerCase();
                        const region = row.cells[3].textContent;

                        const nameMatch = name.includes(searchText);
                        const descMatch = desc.includes(searchText);
                        const regionMatch = !regionFilter || region.includes(regionFilter);

                        row.style.display = (nameMatch || descMatch) && regionMatch ? '' : 'none';
                    });
                });

                // 查看详情
                document.querySelectorAll('.view-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const projectId = this.getAttribute('data-id');
                        const modal = new bootstrap.Modal(document.getElementById('projectModal'));

                        // 模拟加载详情数据
                        document.getElementById('projectDetails').innerHTML = `
                <h4>工厂 #${projectId} 详细信息</h4>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>工厂名称：</strong> ${document.querySelector(`tr td:nth-child(2) strong`).textContent}</p>
                        <p><strong>所在区域：</strong> ${document.querySelector(`tr td:nth-child(4) span`).textContent}</p>
                        <p><strong>员工数量：</strong> ${document.querySelector(`tr td:nth-child(5)`).textContent}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>产能等级：</strong> ${document.querySelector(`tr td:nth-child(6) span`).textContent}</p>
                        <p><strong>运营状态：</strong> ${document.querySelector(`tr td:nth-child(7) span`).textContent}</p>
                        <p><strong>创建时间：</strong> ${new Date().toLocaleDateString()}</p>
                    </div>
                </div>
                <div class="mt-3">
                    <h5>工厂描述</h5>
                    <p>${document.querySelector(`tr td:nth-child(3)`).textContent}</p>
                </div>
            `;

                        modal.show();
                    });
                });

                // 导出按钮
                document.getElementById('exportBtn').addEventListener('click', function() {
                    alert('导出功能开发中...');
                });

                // 表格排序
                const table = document.getElementById('projectsTable');
                const headers = table.querySelectorAll('thead th');
                headers.forEach((header, index) => {
                    header.style.cursor = 'pointer';
                    header.addEventListener('click', () => {
                        sortTable(index);
                    });
                });

                function sortTable(column) {
                    const tbody = table.querySelector('tbody');
                    const rows = Array.from(tbody.querySelectorAll('tr'));

                    rows.sort((a, b) => {
                        const aText = a.cells[column].textContent;
                        const bText = b.cells[column].textContent;

                        if (column === 0 || column === 4) { // ID 或员工数量
                            return parseInt(aText) - parseInt(bText);
                        }
                        return aText.localeCompare(bText);
                    });

                    // 重新插入排序后的行
                    rows.forEach(row => tbody.appendChild(row));
                }
            });
        </script>
    @endpush
@endsection
</x-app-layout>
