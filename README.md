# ThinkORM 4 的 KingbaseES 方言包

适用于已经使用原版 ThinkORM 4 的项目（包括配置了 ThinkORM 4 的 ThinkPHP 8 项目）。本包只提供金仓连接器和 SQL 方言，依赖原 `topthink/think-orm`，不替换框架或 ORM。应用实际使用的 PHP 需提前启用 PDO_KDB，并能加载对应的金仓客户端库。

## 安装

在应用项目根目录执行。若包尚未被 Packagist 收录，先将本仓库添加为 Composer 来源：

```bash
composer config repositories.kingbase-adapter vcs https://github.com/Leec0nAn/thinkorm4-kingbase-adapter.git
composer require 'kingbase/thinkorm4-kingbase:^1.0'
```

Packagist 收录后，只需执行上面的 `composer require`，不必配置仓库来源。不需要手工克隆仓库、切换 ORM 分支或修改 `vendor/` 文件。

安装后可以核对 `composer.lock`，确认原应用的 `topthink/framework` 和 `topthink/think-orm` 保持原版本。如果项目已经通过适配分支加载了同名金仓连接器，不要再安装此包。

## 新增金仓连接

在 ThinkPHP 8 的 `config/database.php` 中，把下面这一项加入 `connections`，保留现有的 `default` 和原数据库连接：

```php
'kingbase' => [
    'type'     => 'kingbase',
    'hostname' => '金仓主机',
    'hostport' => '金仓端口',
    'database' => '数据库名',
    'username' => '数据库账号',
    'password' => getenv('KES_PASSWORD'),
],
```

`type => 'kingbase'` 让 ThinkORM 加载适配连接器，再由连接器识别实例是 MySQL、Oracle 还是 SQL Server 兼容模式。无需在应用入口额外加载 PHP 文件。

访问金仓时显式选择这条连接，下面的表名换成已建好的表：

```php
$row = \think\facade\Db::connect('kingbase')->table('demo_user')->find();
```

## 版本验证与来源

`v1.0.0` 的 12 个金仓适配文件来自 [适配分支提交 c936ba1](https://github.com/Leec0nAn/think-orm-kingbase/commit/c936ba10dac760aac0e2707d7b30dff4107736e8)，与 `v0.1.0` 的适配源码一致。已在 PHP 8.0.30、ThinkPHP 8.1.4、原版 ThinkORM 4.0.51 的组合中验证独立安装和三种兼容模式的基本读写；应用原有连接无需改动。

## 卸载

先撤销新加的连接配置和使用它的调用，再执行 `composer remove kingbase/thinkorm4-kingbase`。如果之前添加过 VCS 来源，也可以执行 `composer config --unset repositories.kingbase-adapter` 移除它。
