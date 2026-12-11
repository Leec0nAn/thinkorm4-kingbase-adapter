# ThinkORM 4 金仓独立测试工程

本工程用于执行 ThinkORM 4 在 KingbaseES 的 MySQL、Oracle 和 SQL Server 三种兼容模式下的交付测试。测试用例在本工程中维护；原版 ThinkORM 和正式适配包由 Composer 单独安装，不需要修改已有的 ThinkPHP 8 项目。

## 创建测试工程

在已有项目的根目录，或用于独立测试的目录中，用已启用 PDO_KDB 的 PHP 8.0 NTS 和 Composer 2.11 执行：

```bash
composer create-project \
  --repository=https://raw.githubusercontent.com/Leec0nAn/thinkorm4-kingbase-adapter/test-v1.0.2/packages.json \
  kingbase/thinkorm4-kingbase-test thinkorm4-kingbase-test 1.0.2
```

测试工程默认检查上一级项目的 `vendor/`。如果它已安装与测试包锁定版本一致的 ThinkORM，测试会使用该项目的 ORM，不用配置源码路径。找不到上一级的 ORM 时，使用 Composer 安装到测试工程中的依赖。

## 配置并运行

按[测试环境配置](kingbase-test-suite/README.md)准备驱动、客户端库和 PHPUnit，并填写 `kingbase-test-suite/config/local.jsonc` 中的三组专用数据库连接。MySQL 测试账号需要创建和清理隔离测试库的权限。请勿使用业务数据库。

在新建工程的根目录执行：

```bash
composer list-cases
composer test
```

`list-cases` 不连接数据库，`test` 执行三种模式的交付用例。结果写入 `kingbase-test-suite/results/`。

按类名、方法或编号查找用例时，请使用[用例索引](kingbase-test-suite/PLAN-INDEX.md)。
