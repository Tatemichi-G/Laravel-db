# DB練習用 テーブル・カラム一覧

このプロジェクトのマイグレーションに基づく一覧です。まずは「練習用テーブル」を使います。金額の単位は円です。

## テーブル一覧

| テーブル名 | 意味・用途 |
|---|---|
| categories | 商品カテゴリ |
| customers | 顧客 |
| products | 商品・現在の在庫 |
| orders | 注文の基本情報 |
| order_items | 注文に含まれる商品・数量・購入時の単価 |
| payments | 注文に対する決済 |
| accounts | 送金練習用の口座 |
| transfers | 送金履歴（初期状態は空） |
| inventory_movements | 在庫の増減履歴 |

## 型・記号の読み方

- `bigint`：大きな整数。`integer`：整数。
- `varchar(n)`：最大n文字の文字列。`text`：長さを指定しない文字列。
- `boolean`：true / false。`jsonb`：JSON形式のデータ。
- `timestamptz`：タイムゾーンを扱う日時。表示時のタイムゾーンに応じて表示されます。
- NULL「可」：値が未設定でもよい。NULL「不可」：値が必要。
- PK：主キー。行を一意に識別する値。FK：外部キー。他テーブルの行を参照する値。
- `id` がbigintの練習用テーブルでは、id省略時にシーケンスで自動採番されます。
- `created_at` / `updated_at` は練習用9テーブルすべてにあります。型は `timestamptz`、NULL可、DBの初期値なしです。
- **SQLを直接実行する場合、作成・更新日時は自動で入りません。** 必要に応じて指定します。Eloquent経由では通常Laravelが設定します。

## 練習用テーブル

### categories：商品カテゴリ

| カラム | PostgreSQLの型 | NULL | 意味・制約・初期値 |
|---|---|---|---|
| id | bigint | 不可 | カテゴリID・PK・自動採番 |
| name | varchar(255) | 不可 | カテゴリ名・重複不可 |
| created_at | timestamptz | 可 | 作成日時 |
| updated_at | timestamptz | 可 | 更新日時 |

### customers：顧客

| カラム | PostgreSQLの型 | NULL | 意味・制約・初期値 |
|---|---|---|---|
| id | bigint | 不可 | 顧客ID・PK・自動採番 |
| name | varchar(255) | 不可 | 顧客名 |
| email | varchar(255) | 不可 | メールアドレス・重複不可 |
| prefecture | varchar(10) | 不可 | 都道府県 |
| deleted_at | timestamptz | 可 | 論理削除日時。NULLなら未削除 |
| created_at | timestamptz | 可 | 作成日時 |
| updated_at | timestamptz | 可 | 更新日時 |

SQLで直接取得すると、論理削除された顧客も取得対象になります。

### products：商品

| カラム | PostgreSQLの型 | NULL | 意味・制約・初期値 |
|---|---|---|---|
| id | bigint | 不可 | 商品ID・PK・自動採番 |
| category_id | bigint | 可 | カテゴリID・FK → categories.id |
| sku | varchar(255) | 不可 | 商品コード・重複不可 |
| name | varchar(255) | 不可 | 商品名 |
| description | text | 可 | 商品説明 |
| image_url | varchar(2048) | 可 | 商品画像URL。初期値は商品IDで固定したLorem Picsumの仮画像。写真と商品内容の一致・写真自体の一意性は保証しない |
| price | integer | 不可 | 現在の価格・0以上 |
| stock | integer | 不可 | 現在の在庫数・0以上・初期値0 |
| lock_version | integer | 不可 | 楽観ロック用のバージョン・0以上・初期値0 |
| is_active | boolean | 不可 | 販売中かどうか・初期値true |
| attributes | jsonb | 可 | 色・重量などの追加属性 |
| created_at | timestamptz | 可 | 作成日時 |
| updated_at | timestamptz | 可 | 更新日時 |

カテゴリ削除時は `category_id` がNULLになります。`lock_version` は、比較して更新・加算する処理を自分で書くための列です。列があるだけでは楽観ロックは働きません。

### orders：注文

| カラム | PostgreSQLの型 | NULL | 意味・制約・初期値 |
|---|---|---|---|
| id | bigint | 不可 | 注文ID・PK・自動採番 |
| customer_id | bigint | 不可 | 顧客ID・FK → customers.id |
| order_number | varchar(255) | 不可 | 注文番号・重複不可 |
| status | varchar(20) | 不可 | pending：未決済、paid：決済済み、shipped：発送済み、cancelled：キャンセル |
| total_amount | bigint | 不可 | 注文の合計金額・0以上 |
| ordered_at | timestamptz | 不可 | 注文日時 |
| shipped_at | timestamptz | 可 | 発送日時 |
| created_at | timestamptz | 可 | 作成日時 |
| updated_at | timestamptz | 可 | 更新日時 |

注文に参照されている顧客は物理削除できません。注文合計と明細合計の一致はDB制約では自動保証されないため、更新処理で整合性を保ちます。

### order_items：注文明細

| カラム | PostgreSQLの型 | NULL | 意味・制約・初期値 |
|---|---|---|---|
| id | bigint | 不可 | 明細ID・PK・自動採番 |
| order_id | bigint | 不可 | 注文ID・FK → orders.id |
| product_id | bigint | 不可 | 商品ID・FK → products.id |
| quantity | integer | 不可 | 購入数量・1以上 |
| unit_price | integer | 不可 | 購入時の単価・0以上 |
| created_at | timestamptz | 可 | 作成日時 |
| updated_at | timestamptz | 可 | 更新日時 |

- `order_id` と `product_id` の組み合わせは重複不可です。
- 注文削除時は、その注文明細も削除されます。ただし他テーブルの制約で注文削除が拒否される場合があります。
- 明細に参照されている商品は削除できません。
- 購入時の単価は `unit_price` です。商品の現在価格 `products.price` とは別に保持します。

### payments：決済

| カラム | PostgreSQLの型 | NULL | 意味・制約・初期値 |
|---|---|---|---|
| id | bigint | 不可 | 決済ID・PK・自動採番 |
| order_id | bigint | 不可 | 注文ID・FK → orders.id |
| idempotency_key | varchar(255) | 不可 | 同じ処理の重複登録を防ぐキー・重複不可 |
| amount | bigint | 不可 | 決済金額・1以上 |
| status | varchar(20) | 不可 | pending：処理待ち、succeeded：成功、failed：失敗 |
| paid_at | timestamptz | 可 | 決済日時 |
| created_at | timestamptz | 可 | 作成日時 |
| updated_at | timestamptz | 可 | 更新日時 |

決済に参照されている注文は削除できません。`order_id` 自体には一意制約がなく、1注文に複数の決済行を保持できる構造です。

### accounts：口座

| カラム | PostgreSQLの型 | NULL | 意味・制約・初期値 |
|---|---|---|---|
| id | bigint | 不可 | 口座ID・PK・自動採番 |
| name | varchar(255) | 不可 | 口座名・重複不可 |
| balance | bigint | 不可 | 残高・0以上・初期値0 |
| lock_version | integer | 不可 | 楽観ロック用のバージョン・0以上・初期値0 |
| created_at | timestamptz | 可 | 作成日時 |
| updated_at | timestamptz | 可 | 更新日時 |

複数口座の残高更新を使い、トランザクション・悲観ロック・デッドロックなどを練習します。

### transfers：送金履歴

| カラム | PostgreSQLの型 | NULL | 意味・制約・初期値 |
|---|---|---|---|
| id | bigint | 不可 | 送金ID・PK・自動採番 |
| from_account_id | bigint | 不可 | 送金元口座ID・FK → accounts.id |
| to_account_id | bigint | 不可 | 送金先口座ID・FK → accounts.id |
| amount | bigint | 不可 | 送金金額・1以上 |
| idempotency_key | varchar(255) | 不可 | 重複処理防止キー・重複不可 |
| created_at | timestamptz | 可 | 作成日時 |
| updated_at | timestamptz | 可 | 更新日時 |

送金元と送金先を同じ口座にはできません。履歴に参照されている口座は削除できません。履歴のINSERTだけでは残高は変わらず、残高更新と履歴登録を処理として組み立てます。

### inventory_movements：在庫増減履歴

| カラム | PostgreSQLの型 | NULL | 意味・制約・初期値 |
|---|---|---|---|
| id | bigint | 不可 | 在庫履歴ID・PK・自動採番 |
| product_id | bigint | 不可 | 商品ID・FK → products.id |
| order_id | bigint | 可 | 関連する注文ID・FK → orders.id |
| quantity_delta | integer | 不可 | 在庫増減数。正数は増加、負数は減少 |
| reason | varchar(20) | 不可 | 増減理由。初期データは opening（開始残高） |
| created_at | timestamptz | 可 | 作成日時 |
| updated_at | timestamptz | 可 | 更新日時 |

履歴に参照されている商品・注文は削除できません。履歴のINSERTだけでは `products.stock` は変わりません。初期在庫は過去の注文処理後の開始残高で、初期履歴は過去の販売履歴を再現したものではありません。

## テーブル間の参照一覧

| 参照する列 | 参照先 | 参照先の行を削除した場合 |
|---|---|---|
| products.category_id | categories.id | category_idをNULLにする |
| orders.customer_id | customers.id | 削除を拒否 |
| order_items.order_id | orders.id | 明細も削除 |
| order_items.product_id | products.id | 削除を拒否 |
| payments.order_id | orders.id | 削除を拒否 |
| transfers.from_account_id | accounts.id | 削除を拒否 |
| transfers.to_account_id | accounts.id | 削除を拒否 |
| inventory_movements.product_id | products.id | 削除を拒否 |
| inventory_movements.order_id | orders.id | 削除を拒否 |

## Laravelの管理用テーブル

練習用9テーブルとは別に、以下もDBに存在します。各カラムは省略せず記載しています。

| テーブル名 | 用途 | カラム一覧 |
|---|---|---|
| users | アプリの認証ユーザー | id, name, email, email_verified_at, password, remember_token, created_at, updated_at |
| password_reset_tokens | パスワード再設定 | email, token, created_at |
| sessions | ログイン状態などのセッション | id, user_id, ip_address, user_agent, payload, last_activity |
| cache | キャッシュ | key, value, expiration |
| cache_locks | キャッシュ機構のロック | key, owner, expiration |
| jobs | 非同期処理の待ち行列 | id, queue, payload, attempts, reserved_at, available_at, created_at |
| job_batches | 非同期処理のバッチ管理 | id, name, total_jobs, pending_jobs, failed_jobs, failed_job_ids, options, cancelled_at, created_at, finished_at |
| failed_jobs | 失敗した非同期処理 | id, uuid, connection, queue, payload, exception, failed_at |
| migrations | マイグレーション実行履歴 | id, migration, batch |

`customers` はSQL練習用の顧客、`users` はLaravelの認証ユーザーです。両者の間に外部キーはありません。

## psqlで実際の定義を見る

テーブル一覧：

```text
\dt
```

特定テーブルの列・型・制約：

```text
\d products
```

これらはSQLではなくpsql専用コマンドです。練習で列を追加・変更した後の最新状態は、実際のDB定義で確認してください。
