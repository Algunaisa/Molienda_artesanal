"""
Despliegue de Molienda Artesanal (Hostinger por FTP).

Uso:
  py deploy/deploy.py prod   -> push a GitHub + subir el sitio a producción
  py deploy/deploy.py ftp    -> solo subir por FTP (sin push)

Las credenciales se leen de deploy/.env (no se sube a git).
Sigue el mismo esquema que GDLMrClean (GitHub + Hostinger FTP).
"""

from __future__ import annotations

import io
import re
import subprocess
import sys
from ftplib import FTP, FTP_TLS, error_perm
from pathlib import Path

REPO = Path(__file__).resolve().parent.parent
BASE_DIR = Path(__file__).resolve().parent

# Solo se publica lo necesario para el sitio.
# El orden importa: primero recursos (assets, css, js, admin) e index.html al final.
PUBLIC_PATHS = [
    "assets",
    "css",
    "js",
    "admin",
    "robots.txt",
    "sitemap.xml",
    "favicon.svg",
    "index.html",
]

# Archivos que nunca se suben (secretos o datos que viven solo en el servidor).
SKIP_EXACT = {
    "admin/config.local.php",
    "admin/data/login_attempts.json",
}
# De admin/data solo se publica la protección (.htaccess) y el marcador de carpeta.
ALLOW_DATA_FILES = {"admin/data/.htaccess", "admin/data/.gitkeep"}


def load_env() -> dict[str, str]:
    env: dict[str, str] = {}
    env_path = BASE_DIR / ".env"
    if not env_path.exists():
        return env
    for line in env_path.read_text(encoding="utf-8-sig").splitlines():
        line = line.strip()
        if line and not line.startswith("#") and "=" in line:
            key, value = line.split("=", 1)
            env[key.strip()] = value.strip()
    return env


def paso(nombre: str) -> None:
    print(f"\n==> {nombre}")


def deploy_version() -> str:
    """Versión corta para romper caché de CSS/JS (SHA corto de git o timestamp)."""
    try:
        r = subprocess.run(
            ["git", "-C", str(REPO), "rev-parse", "--short", "HEAD"],
            capture_output=True, text=True,
        )
        sha = (r.stdout or "").strip()
        if r.returncode == 0 and sha:
            return sha
    except Exception:
        pass
    from datetime import datetime
    return datetime.now().strftime("%Y%m%d%H%M%S")


def versioned_index(version: str) -> bytes:
    """
    Devuelve index.html con un ?v=<version> en css/styles.css, js/config.js y js/main.js.
    Hostinger cachea los estáticos varios días (CDN + navegador); al cambiar la URL
    con cada deploy, los cambios de config.js / estilos / scripts se ven de inmediato.
    """
    html = (REPO / "index.html").read_text(encoding="utf-8")
    for asset in ("css/styles.css", "js/config.js", "js/main.js", "js/analytics.js"):
        pattern = re.compile(re.escape(asset) + r"(\?v=[^\"']*)?")
        html = pattern.sub(lambda m: f"{asset}?v={version}", html)
    return html.encode("utf-8")


def collect_files() -> list[tuple[Path, str]]:
    """Devuelve (ruta_local, ruta_relativa_posix) de lo que se va a publicar."""
    files: list[tuple[Path, str]] = []
    for item in PUBLIC_PATHS:
        path = REPO / item
        if path.is_dir():
            for file in sorted(path.rglob("*")):
                if not file.is_file():
                    continue
                rel = file.relative_to(REPO)
                rel_posix = rel.as_posix()
                # Secretos y datos del panel: nunca se sobreescriben desde el repo.
                if rel_posix in SKIP_EXACT:
                    continue
                if rel_posix.startswith("admin/data/") and rel_posix not in ALLOW_DATA_FILES:
                    continue
                # Se omiten archivos ocultos (ej. .env, .git) salvo los .htaccess/.gitkeep.
                if any(
                    (part.startswith(".") and part not in (".htaccess", ".gitkeep"))
                    or part == "__pycache__"
                    for part in rel.parts
                ):
                    continue
                files.append((file, rel_posix))
        elif path.is_file():
            files.append((path, item))
        else:
            print(f"  aviso: no existe {item}, se omite.")
    return files


def connect_ftp(env: dict[str, str], secure: bool = False):
    host = env.get("FTP_HOST", "").replace("ftp://", "").replace("http://", "").strip()
    user = env.get("FTP_USER", "")
    password = env.get("FTP_PASS", "")
    if not all([host, user, password]):
        raise SystemExit(
            "Faltan credenciales FTP. Copia deploy/.env.EJEMPLO como deploy/.env "
            "y completa FTP_HOST, FTP_USER y FTP_PASS."
        )
    if secure:
        ftp = FTP_TLS(host, user, password, timeout=30)
        ftp.prot_p()
    else:
        ftp = FTP(host, user, password, timeout=30)
    ftp.set_pasv(True)
    return ftp


def ensure_remote_dir(ftp: FTP, rel_dir: str) -> None:
    parts = [p for p in rel_dir.split("/") if p]
    for i in range(1, len(parts) + 1):
        try:
            ftp.mkd("/".join(parts[:i]))
        except error_perm:
            # La carpeta ya existe: es normal.
            pass


def upload_ftp(env: dict[str, str]) -> bool:
    ftp_dir = env.get("FTP_DIR_PROD", "").strip().strip("/")
    if not ftp_dir:
        print("Falta FTP_DIR_PROD en deploy/.env.")
        return False

    secure = env.get("FTP_SECURE", "0").strip() == "1"
    files = collect_files()
    ftp = None
    try:
        ftp = connect_ftp(env, secure=secure)
        print(f"Conectado a {env.get('FTP_HOST', '').strip()} (carpeta: {ftp_dir})")

        # Crear la carpeta raíz si todavía no existe y entrar en ella.
        ensure_remote_dir(ftp, ftp_dir)
        ftp.cwd(ftp_dir)

        # Crear subdirectorios remotos antes de subir archivos.
        for _, rel in files:
            parent = rel.rsplit("/", 1)[0] if "/" in rel else ""
            if parent:
                ensure_remote_dir(ftp, parent)

        version = deploy_version()
        subidos = 0
        for local, rel in files:
            if rel == "index.html":
                # Se sube al final, con los assets versionados para evitar caché vieja.
                data = versioned_index(version)
                ftp.storbinary(f"STOR {rel}", io.BytesIO(data))
                print(f"  subido: {rel} (v={version})")
            else:
                with open(local, "rb") as fh:
                    ftp.storbinary(f"STOR {rel}", fh)
                print(f"  subido: {rel}")
            subidos += 1

        try:
            ftp.quit()
        except Exception:
            pass
        print(f"FTP completado: {subidos} archivos.")
        return True
    except Exception as exc:  # noqa: BLE001
        print(f"Error FTP: {exc}")
        if ftp is not None:
            try:
                ftp.close()
            except Exception:
                pass
        return False


def git_push() -> bool:
    branch = subprocess.run(
        ["git", "-C", str(REPO), "rev-parse", "--abbrev-ref", "HEAD"],
        capture_output=True, text=True,
    )
    branch_name = (branch.stdout or "").strip() or "main"
    result = subprocess.run(
        ["git", "-C", str(REPO), "push", "origin", branch_name],
        capture_output=True, text=True,
    )
    output = ((result.stdout or "") + (result.stderr or "")).strip()
    if output:
        print(output)
    if result.returncode != 0:
        print("Aviso: no se pudo hacer push a GitHub. Se continúa con la subida por FTP.")
        return False
    return True


def main() -> None:
    target = sys.argv[1] if len(sys.argv) > 1 else "prod"
    env = load_env()

    if target == "prod":
        paso("1/2) Push a GitHub")
        git_push()
        paso("2/2) Subir a Hostinger (producción)")
        ok = upload_ftp(env)
    elif target == "ftp":
        paso("Subir a Hostinger (solo FTP, sin push)")
        ok = upload_ftp(env)
    else:
        print(f"Target desconocido: {target} (usa 'prod' o 'ftp').")
        print("  py deploy/deploy.py prod  -> push a GitHub + subir por FTP")
        print("  py deploy/deploy.py ftp   -> solo subir por FTP")
        sys.exit(2)

    print("\nDeploy terminado." if ok else "\nDeploy con errores.")
    sys.exit(0 if ok else 1)


if __name__ == "__main__":
    main()
