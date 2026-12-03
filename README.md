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
