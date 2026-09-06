# Eloquent Performance Optimization

## Chapter 1: Eloquent vs. Query Builder – Performance and Use Cases

Hello guys! In this video, we will explore the differences between Eloquent and Query Builder in Laravel. I was asked a few times, "What is the difference? What is better to use, Eloquent model or `DB::table()`?" because they seem to return the same thing or a similar thing, and how to choose. We will measure the performance here in this video and take a look at the Eloquent advantages.

For performance measure, I will use a tool called Spatie Ray. I have a separate video review of that. It's not a free tool, but it's awesome, and I will link that in the description below. I'm not affiliated, and I don't get paid for that, but I just use it myself. You can use something like Laravel Debugbar or Telescope or others, but basically, you measure the time before doing something and after, and you will see the results.

For the setup, I have a database of products and categories with 10,000 products seeded and 100 categories. So, it's not a huge amount, but roughly enough to feel the difference.

If we load that page for the first time, what it shows to us: total time 117 milliseconds and 10 megabytes of memory. So, that is with Eloquent.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::with('category')->get();

        return view('products.index', compact('products'));
    }
}
```

If we uncomment Query Builder and comment Eloquent and refresh the page, see the difference? We are querying the same thing, but Query Builder is twice as fast and uses less memory.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = DB::table('products')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select('products.*', 'categories.name as category_name')
            ->get();

        return view('products.index', compact('products'));
    }
}
```

Of course, this test is not that realistic, so we're kind of comparing apples to oranges a little bit. But so that you would understand, let's add `ray()->showQueries()`. I think it is the syntax, and let's refresh that again.

So, we have one query on Query Builder: a `SELECT` and an `INNER JOIN`.

```sql
select `products`.*, `categories`.`name` as `category_name` from `products` inner join `categories` on `products`.`category_id` = `categories`.`id`
```

And if we have Eloquent, let's get it back and refresh. See, we have a query for eager loading and also have `SELECT * FROM products`. So, it's two queries instead of one, and also this query is a bit slower to process.

```sql
select * from `products`
select * from `categories` where `categories`.`id` in (1, 2, 3...)
```

These are the reasons why Query Builder is faster than Eloquent. But if this was the only result, then people wouldn't even use Eloquent, right?

So, what are the advantages of using Eloquent?

If you have Eloquent with a relationship, you can use that relationship in the results. What I was saying is that Eloquent and Query Builder return similar results, but not *that* similar, because Eloquent comes with additional power for what you can do after the results. So, you can do something like: for each of the products, refer to `$product->category->name` just by this readable, very readable line of code.

```php
<?php

foreach ($products as $product) {
    echo $product->category->name;
}
```

And if we launch that, yes, the query is a bit slower, but it's much nicer to use.

Here I've listed more advantages. Let's go through them one by one.

### Accessors

With Query Builder, you cannot do something like that. For example, you want to have price in cents, and for that, you create a function in the model called `getPriceInCentsAttribute()` (or the new `Attribute` cast syntax) so that you can call `$product->price_in_cents`. That you can do only with Eloquent.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Product extends Model
{
    protected function priceInCents(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['price'] * 100,
        );
    }
}
```

### Soft Deletes

Also, if you want to add `deleted_at`, it's really easy in Eloquent. Just add `use SoftDeletes;` here.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;
}
```

With Query Builder, you would have to edit all the queries wherever that Query Builder exists and then add `->whereNull('deleted_at')` or something.

### Scopes

With Eloquent, you may have something like `scopeExpensive()` and then do `Product::expensive()->get()` wherever it is used.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    public function scopeExpensive(Builder $query): void
    {
        $query->where('price', '>', 100);
    }
}
```

Also, if you use Query Builder, then you would have to change that condition in every Query Builder instance instead of one place in an Eloquent model.

### Magic Methods

Also, there are more magic methods that Eloquent contains. Something like, for example, `withCount()` is inside of Eloquent, but it's not inside of Query Builder.

```php
<?php

$categories = Category::withCount('products')->get();
```

### Renaming Tables

Then, what if you have to rename the table? For example, in this case, we have `product_categories`, but what if you want to rename that, or `products` to, I don't know, `my_products` for example? Then you have to rename it everywhere in all database queries in all Query Builders instead of the model. In the model, you just do `$table = 'my_products'`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'my_products';
}
```

### Readability

And probably the final and the most important argument is readability. These are really simple examples, but if the query gets more complicated, then an Eloquent query is much more readable for any developer than huge Query Builder queries with a lot of joins. Of course, those joins or similar joins are actually happening under the hood when you launch an Eloquent query, but that's the whole beauty! Eloquent is kind of a more simple language, a more simple syntax to perform data manipulation, and what queries are happening under the hood is kind of hidden from the eye, which makes the code more readable.

In conclusion, you should use Query Builder only in those cases where performance is more important than readability, and when you don't use any of those Eloquent features that I've just mentioned. An example would be exporting a CSV where you need 10,000 rows to be exported without any Eloquent so this would run faster, or a specific report where performance is important. But mostly for general CRUD functionality or database management functionality, Eloquent is more elegant, more readable, and the performance impact is not that high.

What do you think? Do you have any cases or examples where I'm possibly wrong here by advising Eloquent? Have you had any cases where you needed to switch from Eloquent to Query Builder or vice versa? Shoot in the comments!

And if you want more videos like this one, I have even renamed the channel to Laravel Daily from Laravel Business, so I am shooting that daily. Subscribe to the channel and get the bell button clicked so you would be notified by email of new videos. Support the channel by checking out one of the three products that our team has. The links are on the screen. See you guys in other videos!

---

---

## Chapter 4: Handling Duplicate Records with `insertOrIgnore()`

Hello guys, today I have a quick tip for you about Eloquent or specifically about Query Builder: how to ignore the potential errors. There is a feature called `insertOrIgnore()`. Pretty typical scenario for that is inserting a lot of records and potentially bumping into some duplicate values. For example, in `users` table, if the `email` value is the same, then you have a choice what to do: stop all the operation, for example, if it's a CSV import with a lot of records, or log errors somewhere, or just ignore. So if you want to ignore, I will show you a trick.

So let me open Artisan Tinker here, and in the same database, let's run `User::insert()`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;

User::insert([
    'name' => 'John Doe',
    'email' => 'existing@example.com',
    'password' => bcrypt('password'),
]);
```

So I've prepared this `User::insert()` with email that already exists, and if we run that, we have an error: integrity constraint violation, duplicate entry with the email.

So you can of course do `try`-`catch` or log that error somewhere, or you can do `User::insertOrIgnore()`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;

User::insertOrIgnore([
    'name' => 'John Doe',
    'email' => 'existing@example.com',
    'password' => bcrypt('password'),
]);
```

which will return `0`. Generally, `insert()` returns the amount of records that were inserted, so `0`, no error. If we refresh the database, refresh, no new records appeared, but there's no error, and your script, your general Laravel script, may continue.

Also, if you have a few records to insert, for example like this: for example, one array with email that exists, and another array of user with some new email:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;

User::insertOrIgnore([
    [
        'name' => 'John Doe',
        'email' => 'existing@example.com',
        'password' => bcrypt('password'),
    ],
    [
        'name' => 'Jane Smith',
        'email' => 'newuser@example.com',
        'password' => bcrypt('password'),
    ],
]);
```

If you launch that, then you have the result of `1`, which means one record was inserted. If you refresh the database, it's here, and again you have no error.

And if you launch, for example, this one with totally non-existing emails, then the result will be `2`, and two records inserted into the database.

This `insertOrIgnore()` exists only on `insert()`, but not on `create()`. So if you use Eloquent, there's no `User::createOrIgnore()`, it's just `insertOrIgnore()` on Query Builder, which means that it doesn't automatically fill in the timestamps, because `insert()` just launches MySQL query.

And under the hood, what is happening depends on the database engine actually, but if you use MySQL, this is the actual syntax: `INSERT IGNORE`. So what Laravel does is just calling the MySQL syntax for `INSERT IGNORE`. That's why the `create()` method for Eloquent is much more complex, with a lot of bindings and stuff. So from Eloquent, you cannot just launch `createOrIgnore()`. But quite often, especially for bigger imports of larger amounts of data, `insert()` is actually faster to insert an array than to call `create()` function from Eloquent, so you may use `insertOrIgnore()` as well for that.

Generally about importing CSVs, on my channel I have quite a few videos, so you can search for CSV import or CSV import errors, and I will link that list in the description below as well. So that's if you're interested in CSV import, or if you're interested in `insertOrIgnore()`, you can also read the full article, which I will also link in the description below.

What do you think about `insertOrIgnore()`? Have you used that, or how you deal with such situations and duplications of emails in the user's records? Share in the comments below, and see you guys in other videos!

---

---

Hello guys! Today I want to talk about debugging Eloquent queries. Since the beginning of time, we've been all using a package called Laravel Debugbar—really popular, really old, still working, by a guy named Barry vd. Heuvel. It's working great, and I've been using that in my own videos a lot of times. But there is one question that I have been asked quite a lot of times on my videos: how to debug the invisible queries in an API, for example.

Visually on the page, you can see Laravel Debugbar. But if you make a request from an API—for example, from Postman—you send a request and there's no query to be seen here.

Today, I want to briefly introduce Laravel Telescope, which is a general helper to debug a lot of issues in your application, not only about queries. In this video, let's install Laravel Telescope and see how it works for queries.

The installation is very simple. Let me show you the steps to set it up:

```bash
composer require laravel/telescope
php artisan telescope:install
php artisan migrate
```

This will create a few Telescope-related tables. Let's look at the database: so we have `telescope_entries` and a few more tables. Good.

A few more things we need to polish is to make sure that Telescope is run only locally, not on production. Of course, you can install that with `--dev` from the very beginning, but just to make sure, let's do as the documentation says.

Let's go to `AppServiceProvider`, and instead of having the `TelescopeServiceProvider` registered automatically in `config/app.php`, we go to `AppServiceProvider` and in `register()` we paste the exact code:

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($this->app->environment('local')) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    public function boot(): void
    {
        //
    }
}
```

And also, it should not be auto-discovered, so we need to go to `composer.json` and in `dont-discover`, paste that here:

```json
"extra": {
    "laravel": {
        "dont-discover": [
            "laravel/telescope"
        ]
    }
}
```

Okay, we're ready! Now in our project, we go to `/telescope`, and we have a beautiful dashboard with no requests yet.

But let's make one request. So we have `project.test` homepage. Let's see: we have a new request! So it logs all the requests without any configuration. There are a lot of things you can configure, but by default, it looks like this.

And if we try to load that list of products with the queries, it loads that one. It doesn't refresh the page by default, but you can load new entries. In the request, you can measure the duration and maybe see the slower pages or look at more details. It provides the authenticated users, the views, a lot of stuff that Laravel Debugbar does as well.

In here, you can see queries as well—database queries from products, from users, latest queries, so 37 seconds ago.

That Telescope is not a Debugbar—it's not part of the web browser. So if we launch a Postman request, what we see: we see "Load New Entries", and we see the queries from the API request! Also, in the requests, we see the same `/api/products`.

So if your project contains both web and API, or maybe only API, Laravel Telescope is a way to debug your queries. Of course, it won't show by default how many queries are repeating, but you will see that for yourself, and you will see what is the problem in your queries.

Final thing I want to mention in this video: while doing the research for this video, I found an interesting article by Barry himself, the author of Laravel Debugbar. A year ago, he posted a comparison of Laravel Debugbar and Telescope Toolbar.

Telescope Toolbar is a package, also quite popular, and also contributed by Barry himself. It's an add-on on top of Laravel Telescope and shows a pretty similar thing to Debugbar. So that's another alternative to switch to.

Another thing that Barry mentioned himself at the end of the article—he's really open about comparisons and all of that—another alternative is Clockwork. Also a pretty popular package with 3,000 stars on GitHub. They call themselves "PHP dev tools in your browser." So that's another alternative.

So at least three alternatives for web-based projects. And for APIs, I recommend Laravel Telescope, or there's another tool called Laravel Ray, which is not free—it's by the company Spatie. I have a separate review of that, and I will link that in the description below. But I don't want to emphasize that because it's not a free product, so you don't want to think that I'm affiliated with them, but I just wanted to briefly mention it.

What do you think? What are you using for debugging your queries or debugging your project in general? Shoot in the comments and let me know!

And if you want to support more videos—daily videos on this channel—check out one of the three products you can see on the screen, and see you guys in other videos!

---

Hello guys! Today I will have a quick lesson on how to improve Eloquent performance, but not in terms of the amount of queries, but the amount of data that is loaded from the server. So, load only exactly what you need to be loaded.

In this example, we have a books list, and for every book, there's a review stars. In the database, it's a `hasMany()` or `belongsTo()` relationship, so every book review belongs to a book.

And what the developer does here—is an example from one of my students—his book with `bookReviews`, and then search. Everything is good here:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::with('bookReviews')
            ->when($request->search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%");
            })
            ->get();

        return view('books.index', compact('books'));
    }
}
```

And then in `index.blade.php`, if we search for book reviews, that relationship is used to calculate the stars: so if there is at least one review, then we calculate the `round()` of rating, dividing that by the amount of ratings, and then show one star or zero star, so colored or uncolored.

And this is all fine and working, and if we take a look at Laravel Debugbar, the amount of queries is cool—4 queries—but the problem here as I see is the amount of models. This is another tab that you should take a look when using Laravel Debugbar: is what models are loaded from the server, which means how much memory you actually use. This is RAM, and this is one of the performance indicators. It's not just the amount of queries, but the amount of RAM memory used per script, per page load.

And in this case, I see that there are 186 reviews loaded, although actual reviews are not really used, only the amount of reviews and the stars for rating is used. So what is happening here: when we're loading `Book::with('bookReviews')`, we load all reviews with all the fields of every review, although we actually need only `rating`. And here, the result of our script—also seen in the Debugbar—is 7 megabytes of memory, of RAM.

And let me show you two ways to optimize it a bit and see how much memory we can save. First, did you know that you can customize `with()` with a callback function? So `function ($query)` and then inside of that function, you can specify whatever condition you want, like `$query->where()`, for example, or something including `$query->select()`. So we select only the fields that we need, which is `book_id` and `rating`. `book_id` is for the relationship:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::with(['bookReviews' => function ($query) {
            $query->select('book_id', 'rating');
        }])
            ->when($request->search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%");
            })
            ->get();

        return view('books.index', compact('books'));
    }
}
```

And now if we reload that page, so `BookReview` is still 186, but the memory is 6 megabytes instead of 7.

And to preview what is loaded, I will use Spatie Laravel Ray that shows all the models, and I've done at the bottom `ray()->models($books)`. You can use something like `dd()` in your case, but I just prefer Spatie Laravel Ray. And as you can see, all the relationships for any book has only two fields, so it doesn't load any `id`, `created_at`, or anything like that.

And another even shorter way, which is possible from Laravel 8.12, is to load the exactly average, because we need the average—we don't need the sum, we don't need the count, we need average. I had a video on that pretty recently, I will link that in the description below about new features of Eloquent that appeared in 8.12 and above.

You can load `with('authors')`, so for example `with('authors')`, which is fine, and then you can load `withAvg()`, but not `with('bookReviews')`, with `withAvg('bookReviews', 'rating')`. This is the name of the relationship, and then average of which field, which is exactly what we need, `rating`.

And then the result of that would be `book_reviews_avg_rating`, which is `table_name_avg_field`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::with('authors')
            ->withAvg('bookReviews', 'rating')
            ->when($request->search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%");
            })
            ->get();

        return view('books.index', compact('books'));
    }
}
```

And here in the `index.blade.php`, then we don't need the count here at all, we don't need `if`-`else` here, and in here we need to replace this with `$book->book_reviews_avg_rating`, from what I remember the syntax. And that's it!

Let's refresh and see if we didn't break anything. Refresh... no, I don't see the stars, so probably I missed something. Oh, it should be `$book->book_reviews_avg_rating`. Refresh, and now I have the stars here! So 3 stars or 2 stars, 5 megabytes still here, but as you can see, no models are returned for book reviews.

And in general, my suggestion is—so the general recommendation is: load only what you need to load. Do not load all the models for relationships if you need only certain fields or only certain calculations. In some cases, it's even better to use raw queries, SQL queries, if you need some grouping which is not supported by Eloquent directly or it is too complex maybe in Eloquent. So Eloquent is cool to auto-load a lot of stuff, but if you care about performance a lot, then load only what you need to load.

But speaking of Eloquent, I have a separate course on my Teachable about Eloquent Expert Level. It was created quite a long time ago, but it's like 99% still relevant because Eloquent didn't change since then. So if you want 4 hours strictly on Eloquent topic, go to that course or any of my courses at laraveldaily.teachable.com. By buying those courses, you support this YouTube channel, and then I have more free time to shoot free videos like this one.

See you guys in other videos!

---

---

Hello guys! Today we will talk about inserting a lot of data into the database, usually for testing, or how to do it quicker to optimize that.

So this is a typical scenario on one of our demo projects. We worked on such a database table, `salaries`, and we had to seed that with 50,000 rows for testing. And this was the most straightforward scenario: so populate the array of 50,000 rows with some random data, and then for each of those rows, we do `Salary::create()` with Eloquent model, right?

```php
<?php

namespace Database\Seeders;

use App\Models\Salary;
use Illuminate\Database\Seeder;

class SalarySeeder extends Seeder
{
    public function run(): void
    {
        $salaries = [];

        for ($i = 0; $i < 50000; $i++) {
            $salaries[] = [
                'user_id' => rand(1, 100),
                'amount' => rand(1000, 5000),
            ];
        }

        foreach ($salaries as $salary) {
            Salary::create($salary);
        }
    }
}
```

And the result of that, if I do `php artisan migrate:fresh --seed`, is all of the other tables are seeded really quickly, and `salaries` takes longer. So 50,000 rows, let's see how much it gets. Okay, it has finished (I've cut down some of the video to save you time). So, it's 39 seconds, and remember, it's quite a small table with four fields or so.

So we need to do something to optimize that, right?

So first thing you can do is to change `create()` into `insert()`, because `Salary::create()`, if you look at Laravel Eloquent documentation, `create()` does a lot of things under the hood. So checks the `$fillable`, adds `created_at` and `updated_at` values, and a lot of logic with Eloquent. But if you do `insert()`, it doesn't check any of that.

So `Salary::insert()`, but then you need to manually add the timestamps, which is fine: so `created_at` add `now()->toDateTimeString()`, and `updated_at` add as well. These are default values anyway.

```php
<?php

namespace Database\Seeders;

use App\Models\Salary;
use Illuminate\Database\Seeder;

class SalarySeeder extends Seeder
{
    public function run(): void
    {
        $salaries = [];
        $now = now()->toDateTimeString();

        for ($i = 0; $i < 50000; $i++) {
            $salaries[] = [
                'user_id' => rand(1, 100),
                'amount' => rand(1000, 5000),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach ($salaries as $salary) {
            Salary::insert($salary);
        }
    }
}
```

Okay, and now let's rerun that. We do `php artisan migrate:fresh --seed`. I remind you, 39 seconds before, and now let's take a look at current result. Okay, done in 29 seconds! So you see, just from that, we cut like 20-30 percent of the time. So on big amounts of data, it's pretty significant.

But what would work even better is so-called chunking: so chunk the array into slices and then process them in batch in slices. Here's how it looks. I prepared the code already, so `array_chunk()` is a chunk function—it's PHP function, not Laravel—so we're just manipulating the arrays. So this is array of arrays, and then for each of those chunks, this is array, so this contains 5,000 rows (this is the parameter). And Eloquent method `insert()` can accept the array, and it will insert all of that data:

```php
<?php

namespace Database\Seeders;

use App\Models\Salary;
use Illuminate\Database\Seeder;

class SalarySeeder extends Seeder
{
    public function run(): void
    {
        $salaries = [];
        $now = now()->toDateTimeString();

        for ($i = 0; $i < 50000; $i++) {
            $salaries[] = [
                'user_id' => rand(1, 100),
                'amount' => rand(1000, 5000),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $chunks = array_chunk($salaries, 5000);

        foreach ($chunks as $chunk) {
            Salary::insert($chunk);
        }
    }
}
```

And let's try that, running the same `fresh --seed`: 2.56 seconds!

Let's check if it was successful. So yes, `salaries` 50,000 rows, nothing missing, everything is correct.

And you know why it happened so quickly? Because we change the logic of SQL query. So if we do `foreach` for every record, we have one SQL query for `INSERT` for each record. In this case, this one is one SQL query, so we're doing `insert` on array, and it transforms that into `INSERT INTO` the table and then the list of arrays, which makes it one SQL query for 5,000 rows. So in reality, instead of 50,000 SQL calls, we're doing 10 SQL calls, each of them is big, but overall it makes a huge difference in performance!

Now this parameter, you need to experiment with that, and you may run into some issues with too much data here, so you may need to make this size lower. So experiment with the chunking, but overall, I hope it helps you to seed the data faster!

And speaking of seeding data, I have another video for you if you want to continue learning how to seed the data, how to generate those seeds from existing database, and there is a package for that called `iSeed`. I've shot a separate video to demo how it works. In the corner, you should see the link to that video, and I hope to see you guys in other videos!

---

---

## Chapter 33: Performance Comparison – Eloquent vs Query Builder vs Raw SQL

In this lesson, we will perform a test of how Eloquent works and is it fast, and how much it slows down the query. So, I have three functions which are almost identical: so `test`, `test2`, and `test3`.

Within `test`, we will launch Eloquent query:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Book;

class BookController extends Controller
{
    public function test()
    {
        $startTime = microtime(true);

        $books = Book::with('author')->get();

        $executionTime = microtime(true) - $startTime;

        return view('books.index', compact('books', 'executionTime'));
    }
}
```

Within `test2`, launch Query Builder query, so we won't refer to model `Book`, but instead will refer to `DB::table()`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    public function test2()
    {
        $startTime = microtime(true);

        $books = DB::table('books')
            ->join('authors', 'books.author_id', '=', 'authors.id')
            ->select('books.*', 'authors.name as author_name')
            ->get();

        $executionTime = microtime(true) - $startTime;

        return view('books.index', compact('books', 'executionTime'));
    }
}
```

And the third test will be just a simple raw SQL query with `DB::select()`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    public function test3()
    {
        $startTime = microtime(true);

        $books = DB::select('SELECT books.*, authors.name as author_name FROM books JOIN authors ON books.author_id = authors.id');

        $executionTime = microtime(true) - $startTime;

        return view('books.index', compact('books', 'executionTime'));
    }
}
```

And let's see which is faster and how much faster.

In my database, I've seeded ten thousand books with thousand authors, which is like relatively large to test on. And I measure `microtime(true)` float, which is like from official PHP docs example, just how much time it took. And also I have Laravel Debugbar installed, which will show exactly what queries are running.

Let's go to our page and let's see what happens. This is test number one. Let's refresh that again, and it queries the books in half a second: so 0.5. Let's refresh again, maybe 0.6, 0.7... okay, 0.6, 0.5, something like that.

And what is happening actually under the hood? So, the main query is `SELECT * FROM books`, which is this part, and then relations with `author` actually launches another query to select all authors by all books that have been pre-selected. So, this is pretty huge query—it's not huge in itself, but a lot of options, a lot of parameters, and it's pretty fast, so relatively fast: 16 milliseconds.

But the trick here is how much time it takes to process that. So, probably this query returns about like thousand authors, well, maybe less, like 100 or 200, and the object is pretty huge: 10 megabytes of RAM and 1 second of request duration means that it takes quite a lot of time to process that amount of data in order for us to reference that later in `$book->author->name`, for example, with relationship.

Now, let's see the difference if we don't use Eloquent, but we use `join`, with just `join` by table. This is test number two, and instead of two queries, you see one query. And this is how faster it is: so imagine 0.6 and 0.08. Let's refresh to be sure: even faster, 0.07, 0.05... see, even faster!

And the difference is not only in terms of time. Look at this: 7 megabytes memory usage instead of 10, and then overall half a second of duration instead of 1 second. Why is that? Because the query is pretty similar in times of 32 milliseconds, and in test one is like 40 milliseconds in total. As I said, it's about processing the query. So, beware of the results that Eloquent actually returns your query, and how much data is in the result. So, use pagination, use `take()`, use like `select()` fields, and see how many queries are there actually run.

Final test will be with test 3, which is just raw SQL query. So, we don't use `where` here—well, we do use, but we don't use Query Builder structure—and we'll see how faster it is, if it is faster. Refresh, and 0.11... probably will be faster... 0.16... no, 0.16. All right. Well, it's... it's still faster, but it's on the same level as test number two. I've tested a few times before shooting this video, so it's probably really similar. So, test 2 is 0.06, this is 0.07, comparable. So, the query is really similar. So, so it's `FROM books`, you know, `JOIN` is in test 2, and test 3 we have a little... a little different query, but pretty much the same thing. Memory usage and duration is pretty similar.

So, test 2 and test 3, this and this one is really similar. So, you can safely use Query Builder instead of raw query, and actually, the raw query isn't well... safe or flexible. So, Query Builder is good, but Eloquent, this one, especially with relationships, be careful what you're actually loading!

And I will show you SoundCloud another example. So, we're loading all the books by all the authors here, which takes 0.6 of a second. Now, what if we get only 15 books, for example? In our database, we have 10,000, I think, and we take only 50. Let's see how it affects the speed:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Book;

class BookController extends Controller
{
    public function test()
    {
        $startTime = microtime(true);

        $books = Book::with('author')->take(50)->get();

        $executionTime = microtime(true) - $startTime;

        return view('books.index', compact('books', 'executionTime'));
    }
}
```

0.09, and we have 50 books, which means that authors query is actually the same query, but it has less data returned, a smaller object, which is only 3 megabytes, and see how it affects.

And what if we do `take(5)` books? Time is roughly the same, so it doesn't affect that much. So, 5 and 50 is okay, but if we don't do `take()` here, it returns a thousand books, which is like huge impact on performance!

---
