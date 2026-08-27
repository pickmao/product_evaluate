<!DOCTYPE html>
<html lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>获得4次以上的A级评级客户汇总</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/select2.min.css') }}">
    <style>
        /* 表格样式调整 */
        .table {
            width: 100%;
            font-size: 10px;
            /* 减小字体大小 */
            margin-bottom: 0;
            text-align: center;
        }

        .table thead th {
            vertical-align: middle;
            font-weight: 600;
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            border-left: 1px solid #dee2e6;
            border-right: 1px solid #dee2e6;
            padding: 2px 4px !important;
            /* 减小内边距 */
            white-space: nowrap;
            font-size: 10px;
            height: 28px !important;
            /* 更小高度 */
            line-height: 1 !important;
            /* 更小行高 */
        }


        .table tbody td {
            padding: 0 !important;
            /* 减小内边距 */
            vertical-align: middle;
            border: 1px solid #eaeaea;
            font-size: 10px;
            height: 25px;
            min-height: 25px;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        /* 响应式表格容器 */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            min-height: 300px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
        }

        .btn-group-sm .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }


        .page-item.active .page-link {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        /* 无数据状态 */
        .bi-inbox {
            font-size: 4rem;
            color: #dee2e6;
        }

        /* 响应式调整 */
        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.9rem;
            }

            .btn-group {
                flex-direction: column;
                gap: 2px;
            }

            .btn-group .btn {
                width: 60px;
                padding: 2px 5px;
                font-size: 0.8rem;
            }
        }

        .search-card {
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
            border: none;
        }

        .search-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #eaeaea;
            padding: 15px 20px;
            border-radius: 8px 8px 0 0;
        }

        .search-body {
            padding: 20px;
        }

        .form-label {
            font-weight: 500;
            color: #333;
        }

        .btn-search {
            background-color: #0d6efd;
            color: white;
            font-weight: 500;
            padding: 8px 24px;
        }

        .btn-search:hover {
            background-color: #0b5ed7;
        }

        .btn-reset {
            background-color: #6c757d;
            color: white;
            font-weight: 500;
            padding: 8px 24px;
        }

        .btn-reset:hover {
            background-color: #5c636a;
        }

        .select2-container--default .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        .search-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 10px;
        }
    </style>
</head>

<body>
    <div class="container mt-4">
        <x-back-button />
        <div class="row">
            <div class="col-12">
                <div class="card search-card">
                    <div class="search-header">
                        <h5 class="mb-0">数据查询条件</h5>
                    </div>
                    <div class="search-body">
                        <form id="searchForm" action="#" method="GET">
                            <div class="row">

                                <div class="col-md-3 mb-3">
                                    <label for="yearSelect" class="form-label">
                                        <i class="fas fa-calendar-alt me-2"></i>选择年份
                                    </label>
                                    <select id="yearSelect" name="year" class="form-select">
                                        <option value="">请选择年份</option>
                                        @for($i = date('Y') - 3; $i <= date('Y'); $i++)
                                            <option value="{{ $i }}" {{ $i == date('Y') ? 'selected' : '' }}>
                                                {{ $i }}年
                                            </option>
                                        @endfor
                                    </select>
                                </div>

                                <!-- 操作按钮 -->
                                <div class="col-md-3 mb-3 d-flex align-items-end">
                                    <div class="search-actions w-100">
                                        <button type="submit" class="btn btn-search">查询</button>
                                        <button type="button" class="btn btn-reset" id="resetBtn">重置</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- 数据展示区域 -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">A级客户汇总</h5>
                        <div>
                            <span class="badge bg-primary" id="totalCount">共 {{ count($data) }} 条数据</span>
                        </div>
                    </div>
                    <div class="card-body">
                        @if(isset($data) && count($data) > 0)
                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead class="table-light">
                                        <tr>
                                            <th rowspan="2">序号</th>
                                            <th rowspan="2">单位</th>
                                            <th rowspan="2">客户名称</th>
                                            <th colspan="13">客户评级</th>
                                            <th colspan="13">评级得分</th>
                                        </tr>
                                        <tr>
                                            <!-- 评级列 (13列) -->
                                            <th>1月</th>
                                            <th>2月</th>
                                            <th>3月</th>
                                            <th>4月</th>
                                            <th>5月</th>
                                            <th>6月</th>
                                            <th>7月</th>
                                            <th>8月</th>
                                            <th>9月</th>
                                            <th>10月</th>
                                            <th>11月</th>
                                            <th>12月</th>
                                            <th>获A级次数</th>
                                            <!-- 得分列 (13列) -->
                                            <th>1月</th>
                                            <th>2月</th>
                                            <th>3月</th>
                                            <th>4月</th>
                                            <th>5月</th>
                                            <th>6月</th>
                                            <th>7月</th>
                                            <th>8月</th>
                                            <th>9月</th>
                                            <th>10月</th>
                                            <th>11月</th>
                                            <th>12月</th>
                                            <th>备注</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($data as $index => $item)
                                            <tr>
                                                <td>{{ $item['id'] }}</td>
                                                <td>{{ $item['plant_name'] }}</td>
                                                <td>{{ $item['project_name'] }}</td>
                                                @foreach($item['ratings'] as $index1 => $rating)
                                                    <td>{{ $rating }}</td>
                                                @endforeach
                                                <td>{{ $item['rating_stats'] }}</td>
                                                @foreach($item['scores'] as $index2 => $score)
                                                    <td>{{ $score }}</td>
                                                @endforeach
                                                <td>{{ $item['remark'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="text-muted">
                                    共 {{ count($data) }} 条记录
                                </div>
                            </div>


                        @else
                            <div class="text-center py-5">
                                <div class="mb-3">
                                    <i class="bi bi-inbox" style="font-size: 4rem; color: #dee2e6;"></i>
                                </div>
                                <h5 class="text-muted">暂无数据</h5>
                                <p class="text-muted mb-4">请调整查询条件</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 引入必要的JavaScript库 -->
    <script src="{{ asset('vendor/jquery/jquery-3.7.0.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
    <script src="{{ asset('vendor/select2/select2.min.js') }}"></script>

    <script>


        // 重置按钮事件
        $('#resetBtn').on('click', function () {
            // 重置年月选择器
            $('#yearSelect').val('');
        });

        // 表单提交事件
        $('#searchForm').on('submit', function (e) {
            //e.preventDefault();

            // 获取表单数据
            const formData = {
                year: $('#yearSelect').val()
            };

            // 这里可以添加表单验证
            if (!formData.year) {
                alert('请选择年');
                return;
            }

            // 这里可以添加AJAX提交或直接提交表单
            console.log('查询条件:', formData);

            return true;
        });



        // 页面加载时，如果有查询参数，则设置表单值
        function setFormValuesFromUrl() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('year')) {
                $('#yearSelect').val(urlParams.get('year'));
            }
        }

        // 调用URL参数设置函数
        setFormValuesFromUrl();

    </script>
</body>

</html>
