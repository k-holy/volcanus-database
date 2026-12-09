# Volcanus_Database

[![Latest Stable Version](https://poser.pugx.org/volcanus/database/v/stable.png)](https://packagist.org/packages/volcanus/database)
[![Continuous Integration](https://github.com/k-holy/volcanus-database/actions/workflows/ci.yml/badge.svg)](https://github.com/k-holy/volcanus-database/actions/workflows/ci.yml)

PDOを利用したデータベース抽象化レイヤーのPHPクラスライブラリです。
DSN文字列の解析、ステートメントの実行、MySQL / SQLite のテーブル・カラム情報（メタデータ）の取得とキャッシュを行えます。

## 対応環境

* PHP 8.3以降（8.3 / 8.4 / 8.5 で動作確認）
* PDO拡張, ctype拡張
* メタデータの取得は MySQL / SQLite に対応
* メタデータのキャッシュには PSR-16 (psr/simple-cache 3.x) の実装が必要

## トランザクション

`PdoTransaction` で PDO のトランザクションを操作できます。

```php
$transaction = new \Volcanus\Database\Driver\Pdo\PdoTransaction($pdo);
$transaction->begin();
try {
    // ...
    $transaction->commit();
} catch (\Throwable $e) {
    if ($transaction->inTransaction()) {
        $transaction->rollback();
    }
    throw $e;
}
```

* MySQL では DDL（CREATE / ALTER / DROP TABLE など）を実行すると、トランザクションが暗黙的にコミットされます。PHP 8.0 以降の pdo_mysql ではその後の `PDO::commit()` / `PDO::rollBack()` が例外になりますが、`PdoTransaction` では以下のように扱います（3.2.1 以降）。
    * `commit()` … `begin()` で開始したトランザクションが暗黙的にコミットされていた場合は `true` を返します。トランザクションを開始していない場合は `false` を返します。
    * `rollback()` … トランザクション中でない場合は `false` を返します。暗黙的にコミットされた変更は取り消せません。
* `inTransaction()` は `PDO::inTransaction()` の結果を返します（3.2.1 以降）。
