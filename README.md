# Xander Care

A locally hosted Laravel and Blade website for planned nonmedical home care in the San Francisco Bay Area, with a database-backed publishing dashboard and inquiry inbox. It uses the E-commerce project’s Laravel 12, Eloquent, Blade, Alpine CSP, Tailwind CSS 4, Vite 7, Inter, and Lucide dependencies.

## Run locally

Use PHP 8.2+ with PDO SQLite and Node.js 22.12+.

```powershell
Copy-Item .env.example .env
New-Item -ItemType File database\database.sqlite
composer install
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8055
```

On Windows with XAMPP, use `C:\xampp\php\php.exe` if `php` is absent from PATH. Use `npm.cmd` if PowerShell blocks the npm script shim. Open http://127.0.0.1:8055.

## Deployment

The live site at https://xanderhomecare.com follows the `main` branch. `deploy/deploy.sh` runs on the server every five minutes and deploys each new commit. Commit the output of `npm run build` in `public/build` with frontend changes. See `AGENTS.md` for the full workflow.

## Contact inquiries

The form saves inquiries in the private database. The default setup sends no email. To enable delivery to the configured Xander Care email address, set `CARE_NOTIFY_BY_EMAIL=true` and configure a working SMTP transport via Laravel’s `MAIL_*` environment variables. An SMTP delivery failure leaves the inquiry in the database and logs its record ID.

For MySQL or MariaDB, configure a dedicated database and run `php artisan migrate`. The web server document root is `public/`. Keep the environment file and database outside the public document root.


## Administrator

Open http://127.0.0.1:8055/admin. Use the local preview credentials in the ignored private storage area when available. On a fresh installation, run php artisan care:admin your-admin-email@example.com and enter the password at the hidden prompt. The Account page can change the password.

The dashboard publishes homepage copy, publicity banners, menu labels and order, contact details, and planned service names and descriptions. It also manages contact inquiries, follow-up status, and private notes. Record changes take effect immediately on the public site. Uploaded videos are stored under storage/app/private/homepage and served through the homepage media route. Back up the database and uploaded videos together.

## Customers and workers

Contact form inquiries are linked to a customer record by email address. Career inquiries are linked to a worker applicant instead. Administrators can add, edit, and email customers and workers, assign a worker to a customer, and schedule customer follow-ups. The Overview page summarizes customers, workers, inquiries, and email.

## Email

All website email goes through `App\Support\CustomerMailer` using the SMTP account in `.env` (`MAIL_HOST`, `MAIL_PORT=465`, `MAIL_SCHEME=smtps`, `MAIL_USERNAME`, `MAIL_PASSWORD`). Wrap passwords containing `$` in single quotes. The contact form alerts the team mailbox and sends the customer a confirmation. Administrators can reply from an inquiry, compose messages, test SMTP, IMAP, and POP3, and read the IMAP inbox under Email.

## Homepage publishing

Open the Homepage editor in the admin dashboard to manage page copy, section visibility, and the hero and approach photos. Hero headline and intro text are in Website settings. Featured service names and descriptions are in Services.

The Banners tab controls the rotating publicity banner above the homepage navigation. Use the other Homepage editor tabs to manage news and events, photo stories, hero video scenes, and FAQs. Items can be previewed while in draft, ordered by position, and published now or scheduled in Pacific Time. Leave event dates blank for general announcements. An update with no external link opens its Xander Care detail page. The starter items are launch updates and resources.

Uploaded photos are converted to WebP. Uploaded scene videos and photos are stored in storage/app/private/home-content. Include this directory with storage/app/private/homepage and the database in backups.

## Service area and social links

The shared footer shows a local Bay Area map that opens the regional search in Google Maps. [U.S. Census Bureau county boundary data](https://www.census.gov/geographies/mapping-files/2024/geo/carto-boundary-file.html) Use Website settings to edit the map search label, footer tagline, and social profiles. WhatsApp uses the published phone number. Optional social profiles appear after their URLs are saved.

## Homepage media

The hero playlist uses illustrative stock footage under the [Pexels license](https://www.pexels.com/license/): [companionship by RDNE Stock project](https://www.pexels.com/video/woman-and-an-elderly-laughing-together-7490378/), [meal preparation by Kampus Production](https://www.pexels.com/video/a-woman-helping-an-elderly-man-prepare-his-meal-7516932/), and [everyday assistance by Kampus Production](https://www.pexels.com/video/a-man-taking-care-of-an-elderly-man-7522221/). The mobility support photo is [by Jsme MILA via Pexels](https://www.pexels.com/photo/elderly-caregiver-assisting-senior-woman-at-home-29372727/). The hero starts muted on most desktops. Mobile visitors and visitors who prefer reduced motion can choose to play it.

The supplied Xander Care logo is used for the brand and favicon. The built-in image generation tool produced the illustrative banner and approach photo in public/images/home-care.webp and its smaller responsive version.

Image prompt:

> Use case: photorealistic-natural. Asset type: Xander Care homepage photograph, no interface. A warm, candid editorial photo of a younger Black woman home caregiver in a muted teal casual scrub top sitting beside an elderly woman with short silver hair and a cream cardigan in a bright, comfortably furnished San Francisco home. They smile naturally at one another, at eye level, sharing coffee and quiet conversation. Waist-up, both faces in the central 60 percent, wider breathing room around heads and shoulders, natural subtle details, daylight through a window, soft ivory walls, soft greenery and warm wood in the background. Landscape 3:2, authentic and respectful, photographic realism, no text, watermarks, logos, medical props or hospital atmosphere.
