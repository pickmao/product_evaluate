<x-app-layout>

@section('content')
<div class="container">
    <h1>{{ $title }}</h1>
    <p>{{ $description }}</p>

    <div class="card mt-4">
        <div class="card-header">项目特点</div>
        <div class="card-body">
            <ul>
                <li>基于 Laravel 10 框架</li>
                <li>使用 Docker 容器化部署</li>
                <li>响应式设计</li>
                <li>RESTful API 支持</li>
                <li>准备集成 ECharts 图表</li>
            </ul>
        </div>
    </div>
</div>
</x-app-layout>
