# AGENTS.md — Directrices Operativas para Agentes de Desarrollo IA

Este repositorio sigue estrictamente el estándar **AGENTS.md** y está optimizado para desarrollo asistido por modelos locales y remotos (**Ollama + Aider / Vixl**, **NVIDIA NIM**, **Groq**). Todo agente que lea o modifique este repositorio **DEBE** cumplir sin excepción las siguientes reglas.

---

## 1. Arquitectura Cognitiva: LLM Wiki (`wiki/`) y Estándar `okf.md`

Antes de escribir código o realizar consultas repetitivas sobre APIs externas, el agente debe operar sobre el sistema de memoria persistente en `wiki/` basado en el patrón **LLM Wiki** (Karpathy) y el formato abierto **Open Knowledge Format (`okf.md`)**:

1. **Separación estricta de capas:**
   * `wiki/raw/` (**Inmutable**): Contiene únicamente fuentes crudas descargadas (`docs.pey.mx/llms.txt`, `openapi.json`, extractos de repositorios de referencia). **Nunca modifiques archivos dentro de `wiki/raw/`.**
   * `wiki/concepts/` y `wiki/apis/` (**Sintetizado**): Artículos en formato `okf.md` (con frontmatter YAML: `title`, `tags`, `updated`, `sources`, `confidence`) mantenidos por el agente.
   * `wiki/index.md`: Índice maestro de todos los documentos de la wiki con resumen de 1 línea.
   * `wiki/log.md`: Registro append-only con formato `## [YYYY-MM-DD] <operacion> | <titulo>`.
2. **Flujo obligatorio antes de codificar:**
   * **Consulta primero:** Lee `wiki/index.md` y los archivos relevantes en `wiki/apis/` antes de proponer endpoints, payloads o firmas de Pey.
   * **Reglas críticas ya verificadas de Pey (`api.pey.mx`):**
     * Autenticación: `Authorization: Bearer <PEY_API_KEY>`.
     * Montos: Se envían en **PESOS** (decimal/entero, **NUNCA** en centavos). Usa `Decimal` en Python, jamás `float`.
     * Sandbox vs. Producción: `api.dev.pey.mx` devuelve `403` en varios endpoints; las pruebas funcionales reales se realizan contra `https://api.pey.mx` con cobros reales de `$0.01 MXN` o `$1.00 MXN`.
     * Webhooks: Firmados bajo el estándar **Standard Webhooks** (`HMAC-SHA256` sobre el *raw body* exacto antes de parsear JSON, encabezados `webhook-id`, `webhook-timestamp`, `webhook-signature`).

---

## 2. Uso Estricto de Codebase Memory

Para evitar alucinaciones de contexto y ahorro de ventana de tokens en modelos locales (Ollama) o rápidos (Groq/NIM):

1. **Mapeo previo:** Antes de editar cualquier archivo, inspecciona el árbol de símbolos/estructura del directorio objetivo (`infra-aws/` o `plugin-wordpress/`) y verifica el estado actual en `.aider.tags.cache` / índice de memoria del proyecto.
2. **Ediciones atómicas y trazables:**
   * Modifica un módulo a la vez (ej. primero `create_charge/handler.py`, luego su test unitario, luego la definición en `pey_codi_stack.py`).
   * Mantén la coherencia de prefijos:
     * **WordPress PHP:** Prefijo de funciones/clases `PVC_` / `pvc_`, text-domain `pressvitals-pay-with-codi`, opciones en `wp_options` prefijadas con `pvc_`.
     * **AWS Python:** `snake_case`, tipado estricto (`typing`), manejo de excepciones explícito y cero dependencias externas en Lambdas cuando `stdlib` (`urllib.request`, `hmac`, `hashlib`, `json`, `decimal`, `boto3`) sea suficiente.
3. **Actualización de memoria:** Al finalizar cada tarea exitosa, actualiza `wiki/log.md` con los archivos creados/modificados y cualquier decisión de contrato de API.

---

## 3. Entorno Híbrido WSL + PowerShell (Prevención de Cuelgues y Bloqueos)

El desarrollador trabaja en Windows 11 alternando entre **WSL (Ubuntu 20.04)** y **PowerShell**. Para evitar congelamientos de terminal, corrupción de I/O o saturación de RAM:

1. **Regla de Oro de Sistema de Archivos (I/O NTFS vs. ext4):**
   * **NUNCA** ejecutes `npm install`, `cdk synth`, `pip install`, `composer` ni volúmenes intensivos de Docker sobre rutas montadas de Windows (`/mnt/c/...`). El puente 9P de WSL2 con NTFS provoca cuelgues graves.
   * **SIEMPRE** aloja el repositorio dentro del sistema de archivos nativo de Linux en WSL (`~/projects/pressvitals-pay-with-codi`) y accede desde Windows usando `\\wsl$\Ubuntu\home\merolhack\projects\...` si necesitas abrirlo en PowerShell o VS Code.
2. **Prevención de cuelgues de comandos y agentes (Aider / Ollama):**
   * **Nunca** ejecutes comandos interactivos o bloqueantes sin bandera de salida (`--yes`, `-y`, `--no-pager`, `CI=true`).
   * Configura siempre `export GIT_PAGER=cat` y `export AWS_PAGER=""` para evitar que `git diff` o `aws cli` dejen colgado al agente esperando una tecla `q`.
   * Limita el paralelismo de construcción en WSL (`export MAKEFLAGS="-j2"`) para no agotar la RAM asignada a `vmmem` cuando Ollama y Docker corran simultáneamente.
   * **Scripts multiplataforma:** Si generas comandos para PowerShell, especifica `-Encoding UTF8` explícitamente. Si generas scripts para Ubuntu 20.04 WSL, **no asumas que `jq` está instalado**; usa `python3 -m json.tool` o `python3 -c` para parsear JSON de forma universal.
3. **Gestión de Modelos (Ollama / NIM / Groq):**
   * Mantén los archivos fuente por debajo de **350 líneas** cada uno para que encajen íntegramente en la ventana de contexto de modelos locales en Ollama sin truncamiento.
   * Usa `num_ctx: 16384` (o `32768` si la VRAM lo permite) en la configuración de Ollama/Aider.

---

## 4. Pruebas Estrictas en Docker Multi-Versión de WordPress

Ninguna funcionalidad del plugin se considera terminada hasta pasar validación automatizada en contenedores Docker aislados con diferentes versiones estables de WordPress:

1. **Matriz obligatoria en `docker/docker-compose.yml`:**
   * `wp-latest`: WordPress última versión estable + PHP 8.2 (Modo Standalone, **sin WooCommerce**).
   * `wp-previous`: WordPress versión estable anterior (`6.6`) + PHP 8.1 (Modo Standalone, verificando retrocompatibilidad).
   * `wp-woo`: WordPress última versión estable + PHP 8.2 + **WooCommerce activo** (Modo Pasarela `WC_Payment_Gateway`).
2. **Criterios de aprobación obligatorios:**
   * `WP_DEBUG`, `WP_DEBUG_LOG` y `SCRIPT_DEBUG` activos en `true` en todos los contenedores: **cero** *Notices*, *Warnings* o *Deprecated* en `wp-content/debug.log`.
   * Validación estática con **Plugin Check (PCP)** / **PHPCS (WordPress-Core / WordPress-Extra)**:
     * Sanitización de todas las entradas (`sanitize_text_field`, `absint`, `floatval`).
     * Escape de todas las salidas (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`).
     * Uso obligatorio de `wp_remote_post` / `wp_remote_get` (nunca `curl` nativo en PHP).
     * Verificación de `nonce` y `current_user_can( 'manage_options' )` en ajustes de administración.
3. **Limpieza obligatoria post-pruebas:** Al terminar cualquier actividad de pruebas, QA o grabación en Docker, **siempre** detén y elimina los contenedores para liberar espacio y RAM (`docker compose -f docker/docker-compose.yml --env-file .env down --remove-orphans`) y verifica con `docker ps -a` que no queden contenedores residuales.

---

## 5. Reglas de Infraestructura AWS CDK (Capa Gratuita / $0 USD)

* **Stack obligatorio del Bounty:** AWS CDK (Python) + AWS Lambda (Python) + Amazon API Gateway + Amazon DynamoDB.
* **Prohibido crear NAT Gateways o VPCs privadas** para las Lambdas (generan costos fijos diarios).
* Todas las tablas DynamoDB deben usar `billing_mode=dynamodb.BillingMode.PAY_PER_REQUEST` (o capacidad aprovisionada dentro del Always Free) y `removal_policy=RemovalPolicy.DESTROY`.
* Todos los grupos de logs de Lambda deben definir `retention=logs.RetentionDays.ONE_WEEK`.


---

## 6. Higiene del Repositorio: Archivos `Zone.Identifier` (Regla Estricta)

Los archivos `*:Zone.Identifier` son metadatos NTFS que Windows genera al copiar archivos hacia WSL. **Nunca** deben formar parte del repositorio.

1. Antes de cada `git add`, `git commit` o `git push`, ejecuta `git status --short` y verifica que no aparezca ningún `*Zone.Identifier`.
2. Si aparece alguno en `git status` (o en un commit previo), **elimínalo inmediatamente**:
   ```bash
   find . -path ./.git -prune -o -name '*:Zone.Identifier' -print -delete
   git ls-files | grep -i 'Zone.Identifier' | xargs -r -d '\n' git rm --cached --ignore-unmatch
   ```
3. Si ya fue commiteado, elimínalo en un nuevo commit (`git rm`) y, si aún no se ha publicado, reescribe el historial para purgarlo.
4. `.gitignore` debe contener `*:Zone.Identifier` y `*Zone.Identifier`.

---

## 7. Gestión de Credenciales (Regla Estricta)

1. **Toda credencial** (`PEY_API_KEY`, `PEY_WEBHOOK_SECRET`, `WP_SHARED_SECRET`, llaves/perfiles de AWS, tokens de GitHub, NIM, Groq, etc.) **debe vivir exclusivamente en el archivo `.env`** (en la raíz del repo), cargado por el entorno en tiempo de ejecución.
2. `.env` está en `.gitignore` y **jamás** se commitea, se imprime en logs, se pega en chats ni se escribe en código, tests, wiki o documentación.
3. `.env.example` es la **referencia obligatoria**: lista cada variable con valores de ejemplo falsos (`tu_llave_aqui`) y comentarios. Toda variable nueva se agrega a `.env.example` en el mismo cambio que la introduce.
4. Prohibido hardcodear secretos. El código lee de variables de entorno (`os.environ`, `getenv()`), y los scripts hacen `set -a; source .env; set +a`.
5. Si se detecta una credencial real en un archivo versionado o en el historial, se debe rotar de inmediato y purgarla.

---

## 8. Gestión de Perfiles MCP (Windows + Antigravity IDE)

> **Nota:** Este procedimiento aplica únicamente en **Windows usando Antigravity IDE** (en otros IDEs o sistemas operativos el proceso cambia).

1. **Al iniciar sesión o cambiar de workspace:** ejecutar en PowerShell:
   ```powershell
   powershell -ExecutionPolicy Bypass -File "C:\Users\lenin\.gemini\config\mcp_profile.ps1" -Profile auto -Workspace "\\wsl.localhost\ubuntu-20.04\home\merolhack\fl\pressvitals-pay-with-codi"
   ```
   (o el perfil explícito necesario, p. ej. `wordpress` cuando se audite el sitio con `chrome-devtools` o `core`/`python` para trabajo general).
2. **Recarga solo si hay cambios:** si el script reporta `OK`, continuar sin recargar; si reporta `CHANGED`, notificar en una línea los servidores activados/desactivados para ejecutar **`Ctrl + Shift + P` → `Developer: Reload Window`** en Antigravity IDE.
3. **Retorno al perfil ligero:** al concluir tareas web, media o research, regresar al perfil `core` o `python` para ahorrar tokens y memoria.
