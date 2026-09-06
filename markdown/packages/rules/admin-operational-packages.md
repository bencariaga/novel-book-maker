# Administrative Operational Packages

## Laravel Metrics – Tracking Application Metrics with Steve Bauman's Package

Hello guys, in this video I will demonstrate to you a new Laravel package called `laravel-metrics` recently released by Steve Bauman. The purpose of the package doesn't sound very specific: record and manage metrics in your Laravel application. So what is a metric? So Steve provided a few examples to track page views, API calls, user signups, and similar things. But basically the purpose is global to track whatever you want. So from wherever you call to track metric, and then you query the metrics in a dashboard, something like this.

So I created a dashboard demo project partially generated with AI. So in this video I will show you how that package tracks things like signups, login, orders, and errors, Laravel exceptions, and then how to query that from the database in a dashboard like this. So let me see the package in action.

First I will show you the result of collecting those metrics. And this is the dashboard of a demo project that I built. After we collect those metrics, you can query them like this with charts and tables and grouping however you want. Also filtering by date and stuff like that. And in the database we have the database table `metrics`. I've seeded a lot of fake data here with different metric track like `auth.login`, `orders`, and others, also assigned to users, sometimes also assigned to dates, and have values and also other additional data.

Now let's see how that data appears in the database and how can you track those metrics. First, the installation of the package is very simple, pretty usual to any Laravel package:

```bash
composer require stevebauman/hyperlog
php artisan vendor:publish --tag="metrics-config"
php artisan migrate
```

So `composer require`, `vendor:publish`, and `migrate`, which creates that `metrics` database table. And then you can publish configuration. Also you can use Redis for high-traffic scenarios, but that is totally optional.

From here we can actually start using the package. For example, we want to track the event of registrations, and this is based on Livewire starter kit of Laravel. So we register with Fake Filler Chrome extension, create an account, and then what do we have in the database in the `metrics` table? If we order by `updated_at`, it's updating the `signups` metric to value 15, which is signups on specific day, and also updating the metric `page_views` to value 13. We will get to that in a minute.

In the code of Livewire component—or it could be Laravel controller for registration—all you need to do is just:

```php
<?php

namespace App\Livewire\Auth;

use Livewire\Component;

class Register extends Component
{
    public function register()
    {
        // Registration logic...

        metric('signups')->record(1);
    }
}
```

Metric, name of the metric, and then `record(1)`, which would create a new record in the `metrics` table or update the existing one for specific today's date. And with this `metric()` helper, you don't need to add anything in the `use` section or extend anything, just in any place of your code launch `metric()->record()`, or you may customize this value to whatever you want.

The next example is in the login form in the `Login` component. This is Livewire component, but again it could be Laravel controller. This line of code, again:

```php
<?php

namespace App\Livewire\Auth;

use Livewire\Component;

class Login extends Component
{
    public function login()
    {
        // Authentication logic...

        metric('auth.login')
            ->on($user)
            ->record(1);
    }
}
```

Metrics, and in here you may provide any string. And this is advisable by the creator of the package to have prefixes like this for grouping, and this is new measurable user. So this metric would be attributed to a specific user who has logged in just now.

So if we do that, and then for example if we log in with the default user of Laravel after installation, what do we have in the database in the `metrics` table? We have `auth.login`, `measurable_id`, and that is a polymorphic relationship to `User` on this day, value 1, new record. Now if we log in again, let's try to do that, log out and then log in again with the same user, we log in and then we refresh the database, and as you can see, value becomes 2, and this is attributed to a specific user. So you can track any metric and attribute that metric to user. For example, which user visited a specific page, called some action, or something like that. And then what it allows you to do in the statistics later, have for example top 10 users by login.

And this is the package for general metrics. There are separate packages for user login for example, or for page tracking like Google Analytics. And this `laravel-metrics` is kind of global to track whatever you want for multiple use cases.

And speaking about the cases of page view tracking, here it is. We have two middlewares to track either page view or API usage. Let's take a look at `RecordPageView`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RecordPageView
{
    public function handle(Request $request, Closure $next)
    {
        metric('page_views')
            ->category($request->path())
            ->with([
                'device' => $request->header('User-Agent'),
                'country' => $request->header('CF-IPCountry'),
            ])
            ->record(1);

        return $next($request);
    }
}
```

In the `handle()` method, we get the data about the device, the country, the source from request. This doesn't really matter that much. And then this is the main thing: `metric()`, the name of the metric. Then we have `category()` with more custom data. That category is kind of overarching term for any grouping. In this case, category is a page, and in the database we have this `page_views`. So the same metric name, so `/dashboard`, `/login`, `/register`. So you can group by `measurable_type` which is typically `User`, but also you can group by category of some kind. Again, flexible terms, and the use case is depending on your imagination and purposes.

And then that additional data is saved in `source`, `country`, and `device` if you have them as additional columns in the database. In the documentation, it's called custom attributes. Basically you add whatever you want here, other columns, and then pass that with this syntax when recording the metric.

So we already saw two places how you can track the metric actively: in the controller or Livewire component, also in the middleware. But the third option is observer. For example, when new order is created, you can track metric like this:

```php
<?php

namespace App\Observers;

use App\Models\Order;
use Illuminate\Contracts\Events\Attribute\AsEntityObserver;

#[AsEntityObserver(Order::class)]
class OrderObserver
{
    public function created(Order $order): void
    {
        metric('orders')
            ->category($order->product_name)
            ->on($order->user)
            ->record($order->quantity);
    }
}
```

Same syntax, but called from the observer file. And then in the database we have orders like this tracked with category, which is product name and value here for example for 8 products on that specific day, which also may or may not be attributed to a specific user.

And another use case of logging metrics is for example exceptions, which potentially is additional information to something that you use like Laravel Nightwatch or other metric software for errors and exceptions. But in addition to with exceptions general functionality, you may also log that as a metric categorized by severity:

```php
<?php

use Illuminate\Foundation\Configuration\Exceptions;

return Application::configure(basePath: dirname(__DIR__))
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->reportable(function (Throwable $e) {
            metric('app.errors')
                ->category('critical')
                ->record(1);
        });
    })->create();
```

And then in the database we have something like this: `app.errors`, `critical`, without any more information, and 1 critical error on that specific date.

Now let's get from tracking the data to querying the data. And for queries to be more effective, in some of the models that are used in the tracking, you may add trait `HasMetrics` in the `use` section. What does it have inside? It comes from the package. It has the relationship to metrics. So that `measurable_id` and `measurable_type`, the polymorphic relations, these ones, then they are easier to query from Eloquent if you have Eloquent relationship as a trait inside of `User` model, or for example we have the same thing in the `Order` model as well. So I don't have that example in the database, but for `measurable_type` it doesn't have to be a user.

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use SteveBauman\Hyperlog\HasMetrics;

class User extends Authenticatable
{
    use HasMetrics;
}
```

And by the way, this is how observers are registered with one of the newest syntax options in Laravel framework, so you don't have to register observer in the service providers anymore.

And now for querying those metrics, let's look again at the dashboard and see what's inside the code of that dashboard component. This is a Livewire component, and for example, to get some data, you have this `getMetricQuery()` where name, some value. This `getMetricQuery()` is a `private` or `protected` function inside of the same component which calls `Metric` model. So this comes from the package. So we have the `Metric` model, then we apply various conditions. For that we have another `protected` function, and this is where the package provides a lot of helpers to filter things in various ways. So for example, there's `today()` method, and many more you can see here in the documentation, in the README of the package you can see the list. So this is how you query the date for specific day or between dates, in this case for totally custom dates, and then you chain the `where` conditions however you want. It's a simple Eloquent query:

```php
<?php

namespace App\Livewire;

use Livewire\Component;
use SteveBauman\Hyperlog\Models\Metric;

class Dashboard extends Component
{
    protected function getMetricQuery(string $name)
    {
        return Metric::query()
            ->where('name', $name)
            ->today();
    }

    public function render()
    {
        $logins = $this->getMetricQuery('auth.login')->sum('value');

        return view('livewire.dashboard', [
            'logins' => $logins,
        ]);
    }
}
```

So yeah, all that Livewire component is basically `getMetricQuery()`, apply other conditions `where('name', 'auth.login')`, `where('name', 'orders')`, where this, where that. Then we have the operation of aggregation whether it's from database or from collections. Later, for example, we `get()` and then we `map()` with collections to get to the chart. For chart, we're using Chart.js library under the hood, and we need to provide the values in that particular format here, but this is kind of outside of metric package. It gives you the structure, and then how you query that data and how you group that and how you show it on the dashboard, this is basically your decision.

I can just emphasize one interesting case of `getTopUsers()`: we have `User` with count of metrics, and this is where the trait `HasMetrics` in the `User` model pays off, because we can use `withCount()` here:

```php
<?php

$topUsers = User::withCount('metrics')
    ->orderByDesc('metrics_count')
    ->take(10)
    ->get();
```

So yeah, that's all I wanted to show you about `laravel-metrics` package. Do you have any questions, or maybe there are topics that I should dive deeper into? Then comment in the comments below. Or maybe you have alternatives, what do you use? Or maybe no package to track something for your project? Let me know in the comments. That's it for this time and see you guys in other videos!

---

## Excel Export and Import Performance – Laravel Excel vs. Spatie Simple Excel vs. Raw Array

Hello guys, today let's talk about exporting and importing with Excel with three different ways: two with packages and one without packages, just using an array. Let's compare the performance, at least in my testing, and let's see which package performs better. So I've compared two well-known packages. Probably the most popular one by far is Laravel Excel, and then there's another by company Spatie called Simple Excel. And Simple Excel's main selling point, and main probably feature behind the scenes, PHP generators are used to ensure low memory usage even with large files. And this is probably one of the most typical questions I get about Excel import/export: how to do that with large files. So let's try it out! I've asked my colleagues to create a demo project, and by the way, the source of that demo project will be public, so you can add your own comments, your own pull requests, your own suggestions. You can measure the same things as I will do in this video, so I invite you to contribute. Maybe you'll have different conclusions, maybe our code is not the best written. Be active in the comments and on GitHub—the link will be in the description below to link to the repository.

Now first, let's try to export the data. And in the database, I have 100,000 users, and we will export that in three ways. In `composer.json`, I have both `maatwebsite/excel` and `spatie/simple-excel`. And in `ExportController`, we have three methods. With array, we just fill in the CSV file, and by the way, we'll be working with the CSV, not the `.xlsx` files. So we're chunking the users and just putting the data into the CSV and then download it, so that's array without any package:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function exportArray(): StreamedResponse
    {
        $fileName = 'users.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Name', 'Email']);

            User::query()->chunk(1000, function ($users) use ($file) {
                foreach ($users as $user) {
                    fputcsv($file, [$user->id, $user->name, $user->email]);
                }
            });

            fclose($file);
        }, 200, $headers);
    }
}
```

Then with Excel, it's probably the simplest in terms of syntax. You just download, you create `UsersExport`, you query the users, that's it. So that's the beauty of this package, but let's see how it performs:

```php
<?php

namespace App\Http\Controllers;

use App\Exports\UsersExport;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function exportExcel()
    {
        return Excel::download(new UsersExport, 'users.csv');
    }
}
```

And then Spatie, it's pretty similar to the array—we just passed that array to the `SimpleExcelWriter`. Let's see how they all perform:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Spatie\SimpleExcel\SimpleExcelWriter;

class ExportController extends Controller
{
    public function exportSpatie()
    {
        $writer = SimpleExcelWriter::streamDownload('users.csv');

        User::query()->chunk(1000, function ($users) use ($writer) {
            foreach ($users as $user) {
                $writer->addRow([
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ]);
            }
        });

        return $writer->toBrowser();
    }
}
```

And to measure that, I've installed Laravel Telescope and will see the requests time and memory usage. So I click export using array—okay, download successful, I will show you Telescope in a minute. Then export using Laravel Excel took much longer, but we'll see the time in a minute. I'm just cutting this video so you wouldn't wait with me. And then with Spatie, it took a few seconds or a bit more. So let me see the Telescope: we see three requests. Oh, it wasn't a few seconds, it was seven seconds! Anyway, with array and with Spatie, with the array it is pretty similar, but Laravel Excel is much slower.

Now what if we compare the memory usage? Telescope doesn't show that in the table, so we need to go to each of them. And memory usage is 8 megabytes for the array, and then for the `exportExcel`—whoa, it's 158 megabytes! That's pretty huge. And then `exportSpatie` is 56 megabytes. So if you count the memory usage, probably doing that without any package is both the fastest and with lowest memory usage. And regarding Laravel Excel, I find multiple issues on their GitHub about memory, specifically about exporting, and it seems that this issue wasn't properly solved. Maybe I'm missing something, then shoot in the comments below if you know something that I don't. But in some cases, it's extending even the memory that is allowed. Of course, it's not a lot of memory, it's 128 megabytes, so it is exhausted, but imagine if 10 people at the same time perform the Excel export—imagine what happens with the RAM memory of your server! So looking at these issues, I probably wouldn't recommend Laravel Excel for exporting bigger files, again unless you know the solution—comment here on YouTube or make a pull request to the repository, which is public again.

Now importing. So again, I will import with three packages the same CSV file, and `ImportController` looks like this. So with array, we're getting the CSV, and `array_map()` is the function, and the goal here is to show the amount of rows. So it's not imported to the database; it's processing the CSV file and making some calculations—in this case, the most popular names. So this is how it's done in array, just dumping the data of 10 the most popular names:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ImportController extends Controller
{
    public function importArray(Request $request)
    {
        $file = $request->file('file');
        $data = array_map('str_getcsv', file($file->getRealPath()));
        array_shift($data); // Remove header row

        $names = array_count_values(array_column($data, 1));
        arsort($names);

        return array_slice($names, 0, 10);
    }
}
```

And then with Excel, with Laravel Excel, we're using `UsersImport` and then doing the same array operation:

```php
<?php

namespace App\Http\Controllers;

use App\Imports\UsersImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ImportController extends Controller
{
    public function importExcel(Request $request)
    {
        $array = Excel::toArray(new UsersImport, $request->file('file'));
        $rows = $array[0];

        $names = array_count_values(array_column($rows, 'name'));
        arsort($names);

        return array_slice($names, 0, 10);
    }
}
```

And then with Spatie, this code is much more Laravel-ish way, so we create the reader, then get rows, and then use collections to do it all:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\SimpleExcel\SimpleExcelReader;

class ImportController extends Controller
{
    public function importSpatie(Request $request)
    {
        $rows = SimpleExcelReader::create($request->file('file')->getRealPath())->getRows();

        return $rows->pluck('name')
            ->countBy()
            ->sortDesc()
            ->take(10)
            ->toArray();
    }
}
```

So it's kind of comparing apples to oranges a little bit, but let's see how they perform. So we're importing without any package—it's 5.2 megabytes CSV file—and it was pretty quick. So this is the result of 10 most popular names. We're doing the same thing with Laravel Excel. In this case, I didn't make even a pause in this video, but now for importing, I feel like I will need to cut this video until it's actually processed. Yep, I've cut this video—it took roughly 20 to 30 seconds if I'm calculating correctly, but we will take a look at Telescope in a minute. And then Spatie `SimpleExcel`, same file import, it was pretty quick. Now Telescope: three requests, and it was 40 seconds, wow! So yeah, with array it was half a second, with Spatie it was still quick (1.8), but four times slower compared to the array. And then Laravel Excel is a terrible result. I'm not sure again—maybe I'm missing something here, maybe I'm doing the import the wrong way, but this is how it is advised in their documentation, at least the most typical scenario.

Let's take a look at the memory usage: array 76 megabytes, which is already a lot actually; Laravel Excel 192, as expected, more than without package; and then Spatie—oh, this is a pleasant surprise! So for importing, the memory usage of Spatie package is much lower, although the duration of the request according to the Telescope is bigger. But maybe you care more about memory usage—it's always playing around with several resources and choosing the best option for you. But 2 megabytes of RAM is pretty impressive!

So what do you think? Are my measurements correct? It feels that I'm missing something, and you can of course contribute to the videos, because more and more often I feel like we're creating content together often. And the group of people, the group of you guys who are actively commenting and teaching others, is getting bigger. So I really like to read the comments, reply to them, and pin the comments if it's really, really important for others to read in the future. And of course, subscribe to the channel to get new videos, and see you guys in those other videos!

---

## Generating Seeders from Existing Database with iSeed Package

Hello, guys! This is Povilas Korop from Laravel Daily team and YouTube channel Laravel Business, where I talk about Laravel and related things.

Topic of today is a mini review of Laravel package called `iSeed`, which is pretty old one. It was created two years ago or even more, and it has 1200 stars on GitHub, which is really popular, and its use case is really simple: generate the seeds from existing database. It's usually... it can be used while migrating to another database, for example, or doing the copy for... for the testing. So, for example, you can seed... you can generate the seeds and then use those seeds to seed the testing database, like on staging or for automatic tests.

Now, let's see how it works. Installation is pretty simple: just `composer require` this, which I've done already.

```bash
composer require orangehill/iseed
```

And for testing project, I have a small database here from another of my demo projects, so we have `customers` and `purchases`. There are 200 customers, just random Faker-generated, and there are 3,000 purchases. For every customer... every customer has 15 purchases, which is relatively small database, but still, like, 200 rows and 3,000 rows. We will test it out.

So, the simplest usage of the package is just a command `iseed` with the table name. So, let's do it, and actually, let's see how much time it takes to generate the table. So, `iseed` and table `customers` with 200 records.

```bash
php artisan iseed customers
```

Okay, it's around 20 seconds, which is quite a lot, and let's see what has it done, actually. So, we generated `CustomersTableSeeder` with... first line is deleting everything and then doing the array insert with `DB::table()`, not using the model, actually, `Customer`, but `DB::table()`, which is okay. And then in `DatabaseSeeder`, in the main file, it added this line:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CustomersTableSeeder::class);
    }
}
```

Now, second test is to generate for a few tables, so for both of them, so `customers` and `purchases`. Let's try it out. `customers`... if you want to do that, you just list the tables with comma-separated, and probably will ask you if you want to override the existing. And let's... let's see how much time it will take now.

```bash
php artisan iseed customers,purchases
```

Okay, roughly same 20 seconds for `customers`, and now `purchases`. Okay, roughly 20 seconds as well, so it doesn't even matter, actually, probably doesn't depend on the amount of records in the table. It just takes roughly same amount of time to generate everything. And let me show you what `PurchasesTableSeeder` generated:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PurchasesTableSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('purchases')->delete();

        DB::table('purchases')->insert([
            0 => [
                'id' => 1,
                'customer_id' => 1,
                'amount' => 100,
                'created_at' => '2026-08-25 12:00:00',
                'updated_at' => '2026-08-25 12:00:00',
            ],
            // 2,999 more rows...
        ]);
    }
}
```

And let's see what we have in our `DatabaseSeeder`, and we also have `PurchasesTableSeeder` with 3,000 records. All right, and let's try it out. Let's reseed the database accordingly. We have those `customers` and `purchases`, and we generate new seeds, and let's try to launch `db:seed` with that to see if it works:

```bash
php artisan db:seed
```

Okay, and that's the first trouble with the package. The package is fine, but it doesn't take into account the existing relationships. So, what I mean by that is `CustomersTableSeeder`, the first row is deleting everything from `customers`, which doesn't work because it has relationships and `purchases`, it has `customer_id`. So, with that, you need to be careful, and you be careful with this line and probably do the deleting somewhere else. For example, I will... I will do the truncating here, and the database itself... I'm actually... truncating isn't... isn't enough, actually. We need to delete all the records, so delete the rows.

Okay, now the tables are empty, and let me execute the command:

```bash
php artisan db:seed
```

Well, now it went perfect and really quick, actually. Let's refresh. I don't have the same amount of... of rows? 200, purchases 3,000, all good, no problem!

So, the package itself works really well. Just keep in mind the relationship that exists in... relationships in your date... some maybe different structure.

And for that, we have some... some options here. I will list the most important probably ones for me, as I think, this one, so max amount of records. Maybe you don't want to seed everything, maybe you want to seed just the `10`, for example:

```bash
php artisan iseed customers --max=10
```

Or `iseed` the same `--max=10`. It will ask if you want to override. Yes, we do want to override. And interesting part is that it still takes 20 seconds or so, roughly doesn't matter if you're doing `--max=10` or doing full database, full table. It just takes as long as it takes.

Okay, and the same one for `purchases`, and let's see if it generates 10 records for each of that tables. Okay, we're good, and let's open up Sublime, refresh, and we have 10 records for `customers` and 10 records for `purchases`, which... which is exactly what we wanted. So, that is fine, that's working fine.

Next option is to have excluded fields. So, for example, if you don't want to... that's the... probably the most often example: you don't want to seed `id`s and `created_at`, `updated_at`. Let's try it out: `customers`... let's leave it with just `customers`, and then exclude `id`, `created_at`, `updated_at`.

```bash
php artisan iseed customers --exclude=id,created_at,updated_at
```

Yes, still same 20 seconds or so, maybe 15, and let's see what it generated. As you can see here, no `id` and no timestamps, which is probably what you need, because timestamps would be generated automatically and `id`s are auto-increment.

There are more options here, like `--noindexes`, interesting if you want to have this number missing, so you want to have just array, and probably you will merge with some other array, as the author is saying. Yeah, more features here, more options here. You can... well, just read the documentation. You can... and see what you can do here.

But in general, it's a really good package to generate seeds from your existing database, and I hope it's helpful. If you want to have more Laravel packages review, subscribe to the channel. There's actually a separate playlist of reviews for the packages because the channel is full of other information.

And yeah, see in the next video, guys!

---
