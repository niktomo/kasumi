# Kasumi 霞

English | [日本語](README-ja.md)

Laravel 向け、63ビット整数の可逆スクランブルライブラリ。bcmath・GMP 不要。

```php
$scrambler->scramble(12345);      // ScrambledValue → "00000001x73riz"
$scrambler->scramble($scrambled); // 12345 に戻る
```

`ScrambledValue` のエンコードも復号も同じ `scramble()` 一つで完結。公開用の文字列 ID から整数に戻すときは `unscramble()` を使います。

## なぜ使うのか

連番 ID をそのまま URL や API レスポンスに露出させると、次のリスクが生じます。

- **列挙攻撃** — `/users/1`, `/users/2`, … と連番を試すだけで、他ユーザーのデータへのアクセスや IDOR 脆弱性の探索が可能になります。
- **ビジネスインテリジェンスの漏洩** — 注文ID `5983` が見えれば「このストアには約6000件の注文がある」とわかります。1時間おきに2回観測するだけで、競合他社に注文数・成長率を知られます。
- **ユーザー数の推定** — ソーシャルゲームや SaaS では、連番ユーザー ID から登録者数の増加がリアルタイムで計測されます。

Kasumi はアプリケーション層で ID をスクランブルし、不透明な固定長文字列に変換します。データベースのスキーマやインデックスはそのままです。

> **難読化であり、暗号化ではありません。** Kasumi は ID の構造を隠しますが、暗号としての安全性は持ちません。salt の空間は 32 ビット（約 20 億通り）であり、既知の平文ペアが十分に得られればブルートフォース可能です。Kasumi だけを不正アクセス対策の唯一の防壁にしないでください。サーバーサイドの認可チェックは必ず別途実装してください。

## 仕組み

[このアルゴリズム](https://cs.hatenablog.jp/entry/2013/06/19/135527) を、入力の上位32ビットと下位32ビットそれぞれに独立して適用します。

```
scramble32(x) = inverseSalt × reverseBits32(salt × x mod 2³²) mod 2³²
```

この関数は **involutory（対合）** です — 2回適用すると元の値に戻ります。

```
f(f(x)) = x  （x が [0, PHP_INT_MAX] の全ての値について）
```

- `salt × x mod 2³²` — 乗算でビットを32ビット空間全体に拡散
- `reverseBits32(…)` — ビット反転で上位・下位ビットを入れ替え
- `inverseSalt × …` — モジュラー逆数による乗算で対合性を実現

すべての演算をネイティブ PHP 整数で処理します。bcmath も GMP も不要。

## 類似ライブラリとの比較

| | **Kasumi** | jenssegers/optimus | hashids / sqids |
|---|---|---|---|
| 最大入力 | **63ビット**（PHP_INT_MAX） | 31ビット上限 | 63ビット（bcmath/GMP が必要） |
| 拡張モジュール | **不要** | 32ビット環境で GMP 推奨 | bcmath または GMP が必須 |
| API | **f(f(x)) = x** | encode + decode | encode + decode |
| 出力形式 | 整数 or Base36 文字列 | 整数のみ | 文字列のみ |
| Laravel 統合 | **公式同梱** | サードパーティ | サードパーティ |

## 要件

- PHP ^8.3（8.3 / 8.4 / 8.5 / 8.6 でテスト済み）
- Laravel ^13.0

PHP 8.2 や Laravel 12 では 1.x を使ってください: `composer require niktomo/kasumi:^1.0`

## インストール

```bash
composer require niktomo/kasumi
```

salt を生成して `.env` に書き込む：

```bash
php artisan kasumi:salt:generate
```

`KASUMI_SCRAMBLE_SALT=<奇数>` が `.env` に追記されます。この値は秘密かつ不変に保ってください — **変更すると既存のスクランブル済み値がすべて無効になります**。

## 使い方

### Facade

```php
use Kasumi\Laravel\Facades\Kasumi;

// スクランブル
$result = Kasumi::scramble(12345);
echo $result;           // "00000001x73riz"  (base36、常に14文字、salt に依存)

// アンスクランブル — ScrambledValue をそのまま渡す（中間値で toInt() しない）
$original = Kasumi::scramble($result)->toInt(); // 12345

// 文字列から戻す（URL で受け取った ID など）
$original = Kasumi::unscramble('00000001x73riz'); // 12345
```

### 依存性注入

```php
use Kasumi\Scrambler;

class UserController
{
    public function __construct(private Scrambler $scrambler) {}

    public function show(string $encoded): Response
    {
        // config/kasumi.php で設定したエンコーダで復号する。
        // scramble() が生成しえない文字列は \InvalidArgumentException
        $id = $this->scrambler->unscramble($encoded);

        $user = User::findOrFail($id);
        // …
    }
}
```

### スタンドアロン（Laravel なし）

```php
use Kasumi\Scrambler;
use Kasumi\Base36Encoder;

$scrambler = Scrambler::fromSalt(
    salt: 1234567891,   // 奇数、かつ [1, 4294967295]
    encoder: new Base36Encoder(),
);

$result = $scrambler->scramble(12345);
echo $result;           // "00000001x73riz"  (salt=1234567891 の場合)

// アンスクランブル
$original = $scrambler->scramble($result)->toInt(); // 12345
$original = $scrambler->unscramble((string) $result); // 12345
```

## カスタム Encoder

`Kasumi\Encoder` を実装すると、文字列表現を自由に変更できます：

```php
use Kasumi\Encoder;

class Base62Encoder implements Encoder
{
    public function encode(int $upper, int $lower): string { /* … */ }
    /** @return array{0: int, 1: int} */
    public function decode(string $s): array { /* … */ }
}

$scrambler = Scrambler::fromSalt($salt, new Base62Encoder());
```

## ChecksumEncoder

`ChecksumEncoder` は任意の `Encoder` をラップし、入力ミスや意図しない書き換えを検出するチェックサムを追加するデコレータです。内部エンコード結果から 5 文字の base36 チェックサムを生成し、次のように付加します：

- **2 文字プレフィックス** — 出力の先頭に付加する簡易チェック用
- **3 文字フィラー** — ノイズとしてボディ内の固定位置に挿入

出力長は `2 + innerLength + 3`。`Base36Encoder`（14 文字）を内部に使う場合、合計 **19 文字** になります。

`decode()` はチェックサムが一致しない文字列（長さ不正・プレフィックスの書き換え・ボディの書き換え）に対して `\InvalidArgumentException` をスローします。

> **偽造対策ではありません。** チェックサムは鍵を使わないため、アルゴリズムを知っていれば（オープンソースです）誰でも任意のボディに対して正しいチェックサムを計算できます。入力ミスや素朴な書き換えは弾けますが、意図的な偽造は防げません。アクセス制御は必ずサーバーサイドの認可で行ってください。

```php
use Kasumi\Base36Encoder;
use Kasumi\ChecksumEncoder;
use Kasumi\Scrambler;

$encoder   = new ChecksumEncoder(new Base36Encoder());
$scrambler = Scrambler::fromSalt(salt: 1234567891, encoder: $encoder);

$result = $scrambler->scramble(12345);
echo $result;           // "0b00u000i001gx73riz"  (19文字、salt=1234567891 の場合)

$original = $scrambler->unscramble((string) $result); // 12345

// チェックサムが一致しない文字列は \InvalidArgumentException をスロー
$encoder->decode('zzzzzzzzzzzzzzzzzzzz'); // throws
```

カスタム Encoder をラップすることも可能です：

```php
$encoder = new ChecksumEncoder(new Base62Encoder());
```

## Artisan コマンド

```bash
# salt を生成して .env に書き込む
php artisan kasumi:salt:generate

# 書き込まずに表示のみ
php artisan kasumi:salt:generate --show

# 既存の salt を上書き（警告あり）
php artisan kasumi:salt:generate --force
```

## 設定

config ファイルを公開する：

```bash
php artisan vendor:publish --tag=kasumi-config
```

`config/kasumi.php`:

```php
return [
    'scramble_salt' => (int) env('KASUMI_SCRAMBLE_SALT'),

    // 使用する Encoder。サービスコンテナ経由で解決される。
    // ChecksumEncoder に切り替えると入力ミス・意図しない書き換えを検出できる（出力19文字）。
    // Encoder::class も同じエンコーダに束縛されるため、app(Encoder::class) もこの設定に従う。
    'encoder' => \Kasumi\Base36Encoder::class,
    // 'encoder' => \Kasumi\ChecksumEncoder::class,
];
```

## 注意事項

- `scramble(0)` は `0` を返します（自明な固定点）。0 を渡す場合は考慮してください。
- 有効な入力範囲：`[0, PHP_INT_MAX]`（63ビット非負整数）
- salt は **[1, 4294967295] の範囲の奇数**（32 ビット）でなければなりません。範囲外や負の値は、黙って切り詰めずに拒否します。`kasumi:salt:generate` はこれを保証します。
- `Base36Encoder::decode()` は `encode()` が出力する正規形（小文字 base36 の 14 文字、各 half ≤ 2³²−1）だけを受け付けます。大文字・他の文字・範囲外の値は拒否されるため、1 つの ID に複数の正しい文字列表現ができることはありません。
- bcmath・GMP 拡張は不要です。すべての演算をネイティブ PHP 整数で処理します。
- エンコード後の文字列は `Base36Encoder` 使用時は常に **14文字固定**（ゼロパディングされた Base36 を2分割して連結）。`ChecksumEncoder` でラップした場合は **19文字**。
- アンスクランブルには `ScrambledValue` をそのまま `scramble()` に渡すか、文字列表現を `unscramble()` に渡してください。中間値が `PHP_INT_MAX` を超える場合があるため、`toInt()` を経由しないでください。

## ライセンス

MIT
