# [ADR-0002] 未使用の Laravel Mix / Vue 2 初期スキャフォールド廃止と静的アセット直接管理への統一

- **ステータス (Status)**: Accepted
- **日付 (Date)**: 2026-12-01
- **意思決定者 (Deciders)**: oscarchair 開発チーム
- **関連ドキュメント**: [README.md](file:///c:/Users/user/git/portfolio_network/README.md), [deployment.md](file:///c:/Users/user/git/portfolio_network/docs/deployment.md)

---

## 1. コンテキストと問題提起 (Context and Problem Statement)
バックエンドを Laravel 11 / PHP 8.4 へ移行した後も、リポジトリ直下に Laravel 8 初期構築時のフロントエンド用スキャフォールド（`package.json`, `package-lock.json`, `webpack.mix.js`, `resources/js/`, `resources/sass/`, `resources/css/`）が残存していた。

これにより以下の課題が発生していた：
1. **セキュリティアラートの継続発生**: EOL（サポート終了）となった `vue@2` / `vue-template-compiler` やメンテナンス終了した `laravel-mix@6`、およびその推移的依存（`postcss`, `axios`, `follow-redirects`, `express`, `ws`, `webpack-dev-middleware` 等）により、GitHub Dependabot および `npm audit` で計 71 件の脆弱性が検出されていた。
2. **実装実態との乖離**: 本番・開発ともに全 Blade テンプレートは `public/css/*.css` および `public/js/*.js` の静的ファイル（`?v={{ time() }}` キャッシュバスター付き）を直接読み込んでおり、Mix のビルド成果物や Vue コンポーネントは一切使用されていなかったにもかかわらず、ドキュメント上に `npm install` / `npm run dev` の手順が残っていた。

## 2. 検討した選択肢 (Considered Options)
- **選択肢 1（未使用スキャフォールドの完全撤去と静的アセット直接管理への統一【採用】）**: `package.json`, `package-lock.json`, `webpack.mix.js`, および未使用の `resources/{js,sass,css}` 初期ファイルを削除し、現行の `public/css/`・`public/js/` 直接管理方式を正本としてドキュメントを統一する。
  - *メリット*: 不要な npm 依存ツリーを根絶することで Dependabot 脆弱性アラートが恒久的に 0 件となり、ビルド工程の誤認やメンテナンスコストも完全に解消される。
- **選択肢 2（Laravel 11 標準の Vite 構成への移行）**: `vite` + `laravel-vite-plugin` を導入して lockfile を再生成する。
  - *デメリット*: 現時点でモジュールバンドルや SCSS コンパイルの要件がなく、使われない npm 依存の保守コストだけが残る。
- **選択肢 3（Laravel Mix 維持 + `overrides` によるパッチ適用）**: 既存構成を残したままバージョン固定を行う。
  - *デメリット*: `laravel-mix` や `vue@2` の EOL 起因で修正不能な脆弱性が残存し、根本解決にならない。

## 3. 決定内容 (Decision Outcome)
**選択肢 1 を採用**する。
- 未使用の `package.json`, `package-lock.json`, `webpack.mix.js`, `resources/js/`, `resources/sass/`, `resources/css/` を削除する。
- フロントエンドアセットは `public/css/` および `public/js/` 配下の Vanilla CSS / JavaScript を直接管理するアーキテクチャに統一する。
- 将来モジュールバンドラが必要になった場合は、その時点で最新の Vite 構成をクリーンに導入する。

## 4. 影響と結果 (Consequences)
- npm 起因の既知脆弱性（71 件）および GitHub Dependabot アラートが完全に解消される。
- ローカル環境構築および本番デプロイにおいて `npm install` / `npm run dev` / `npm run prod` が不要となり、セットアップ・デプロイ手順が簡素化される。
