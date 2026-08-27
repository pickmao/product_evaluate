<!DOCTYPE html>
<html lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>同一客户不同分厂评级对比</title>

    <!-- Bootstrap CSS -->
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">

    <!-- Select2 CSS -->
    <link rel="stylesheet" href="{{ asset('vendor/select2/select2.min.css') }}">

    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/all.min.css') }}">
    
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', 'Microsoft YaHei', sans-serif;
            padding-top: 20px;
        }

        .search-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            padding: 25px;
            margin-bottom: 25px;
            border-left: 4px solid #1890ff;
        }

        .search-title {
            color: #333;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eaeaea;
        }

        .form-label {
            font-weight: 500;
            color: #555;
            margin-bottom: 8px;
        }

        .search-btn {
            background: linear-gradient(135deg, #1890ff 0%, #096dd9 100%);
            border: none;
            border-radius: 6px;
            padding: 10px 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(24, 144, 255, 0.3);
        }

        .search-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(24, 144, 255, 0.4);
        }

        .reset-btn {
            background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
            border: none;
            border-radius: 6px;
            padding: 10px 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .reset-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
        }

        .chart-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 25px;
        }

        .chart-header {
            background: linear-gradient(90deg, #1890ff 0%, #36cfc9 100%);
            color: white;
            padding: 18px 25px;
        }

        .chart-title {
            font-weight: 600;
            margin: 0;
            font-size: 18px;
        }

        .chart-body {
            padding: 20px;
            min-height: 400px;
            position: relative;
        }

        .chart-container {
            width: 100%;
            height: 400px;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            border-top: 3px solid #1890ff;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1890ff;
            margin-bottom: 8px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        .stat-trend {
            font-size: 12px;
            color: #52c41a;
        }

        .chart-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .chart-control-btn {
            padding: 6px 15px;
            border-radius: 4px;
            font-size: 14px;
            border: 1px solid #d9d9d9;
            background: white;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .chart-control-btn:hover {
            border-color: #1890ff;
            color: #1890ff;
        }

        .chart-control-btn.active {
            background: #1890ff;
            color: white;
            border-color: #1890ff;
        }

        .loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            border-radius: 10px;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #1890ff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .select2-container--default .select2-selection--single {
            height: 42px;
            border: 1px solid #d9d9d9;
            border-radius: 6px;
            transition: border-color 0.3s ease;
        }

        .select2-container--default .select2-selection--single:hover {
            border-color: #1890ff;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 40px;
            padding-left: 15px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
        }

        .form-control {
            height: 42px;
            border: 1px solid #d9d9d9;
            border-radius: 6px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            border-color: #1890ff;
            box-shadow: 0 0 0 2px rgba(24, 144, 255, 0.2);
        }

        .row.g-3 {
            --bs-gutter-y: 1rem;
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }

        .custom-toast {
            background: white;
            border-left: 4px solid #1890ff;
            border-radius: 4px;
            padding: 15px 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            margin-bottom: 10px;
            min-width: 300px;
            max-width: 400px;
            animation: slideIn 0.3s ease;
            display: flex;
            align-items: center;
        }

        .custom-toast.success {
            border-left-color: #52c41a;
        }

        .custom-toast.error {
            border-left-color: #f5222d;
        }

        .custom-toast.info {
            border-left-color: #1890ff;
        }

        .custom-toast .toast-icon {
            font-size: 18px;
            margin-right: 10px;
        }

        .custom-toast.success .toast-icon {
            color: #52c41a;
        }

        .custom-toast.error .toast-icon {
            color: #f5222d;
        }

        .custom-toast.info .toast-icon {
            color: #1890ff;
        }

        .custom-toast .toast-content {
            flex: 1;
            font-size: 14px;
            color: #333;
        }

        .custom-toast .close-toast {
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            padding: 0;
            margin-left: 10px;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid py-4">
        <x-back-button />
        <div class="mb-4">
            <h1 class="h3 mb-1">同一客户不同分厂评级对比</h1>
            <p class="text-muted mb-0">选择同一客户及其合作分厂，对比各分厂在所选期间的评级变化。</p>
        </div>
        <!-- 搜索栏 -->
        <div class="search-container">
            <h5 class="search-title">
                <i class="fas fa-chart-line me-2"></i>图表分析查询条件
            </h5>

            <form id="chartSearchForm">
                @csrf
                <div class="row g-3">
                    <!-- 年份选择 -->
                    <div class="col-lg-2 col-md-4">
                        <label for="yearSelect" class="form-label">
                            <i class="fas fa-calendar-alt me-2"></i>选择年份
                        </label>
                        <select id="yearSelect" name="year" class="form-select">
                            <option value="">请选择年份</option>
                            @foreach(($availableYears ?? []) as $availableYear)
                                <option value="{{ $availableYear }}" {{ $availableYear == date('Y') ? 'selected' : '' }}>
                                    {{ $availableYear }}年
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <label for="rangeTypeSelect" class="form-label">
                            <i class="fas fa-clock me-2"></i>统计范围
                        </label>
                        <select id="rangeTypeSelect" name="range_type" class="form-select">
                            <option value="year" selected>所选年份</option>
                            <option value="to_date">从所选年份到至今</option>
                        </select>
                    </div>

                    <!-- 客户选择 -->
                    <div class="col-lg-2 col-md-4">
                        <label for="projectSelect" class="form-label">
                            <i class="fas fa-industry me-2"></i>选择客户
                        </label>
                        <select id="projectSelect" name="project_id" class="form-select select2-project">
                            <option value="">请选择客户</option>
                            @if(isset($projects) && count($projects) > 0)
                                @foreach($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- 工厂选择 -->
                    <div class="col-lg-2 col-md-4">
                        <label for="plantSelect" class="form-label">
                            <i class="fas fa-industry me-2"></i>选择工厂
                        </label>
                        <select id="plantSelect" name="plant_id" class="form-select select2-plant" multiple>
                            <option value="">请选择工厂</option>
                            @if(isset($plants) && count($plants) > 0)
                                @foreach($plants as $plant)
                                    <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- 图表类型选择 -->
                    <div class="col-lg-2 col-md-4">
                        <label for="chartTypeSelect" class="form-label">
                            <i class="fas fa-chart-pie me-2"></i>图表类型
                        </label>
                        <select id="chartTypeSelect" name="chart_type" class="form-select">
                            <option value="line">折线图</option>
                            <option value="bar">柱状图</option>
                        </select>
                    </div>

                    <!-- 操作按钮 -->
                    <div class="col-lg-2 col-md-4 d-flex align-items-end">
                        <div class="d-flex gap-2 w-100">
                            <button type="submit" class="btn btn-primary search-btn flex-grow-1">
                                <i class="fas fa-search me-2"></i>生成图表
                            </button>
                            <button type="button" class="btn btn-secondary reset-btn" id="resetBtn">
                                <i class="fas fa-redo me-2"></i>重置
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <!-- 图表卡片 -->
        <div class="chart-card">
            <div class="chart-header d-flex justify-content-between align-items-center">
                <h5 class="chart-title" id="chartTitle">
                    <i class="fas fa-chart-bar me-2"></i>工厂评分趋势
                </h5>
                <div class="chart-controls">
                    <button class="chart-control-btn" id="exportChart" title="导出图片">
                        <i class="fas fa-download"></i>
                    </button>
                    <button class="chart-control-btn" id="fullscreenChart" title="全屏查看">
                        <i class="fas fa-expand"></i>
                    </button>
                    <!--
                    <button class="chart-control-btn active" data-type="line" title="折线图">
                        <i class="fas fa-chart-line"></i>
                    </button>
                    <button class="chart-control-btn" data-type="bar" title="柱状图">
                        <i class="fas fa-chart-bar"></i>
                    </button>
                    -->
                </div>
            </div>
            <div class="chart-body">
                <!-- 加载中 -->
                <div class="loading-overlay" id="chartLoading" style="display: none;">
                    <div class="loading-spinner"></div>
                    <div class="ms-3">正在生成图表...</div>
                </div>

                <!-- 图表容器 -->
                <div id="mainChart" class="chart-container"></div>

            </div>
        </div>

    </div>

    <!-- Toast容器 -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- JavaScript 文件 - 正确的加载顺序 -->
    <!-- 1. 先加载 jQuery -->
    <script src="{{ asset('vendor/jquery/jquery-3.7.0.min.js') }}"></script>

    <!-- 2. 加载其他依赖库 <script src="https://cdn.jsdelivr.net/npm/echarts@5.4.3/dist/echarts.min.js"></script> -->
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/select2/select2.min.js') }}"></script>
    <script src="{{ asset("vendor/echarts/echarts.min.js") }}"></script>
    

    <!-- 3. 最后加载我们的JavaScript代码 -->
    <script>
        // 全局变量
        let chartInstance = null;
        let currentChartType = 'line';
        let currentData = null;
        const projectPlantMap = @json($projectPlantMap ?? []);

        // DOM 加载完成后执行
        $(document).ready(function () {
            console.log('页面加载完成，开始初始化...');

            // 检查依赖库
            if (typeof $ === 'undefined') {
                console.error('jQuery 未加载');
                return;
            }

            if (typeof echarts === 'undefined') {
                console.error('ECharts 未加载');
                return;
            }

            // 初始化图表
            initChart();

            // 初始化Select2
            $('.select2-plant').select2({
                placeholder: "请选择工厂",
                allowClear: true,
                closeOnSelect: false,
                width: '100%'
            });

            $('#projectSelect').select2({
                placeholder: '请选择客户',
                allowClear: true,
                width: '100%',
                templateResult: function (data) {
                    return data.element?.hidden ? null : data.text;
                }
            });

            $('#plantSelect').on('change', function () {
                const year = $('#yearSelect').val();
                const rangeType = $('#rangeTypeSelect').val();
                syncProjectsByPlants($('#plantSelect').val() || [], year, rangeType);
                syncPlantsByProject($('#projectSelect').val(), year, rangeType, true);
            });

            $('#projectSelect').on('change', function () {
                syncPlantsByProject($('#projectSelect').val(), $('#yearSelect').val(), $('#rangeTypeSelect').val());
            });

            $('#yearSelect, #rangeTypeSelect').on('change', function () {
                const year = $('#yearSelect').val();
                const rangeType = $('#rangeTypeSelect').val();
                syncProjectsByYear(year, rangeType);
                syncPlantsByProject($('#projectSelect').val(), year, rangeType);
                syncProjectsByPlants($('#plantSelect').val() || [], year, rangeType);
            });

            syncProjectsByYear($('#yearSelect').val(), $('#rangeTypeSelect').val());
            syncPlantsByProject($('#projectSelect').val(), $('#yearSelect').val(), $('#rangeTypeSelect').val());
            syncProjectsByPlants($('#plantSelect').val() || [], $('#yearSelect').val(), $('#rangeTypeSelect').val());

            // 表单提交事件
            $('#chartSearchForm').on('submit', function (e) {
                e.preventDefault();
                loadChartData();
            });

            // 重置按钮
            $('#resetBtn').on('click', function () {
                $('#yearSelect').val('');
                $('#rangeTypeSelect').val('year');
                $('#plantSelect').val([]).trigger('change');
                $('#projectSelect').val('').trigger('change');
                $('#chartTypeSelect').val('line');
                currentChartType = 'line';
                resetChartControls();

                // 重置图表
                resetChart();

                // 隐藏统计卡片
                $('#statsSection').hide();

                showInfoToast('已重置查询条件');
            });

            // 图表类型切换按钮
            $('.chart-control-btn[data-type]').on('click', function () {

                const type = $(this).data('type');
                currentChartType = type;

                // 更新按钮状态
                $('.chart-control-btn[data-type]').removeClass('active');
                $(this).addClass('active');

                // 更新下拉框
                $('#chartTypeSelect').val(type);
                /*
                // 重新加载图表数据（如果有数据）
                if (currentData) {
                    const newData = { ...currentData, chart_type: type };
                    renderChart(newData);
                    updateChartTitle(newData);
                } else if ($('#plantSelect').val() && $('#yearSelect').val()) {
                    loadChartData();
                }
                */
                loadChartData();
            });

            // 导出图表
            $('#exportChart').on('click', function () {
                if (chartInstance) {
                    const plantName = $('#plantSelect option:selected').text() || '未知工厂';
                    const periodLabel = currentData ? getPeriodLabel(currentData) : ($('#yearSelect').val() || new Date().getFullYear());

                    const url = chartInstance.getDataURL({
                        type: 'png',
                        pixelRatio: 2,
                        backgroundColor: '#fff'
                    });

                    const link = document.createElement('a');
                    link.href = url;
                    link.download = `工厂评分图表_${plantName}_${periodLabel}_${new Date().getTime()}.png`;
                    link.click();

                    showSuccessToast('图表导出成功');
                } else {
                    showErrorToast('请先生成图表');
                }
            });

            // 全屏查看
            $('#fullscreenChart').on('click', function () {
                const chartDom = document.getElementById('mainChart');
                if (chartDom.requestFullscreen) {
                    chartDom.requestFullscreen();
                } else if (chartDom.webkitRequestFullscreen) {
                    chartDom.webkitRequestFullscreen();
                } else if (chartDom.msRequestFullscreen) {
                    chartDom.msRequestFullscreen();
                }
            });

            // 高级选项切换
            $('#showAvgLine, #showDataLabels, #smoothLine').on('change', function () {
                if (currentData) {
                    renderChart(currentData);
                }
            });

            console.log('初始化完成');
        });

        // 初始化图表
        function initChart() {
            const chartDom = document.getElementById('mainChart');
            if (!chartDom) {
                console.error('找不到图表容器 #mainChart');
                return;
            }

            chartInstance = echarts.init(chartDom);
        }

        // 加载图表数据
        function loadChartData() {
            const year = $('#yearSelect').val();
            const rangeType = $('#rangeTypeSelect').val();
            const plantId = $('#plantSelect').val() || [];
            const projectId = $('#projectSelect').val() || '';
            const chartType = $('#chartTypeSelect').val();

            // 验证输入
            if (!year) {
                showErrorToast('请选择年份');
                $('#yearSelect').focus();
                return;
            }

            if (plantId.length < 2) {
                showErrorToast('请至少选择两个工厂进行对比');
                return;
            }
            if (!projectId) {
                showErrorToast('请选择客户');
                return;
            }
            // 显示加载中
            $('#chartLoading').show();
            chartInstance.showLoading({
                text: '正在加载数据...',
                color: '#1890ff',
                textColor: '#000',
                maskColor: 'rgba(255, 255, 255, 0.9)'
            });

            // 构建请求数据
            const requestData = {
                year: year,
                range_type: rangeType,
                plant_id: plantId,
                project_id: projectId,
                chart_type: chartType
            };

            console.log('发送请求:', requestData);

            // 发送AJAX请求
            $.ajax({
                url: "{{ route('charts.contrast') }}",
                method: 'GET',
                data: requestData,
                dataType: 'json',
                timeout: 30000,
                success: function (response) {
                    console.log('收到响应:', response);
                    $('#chartLoading').hide();
                    chartInstance.hideLoading();
                    resetChart();
                    if (response.success) {
                        // 保存当前数据
                        currentData = response.data;
                        currentChartType = response.data.chart_type;

                        // 渲染图表
                        renderChart(response.data);

                        // 更新图表标题
                        updateChartTitle(response.data);

                        // 显示成功消息
                        showSuccessToast('图表生成成功');
                    } else {
                        showErrorToast(response.message || '数据加载失败');
                    }
                },
                error: function (xhr, status, error) {
                    console.error('请求失败:', status, error);
                    $('#chartLoading').hide();
                    chartInstance.hideLoading();

                    let errorMessage = '请求失败，请重试';

                    if (xhr.status === 422) {
                        const errors = xhr.responseJSON?.errors;
                        if (errors) {
                            errorMessage = Object.values(errors).flat().join(', ');
                        }
                    } else if (xhr.status === 404) {
                        errorMessage = '请求的资源不存在';
                    } else if (xhr.status === 500) {
                        errorMessage = '服务器错误，请稍后重试';
                    } else if (status === 'timeout') {
                        errorMessage = '请求超时，请检查网络连接';
                    } else if (status === 'abort') {
                        errorMessage = '请求被取消';
                    } else if (status === 'parsererror') {
                        errorMessage = '数据解析错误';
                    }

                    showErrorToast(errorMessage);
                    resetChart();
                }
            });
        }

        function syncPlantsByProject(projectId, year, rangeType, preserveSelection = false) {
            const plantSelect = $('#plantSelect');
            const availablePlantIds = new Set(
                projectId
                    ? getMappedIdsByRange(projectPlantMap[projectId], year, rangeType)
                    : getAvailablePlantIdsByYear(year, rangeType)
            );
            const currentPlantIds = (plantSelect.val() || []).map(String);

            plantSelect.find('option').each(function () {
                const option = $(this);
                const optionValue = String(option.val() || '');

                if (!optionValue) {
                    return;
                }

                const visible = !year || availablePlantIds.has(optionValue);
                option.prop('disabled', !visible);
                option.prop('hidden', !visible);
            });

            const nextPlantIds = projectId
                ? (preserveSelection
                    ? currentPlantIds.filter(plantId => !year || availablePlantIds.has(plantId))
                    : [...availablePlantIds])
                : [];

            if (currentPlantIds.join('|') !== nextPlantIds.join('|')) {
                plantSelect.val(nextPlantIds).trigger('change.select2');
                return;
            }

            plantSelect.trigger('change.select2');
        }

        function syncProjectsByYear(year, rangeType) {
            const projectSelect = $('#projectSelect');
            const availableProjectIds = getAvailableProjectIdsByYear(year, rangeType);
            const selectedProjectId = String(projectSelect.val() || '');

            projectSelect.find('option').each(function () {
                const option = $(this);
                const optionValue = String(option.val() || '');

                if (!optionValue) {
                    option.prop('disabled', false);
                    option.prop('hidden', false);
                    return;
                }

                const visible = !year || availableProjectIds.includes(optionValue);
                option.prop('disabled', !visible);
                option.prop('hidden', !visible);
            });

            if (selectedProjectId && year && !availableProjectIds.includes(selectedProjectId)) {
                projectSelect.val('').trigger('change.select2');
                return;
            }

            projectSelect.trigger('change.select2');
        }

        function getAvailableProjectIdsByYear(year, rangeType) {
            if (!year) {
                return [];
            }

            const ids = new Set();
            Object.entries(projectPlantMap).forEach(([projectId, yearMap]) => {
                if (getMappedIdsByRange(yearMap, year, rangeType).length >= 2) {
                    ids.add(String(projectId));
                }
            });

            return [...ids];
        }

        function getAvailablePlantIdsByYear(year, rangeType) {
            if (!year) {
                return [];
            }

            const ids = new Set();
            Object.values(projectPlantMap).forEach(yearMap => {
                getMappedIdsByRange(yearMap, year, rangeType).forEach(plantId => ids.add(String(plantId)));
            });

            return [...ids];
        }

        function syncProjectsByPlants(plantIds, year, rangeType) {
            const normalizedPlantIds = (plantIds || []).map(String).filter(Boolean);
            const projectSelect = $('#projectSelect');
            const availableProjectIds = getAvailableProjectIdsByPlants(normalizedPlantIds, year, rangeType);
            const selectedProjectId = String(projectSelect.val() || '');

            if (normalizedPlantIds.length === 0) {
                syncProjectsByYear(year, rangeType);
                return;
            }

            projectSelect.find('option').each(function () {
                const option = $(this);
                const optionValue = String(option.val() || '');

                if (!optionValue) {
                    option.prop('disabled', false);
                    option.prop('hidden', false);
                    return;
                }

                const visible = !year || availableProjectIds.includes(optionValue);
                option.prop('disabled', !visible);
                option.prop('hidden', !visible);
            });

            if (selectedProjectId && year && !availableProjectIds.includes(selectedProjectId)) {
                projectSelect.val('').trigger('change.select2');
                return;
            }

            projectSelect.trigger('change.select2');
        }

        function getAvailableProjectIdsByPlants(plantIds, year, rangeType) {
            if (!year || plantIds.length === 0) {
                return [];
            }

            const ids = new Set();
            Object.entries(projectPlantMap).forEach(([projectId, yearMap]) => {
                const availablePlantIds = getMappedIdsByRange(yearMap, year, rangeType);
                if (
                    availablePlantIds.length >= 2
                    && plantIds.some(plantId => availablePlantIds.includes(String(plantId)))
                ) {
                    ids.add(String(projectId));
                }
            });

            return [...ids];
        }

        function getMappedIdsByRange(yearMap, year, rangeType) {
            if (!yearMap || !year) {
                return [];
            }

            const years = Object.keys(yearMap)
                .filter(mapYear => rangeType === 'to_date' ? parseInt(mapYear, 10) >= parseInt(year, 10) : mapYear === year)
                .sort();

            return [...new Set(
                years.flatMap(mapYear => (yearMap[mapYear] || []).map(String))
            )];
        }

        // 渲染图表
        function renderChart(data) {
            if (!data) {
                console.error('没有数据可渲染');
                return;
            }

            const showAvgLine = $('#showAvgLine').is(':checked');
            const showLabels = $('#showDataLabels').is(':checked');
            const smoothLine = $('#smoothLine').is(':checked');

            // 格式化月份显示
            const monthNames = data.months.map(month => {
                return formatMonthLabel(month, data.range_type);
            });

            // 根据图表类型配置
            let seriesConfig = [];
            let gridConfig = {};
            let xAxisConfig = null;
            let yAxisConfig = null;
            let legendConfig = data.legend;
            let dataZoomConfig = [];
            let option = null;

            switch (data.chart_type) {
                case 'line':
                    // 折线图
                    option = null;
                    seriesConfig = data.scores;

                    gridConfig = {
                        left: '3%',
                        right: '4%',
                        bottom: '12%',
                        containLabel: true
                    };

                    xAxisConfig = {
                        type: 'category',
                        data: monthNames,
                        boundaryGap: false,
                        axisLabel: {
                            rotate: data.range_type === 'to_date' ? 45 : 0
                        }
                    };

                    yAxisConfig = {
                        value: '得分',
                        min: 0,
                        max: 100,
                        interval: 5
                    };

                    // 配置图表
                    option = {
                        title: {
                            text: `${data.project_name} ${getPeriodLabel(data)}评分统计`,
                            left: 'center',
                            top: 10,
                            textStyle: {
                                fontSize: 18,
                                fontWeight: 'bold'
                            }
                        },
                        tooltip: {
                            trigger: 'axis',
                            formatter: function (params) {
                                const index = params[0].dataIndex;
                                const originalMonth = data.months[index];
                                const dataCount = data.data_counts ? data.data_counts[index] : 0;

                                let html = `<div style="font-weight: bold;">${formatMonthLabel(originalMonth, data.range_type)}</div>`;
                                params.forEach(item => {
                                    html += `
                            <div style="color:${item.color}; margin: 2px 0;">
                                ● ${item.seriesName}: ${item.value}分
                            </div>
                        `;
                                });

                                if (dataCount > 0) {
                                    html += `<div style="color:#666; margin-top:5px;">数据记录: ${dataCount}条</div>`;
                                }

                                return html;
                            }
                        },
                        legend: legendConfig,
                        grid: gridConfig,
                        xAxis: xAxisConfig,
                        yAxis: yAxisConfig,
                        series: seriesConfig
                    };
                    break;

                case 'bar':
                    // 柱状图
                    option = {
                        title: {
                            text: `${data.project_name} ${getPeriodLabel(data)}评分统计`,
                            left: 'center',
                            top: 10,
                            textStyle: {
                                fontSize: 18,
                                fontWeight: 'bold'
                            }
                        },
                        tooltip: {
                            trigger: 'axis',
                            axisPointer: {
                                type: 'shadow'
                            }
                        },
                        legend: legendConfig,
                        toolbox: {
                            show: true,
                            orient: 'vertical',
                            left: 'right',
                            top: 'center',
                            feature: {
                                mark: { show: true },
                                dataView: { show: true, readOnly: false },
                                magicType: { show: true, type: ['line', 'bar', 'stack'] },
                                restore: { show: true },
                                saveAsImage: { show: true }
                            }
                        },
                        xAxis: {
                            type: 'category',
                            axisTick: { show: false },
                            data: monthNames,
                            axisLabel: {
                                rotate: data.range_type === 'to_date' ? 45 : 0
                            }
                        }
                        ,
                        yAxis: {
                            type: 'value'
                        },
                        series: data.scores
                    };

                    break;

                default:
                    // 默认使用折线图
                    seriesConfig = [{
                        name: '平均分',
                        type: 'line',
                        data: data.scores
                    }];
            }



            chartInstance.setOption(option);
            // 窗口大小变化时重置图表大小
            $(window).resize(function () {
                if (chartInstance) {
                    chartInstance.resize();
                }
            });
        }

        // 更新图表标题
        function updateChartTitle(data) {
            const chartTitles = {
                'line': '趋势图',
                'bar': '柱状图'
            };

            const title = `${data.project_name} ${getPeriodLabel(data)}评分${chartTitles[data.chart_type] || '统计图'}`;
            $('#chartTitle').html(`<i class="fas fa-chart-${data.chart_type === 'line' ? 'line' : 'bar'} me-2"></i>${title}`);
        }

        function getPeriodLabel(data) {
            return data.range_type === 'to_date' ? `${data.year}\u5E74\u81F3\u4ECA` : `${data.year}\u5E74`;
        }

        function formatMonthLabel(month, rangeType) {
            const monthText = String(month || '');
            const parts = monthText.split('-');

            if (parts.length < 2) {
                return monthText;
            }

            if (rangeType === 'to_date') {
                return `${parts[0]}-${parts[1]}`;
            }

            return `${parseInt(parts[1], 10)}\u6708`;
        }

        // 重置图表
        function resetChart() {
            if (chartInstance) {
                chartInstance.clear();
                chartInstance.setOption({
                    title: {
                        text: '请选择查询条件生成图表',
                        left: 'center',
                        top: 'center',
                        textStyle: {
                            fontSize: 16,
                            color: '#999'
                        }
                    },
                    series: []
                }, true);
            }

            currentData = null;
        }

        // 重置图表控制按钮
        function resetChartControls() {
            $('.chart-control-btn[data-type]').removeClass('active');
            $('.chart-control-btn[data-type="line"]').addClass('active');
        }

        // 消息提示函数
        function showToast(message, type = 'info') {
            const toastContainer = document.getElementById('toastContainer');
            if (!toastContainer) return;

            const toastId = 'toast-' + Date.now();
            const icons = {
                success: 'fas fa-check-circle',
                error: 'fas fa-exclamation-circle',
                info: 'fas fa-info-circle'
            };

            const toast = document.createElement('div');
            toast.className = `custom-toast ${type}`;
            toast.id = toastId;
            toast.innerHTML = `
            <i class="${icons[type]} toast-icon"></i>
            <div class="toast-content">${message}</div>
            <button class="close-toast">
                <i class="fas fa-times"></i>
            </button>
        `;

            toastContainer.appendChild(toast);

            // 点击关闭
            const closeBtn = toast.querySelector('.close-toast');
            closeBtn.addEventListener('click', function () {
                toast.remove();
            });

            // 5秒后自动关闭
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.remove();
                }
            }, 5000);
        }

        function showSuccessToast(message) {
            showToast(message, 'success');
        }

        function showErrorToast(message) {
            showToast(message, 'error');
        }

        function showInfoToast(message) {
            showToast(message, 'info');
        }

        // 导出函数（供其他页面使用）
        window.exportChartImage = function () {
            if (chartInstance) {
                const url = chartInstance.getDataURL({
                    type: 'png',
                    pixelRatio: 2,
                    backgroundColor: '#fff'
                });

                const link = document.createElement('a');
                link.href = url;
                link.download = `工厂评分图表_${new Date().getTime()}.png`;
                link.click();
                return true;
            }
            return false;
        };

        // 重新加载数据函数
        window.reloadChartData = function () {
            if ($('#plantSelect').val() && $('#yearSelect').val()) {
                loadChartData();
            }
        };
    </script>
</body>

</html>
