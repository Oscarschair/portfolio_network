# -*- coding: utf-8 -*-
"""
Portfolio Network - Lolipop 本番自動デプロイ & 必須4大ヘルスチェックスクリプト
docs/deployment.md 正本仕様準拠:
1. deploy.zip 生成 (public/userimages, public/portfolioimages, .env 等を除外し本番データを100%保護)
2. SFTP 転送 & unzip -o 展開
3. vendor シンボリックリンク混入検知ガードレール (Zero Symlink Policy)
4. 必須4大ヘルスチェック:
   (1) Autoloader検証: /usr/local/php/8.4/bin/php artisan --version
   (2) ルーティング検証: /usr/local/php/8.4/bin/php artisan route:list
   (3) キャッシュ最新化: config:clear / cache:clear / view:clear / route:clear
   (4) 外部HTTP疎通確認: /, /sitemap.xml, /llms.txt, /category/web-designer が HTTP 200 を返すこと
"""

import io
import os
import posixpath
import sys
import urllib.request
import zipfile
import paramiko

ROOT_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
ENV_DEPLOY_PATH = os.path.join(ROOT_DIR, ".env.deploy")
PHP_BIN = "/usr/local/php/8.4/bin/php"

INCLUDE_ITEMS = [
    "app",
    "config",
    "database",
    "public",
    "resources",
    "routes",
    "artisan",
    ".htaccess",
]

EXCLUDE_PREFIXES = (
    "public/userimages/",
    "public/portfolioimages/",
    "public/hot",
    "public/storage",
)

HEALTH_URLS = [
    "https://portfolio-network.oscarchair.jp/",
    "https://portfolio-network.oscarchair.jp/sitemap.xml",
    "https://portfolio-network.oscarchair.jp/llms.txt",
    "https://portfolio-network.oscarchair.jp/category/web-designer",
    "https://portfolio-network.oscarchair.jp/category/engineer",
    "https://portfolio-network.oscarchair.jp/columns",
    "https://portfolio-network.oscarchair.jp/columns/web-ui-designer-portfolio-structure-guide",
    "https://portfolio-network.oscarchair.jp/columns/engineer-portfolio-architecture-and-launch-guide",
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


def build_deploy_zip_bytes():
    buf = io.BytesIO()
    count = 0
    with zipfile.ZipFile(buf, "w", zipfile.ZIP_DEFLATED) as zf:
        for item in INCLUDE_ITEMS:
            abs_item = os.path.join(ROOT_DIR, item)
            if not os.path.exists(abs_item):
                continue
            if os.path.isfile(abs_item):
                zf.write(abs_item, item.replace("\\", "/"))
                count += 1
            else:
                for dirpath, _, filenames in os.walk(abs_item):
                    for fn in filenames:
                        full = os.path.join(dirpath, fn)
                        rel = os.path.relpath(full, ROOT_DIR).replace("\\", "/")
                        if any(rel == p.rstrip("/") or rel.startswith(p) for p in EXCLUDE_PREFIXES):
                            continue
                        zf.write(full, rel)
                        count += 1
    buf.seek(0)
    return buf, count


def run_ssh_cmd(client, cmd):
    stdin, stdout, stderr = client.exec_command(cmd, timeout=120)
    exit_code = stdout.channel.recv_exit_status()
    out = stdout.read().decode("utf-8", errors="replace").strip()
    err = stderr.read().decode("utf-8", errors="replace").strip()
    return exit_code, out, err


def resolve_remote_dir(client, deploy_dir):
    code, out, _ = run_ssh_cmd(client, f"cd {deploy_dir} && pwd")
    if code != 0 or not out:
        raise RuntimeError(f"Failed to resolve remote directory: {deploy_dir}")
    return out.splitlines()[-1].strip()


def main():
    cfg = load_deploy_env()
    host = cfg["SSH_HOST"]
    port = int(cfg.get("SSH_PORT", "2222"))
    user = cfg["SSH_USER"]
    password = cfg["SSH_PASS"]
    deploy_dir = cfg["DEPLOY_DIR"]

    print("[1/6] Building deploy.zip archive in memory ...")
    zip_buf, file_count = build_deploy_zip_bytes()
    print(f"  Packaged {file_count} files ({len(zip_buf.getvalue()) // 1024} KB)")

    print(f"[2/6] Connecting to {user}@{host}:{port} ...")
    client = paramiko.SSHClient()
    client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
    client.connect(
        hostname=host,
        port=port,
        username=user,
        password=password,
        allow_agent=False,
        look_for_keys=False,
        timeout=30,
    )

    try:
        abs_remote_dir = resolve_remote_dir(client, deploy_dir)
        remote_zip = posixpath.join(abs_remote_dir, "deploy.zip")

        print(f"[3/6] Uploading deploy.zip to {remote_zip} & checking Zero-Symlink Guardrail ...")
        code, out, _ = run_ssh_cmd(
            client,
            f"cd {abs_remote_dir} && if [ -L vendor ]; then echo SYMLINK_DETECTED; fi && find vendor -maxdepth 2 -type l 2>/dev/null | head -n 5",
        )
        if "SYMLINK_DETECTED" in out or out != "":
            raise RuntimeError(f"Symlink detected in vendor directory! Aborting deploy: {out}")

        sftp = client.open_sftp()
        try:
            sftp.putfo(zip_buf, remote_zip)
        finally:
            sftp.close()

        print("[4/6] Extracting archive, migrating DB, and running Laravel Health Checks ...")
        apply_cmd = (
            f"cd {abs_remote_dir} && "
            "unzip -oq deploy.zip && rm -f deploy.zip && "
            f"{PHP_BIN} artisan --version && "
            f"{PHP_BIN} artisan migrate --force && "
            f"{PHP_BIN} artisan config:clear && "
            f"{PHP_BIN} artisan cache:clear && "
            f"{PHP_BIN} artisan view:clear && "
            f"{PHP_BIN} artisan route:clear && "
            f"{PHP_BIN} artisan route:list | head -n 25"
        )
        code, out, err = run_ssh_cmd(client, apply_cmd)
        print(out)
        if code != 0:
            raise RuntimeError(f"Remote apply / artisan health check failed (exit={code}): {err}")
    finally:
        client.close()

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
