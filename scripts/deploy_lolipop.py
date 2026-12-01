# -*- coding: utf-8 -*-
"""
Portfolio Network - Lolipop 本番自動デプロイ & 必須4大ヘルスチェックスクリプト
グローバルルール完全準拠:
1. vendor シンボリックリンク混入検知ガードレール (Zero Symlink Policy)
2. git pull origin main & migrate --force
3. 4大ヘルスチェック:
   (1) Autoloader検証: php8.4 artisan --version
   (2) ルーティング検証: php8.4 artisan route:list
   (3) キャッシュ最新化: config:clear / cache:clear / view:clear / route:clear
   (4) 外部HTTP疎通確認: /, /sitemap.xml, /llms.txt, /category/web-designer が HTTP 200 を返すこと
"""

import os
import sys
import urllib.request
import paramiko

ROOT_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
ENV_DEPLOY_PATH = os.path.join(ROOT_DIR, ".env.deploy")
HEALTH_URLS = [
    "https://portfolio-network.oscarchair.jp/",
    "https://portfolio-network.oscarchair.jp/sitemap.xml",
    "https://portfolio-network.oscarchair.jp/llms.txt",
    "https://portfolio-network.oscarchair.jp/category/web-designer",
]


def load_deploy_env():
    if not os.path.isfile(ENV_DEPLOY_PATH):
        raise FileNotFoundError(f".env.deploy not found at {ENV_DEPLOY_PATH}")
    cfg = {}
    with open(ENV_DEPLOY_PATH, "r", encoding="utf-8") as f:
        for line in f:
            line = line.strip()
            if not line or line.startswith("#") or "=" not in line:
                continue
            k, v = line.split("=", 1)
            cfg[k.strip()] = v.strip()
    return cfg


def run_ssh_cmd(client, cmd):
    stdin, stdout, stderr = client.exec_command(cmd, timeout=90)
    exit_code = stdout.channel.recv_exit_status()
    out = stdout.read().decode("utf-8", errors="replace").strip()
    err = stderr.read().decode("utf-8", errors="replace").strip()
    return exit_code, out, err


def main():
    cfg = load_deploy_env()
    host = cfg["SSH_HOST"]
    port = int(cfg.get("SSH_PORT", "2222"))
    user = cfg["SSH_USER"]
    password = cfg["SSH_PASS"]
    deploy_dir = cfg["DEPLOY_DIR"]

    print(f"[1/6] Connecting to {user}@{host}:{port} ...")
    client = paramiko.SSHClient()
    client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
    client.connect(hostname=host, port=port, username=user, password=password, timeout=30)

    try:
        # Guardrail: vendor symlink check
        print("[2/6] Checking Zero-Symlink Isolation Guardrail ...")
        code, out, err = run_ssh_cmd(client, f"cd {deploy_dir} && if [ -L vendor ]; then echo SYMLINK_DETECTED; fi && find vendor -maxdepth 2 -type l 2>/dev/null | head -n 5")
        if "SYMLINK_DETECTED" in out or out != "":
            raise RuntimeError(f"Symlink detected in vendor directory! Aborting deploy: {out}")

        # Git pull & migrate
        print("[3/6] Pulling latest main branch & running migrations ...")
        pull_cmd = f"cd {deploy_dir} && git pull origin main && php8.4 artisan migrate --force"
        code, out, err = run_ssh_cmd(client, pull_cmd)
        print(out)
        if code != 0:
            raise RuntimeError(f"Remote git pull / migrate failed (exit={code}): {err}")

        # Health Check 1 & 2 & 3: Autoloader, Route list, Cache clear
        print("[4/6] Running Laravel Health Checks (Autoloader / Routes / Cache Clear) ...")
        hc_cmd = (
            f"cd {deploy_dir} && "
            "php8.4 artisan --version && "
            "php8.4 artisan config:clear && "
            "php8.4 artisan cache:clear && "
            "php8.4 artisan view:clear && "
            "php8.4 artisan route:clear && "
            "php8.4 artisan route:list --columns=Method,URI,Name | head -n 30"
        )
        code, out, err = run_ssh_cmd(client, hc_cmd)
        print(out)
        if code != 0:
            raise RuntimeError(f"Artisan health check failed (exit={code}): {err}")
    finally:
        client.close()

    # Health Check 4: External HTTP 200 Verification
    print("[5/6] Verifying External HTTP 200 Responses ...")
    for url in HEALTH_URLS:
        req = urllib.request.Request(url, headers={"User-Agent": "PortfolioNetwork-DeployHealthCheck/1.0"})
        with urllib.request.urlopen(req, timeout=15) as resp:
            status = resp.getcode()
            print(f"  HTTP {status} -> {url}")
            if status != 200:
                raise RuntimeError(f"Health check failed for {url}: HTTP {status}")

    print("[6/6] Deployment & All 4 Mandatory Health Checks PASSED!")


if __name__ == "__main__":
    try:
        main()
    except Exception as exc:
        print(f"DEPLOY ERROR: {exc}", file=sys.stderr)
        sys.exit(1)
