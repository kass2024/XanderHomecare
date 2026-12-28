# Xander Care deployment

Production at https://xanderhomecare.com must always run the same commit as GitHub `main` in `kass2024/XanderHomecare`.

After finishing a verified change:

1. Run `npm run build` whenever CSS, JavaScript, or Blade views change. The built files in `public/build` are committed because the server deploys them as they are.
2. Commit the relevant files and push to `origin main`.
3. Deploy that commit to production and confirm that `~/xander-care-app/current/REVISION` on the server matches local `HEAD` and GitHub `main`.
4. Check the changed page or behavior on the live site.

The server runs `~/xander-care-app/deploy/deploy.sh`, a copy of `deploy/deploy.sh`. Cron runs it every five minutes and deploys any new commit on `main`. Run `bash ~/xander-care-app/deploy/deploy.sh` over SSH to deploy immediately. On the development machine, `py -3 .preview/deploy_git.py` does this and verifies the revision. Each deployment backs up the database, applies migrations, checks the staged pages, and keeps the three newest releases.

If the user asks to keep work local, do not commit or push it.

Keep `.env`, credentials, databases, uploaded files, and logs out of Git. This repository is public.
