# Online copy: Render (site) and TiDB Cloud Starter (database), both free

The site runs from the `deploy` branch with the `Dockerfile`. `AYUSHMAN_SERVER=1` (set in the Dockerfile) turns on
server mode: settings come from environment variables, debug is off, and the Admin panel answers "Not found".
The GitHub repository must be **private**: the branch holds the client's content and photos.

## 1. Database (tidbcloud.com)
1. Sign up, create a **Starter** instance, region Singapore, spending limit 0.
2. Open **Connect** and generate a password. Keep the host, user and password.

## 2. Copy the data (on this PC)
1. Set the partner's login: `.venv\Scripts\python web\manage.py set_password demo_subscriber`
2. From this branch's folder:
   `powershell -ExecutionPolicy Bypass -File tools\hosting\upload_db.ps1 -DbHost <host> -DbUser <user> -EnvFile <demo folder>\.env`

## 3. Site (render.com)
1. Sign up with GitHub. **New > Web Service**, pick the repository, branch `deploy`, language **Docker**,
   region Singapore, instance type **Free**.
2. Environment variables:

| Name | Value |
|---|---|
| `DB_NAME` | `ayushman_demo` |
| `DB_HOST` | host from step 1 |
| `DB_PORT` | `4000` |
| `DB_USER` | user from step 1 |
| `DB_PASS` | password from step 1 |
| `DJANGO_SECRET_KEY` | press **Generate** |

3. **Deploy**. The partner opens `https://<name>.onrender.com/review/` and logs in as `demo_subscriber`.

## Later
- New data: run the upload again.
- New code: merge it into `deploy` and push; Render redeploys.
- New photos: copy them into `web/media`, `git add -f`, commit, push.

## Limits
- The free site sleeps after 15 minutes without visitors; the next visit is slow.
- TiDB can return rows in a different order from MySQL where a query has no `ORDER BY`.
- Logins are lost when the site restarts.
