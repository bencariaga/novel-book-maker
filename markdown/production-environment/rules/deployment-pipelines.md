# Common Laravel Deployment Mistakes and Solutions

## Common Laravel Deployment Mistakes and Solutions

Hello guys, in this video let's talk about deployment of `Laravel` projects and many mistakes that I've seen developers make when doing that. I've made a list of at least 10 typical mistakes that I've done in the past or I've seen others doing because deployment to live may be tricky. You often forget something. Then you realize that you forgot something only when the project is live, and then the panic mode begins. So I hope this video will help you to avoid such situations. Let's begin.

So the first mistake developers do before launching project to production is they don't test it fresh. They don't rehearse the deployment. So what often happens is developers work on the project and the project is in a certain stage with already existing data, locally installed packages, and everything, but quite rarely developers try to install it fresh in a new folder on a new server in a new environment. So this is what you need to do to kind of simulate what it would be to deploy to live server. And here's a demo project, one of the projects on `Laravel Daily`. And according to the instructions, you should run the installation fresh. So this is exactly what it will do: `git clone` in a new empty folder and then copy `.env.example` and then fill in the credentials for database and other stuff. And we'll talk about those in a minute in this video. But basically, you need to run the whole installation process. Run `composer install`, `php artisan migrate`, and all of that because the underlying mistakes of how the projects are structured is, for example, migrations may not work because at some point there were manual changes to the database and everyone forgot about that. Maybe there are seeders missing which are required for deploying to production—some default users, default roles, default categories, whatever. Maybe those are missing because they were added again manually to the database locally. Also, migrations may not work because of different database drivers. So, maybe locally you worked with `SQLite` and you want to deploy to `MySQL`. Maybe some packages are abandoned or don't work anymore and `composer install` would fail for whatever reason. So, basically my first message is ensure that the project installation works at all. So in my case I finished the installation with migrations, `key:generate`, `npm run build`, and then I launched the homepage and it seemed to be working. This is the first green light, good sign to move forward towards production deployment.

```bash
git clone git@github.com:laravel-daily/demo-project.git
cd demo-project
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
```

The next mistake when deploying to production—or in fact it will be a series of mistakes—is do not fill `.env` file properly on the deployment live server. So what could be the mistakes made here? Probably two most important settings are `APP_ENV` and `APP_DEBUG`. First, on production, `APP_DEBUG` should be always `false` because otherwise it would show all the debugging errors and data and details to your live customers, including database structure, `Eloquent` queries, file structure, file name—basically a huge security issue. And then related to that, `APP_ENV=production` will also make sure that some local stuff will not get shown on production. For example, in `Laravel` `Eloquent`, there's configuring `Eloquent` strictness, so you can configure preventing of lazy loading but only in your local environment. So here and there you may see `App::environment('production')` manual checks or checks inside of the framework, so those two things are non-negotiable: `APP_ENV` and `APP_DEBUG`.

```ini
APP_ENV=production
APP_DEBUG=false
```

And actually, here I will mention another security flaw. Perhaps no one does it these days, but just in case, I will repeat: do not push your `.env` to `GitHub` and do not make it public in whatever form. `.env.example` should be in the `GitHub` for other developers to see the keys with empty values, but `.env` should be hidden and only accessible on the server when you `SSH` to the server and edit that data manually.

The next mistake is some developers forget to update `APP_URL`. I remember on `Laracasts` forum there were typical questions like, "Why my file upload doesn't work?" And of course it doesn't work, because it relies on `APP_URL`, and if you leave it `localhost` or whatever is your test domain, then of course it wouldn't work on the live server. And speaking of `APP_URL`s, a few more things to not forget: if you install `SSL` certificate—and of course you should do that—then do not forget to change that to `https://` here. And also in the code, before deployment, double-check that you're using relative paths everywhere. So here's my tweet, pretty recent and pretty popular with 70 likes: always use paths like `storage_path()`, `public_path()`—so `Laravel` helpers to access some path without hardcoding the `URL`s or full paths that may be different on your local and on production server.

```php
<?php

// Avoid hardcoding absolute server paths or domains:
// $path = '/var/www/my-app/storage/app/public/file.jpg';

// Instead, use Laravel helper functions:
$path = storage_path('app/public/file.jpg');
$url = asset('storage/file.jpg');
```

And also another side note: I remember in `WordPress`, whenever I deploy something to live back in the day when I used `WordPress`, if I mention some image in the content, it was always with the full `URL` with `localhost` or whatever was the `URL`. And I always had to deal with updating all the `URL`s after deployment. And fun fact, it did work for me because, for example, I'm on my `localhost`, I deploy, I launch the website, it works for me with real `URL` on production, but it loads the images from my `localhost`, which works for me. And then other developers or other users report that the images aren't loading or something. So yeah, kind of a side note, always ask someone else to check the website if it works for them. And of course, run automated tests if you have them. So that's with the `URL`s.

Next topic or the next kind of set of mistakes is basically forgetting to double-check pretty much all the values in `.env` file. Probably the most crucial ones I will mention is of course database credentials, and of course it should be the same database as I mentioned already. If you used `SQLite` in the process of development, double-check with `MySQL` local before running on `MySQL` on production. So it should be the same database driver. And speaking of drivers, double-check which drivers you want to use for sessions, `QUEUE_CONNECTION`, filesystem disk, mail driver or it's called `MAIL_MAILER`. So basically make your choices for production which may be different from your local. So for example, locally you may run it without queues with `QUEUE_CONNECTION=sync`, and then for production you may want to use `database` driver or `redis` or something else.

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_production_db
DB_USERNAME=your_db_user
DB_PASSWORD=your_secure_password

SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
FILESYSTEM_DISK=s3
MAIL_MAILER=smtp
```

And with queues, my advice would be to specifically take the time to test if the queues work after the deployment. Because with queues, there are many things that can go wrong. It may be misconfigured; it may be not launched on the server. You need to configure `Supervisor` if you want it to run automatically, and that's why I love tools like `Laravel Forge` because they do that automatically for me and I don't need to `SSH` to the server to do that manually. But yes, specifically with queues, time and time again I see issues that queue is not working, not restarted, or something similar.

The next mistake is not checking the third-party credentials. So this is all in `config/services.php` of `Laravel` usually, and this is a demo from another project. So if you use any service providers like email, `Postmark` or `Mailgun`, they should be here, also `Stripe` keys and whatever other `API` keys. Locally they are probably different and you need to make sure that production keys are in production `.env`, and that's why it's beneficial to have `.env.example` as I mentioned for yourself and other developers so you would know what keys do you need specifically and what are their key names. And this tip also includes not only `API` keys, but any `URL`s for webhooks or social `URL`s after login—they often also are provided in `config`. So double-check those.

```php
<?php

// config/services.php

return [
    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook' => [
            'secret' => env('STRIPE_WEBHOOK_SECRET'),
            'tolerance' => env('STRIPE_WEBHOOK_TOLERANCE', 300),
        ],
    ],
];
```

The next mistake, which I probably should have mentioned earlier, is while preparing the server for deployment, double-check the versions of the software—so `PHP` version and `MySQL` version or whatever other database you use, also `Node.js` version. Here I'm showing `Laravel Forge`, what it's like to create a server via `Laravel Forge`, so you can choose the versions pretty easily. But that's not the point. The point is that the versions should be identical locally and on production, because there may be unpleasant surprises if the production server is older or newer and some syntax in your code that worked locally would not work on production.

The next mistake is leaving `CDN`s after deploying to production. For example, `Tailwind` locally, you may have worked with this—so one of the installation ways is Play `CDN`, so you just do `<script>` and load the `Tailwind` from `CDN`, and that works locally. But after deployment, you may forget to change that to proper installation with `npm`. Here's an example using `Vite`, or in the latest `Laravel 12`, it comes already pre-installed with `Tailwind 4` and preconfigured. Or another example of `CDN`-based usage often is `Alpine.js`. So even on their homepage of `Alpine.js`, they suggest to just load it from `CDN` and there you go. And you may still do that in production for `Alpine.js`, but maybe a more proper way for all the `JS` library is to use proper `npm install` and have it in `package.json`. And the same goes for any `JS` or `CSS` scripts that you use. Just double-check that you don't leave `CDN`s if you prefer to install them properly with `npm` on production.

```html
<!-- Avoid using Play CDN in production Blade layouts -->
<!-- <script src="https://cdn.tailwindcss.com"></script> -->

<!-- Use Vite directive to load compiled assets -->
@vite(['resources/css/app.css', 'resources/js/app.js'])
```

And the final mistake in this video—there may be more and we can discuss in the comments if I missed something—but some developers forget to tweak their `PHP` or web server settings for production usage. So here's an article, a very old article on `Laravel Daily` from 2018; then it was updated to 2022, but the message is the same. A typical practical example is file validation. So if you work with bigger files, you need to put the validation rules in a few places. So first validation is on `Laravel` level in form request or whatever. Then you have `PHP` settings, which are these `upload_max_filesize` and `post_max_size` in general, so you need to bump them up for bigger files. And also in `Nginx` or `Apache` or whatever web server you use—probably `Nginx` at this point in most cases—there's also `client_max_body_size` setting that you may want to tweak. And this is just one example, but in general, make sure that your `PHP` and web server settings are ideally identical to your local ones or otherwise make necessary changes.

```ini
; php.ini settings for larger file uploads
upload_max_filesize = 64M
post_max_size = 64M
```

```nginx
# nginx.conf setting inside http, server, or location block
client_max_body_size 64M;
```

So yeah, these are the mistakes when deploying to production that I've made personally in the past or I've seen others did it based on the questions that I saw on forums or in my YouTube comments or on Twitter or elsewhere. What do you think about this list? Have you done anything like that yourself, any of those mistakes? Share your stories and what other mistakes developers should avoid when deploying their `Laravel` projects to live servers. Let's discuss everything in the comments. That's it for this time and see you guys in other videos!

---
