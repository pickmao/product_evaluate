# 财务系统代码边界与改造约束

## 唯一源码

`docker/laravel` 是应用的唯一可编辑源码目录。

以下目录属于交付包、镜像归档或运行时展开产物，不应直接修改：

- `docker/财务报表`
- `docker/laravel-images`
- `docker/outputs/php-rootfs`

发布物必须从唯一源码重新构建，禁止把归档目录中的文件反向覆盖源码。

## 当前分层

- `routes/`：只声明 URL、中间件与控制器映射。
- `app/Http/Controllers/`：接收请求并组织响应，不新增评分公式或字段换算规则。
- `app/Models/ProjectPlant.php`：当前基础数据派生值和评分规则的唯一来源。
- `app/Services/`：跨记录、跨月份或文件处理流程。
- `resources/views/`：页面展示；不得复制后端评分公式。

图表或导出需要评分明细时，统一调用 `ProjectPlant::scoreBreakdown()`；需要总分和等级时，读取模型的 `score`、`rank` 属性。

## 变更门禁

每个架构拆分步骤必须满足：

1. 不改变现有路由名称和响应字段。
2. 不在同一步中同时修改数据库结构与业务公式。
3. 运行 `docker compose exec -T app php artisan test`。
4. 导入导出调整必须通过 XLSX 往返测试。
5. 2025 旧规则与 2026 新规则分别保留回归用例。
