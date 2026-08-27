<!DOCTYPE html>
<html lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>评级结果统计</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/select2/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/all.min.css') }}">
    <style>
        body {
            background: #f8f9fa;
            font-family: "Segoe UI", "Microsoft YaHei", sans-serif;
            padding-top: 20px;
        }

        .search-container,
        .chart-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }

        .search-container {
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
            box-shadow: 0 2px 8px rgba(24, 144, 255, 0.3);
        }

        .reset-btn {
            background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
            border: none;
            border-radius: 6px;
            padding: 10px 25px;
            font-weight: 500;
        }

        .chart-card {
            overflow: visible;
        }

        .chart-header {
            background: linear-gradient(90deg, #1890ff 0%, #36cfc9 100%);
            color: #fff;
            padding: 18px 25px;
            border-radius: 10px 10px 0 0;
        }

        .chart-title {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }

        .chart-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .chart-control-btn {
            padding: 6px 15px;
            border-radius: 4px;
            border: 1px solid #d9d9d9;
            background: #fff;
            cursor: pointer;
        }

        .chart-body {
            padding: 10px 5px 20px;
            position: relative;
            overflow: visible;
            min-height: 420px;
        }

        .chart-container {
            width: 100%;
            min-height: 400px;
        }

        .loading-overlay {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.88);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10;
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
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 40px;
            padding-left: 15px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }

        .custom-toast {
            background: #fff;
            border-left: 4px solid #1890ff;
            border-radius: 4px;
            padding: 15px 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            margin-bottom: 10px;
            min-width: 300px;
            max-width: 420px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .toast-icon.success {
            color: #52c41a;
        }

        .toast-icon.error {
            color: #f5222d;
        }

        .toast-icon.info {
            color: #1890ff;
        }

        .toast-content {
            flex: 1;
            color: #333;
            font-size: 14px;
        }

        .close-toast {
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            padding: 0;
        }
    </style>
</head>

<body>
    <div class="container-fluid py-4">
        <x-back-button />

        <div class="search-container">
            <h5 class="search-title">
                <i class="fas fa-chart-pie me-2"></i>图表分析查询条件
            </h5>

            <form id="chartSearchForm">
                @csrf
                <div class="row g-3">
                    <div class="col-md-2">
                        <label for="yearSelect" class="form-label">
                            <i class="fas fa-calendar-alt me-2"></i>选择年份
                        </label>
                        <select id="yearSelect" name="year" class="form-select">
                            <option value="">请选择年份</option>
                            @foreach(($availableYears ?? [date('Y')]) as $availableYear)
                                <option value="{{ $availableYear }}" @selected((string) $availableYear === date('Y'))>
                                    {{ $availableYear }}年
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="plantSelect" class="form-label">
                            <i class="fas fa-industry me-2"></i>选择分厂
                        </label>
                        <select id="plantSelect" name="plant_id" class="form-select">
                            <option value="">全部分厂</option>
                            @foreach(($plants ?? []) as $plant)
                                <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="projectSelect" class="form-label">
                            <i class="fas fa-building me-2"></i>选择客户
                        </label>
                        <select id="projectSelect" name="project_id" class="form-select">
                            <option value="">全部客户</option>
                            @foreach(($projects ?? []) as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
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

        <div class="chart-card">
            <div class="chart-header d-flex justify-content-between align-items-center">
                <h5 class="chart-title" id="chartTitle">
                    <i class="fas fa-chart-pie me-2"></i>评级结果统计
                </h5>
                <div class="chart-controls">
                    <button class="chart-control-btn" id="exportChart" title="导出图片">
                        <i class="fas fa-download"></i>
                    </button>
                    <button class="chart-control-btn" id="fullscreenChart" title="全屏查看">
                        <i class="fas fa-expand"></i>
                    </button>
                </div>
            </div>
            <div class="chart-body">
                <div class="loading-overlay" id="chartLoading">
                    <div class="d-flex align-items-center gap-3">
                        <div class="loading-spinner"></div>
                        <div>正在生成图表...</div>
                    </div>
                </div>
                <div id="mainChart" class="chart-container"></div>
            </div>
        </div>
    </div>

    <div class="toast-container" id="toastContainer"></div>

    <script src="{{ asset('vendor/jquery/jquery-3.7.0.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/select2/select2.min.js') }}"></script>
    <script src="{{ asset('vendor/echarts/echarts.min.js') }}"></script>

    <script>
        let chartInstance = null;
        let currentData = null;
        let currentScope = {
            year: '',
            plantLabel: '全部分厂',
            projectLabel: '全部客户'
        };

        const plantProjectMap = @json($plantProjectMap ?? []);

        $(document).ready(function () {
            initChart();
            initSelects();
            bindEvents();
            syncProjectsByFilters();
            resetChart();
        });

        function initSelects() {
            $('#plantSelect').select2({
                placeholder: '全部分厂',
                allowClear: true,
                width: '100%'
            });

            $('#projectSelect').select2({
                placeholder: '全部客户',
                allowClear: true,
                width: '100%'
            });
        }

        function bindEvents() {
            $('#yearSelect, #plantSelect').on('change', function () {
                syncProjectsByFilters();
            });

            $('#chartSearchForm').on('submit', function (event) {
                event.preventDefault();
                loadChartData();
            });

            $('#resetBtn').on('click', function () {
                $('#yearSelect').val('');
                $('#plantSelect').val('').trigger('change');
                $('#projectSelect').val('').trigger('change');
                currentScope = {
                    year: '',
                    plantLabel: '全部分厂',
                    projectLabel: '全部客户'
                };
                syncProjectsByFilters();
                resetChart();
                showInfoToast('已重置查询条件');
            });

            $('#exportChart').on('click', function () {
                if (!chartInstance || !currentData || currentData.length === 0) {
                    showErrorToast('请先生成图表');
                    return;
                }

                const url = chartInstance.getDataURL({
                    type: 'png',
                    pixelRatio: 2,
                    backgroundColor: '#fff'
                });

                const link = document.createElement('a');
                link.href = url;
                link.download = `评级结果统计_${currentScope.year || '全部年份'}_${currentScope.plantLabel}_${currentScope.projectLabel}.png`;
                link.click();
                showSuccessToast('图表导出成功');
            });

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

            window.addEventListener('resize', function () {
                if (chartInstance) {
                    chartInstance.resize();
                }
            });
        }

        function collectProjectIds(year, plantId) {
            if (!year) {
                return [];
            }

            const yearKey = String(year);
            const ids = new Set();

            if (plantId) {
                ((plantProjectMap[String(plantId)] || {})[yearKey] || []).forEach(function (id) {
                    ids.add(String(id));
                });
                return [...ids];
            }

            Object.values(plantProjectMap).forEach(function (yearMap) {
                ((yearMap || {})[yearKey] || []).forEach(function (id) {
                    ids.add(String(id));
                });
            });

            return [...ids];
        }

        function syncProjectsByFilters() {
            const year = $('#yearSelect').val();
            const plantId = $('#plantSelect').val();
            const projectSelect = $('#projectSelect');
            const availableProjectIds = collectProjectIds(year, plantId);
            const selectedProjectId = String(projectSelect.val() || '');

            projectSelect.find('option').each(function () {
                const option = $(this);
                const optionValue = String(option.val() || '');

                if (!optionValue) {
                    option.prop('disabled', false).prop('hidden', false);
                    return;
                }

                const visible = !year || availableProjectIds.includes(optionValue);
                option.prop('disabled', !visible).prop('hidden', !visible);
            });

            if (selectedProjectId && year && !availableProjectIds.includes(selectedProjectId)) {
                projectSelect.val('').trigger('change');
            } else {
                projectSelect.trigger('change.select2');
            }
        }

        function loadChartData() {
            const year = $('#yearSelect').val();
            const plantId = $('#plantSelect').val() || '';
            const projectId = $('#projectSelect').val() || '';

            if (!year) {
                showErrorToast('请选择年份');
                $('#yearSelect').focus();
                return;
            }

            currentScope = {
                year: year,
                plantLabel: $('#plantSelect option:selected').text() || '全部分厂',
                projectLabel: $('#projectSelect option:selected').text() || '全部客户'
            };

            $('#chartLoading').css('display', 'flex');
            chartInstance.showLoading({
                text: '正在加载数据...',
                color: '#1890ff',
                textColor: '#000',
                maskColor: 'rgba(255, 255, 255, 0.9)'
            });

            $.ajax({
                url: "{{ route('charts.contrast') }}",
                method: 'GET',
                dataType: 'json',
                timeout: 30000,
                data: {
                    year: year,
                    plant_id: plantId,
                    project_id: projectId,
                    chart_type: 'pie'
                },
                success: function (response) {
                    $('#chartLoading').hide();
                    chartInstance.hideLoading();

                    if (!response.success) {
                        showErrorToast(response.message || '数据加载失败');
                        resetChart();
                        return;
                    }

                    currentData = response.data || [];
                    createMultiPieInOneChart();
                },
                error: function () {
                    $('#chartLoading').hide();
                    chartInstance.hideLoading();
                    showErrorToast('请求失败，请稍后重试');
                    resetChart();
                }
            });
        }

        function initChart() {
            const chartDom = document.getElementById('mainChart');
            chartInstance = echarts.init(chartDom);
        }

        function createMultiPieInOneChart() {
            if (!chartInstance) {
                return;
            }

            if (!currentData || currentData.length === 0) {
                resetChart('当前筛选条件下暂无数据');
                showInfoToast('当前筛选条件下暂无数据');
                return;
            }

            chartInstance.clear();

            const itemsPerRow = 6;
            const rows = Math.ceil(currentData.length / itemsPerRow);
            const titleHeight = 60;
            const rowHeight = 480;
            const requiredHeight = titleHeight + (rows * rowHeight);
            const chartContainer = document.getElementById('mainChart');

            chartContainer.style.height = requiredHeight + 'px';
            chartContainer.style.minHeight = requiredHeight + 'px';

            const topMargin = 12;
            const bottomMargin = 8;
            const leftMargin = 2;
            const rightMargin = 2;
            const colWidth = (100 - leftMargin - rightMargin) / itemsPerRow;
            const rowHeightPct = (100 - topMargin - bottomMargin) / rows;
            const series = [];

            currentData.forEach(function (item, index) {
                const row = Math.floor(index / itemsPerRow);
                const col = index % itemsPerRow;
                const centerX = leftMargin + (col * colWidth) + (colWidth / 2);
                const centerY = topMargin + (row * rowHeightPct) + (rowHeightPct * 0.38);

                series.push({
                    name: item.month,
                    type: 'pie',
                    radius: ['0%', '31%'],
                    center: [centerX + '%', centerY + '%'],
                    data: item.values,
                    label: {
                        show: true,
                        position: 'outside',
                        formatter: '{b} ({d}%)',
                        fontSize: 9,
                        color: '#333',
                        lineHeight: 10,
                        distanceToLabelLine: 3
                    },
                    labelLine: {
                        show: true,
                        length: 3,
                        length2: 2,
                        smooth: true,
                        lineStyle: {
                            color: '#aaa',
                            width: 1
                        }
                    },
                    emphasis: {
                        scale: true,
                        scaleSize: 5,
                        label: {
                            show: true,
                            fontSize: 10,
                            fontWeight: 'bold',
                            formatter: '{b}: {c} ({d}%)'
                        }
                    },
                    itemStyle: {
                        borderColor: '#fff',
                        borderWidth: 1
                    }
                });

                series.push({
                    name: 'title-' + item.month,
                    type: 'pie',
                    radius: [0, 0],
                    center: [centerX + '%', (centerY + 9) + '%'],
                    data: [{ name: item.month, value: 1 }],
                    label: {
                        show: true,
                        position: 'center',
                        fontSize: 12,
                        fontWeight: 'bold',
                        color: '#1890ff',
                        formatter: '{b}'
                    },
                    tooltip: { show: false },
                    emphasis: { scale: false },
                    animation: false
                });
            });

            chartInstance.setOption({
                title: {
                    text: '评级结果统计',
                    subtext: buildChartSubtext(currentData.length),
                    left: 'center',
                    top: 8,
                    textStyle: {
                        fontSize: 16,
                        fontWeight: 'bold',
                        color: '#333'
                    },
                    subtextStyle: {
                        fontSize: 11,
                        color: '#999'
                    }
                },
                tooltip: {
                    trigger: 'item',
                    formatter: '{b}: {c} ({d}%)',
                    backgroundColor: 'rgba(255, 255, 255, 0.95)',
                    borderColor: '#1890ff',
                    borderWidth: 1,
                    textStyle: {
                        color: '#333',
                        fontSize: 11
                    }
                },
                color: ['#5470c6', '#91cc75', '#fac858', '#ee6666', '#73c0de', '#3ba272', '#9a60b4'],
                series: series
            }, true);

            showSuccessToast('图表生成成功');
        }

        function buildChartSubtext(dataLength) {
            return [
                '年份: ' + (currentScope.year || '全部年份'),
                '分厂: ' + (currentScope.plantLabel || '全部分厂'),
                '客户: ' + (currentScope.projectLabel || '全部客户'),
                '月份数: ' + dataLength
            ].join(' | ');
        }

        function resetChart(message) {
            if (!chartInstance) {
                return;
            }

            chartInstance.clear();
            chartInstance.setOption({
                title: {
                    text: message || '请选择查询条件生成图表',
                    left: 'center',
                    top: 'center',
                    textStyle: {
                        fontSize: 16,
                        color: '#999'
                    }
                },
                series: []
            }, true);

            currentData = null;
        }

        function showToast(message, type) {
            const toastContainer = document.getElementById('toastContainer');
            const icons = {
                success: 'fas fa-check-circle',
                error: 'fas fa-exclamation-circle',
                info: 'fas fa-info-circle'
            };
            const toast = document.createElement('div');
            const toastType = type || 'info';

            toast.className = 'custom-toast ' + toastType;
            toast.innerHTML = `
                <i class="${icons[toastType]} toast-icon ${toastType}"></i>
                <div class="toast-content">${message}</div>
                <button class="close-toast"><i class="fas fa-times"></i></button>
            `;

            toastContainer.appendChild(toast);
            toast.querySelector('.close-toast').addEventListener('click', function () {
                toast.remove();
            });

            setTimeout(function () {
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

        window.reloadChartData = function () {
            if ($('#yearSelect').val()) {
                loadChartData();
            }
        };
    </script>
</body>

</html>
