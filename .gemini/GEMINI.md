# portfolio_network ポートフォリオ・ネットワークシステム プロジェクト固有ルール & PJ憲章 (GEMINI.md)

本ドキュメントは、portfolio_network ポートフォリオ・ネットワークシステム（ドメイン：Laravelバックエンド・ポートフォリオWebシステム）におけるAIエージェントおよびマルチエージェント（SWARM）の運用体制・開発標準を定めたものです。

---

## 1. 📜 プロジェクト開発・ドキュメント運用憲章 (Project Charter)
1. **第 1 条: 正本はコード (Code is Single Source of Truth)**
   ソースコード、設定ファイル、テンプレートが常に一次情報（正本）である。
2. **第 2 条: ドキュメントは「なぜ」と「不変条件」に特化する**
   ビジネス背景、システム制約、アーキテクチャの選定理由を記録する。
3. **第 3 条: PR 同梱の同時更新 ＆ 日本語記述**
   機能改修時は仕様書を同時更新し、コミットおよびPRは日本語で記述する。
4. **第 4 条: アーキテクチャ変更の ADR 記録義務**
   技術選定や構成変更時は `docs/adr/` に記録を残す。

---

## 2. 🐝 SWARMエージェント編成 ＆ 役割分担 (Multi-Agent Swarm)
単一AIへの抱え込みを遮断し、以下の役割分担で運用します。

```
                 【ディレクター / ユーザー】
                            │ 指示
                            ▼
                  [Supervisor]
          （WBS管理・進行管理・タスクディスパッチ）
         ┌──────────────────┼──────────────────┐
         ▼                  ▼                  ▼
  [Developer/Worker]    [UI/Data-Specialist] [Deployer]
  ・機能実装/テンプレート・UI調整/データ同期 ・ビルド/反映
         │                  │
         └────────┬─────────┘
                  ▼
          [Red Team QA]（独立審査 / 差し戻し上限3回）
          ・PC（1280px+）/ SP（375px）画面崩れ検査
          ・構文エラー・エスケープ・リンク切れ検査
          ・セキュリティ・品質ゲート検査
```

- **Supervisor**: 全体統括、マイルストーン管理。
- **Developer/Worker**: ドメイン固有の実装・運用保守。
- **Red Team QA**: 実装エージェントから独立した監査役。不合格時は最大3回まで差し戻し。

---

## 3. 🛠️ 利用可能・推奨グローバルスキル
本プロジェクトでは、以下のグローバルスキルを活用します：
- **特化スキル**: [`ai-agent-tdd-workflow`](file:///C:/Users/user/.gemini/config/skills/ai-agent-tdd-workflow/SKILL.md), [`api-specification-creation`](file:///C:/Users/user/.gemini/config/skills/api-specification-creation/SKILL.md), [`prd-first`](file:///C:/Users/user/.gemini/config/skills/prd-first/SKILL.md), [`security-review`](file:///C:/Users/user/.gemini/config/skills/security-review/SKILL.md)
- **SWARM監査**: [`swarm-reviewer`](file:///C:/Users/user/.gemini/config/skills/swarm-reviewer/SKILL.md)

---

## 4. 📱 マルチデバイス（PC・SP）表示検証義務
画面・コンテンツの新規作成・修正時は、必ず以下を事前検証すること：
1. **PC（1280px以上）** および **SP（375px〜414px）** での横スクロール・はみ出しゼロ。
2. タッチ領域とモバイル可読性の確保。
3. テーブル・カード要素のレスポンシブ最適化。

---

## 5. 🪝 自律ライフサイクルフック (Mandatory Lifecycle Hooks)
本プロジェクトでは [`.gemini/hooks.json`](file:///c:/Users/user/git/portfolio_network/.gemini/hooks.json) により自動検証が稼働します。
