# CLAUDE.md

共通ルール（ツールチェーン・PHPStan・テスト規約）は `../CLAUDE.md` を参照。ここには kasumi 固有の内容だけを書く。

## Project Overview

**Kasumi**（霞） — 63 ビットの非負整数を可逆にスクランブルする PHP ライブラリ（PHP ^8.3、Laravel ^13.0 連携つき）。
上位・下位 32 ビットを別々に `inverseSalt × reverseBits(salt × x mod 2^32) mod 2^32` で変換する involution: `scramble(scramble(x)) = x`

## Architecture

- `src/Scrambler` — メインクラス。salt（[1, 2^32−1] の奇数）を検証し、mod 2^32 の逆元を Newton–Raphson で求める（4 回で 32 ビット分が確定）。`scramble()` は involution、`unscramble(string): int` は文字列から整数を復元する
- `src/ScrambledValue` — scramble 結果の値オブジェクト。`toInt()` と `__toString()`（Encoder に委譲）
- `src/Encoder` — 上位・下位 2 つの 32 ビット値と文字列を相互変換するインターフェース
- `src/Base36Encoder` — 0-9a-z の 14 文字固定幅。decode は encode が出す正規形（小文字・各半分 ≤ 2^32−1）だけを受け付ける
- `src/ChecksumEncoder` — 別の Encoder を包み、チェックサム 5 文字（先頭 2 文字＋埋め字 3 文字）を加えるデコレータ（Base36 なら 19 文字）。誤入力の検出用で、鍵を使わないので改ざんは防げない
- `src/Laravel/KasumiServiceProvider` — `kasumi.encoder` に従って `Encoder` をバインドし、`Scrambler` をシングルトンにする。デコレータには contextual binding で `Base36Encoder` を渡す
- `src/Laravel/KasumiConfig` — 設定値（salt・encoder クラス名）の検証
- `src/Laravel/Facades/Kasumi` — `Scrambler` の Facade
- `src/Laravel/Console/SaltGenerateCommand` — `kasumi:salt:generate`。`.env` の書き換えは `EnvFile`（有効な `KASUMI_SCRAMBLE_SALT=` 行だけを対象にする）
