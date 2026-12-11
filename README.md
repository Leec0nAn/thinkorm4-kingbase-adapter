# ThinkORM 4 金仓独立测试工程

本工程用于执行 ThinkORM 4 在 KingbaseES 的 MySQL、Oracle 和 SQL Server 三种兼容模式下的交付测试。测试用例在本工程中维护；原版 ThinkORM 和正式适配包由 Composer 单独安装，不需要修改已有的 ThinkPHP 8 项目。

## 创建测试工程

用已启用 PDO_KDB 的 PHP 8.0 NTS 和 Composer 2.11 执行：

```bash
composer create-project \
  --repository=https://raw.githubusercontent.com/Leec0nAn/thinkorm4-kingbase-adapter/test-v1.0.0/packages.json \
  kingbase/thinkorm4-kingbase-test thinkorm4-kingbase-test 1.0.0
```

Composer 会在新目录中安装原版 ThinkORM `4.0.51` 和独立适配包 `1.0.0`。不需要另行下载框架源码或手动切换分支。

## 配置并运行

按[测试环境配置](kingbase-test-suite/README.md)准备驱动、客户端库和 PHPUnit，并填写 `kingbase-test-suite/config/local.jsonc` 中的三组专用数据库连接。MySQL 测试账号需要创建和清理隔离测试库的权限。请勿使用业务数据库。

在新建工程的根目录执行：

```bash
composer list-cases
composer test
```

`list-cases` 不连接数据库，`test` 执行三种模式的交付用例。结果写入 `kingbase-test-suite/results/`。

`1.0.0` 的测试用例来自 [ThinkORM 4 交付测试提交 c021f10](https://github.com/Leec0nAn/think-orm-kingbase/commit/c021f10b7a368bb1e9478e99d17d72b9b2190855)，只调整了安装和加载方式。
