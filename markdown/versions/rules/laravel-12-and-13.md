# Laravel 12 and Laravel 13

## Creating Your First Laravel 12 Project: A Beginner's Guide

Hello guys, recently on Laravel Daily I launched a totally fresh new course: Laravel 12 for beginners – creating your first project. So in that course we're creating something simple but very practical: a list of blog posts with URLs, categories, an about us static page, URL management, and stuff like that. So in this video I decided to shoot a video version of that also for free on YouTube – no membership required, the same as this free course.

The only two differences from the text‑based course are: in the text‑based course you will see the link to the repository, and also the text‑based course contains another section on authentication and data CRUD which isn't present in this video because of the change in Laravel 12 starter kits (which I explain at the end of this video). But in short, in this course I'm still using the older Laravel Breeze which is still available and still functioning, so I'm not in a hurry to use the new Laravel 12 starter kits. But maybe in the near future they change and upgrade something with starter kits, so I would need to re‑shoot this video in case of that change. That's why I left this part only in the text‑based course and I will link that in the description below. But the first two sections are covered in full in this video.

And if you happen to like this course for beginners (in video and in text format) and you want more courses: today is the last day of the current discount promotion for Laravel 12 where you can get all of those courses and premium tutorials – there's a huge list now, I don't remember, it's 60 or 70 something like that, with new courses upcoming – 40% off yearly or lifetime membership with the code `laravel12` until March 18th. But no worries if you're watching after that, I still have the discount for you as a beginner at the end of this video. So for those who watch until the end (which means to me that you're actually ready to go from beginner level to something higher), there will be a discount code somewhere at the end of this video.

And now let's try to create your first practical Laravel project from scratch.

First, before installing a Laravel application we need to prepare the tools – the environment for PHP and Laravel. According to the official Laravel documentation, you need PHP, Composer, and the Laravel installer, and of course a web server like Apache or Nginx, and Node and NPM to install the front‑end dependencies. It may seem like quite a lot, but Laravel has a few commands, a few tools, a few options to make it all automatic. So first there's a command to install PHP and Composer – this is for different operating systems. Also, if you scroll down below, there's Laravel Herd – a tool that installs everything for you, even on a new computer. This is what I personally use myself. This is how it looks: it's for Mac or Windows. So on top of my Mac I have a menu to, for example, switch PHP versions or manage other tools that come installed with Laravel Herd. So I do recommend that for the fastest preparation for Laravel. Keep in mind some of the features are in Herd Pro, for example MySQL version, which is important for most developers, but you don't have to pay separately – you can install a tool like DBngin which I use locally. So I have MySQL and PostgreSQL locally which I run from DBngin and not Herd.

After you install that, we can create a new Laravel project. So in my terminal, in the main folder of Herd, I'm running:

```bash
laravel new project-name
```

It would automatically create that folder and we have a wizard that would ask us a few questions. Let me open that up: "Which starter kit do you want to use?" For now we choose **none** because starter kits are a separate big topic – because for those you need prerequisites like learn React, Vue, or Livewire. So for this course we will choose none and the installation process begins – installs Laravel and dependencies of Laravel.

Now, "What database you want to use?" By default it suggests SQLite, but you can switch that to MySQL and we will switch later in this course. But for now let's use SQLite, which will automatically create the SQLite file so you don't need to create that database manually. And then the question is: "Would you like to run `npm install` and `npm run build`?" We choose yes, so it would compile front‑end assets for us for the homepage. And that's it.

Now we can launch our homepage in the browser. Here we go – the domain is `ll.test` corresponding to the folder name, which is powered by Laravel Herd which parses the domain name with folder. And there we go, we have Laravel 12 installed.

Now let's explore where this page comes from and, for example, change some of the text. We open the file called `routes/web.php` where Laravel lists all the URLs and routes. For now we have only one URL: `/` means homepage and `view('welcome')` means that it shows the HTML file of `welcome`, which is in fact not HTML only – it's called `welcome.blade.php`. Blade is the template engine of Laravel that allows you to add variables, if statements, and other structures inside of that HTML.

So in that Blade file, let's try to change some text. For example, we can find (if we scroll down) the text "Let's get started" in an `<h1>` with a lot of Tailwind classes. By default the Laravel homepage uses Tailwind and Laravel itself is kind of pre‑configured for Tailwind 4. So if you go to `package.json` of the Laravel installation, you see Tailwind 4 here. That's why you see a lot of Tailwind classes. But let's change just the text – for example, "Welcome to Laravel". We save that file, we refresh our page, and we see "Welcome to Laravel". So this is how easy it is to change the text in the Blade inside of HTML.

Now let's try to create a new page – a new Blade file with a new URL. I will show you how the routes work. If we add something else, so `welcome.blade.php`, let me do **Save As** and save it as `second.blade.php`. And on that page, instead of "Welcome to Laravel" let's change that to "Welcome to second page". Then in the routes `web.php`, we copy the same route `get` structure with a callback function of PHP and do `second` – the URL would correspond to the view of `second` Blade file. Blade files are all located in the folder `resources/views`. So by doing `view('second')` we actually refer to `resources/views/second.blade.php`.

```php
// routes/web.php
Route::get('/second', function () {
    return view('second');
});
```

And now if we type in the URL `/second`, we have the page with the text "Welcome to second page". So this is how you create new pages, corresponding them to routes of your website. If someone launches a URL that does not exist, for example `/third`, then Laravel would show a 404 Not Found error page. But if, for example, that route exists but the Blade file doesn't (e.g., there is a `third` route), Laravel would find it then try to find the Blade view which doesn't exist, we refresh and we get a 500 status code, not 404. So let me delete that.

Now I will show you a more simple syntax. By default Laravel suggests to have a PHP callback function as the result of that route, but you can use a special `Route::view()` if you don't have any more logic and you just need to show the Blade file. So:

```php
Route::view('/', 'welcome');
Route::view('/second', 'second');
```

You don't need the callback function. These two lines are identical. Let's double check – `second` still works, homepage still works. Great.

Now let's try to create our own page – a simple page with header and footer and a few links, instead of this homepage. For that I asked ChatGPT to create a very simple Tailwind homepage with About Us and Contact on top. It did a pretty good job. Now, for example, let's create `home.blade.php` – I will do **Save As** from existing Blade and I will paste it from my notes (paste the Tailwind homepage). Then we change that welcome to home. `second` let's leave it – I will not delete it, so maybe you can still use it for your experiments.

But now if we reload the homepage, it looks like this: header menu items, footer, and some text – very simple design because I want to show you the structure, not the pretty visuals. But this homepage uses Tailwind and I want to explain how Tailwind works in Laravel. By default in this HTML, Tailwind is loaded from CDN – which is good for playing around, but not good for actual real projects. You need to compile the Tailwind to make it smaller and use only the classes that you actually use in this HTML.

So for that, let's return to our `welcome.blade.php` and see in the header how the default homepage does it. This is the code (let's close the sidebar). There's an `if` statement with Blade directives (Blade directives start with `@` symbol – there's `@if`, `@elseif`). So if we have these files existing, then we load the CSS and JS with Vite server which is already compiled; otherwise (if we don't have those files) the homepage of Laravel loads the style from Tailwind Tailwind 4 inline – not even CDN, but already compiled classes that are used specifically on the homepage. That `if` statement actually means whether we have executed `npm install` and `npm run build` or `npm run dev` on our server. If we do, then Vite would automatically compile our assets CSS and JS and then you would see the files in the `public` folder (here on the left `public/build/assets/css` and `js`). This is exactly what we need to do.

So if we copy that `@if` / `@else` to our `home.blade.php` instead of that CDN Tailwind, that is kind of what we need. But now if we load our homepage it would not work – why? Because it's loading the compiled assets from the old Tailwind from the homepage (these ones). So we need to recompile them with `npm run build` or `npm run dev`. So in the terminal, after installation I CD to that folder and do:

```bash
npm run build
```

(you can do `npm run dev` and leave it in the background, but I prefer `npm run build`). And now we refresh and we get our Tailwind back again. With that we don't even need that `@if` statement anymore because we don't need those styles anywhere outside of the homepage (which we don't even use anymore). So we can simplify that to just one line of `@vite`. Let's refresh – still works.

So this is how Tailwind works in Laravel: you just put `@vite` on top in the `<head>` and execute `npm run build` or `npm run dev` after the changes in your CSS or HTML. Final note about CSS: if you prefer Bootstrap or any other framework, Laravel doesn't restrict that at all – it just uses Tailwind by default, but then you need to tackle everything manually, for example load the CDN Bootstrap theme or configure `package.json` with NPM according to Bootstrap or your other preferred front‑end framework.

Now let's create those pages – About Us and Contact – and I will show how to create a reusable layout in Blade. Because our current `home.blade.php` contains both header and footer and the main part. So if we do **Save As**, for example, and do `about.blade.php`, and then instead of the main content "Welcome to our homepage" we change that to "About Us" for example and change the text to "The best company in the world", great. We create the route for that – duplicate that `about` and `about` here (by the way, the slash upfront is optional). If we click that `/about` it actually works. But the problem is duplicated code in the `home.blade.php` and in the `about.blade.php` – a lot of things are repeating. This is where layouts come into place.

In Blade there are two ways to create layouts: with Blade components or with inheritance. Both are equally valuable – it's a personal preference, but I prefer inheritance, which means that there is the main Blade layout and Blade pages extend that layout. Let me show you.

I will create a file in `resources/views/layouts/` subfolder and then `app.blade.php` – for now it's empty. But let's copy the contents from `home.blade.php` into `app.blade.php` and let's see what parts are repeating. The header is the same for all layout pages, the footer is also the same. This part is different – so this part will be different for every page and this will be the content. Here we use a Blade directive called `@yield` and assign a name to that portion – we will call it `content`.

```blade
{{-- resources/views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <!-- head content -->
    @vite (['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header>
        <!-- header markup -->
    </header>

    <main>
        @yield ('content')
    </main>

    <footer>
        <!-- footer markup -->
    </footer>
</body>
</html>
```

And then in the `home.blade.php` instead of all that HTML we delete everything and we do:

```blade
@extends ('layouts.app')

@section ('content')
    <!-- the unique content of the home page -->
@endsection
```

You can reference Blade files with the dot notation for subfolders. Then we provide only the sections that you need to overwrite – we have a section called `content` and then `@endsection` at the end. Here I paste the thing that I had cut from the homepage. So this is the actual home Blade with header and footer in the layout. If we refresh the homepage it should still work – nothing really changed.

Let's do the same for the `about.blade.php` – instead of all of that we just cut this, delete everything:

```blade
@extends ('layouts.app')

@section ('content')
    <!-- about page unique content -->
@endsection
```

That's it. We'll click About Us and it works.

And for the Contact, let's do **Save As** from the already refactored About Blade with the layouts – let's call that `contact.blade.php` and let's change that to "Contact Us" and email whatever company. Then in the routes we duplicate the `about` to `contact` URL with `contact` Blade.

```php
Route::view('/about', 'about');
Route::view('/contact', 'contact');
```

Now if you click Contact here, that page also works with the URL of `/contact`.

So this is how you define layouts with repeating parts like header and footer.

Also important concept with routing is route names. As you can see we define the routes by URLs and then anywhere in the layout we put the links to `/` or `/contact` – but for bigger projects it's not flexible enough – it has two downsides: first, the slash means that you refer to the homepage of the web server, and what if your website is in a subfolder? That wouldn't work. Also if you have the same link in multiple Blade files, then if you want to change that link you need to change multiple files. Instead, it's very common to assign a name to the routes, for example:

```php
Route::view('/', 'home')->name('home');
Route::view('/about', 'about')->name('about');
Route::view('/contact', 'contact')->name('contact');
```

And now we can reference those routes with Blade syntax: `{{ route('home') }}`, `{{ route('about') }}`, `{{ route('contact') }}`. So in the layout we replace the URLs with:

```blade
<a href="{{ route('home') }}">Home</a>
<a href="{{ route('about') }}">About</a>
<a href="{{ route('contact') }}">Contact</a>
```

If we refresh again, nothing would change structurally – it would still work, but with route names it's more flexible. If you have those links in multiple pages you can change it only in one place (in the routes) and that would still work. For example, if you want to change the URL to `/about-us`:

```php
Route::view('/about-us', 'about')->name('about');
```

Then refresh – that `/about-us` would work with the new URL, although we didn't change the HTML in here. Of course, if you're making those changes you need to take care of SEO redirects as well, but just as a good practice use route names when defining your routes in Laravel.

Now after working with this simple layout and explaining what Blade layouts are, let's change to a more complex layout and let's create a blog page – something like this – again I asked ChatGPT to create that very simple Tailwind design with a sidebar in this case. So let's move to this layout. I will do **Save As** `layouts/blog.blade.php` and I will paste it from my notes – blog homepage – let's use Tailwind from CDN (it doesn't matter that much in our case) and again we have `@yield('content')`.

Then I replace `home.blade.php` with a more complex page – again extending `layouts.blog` in this case and in the `@section('content')` we have many more things going on. So let's refresh our homepage now. From this we click here and get to this design. Now as you can see there's a post image not loading and in the HTML in this code it's referenced like this: `src="images/placeholder.png"`. So how do you reference the static images in Blade? All the static assets are in the `public` folder – which is already the case for our CSS and JS compiled, but also it is common to place images here. So we can create a folder `public/images` and inside I would put a placeholder file which I just downloaded somewhere from the internet. I've done it behind the scenes and we have this `placeholder.png`. Now if we refresh our homepage it is loaded successfully.

How you reference images is with the `asset()` helper, which by default points to the `public` folder:

```blade
<img src="{{ asset('images/placeholder.png') }}" alt="..." />
```

And in addition to home, we will create another page for the article – so **Save As** `article.blade.php` and I will paste it from my notes – it's extending the blog layout but the content is different and a different placeholder for the article. In the routes, for now let's hardcode it and then we will explore how parameters are passed, but for now it will be `/article` and `article` Blade view.

```php
Route::view('/article', 'article');
```

Now if we go to the URL `/article` we have something like this – same layout for header and footer but the content is different with a different placeholder which I've put again in `public/images`.

The final thing is to update the blog layout to other pages – so `about.blade.php` will look like this with more HTML in the content, and `contact.blade.php` similarly – `layouts.blog` and also paste it from my notes – the same set of Tailwind classes. So now if you click About Us or Contact, it's with the new blog layout.

Okay, the next step – until now we've been talking only about static data and static pages – this is all hardcoded. How do we get that from the database with real blog posts? First we need to learn the Laravel concept called **migration**. This is where the database schema is described in the folder `database/migrations`. There are three files already there by default with Laravel – one file for the `users` table, `password_reset_tokens`, and `sessions`. These are the database tables and each table is described with fields in Laravel's migration language – which is basically table field type, column name, and a few more features that are optional. In this way, in migrations you describe your tables and then run a command `php artisan migrate` to actually execute those migrations and create those tables physically.

So for that, let's recreate our database – switching from SQLite which was the default when we installed Laravel to MySQL, and I'll also show you where to do that. I've created a MySQL database called `laravel` and this is empty for now without any tables. Then I go to the file `config/database.php` with a lot of database configurations. You need to choose the so‑called connection – which is basically which database you use – SQLite, MySQL, also options available are MariaDB, PostgreSQL, and SQL Server. Each of them has many options, but what you actually need to do is open another file called `.env` in the main folder of Laravel – this is the file with many of your settings. By default `DB_CONNECTION` is `sqlite`, which means from that config file it takes all the parameters from this array key. So we need to change that to `mysql` – that's the first step. Then we need to provide all the other parameters if they are not the default ones. So let's uncomment those and this is actually the default parameters as they are for MySQL on my local DBngin powered MySQL server.

Now I'm not working with SQLite anymore – I'm working with MySQL. And we create those database tables from the migrations with the Artisan command. There are a lot of terminal commands in Laravel powered by `php artisan`:

```bash
php artisan migrate
```

This will actually run and execute those migrations. Now if we refresh the database that I've shown you before which was empty – now it's not empty anymore. It has `users` table and others that were described in those migration files with exactly the columns that you provided. Each column definition like `string` or `timestamp` under the hood actually creates for example `VARCHAR` or `TIMESTAMP` or other field in the MySQL database.

A few more words about that `.env` file – this is a very important file which you should not push to public – so don't push it to GitHub repository, don't upload it to the server into a public folder anywhere – because it contains passwords, app keys. So whoever gets to your `.env` file from production server may use that maliciously. That's why by default it is in the `.gitignore` by Laravel.

Now with the migrations we also need to take a look at the table called `migrations`. If we take a look at the data, it is kind of a log of migrations that were already executed. After we run `php artisan migrate` it saves in the log (in the `migrations` table) what was executed and in which batch. So every time `php artisan migrate` runs, it creates one batch for all the previously unexecuted migrations executed now in one batch. So now if we try to run `php artisan migrate` again, it will check what are the files in the `database/migrations` folder and what were the executed migrations in the `migrations` database table – in this case it will show "Nothing to migrate" because everything was already migrated.

Let's practice creating one more table outside of the system tables in Laravel – we will work with blogs with two database tables: `categories` and `posts`. So let's create a `categories` database table with another Artisan command:

```bash
php artisan make:migration create_categories_table
```

There are a lot of `make` commands in Laravel – for example `make:migration` and then the parameter of how that migration should be called. One of the syntax options is you open the quote and type `create_categories_table`. If you use the words "create" in the beginning and "table" at the end, it will automatically generate the file with contents for this table to be created – the `categories` becomes the name. So it generates the migration with timestamp of when you actually execute that command. If we open it in our PHPStorm, as you can see (new file) by default it contains the categories table name which is exactly what you typed in here, and by default it suggests the columns of `id` and `timestamps`. In our case this is fine – we will leave it by default. Then my local AI assistant in PHPStorm suggests `$table->string('name')` – I will accept that – this is exactly what we need for the categories table – just one column of `name`. I just want to show you how to run migrations for new custom tables – this will be enough for now. If you want to take a look at what columns and what syntax options are available, the official docs have a list of columns with their own syntax – you may check that out in the docs.

Okay, let's try to execute that migration – run `php artisan migrate` again. Now it will run the migration only for that migration file which was not previously executed. Now in our database if we refresh, we have a new record in the `migrations` table with batch number two (because it's a previous batch) – we'll get to batches in a minute. And then we have a new table in the database called `categories` with the structure: `name` varchar, the timestamps (in Laravel by default create two fields: `created_at` and `updated_at`) which are also filled in automatically when you create a record with Eloquent model – we'll get to Eloquent quite soon in this video.

Now let's talk about a thing called **rolling back** migrations. What if you made some typo and you want to recreate the table in the migration file? You can see another method called `down`. So there's `up` method which we executed, and then `down` is the opposite – so you can roll back the migrations – rolling back the last batch. This is where batch comes in. The `down` method executes dropping the table of categories if it exists (there's a check). To execute the `down` method we execute:

```bash
php artisan migrate:rollback
```

It will take the batch of the latest executed batch (which is number two in our case) and then for all those migrations (which is one migration in our case) it will execute the `down` method. Let me demonstrate – we execute rollback, the list of migrations that have been rolled back, and if we refresh this table, that batch like it never existed – also we don't have the categories table in the database. But for now let's re‑execute again `php artisan migrate` because we'll actually need and use that table of categories – this is appearing again in the database.

So this is the migration system for managing database schema. If for a beginner it sounds complex to you and you feel that maybe it's better to create tables manually in TablePlus, phpMyAdmin, or whatever is the SQL client – it may be beneficial for you if you are a solo developer, but then the problem is how to port that database schema into staging server, live server, if you have other developers teammates? Then you would export the SQL file and import and send via network – it's not convenient. So the database migration system is created like a GitHub repository for the changes for the database – so whoever works with that database would have the latest changes without exporting SQL – they would run `php artisan migrate` on their server locally or on production server if you introduce some database changes. So use database migrations from Laravel and don't create database tables manually.

Now let's try to take the data from the database and list those categories on the sidebar instead of those hardcoded "Technology", "Design", and others. In the database, manually I've created those four categories with the timestamps. Let's try to list them on the sidebar – so we will modify that route view and get back to `Route::get` with a callback function of PHP that would return `view('home')`. But to that `home` we need to pass the parameters of categories – the second parameter of the `view()` function is the array of keys and values that you want to pass as variables. In our case we have `categories` and the value will be `$categories` (not defined yet). We will define that before the return – so `$categories = ...` for example empty array, or maybe taken from the database.

There are two ways how to get the data from the database: the `DB` facade with Query Builder, or Eloquent ORM model. I know it sounds complex, so let me demonstrate the first option:

```php
use Illuminate\Support\Facades\DB;

$categories = DB::table('categories')->get();
```

You provide the table name and get the data. Then on the sidebar (which is in our `home.blade.php`) instead of those hardcoded categories we can do a `foreach` loop in Blade:

```blade
@foreach ($categories as $category)
    <li>{{ $category->name }}</li>
@endforeach
```

Delete those hardcoded ones. Let's close the sidebar so it would be more visible. Instead of hardcoded "Technology" we use the Blade syntax to echo something to the screen – `{{ $category->name }}`. Now if you refresh our page we have category 1 to 4 from the database.

The next step – and the next thing you need to understand – is Laravel **controllers**. If you define the routes with callback functions like this, those callback functions may become really huge each of them, and also the whole route file will be huge. So instead of having a callback function, that logic is placed in files called controllers – each controller is responsible for one or more routes. So we generate again with Artisan command:

```bash
php artisan make:controller HomeController
```

The name of the controller is usually with suffix `Controller` and then the name is whatever is the purpose of that controller – so we have `HomeController`. We open that and it's empty. Then inside we create methods – one public method for each route. For now we will create one method called `index` (which is usually the name for the list or the homepage or default). Inside we put the same logic from that callback function – cut and paste here. Also we need to import `DB` on top. For now we don't need `Request` so we remove that. Then in the routes file, instead of a callback function we provide the array of parameters: the class name of the controller and the method responsible for that route:

```php
Route::get('/', [HomeController::class, 'index']);
```

Of course we could use the `HomeController` in a shorter way if we replace that with a `use` on top. Now `DB` isn't needed here anymore because it is used inside of the controller. This is how we make the route files shorter, pointing to the controllers that have all the logic. Controllers then return view files to show something in the browser. If we refresh our page, nothing really changed – we just moved the logic from the routes to the controller.

Now I will show you the second way how to get the data from the database, which is **Eloquent models**. Eloquent is an ORM system – a database layer in Laravel, kind of a layer on top of database to work with database more conveniently. One Eloquent model has a purpose to work with one database table. We generate that model with `make:model` Artisan command again with the singular form of the name of the database table:

```bash
php artisan make:model Category
```

The table itself is called `categories` (the database table) – the model should be singular from that by default – you can customize it, but in this short course I will stick to the defaults. So this model is empty but it's already a fully functioning model that works with a database table. Now in the controller instead of `DB::table('categories')` we can reference that model and do `Category::all()` like this:

```php
use App\Models\Category;

$categories = Category::all();
```

We don't need the `DB` facade anymore – we use the model `Category` instead. The result on the website also is the same – it doesn't change. But Eloquent is a more convenient way to work with specific database tables in most cases instead of that `DB` facade and Query Builder I've shown earlier. In some cases it does make sense to use Query Builder for more complex queries, but by default for the beginner level I do suggest you to use Eloquent models.

Now let's show the posts from the database and for that we will create another Eloquent model for the table `posts`. But wait – we don't have that database table yet, do we? So we can run:

```bash
php artisan make:model Post -m
```

The `-m` stands for migration – so Laravel would automatically create both model and related migration. In our new post migration we will have these fields (I've pasted it from my notes): `title`, `long_text` – and this is where we get to the concept called **relationships** between tables. This is the syntax to create a foreign key on the database level – `category_id` field constrained to the foreign key of `categories.id`:

```php
Schema::create('posts', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->longText('text');
    $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');
    $table->timestamps();
});
```

Let's run the migrations and I will show you what it actually does. If we refresh we have the `posts` table now with `category_id` field, and if we take a look at the structure we have this foreign key `category_id` to `categories.id`. Behind the scenes I've added a few database rows – posts one to four with different categories.

Now let's show them on the homepage. This is where we get back to our `HomeController` – in addition to categories we will also get the posts:

```php
$posts = Post::all();
```

We add them here in a key‑value pair inside of the same array (auto‑completed by my local AI assistant in PHPStorm). But let's also add ordering – so instead of `all()` we can do:

```php
$posts = Post::orderBy('id', 'desc')->get();
```

We don't need `take(3)` but we do need `get()`. The method `all()` is used only if you have literally model and `all()` – in all other cases you use `get()` if you have any modifiers or additional functions to the Eloquent model.

Also kind of a PHP tip and trick which is often used in Laravel while passing the parameters: this can be shortened if you have an array with key‑value pairs which are the same identical variable name – you can use a function called `compact()` just listing the variables:

```php
return view('home', compact('categories', 'posts'));
```

This is personal preference – you can use either.

Now if we go to our `home.blade.php`, let's replace that hardcoded list of articles with a `foreach` loop. So we do:

```blade
@foreach ($posts as $post)
    <article>
        <h2>{{ $post->title }}</h2>
        <p>{{ Str::limit($post->text, 50) }}</p>
    </article>
@endforeach
```

I cut and paste here, we remove that hardcoded article. Here we will change – let's make it on a new line – we will change the title, so instead of "Blog Post Title" we will have `{{ $post->title }}` and instead of this short description we can do `{{ Str::limit($post->text, 50) }}` and then `...` like this.

Now if we refresh our homepage, we have these four posts with `...` at the end for each of them, ordered starting from the latest one – and we're good.

Finally, let's show the posts by category. So if we click the link to category one, it should show only posts from category one. On the sidebar let's add the link to the homepage with a GET parameter `?category_id=` – for example `?category_id={{ $category->id }}`. Like this:

```blade
<a href="{{ route('home', ['category_id' => $category->id]) }}">
```

Now if I refresh and click category one, as you can see we have the homepage with that parameter. Now how do we get that parameter in the controller? In here, in addition to `orderBy`, we can add a `where` statement and chain that sentence with more modifiers – so we need to have `where('category_id', $request->category_id)` – and there is a helper in Laravel called `request()` where you can just pass the name of that parameter. Let's put that on new lines so it would be more readable:

```php
$posts = Post::where('category_id', request('category_id'))
             ->orderBy('id', 'desc')
             ->get();
```

Now let's refresh our page with the parameter – and now we have only post one. So the SQL query actually filters the posts by category. But now the problem is that if we land on the homepage (without the parameter) we don't have any posts at all – it's loading by category which doesn't exist. This is where I will show you some more powerful thing of Eloquent – Eloquent has a lot of functions for filtering the database, for example there's a `when()` method:

```php
$posts = Post::when(request('category_id'), function ($query, $categoryId) {
    return $query->where('category_id', $categoryId);
})->orderBy('id', 'desc')->get();
```

So `when` has a boolean condition (if request has `category_id`), then we have a callback function with `$query` as a parameter where we modify that query. This is the syntax – then we add that `where` statement inside of that callback function with `$query->where('category_id', $categoryId)` – like this with a space, and then we chain again those `orderBy` and `get()` at the end. Now if we refresh our homepage we have all the posts, but `?category_id=3` for example will give us only the posts with category ID 3.

But the parameter syntax with question mark like this is kind of outdated, so let me show you a better way with route model binding and parameters in routes. For that we'll implement the actual logic for the article page – for now it was hardcoded, not anymore. Let's create a controller for the posts. We run:

```bash
php artisan make:controller PostController
```

Inside we will create a method called `show` – this is a typical name for showing a specific record – and the parameter would be `$postId`. Then in the routes instead of that `/article` we will have `/article/{post}` as a parameter variable, pointing not to the view but to the controller:

```php
Route::get('/article/{post}', [PostController::class, 'show']);
```

We also need to import the `PostController` on top with a `use` statement.

Then in the `PostController`, here we will return the view of `article` but with the parameter of `$post`. Now how do we get that? We get an individual record from the database with the `Post` model and method `find()`:

```php
public function show($postId)
{
    $post = Post::find($postId);
    return view('article', compact('post'));
}
```

Now in the `article` view, instead of those two hardcoded texts we will change the title to `{{ $post->title }}` and the text let's leave it in the paragraph like `{{ $post->text }}` – let's leave the asset and the date hardcoded (I want you to understand the main idea). So now in the URL if we go to `/article/3` for example, we will get to post three which is taken from the database. And let's put the links to those articles in the `home.blade.php` – we don't have any link, but for now we can do:

```blade
<a href="{{ route('article', $post->id) }}">Read more</a>
```

But we need to name the route first:

```php
Route::get('/article/{post}', [PostController::class, 'show'])->name('article');
```

Then this becomes the parameter of route – which should be the same name passed to the post controller (the `post` parameter). Eloquent then gets the data and passes to the Blade view. So if we refresh now, click post four and we land on post four.

There's one more thing to show which is called **route model binding**. See that parameter `$postId` – if you're passing the parameter and just calling `find()` by ID, instead of that Laravel will suggest you to type‑hint the class of the model and it would take care of the `find()` automatically. So if you type in `Post $post` like this:

```php
public function show(Post $post)
{
    return view('article', compact('post'));
}
```

You don't need to call `find()` – it would be called automatically behind the scenes. And then in the routes file, instead of `{post}` you can just do `{post}` (it's the same) and on the homepage you pass not the ID but you pass the full object – Laravel would take care to take the ID and pass the ID. Let's double check – go to homepage, click post four – everything still works. So this is called route model binding.

And this is where I want to end this free YouTube video course for beginners. But you may continue with the same project in text mode – there's a text course which is also free, no membership required, with another section about authentication and the full CRUD for categories and posts. The reason I decided to not shoot that in a video format is because of starter kits in Laravel 12 – this is kind of a controversial topic – let me explain.

So in Laravel 12 they released three new starter kits. A starter kit is a thing that gives you authentication with login and register and a few more functions inside with beautiful UI design – so users could register and then manage their posts and categories, for example. But in Laravel 12 their new three starter kits are React, Vue, or Livewire – which means that those three become prerequisites for anyone who starts learning Laravel, and they need to choose one of those three to proceed. If you're not familiar with React, Vue, or Livewire, you cannot use any of those starter kits – you can try but then you may struggle to create more custom functions. In Laravel 11 previously there were two other starter kits called Breeze and Jetstream. Laravel Breeze is exactly the thing for beginners, as I would call it – which doesn't require any of those Livewire, React, or Vue – it's just Blade. And in the course on Laravel Daily for Laravel 12, I've still chosen to use the Laravel 11 official starter kit – Laravel Breeze. So this is the text‑based course section where I use Laravel Breeze – install it and then instead of the new starter kits (which look like this) I install Laravel Breeze and we see this login form and this dashboard. But I'm not sure what may happen in the upcoming months – there are community starter kits now available and maybe officially they will release something Blade‑only, so I don't want to re‑shoot that video – instead I will just refer to this course and you may continue with Laravel Breeze. And if you want to continue with starter kits, I do have videos on YouTube – some of them already published, some of them in progress – so search the channel for React starter kit or Livewire starter kit or Vue starter kit and those would be discussed separately.

Also, by following this text‑based course with screenshots, you would feel the Laravel Daily vibe of how I usually publish courses – and why text form is very often beneficial because you can copy and paste commands and snippets and also have the links to the repository or specific commits of those repositories.

And if you do like that approach and you may want to take more courses, you may navigate to **courses** which are discounted for today with 40% off. So if you want to proceed with other courses or with updated learning roadmap courses – for example you may want to learn API or React or Livewire as I said – this is discounted for today with 40% off. But if you're watching this video after 18th of March where that discount is already over, I have a special discount for you still for beginners. So at the end of this course for beginners, I have hidden (so to speak) the discount for those who actually make it to the last lesson – which I count you already because you made it to the final minutes of this video. So the code **BEGINNERS25** will give you 25% off any of the Laravel Daily premium plans for the first 100 who take that discount code.

And yeah – what do you think about this video? Have I missed anything important or what questions do you have that I may help you as a beginner? Let's discuss in the comments below. That's it for this time and see you guys in other videos.

---

## Laravel 13 Released: New Features and Upgrade

Hello guys. So, Laravel 13 is officially released. As every year, they release a new major version every March.

So, what's inside? In this video, I will show you not that many new features, to be honest, but we will try it out in action.

So, first, when you run `laravel new`:

```bash
laravel new my-project
```

You will not see much different things, except for downloading Laravel version 13.0 and maybe a few versions of underlying packages are upgraded. All the other installation is pretty much as it was, except for one thing: the ordering of Laravel Boost. Do you see when it was triggered? So, Boost was upgraded to be triggered after the NPM commands. So, this is a change not in Laravel 13, but very recent. Yesterday, this is a new version of Laravel installer, which you should upgrade anyway and keep upgrading to receive those new features, but this thing, move Boost install after installation of node packages, because then Boost can detect those packages after they are NPM installed.

So, now, Laravel Boost will see more things for you. It's not actually visually seen, but just so you know, Boost guidelines are now better if it's after NPM install.

And now, on my homepage, I can refresh and you can see the animation for Laravel 13 version. So, that's the installation.

Now, what features are inside and what you need to know. For that, there's a page called Release Notes. Let me zoom that in and let me scroll through that, because scrolling is enough in this case. There are not that many new features, no breaking changes, which reminded me of a video on Laravel 12 I shot a year ago, no new features, and I called it the boring version. And this thumbnail was I was in Egypt at that time, so I shot this picture to specifically express that it's a boring version, but in a good way. So, Laravel 13 continues that tradition of being stable, which is also very good for AI agents, which are trained on Laravel versions before Laravel 13. So, new version will not add much for AI agentic changes.

But, if we scroll through that Release Notes, what do we see? First important thing is minimum PHP version 8.3 now. So, for Laravel 12, it was 8.2. Now, it's bumped to 8.3, which you should upgrade anyway again because of life cycle of PHP language:

```json
{
    "require": {
        "php": "^8.3",
        "laravel/framework": "^13.0"
    }
}
```

And also, another important thing that Laravel 11 doesn't get security fixes anymore. So, if you care about security fixes and you're still on Laravel 11, you probably should upgrade, especially since the upgrade isn't that big at all.

In fact, now let's try to upgrade. So, in the official tweet, there's this new thing. So, I will open Laravel 12 project and run upgrade from Laravel Boost and let's see what happens.

So, here's a project I installed earlier today this morning on Laravel framework 12 at the time for AI-related video, and this is basically just the starter kit. And let's open Cloud Code and let's try upgrade. Well, no, the default upgrade seems to be related to Cloud Code, not that one. Laravel Boost upgrade seems to be only for Livewire 4. Maybe I need to upgrade Laravel Boost as well. So, let's do `composer update` on that project and let's see if Boost new version comes up:

```bash
composer update
```

And yeah, as expected, Boost 2.3.4, which was released 50 minutes ago and unrelated, but here's the one, 2.3.2. I think that's the one at upgrade Laravel prompt. Actually, let's read what's inside. Right, so it's following Livewire upgrade prompts. Let's try again.

So, I will launch Cloud Code fresh and then let's see upgrade. Yep, now we have it. Laravel Boost upgrade Laravel version 13. What is happening? Is it just that agent will upgrade and I don't need to check anything else? So, did they actually kill Laravel Shift in a way? Let's see actually. This is another topic for another video. I should probably compare this to Laravel Shift update and see what happens.

But for now, let's see if it actually works and what else we need to do. Codebase is clean. So, just `composer.json` update here with `laravel/tinker` update to version 3 and something else was `Str::snake()` session. This is kind of a small thing. Serializable classes. And yeah, that's it. Upgrade complete. Summary of changes: since it was just starter kit, as the agent says, no application code changes were needed.

Out of curiosity, let's see what's inside. What is the prompt behind that? So, here's the prompt: "Laravel 12 to 13 upgrade specialist. Upgrade process." This is actually pretty big, so we will not read it in this video. But you get the idea. You upgrade Boost and then launch upgrade command with your AI agent. And if you try, let me know in the comments, did it work for you?

And now, finally, let's finish reading the release notes of Laravel 13. Minimal breaking changes, as I mentioned already. And actually, I talked to Taylor Otwell at Laracon EU and India before about Laravel 13 and he just confirmed that Laravel 13 will be official release of some of the things that were even in Laravel 12.

So, for example, Laravel AI SDK becomes stable with Laravel 13. But I covered Laravel AI SDK previously on this channel and separately I have a course on Laravel Daily AI SDK six practical examples, and I will probably upgrade it in 2026 later with more examples, but that AI SDK isn't actually new.

Also JSON API resources, it's not also a new thing on my channel. I covered that they were released actually in version 12.45 a few months ago. But they were released pretty silently without fancy announcements, so now they are kind of officially out in the wild:

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
        ];
    }
}
```

Then a few small things, expanded PHP attributes. This is probably the most significant visual change. So in many more places you may see something like this: so middleware, authorize and other PHP attributes:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Foundation\Attributes\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;

#[Middleware('auth')]
class PostController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['auth'];
    }

    #[Authorize('update', 'post')]
    public function update(Post $post)
    {
        // ...
    }
}
```

I probably will shoot a separate video about them in action, but in the documentation here you may see just a few of examples. And also I had a few more examples in my article after Laracon EU where Taylor showed PHP attributes, so I will link that article as well in the description below.

Then if we scroll down the release notes, some minor things, semantic vector search. This is also pretty big, but it was also released in Laravel 12. For PostgreSQL you can now use vector search which is powering AI SDK. So now we can use something like `whereVectorSimilarTo()`:

```php
<?php

use App\Models\Document;

$documents = Document::query()
    ->whereVectorSimilarTo('embedding', $queryEmbedding, minSimilarity: 0.8)
    ->get();
```

And look at that. We're done here. Basically, there's nothing else that you need to know about Laravel 13. That's it. Boring version, stable version, good version.

There are actually a few more things that Taylor promised related to starter kits with Laravel 13 about teams in starter kits and passkeys in starter kits, but those will be separate topics. For now, I don't see them released yet, so maybe they come out later and I'll have separate videos on those as well as upgrade versus Laravel Shift. I'm personally interested how it works now.

And if I see anything else comes up related to Laravel 13 or new starter kits or something like that, of course, as always, I will cover that on this channel. So, subscribe to not miss any other videos.

And also, you may subscribe to a newsletter, Mailchimp newsletter that I've been sending for, I don't know, many years now, 10 12, I stopped counting. So, basically, every Thursday I summarize what happened in Laravel ecosystem including the tweets. Now I have a separate page, community tweets, so I will also send those as a part of weekly newsletter. So, if you're not on Twitter or if you are but you cannot keep up, which is totally understandable, then, of course, also subscribe to that newsletter. Absolutely free, no membership required.

So, yeah, guys, what do you think about Laravel 13? Did I miss any details we can discuss as always in the comments below.

That's it for this time and see you guys in other videos.

---

## Laravel 13 for Beginners: A 30-Minute Crash Course

Hello guys. What you will see in this video will be a course, a new course on Laravel daily, Laravel 13 for beginners. And this is a new kind of style of courses. I thought how to proceed with courses in 2026 because no one has time for that to watch 2-hour courses or longer. So, I shortened it massively. And I need your opinion if you watch that course. This is free on YouTube or you may want to watch it on Laravel daily by lesson. The idea is this. We work on specific demo projects and the goal is to show a realistic project, very simplified design-wise, but realistic project generated by AI. Because I think that many developers will not write the code by hand in 2026 and beyond, but we need to understand the fundamentals. So, I will have three projects generated with prompts in Cloud Code, but then I will go and explain step-by-step the fundamental concept that people would need to know when learning Laravel. So, they need to understand the fundamentals, the pieces, not necessarily the deeper syntax because you can prompt AI for that now. So, I think even with the age of AI, people will still need courses, but they should be much more dense, much more practical, and using AI pretty heavily like we all do in 2026. So, this is my attempt. Please watch and share your opinion. It matters a lot to me when thinking about how to proceed with other course updates for Laravel 13 on Laravel daily. Now, let's dive into the course itself.

Hello guys, welcome to this course about Laravel 13 for beginners, for someone who haven't tried Laravel at all. In this crash course in 30 minutes, I will try to explain the fundamentals of how Laravel works and we will create three demo projects in those half an hour. I will show you the example of a simple landing page with just home, about, and contact us. So, we will learn about how routing works, controllers, and views. Then, the second project will be blog with posts and categories. And then, you will find out about how database works and how to get the data from the database. And then, the third project, we will use one of the Laravel starter kits and we will create resource crowds, resource controllers, and validations, and forms with authenticated users. I think this will cover the fundamentals of what you need to know about how Laravel works as an overview. And we will also heavily use AI. I will prompt Cloud Code to generate that code. This is what I fundamentally believe in in 2026. As developers, now we need to learn to read and review the code, not necessarily write the code. So, this is exactly what I want to mimic in this course. Quite a lot of you will not write the code. You will ask AI agents to generate the code, but then you still need to understand. At least on conceptual level. You may not know some of the syntax and you may prompt AI for that, but this is exactly what I think the job of a developer will be in 2026. So, this is the premise of this course for you to understand Laravel project, the structure, and the main types of projects you would create with Laravel. Let's dive in.

Let's start by creating a new Laravel project and I will show you the installer, the wizard of Laravel new project, and what choices you may want to make. Before starting with Laravel, you need to have software on your machine for PHP. So, according to the official documentation, there are two ways. Either you have prepared commands for operating systems, or my personal favorite recommendation is to install Laravel Herd. So, that is a software that will install everything you need on your machine. You can download it at herd.laravel.com. And then, here I am in my Herd folder and I launch Laravel new project. And what are the choices? Laravel has starter kits, but they are optional. It depends on what kind of projects you want to create. And by starter kit, it means authentication mechanism. So, if you choose any of those, React, Svelte, Vue, or Livewire, you would get something like this, home page with login and register buttons. So, I will use Fake Filler Chrome extension. And this is what you would see inside with the starter kit, the dashboard, and then settings to change your security or appearance or profile. So, that's if you want to create a project with authentication. But if you want to create a simple public website like a blog or API project, then you don't need the starter kits and you may choose none. We'll get to starter kit project in the third example of this course. Which testing framework do you prefer? I recommend Pest, which is now the default in Laravel. Laravel Boost, this is pretty important in AI agent era. I recommend you stick with yes, and then Laravel Boost will prepare your project with guidelines and skills for AI agents. The next question of the wizard is to choose the database. This is your personal preference, what you use. By default, it's SQLite, which means you don't need to install anything specifically. SQLite is just a file in your folder of the project. The next question is compiling the front end. Do you want to compile right now, `npm install` and `npm run build`? Because the default framework home page comes with Tailwind already prepared. And I've chosen yes. And then, the final part is configuring Laravel Boost. So, what skills and guidelines for which AI agents do you want? For the first attempt, I will advise to stick with the default, so you may choose guideline skills and boost configuration. Do you want Herd MCP for starters? You probably don't. And then, choose which AI agents, which IDEs you use. For example, I can untick Cursor, Gemini, and Open Code. And then, it will install the skills and the guidelines only for Cloud Code and Code X, which means `cloud.md` file and `agents.md` file. And that's it. That's all the installation. And now, we can do `project.test`, which is powered by my Laravel Herd. And yeah, this is the Laravel 13 home page. And if we open that project in VS Code or other IDE, the main thing where to start is the list of routes, which in this case is just one route of welcome page. But instead of digging deeper into default home page, let's try to create a very simple public page for a fictional startup with AI. Because we are now entering the era of fewer developers would type the code manually and more developers would read the code generated by agent. So, that's why I will initialize the repository and commit installed Laravel. And now, I will launch Cloud Code. So, in the terminal, clear, `cd` to project, and then I launch Cloud Code with dangerously skip permissions. I have alias for that. And I will launch this prompt for project number one in this project, the first demo, landing page for a fictional startup with a few pages to demonstrate the routing and how the pages generally work in Laravel for public-facing website. As you can see, Cloud Code catches the skill of Tailwind CSS development. That's why Laravel Boost was important. Okay, we're done in 1 minute and 23 seconds. And let's click that. And we have the home page of fictional startup with very minimal design, but that's intentional. We're talking about Laravel here, not that much about Tailwind. So, let's see what's inside the code.

So, the main file listing the pages of the website is `routes/web.php`. So, if you navigate here, about and contact us, then the URL changes and that is powered by this file.

```php
<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
```

So, these are the URLs and these are the controller methods that power those pages. Controller is a class in Laravel that gets the data from the routes, from the URL, from the parameters, then transforms that data if needed, and then passes that data to so-called Blade file. This is the classical so-called MVC approach, model-view-controller. We'll talk about models and the data a bit later. But for now, you need to understand routing, then controllers. Each controller method is responsible for separate page, but it may be separate controllers as well. This is your personal preference. And then, each controller returns home, which corresponds to the file in `resources/views` folder. In this case, `home.blade.php`.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $features = ['Fast', 'Reliable', 'AI-Powered'];

        return view('home', compact('features'));
    }
}
```

Blade is Laravel templating language, so HTML with some constructions on top. So, for example, `@foreach` loop looks like this with Blade. So, Blade directives start with `@`, `@if`, `@foreach`, and others. Also, you see Tailwind classes here and some variables. So, this is how you define the variable in Blade, and that variable come from the controller. So, this array, those keys become the variable in Blade. Also, to have separate pages using the same layout, this is how it looks. There are two ways to do that in Laravel. I will show you one of them. So, `@extends('layouts.app')`. This is the main HTML for the full page. And then, we have `@yield('content')`, which becomes in `home.blade.php` `@section('content')`. And then, if we open `resources/views/about.blade.php`, for example, extends layout, then another section, and then section content, which is different for every page. And that title about is another section here on top, `@yield('title')`. So, this is how you do with templates and same layouts for different pages.

```blade
@extends ('layouts.app')

@section ('title', 'Home Page')

@section ('content')
    <h1>Welcome to Our Startup</h1>
    <ul>
        @foreach ($features as $feature)
            <li>{{ $feature }}</li>
        @endforeach
    </ul>
@endsection
```

A few more important things. If you want to have a link to some kind of URL, you may reference `route('home')`, `route('about')`, and `route('contact')` by their names in `routes/web.php`. Each route may have optional name, which is a good practice to have the name instead of URL because URLs may change. And another thing with the front end, I mentioned that Laravel comes with Tailwind for pre-configured by default with Vite server. So, this is the line that ensures that `npm install` and `npm run build` or `npm run dev` compiles the assets accordingly. And in the `package.json` file, you may see Tailwind here already installed with Vite as well. So, that's basically all you need to know to create simple public websites with Laravel, routing, controller methods, and blade views.

Now, I will show you the second project demo, and this will be the prompt again with AI for that blog with data from the database. And again, I start with Laravel new project and the same wizard with the same choices as the first project. Except for database, I will choose MySQL, and this is the point I will show you how to configure MySQL in Laravel. And then the question from the wizard, "Do you want to run default database migrations?" So, Laravel comes with a few database tables pre-configured in so-called migrations, and you may run them right away if you have your MySQL database ready. But even if you haven't, it will create it for you. So, it tries to find the same database as project name, and would you like to create it? Yes. I have MySQL local server with default credentials, which is root database user and no password. And this is exactly the defaults from Laravel. Again, `npm install` and `npm run build` and other defaults, then the installation is done, and we're opening the project in IDE, and we'll look at the file, very important file, `.env` in the main folder. So, this is where you configure a lot of main things about the project like `APP_URL`, for example, powered by Laravel herd automatically, and the database. These are again my default credentials for MySQL. It may be different on your machine, but this is exactly where you provide the credentials, database username, and password. Important part that `.env` should be very secure on your local machine, and do not push it to any repository. On the server, there should be another `.env` file with the credentials for server database and server parameters. But the security rule is that this file should be git ignored and never in a public repository because, well, it contains all the passwords.

And now, if we open our database, we see already some tables, like, for example, users table. This is the structure and a few more tables, and this is powered by actually the same thing of database migrations that we saw earlier in the installation. So, create users table. This is how you define the database structure in Laravel, migration file with fields inside, strings, timestamps, and others. And then if you want to transform the structure to the actual database, you run artisan command `php artisan migrate`. Laravel is full of commands, `php artisan` something. So, for example, `migrate` will execute the migrations, but in this case, it's nothing to migrate because we already have those database tables. But if, for example, we delete all of them and rerun those migrations again, it will execute those migrations. And if we refresh, those tables are here again. So, this is how database structure works in Laravel.

And now, we open again Cloud Code and prompt to create a simple blog which would take the data from the database, and this is exactly what I want to show in this lesson. As you can see, Cloud Code AI agent is running `php artisan` command, so there's `make:model`, `make:controller`. We'll talk about models in a minute. This is exactly [clears throat] what is powering specific database table. And let's actually watch it in action. So, it creates the migrations for categories and posts tables. Then it creates the model, so we can actually talk about it now. Model is a class that powers the work with specific database table. So, category is for plural form of categories database table. Then you define the fillable fields. What fields do you want to work with? And then you define relationships between the tables, between the models. So, category has many posts. This is one-to-many relationship on the database level. And then the other way around, we have second model post with set of fillable columns in the database. Then we have relationship to category, which is the other way around. There's `hasMany`, and there's `belongsTo` table. And then also, there's cast to work with date time specifically for Laravel. I will not really stay on that too much.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
```

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    protected $fillable = ['category_id', 'title', 'slug', 'content', 'published_at'];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
```

Factory is about fake data and about testing. This is also outside of scope of this course, but basically every model may have factory with some fake data just for testing. And then there's seeder, which may use those factories to create that fake data. So, this is the seeder for fake or semi-fake categories, and this is the seeder for post. So, we'll have 10 posts, each with random category. And then we have the main file called database seeder that basically seeds all database, so you call whatever seeders you want. And probably somewhere down below, the agent executed command, not only `php artisan migrate` for the database, but also `php artisan db:seed` to actually seed that data. And as a result, we refresh the database, and we have categories with that data. And timestamps, by the way, are automatic in Laravel with `created_at` and `updated_at` if you use those eloquent models. And also, posts. Again, fake data with random category ID here and timestamps here.

And if we take a look at controllers, so you saw the controller for public website with hardcoded data. In this case, we use eloquent model, which basically represents the database table, and then we query. So, this is how you query the database with Laravel, with eloquent models. It's a lot of syntax options, but basically what you need to know is `Post::where()` and then `paginate()` or `get()`. Probably another query is more simple for category. So, category, this query is optional, then `orderBy('name')` and `get()`. So, this is how you get all the categories from the database. Also, you may specify `withCount('posts')`. And then again, similar to previous lesson, we return blade view and pass the data array. Blade views, by the way, may be dot-separated or slash-separated, which means sub folders in `resources/views`. So, we have one controller method for post controller for index for the list of posts, and then show specific post.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'title', 'slug', 'content'];
}
```

And then in the `routes/web.php`, again, we have two routes, home page and the post. And then the blade layout, you already saw that, `app.blade.php` with HTML. Then post index extending layout with the content, and then we have all the variables here with `@if`, with blade, and with variables shown with another transformation if needed. Probably, it's better now to switch to VS Code and see the project. Or actually, let's click the project here. So, `project2.test`, that should be the URL here. And do we have a blog? Yes, this is our result. Again, very simplified in terms of design intentionally, but what I wanted to show you is list of blog articles coming from the database, then sidebar here with a category ID, which then filters the list of blog posts. And then if we go here, there's a slug of post, which shows the post details again with the same layout similar to previous project demo.

And if we take a look at the code now in VS Code, I will just briefly repeat what we saw already. So, migrations for categories and for posts. Important part is this line, `foreignId`. This is how you define the foreign key between database tables in Laravel. So, `foreignId('category_id')` with constraint to which table. By default, it's plural name of category without `_id`. So, `categories`. So, this is how you define the foreign keys.

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('content');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
```

Then you already saw factories and seeders. This is all in the `database` folder of Laravel project. And then in the `routes/web.php`, in addition to post controller index method, we have post controller show method with interesting concept called route model binding. So, this is how you define the parameter of the URL. If you have this, for example, here, the slug, then you may define the model name and the field to automatically filter by. And then in the method of show, you type hint the model, and then that object becomes the post with all the fields from the database. So, that's called route model binding, very important concept and oftenly used in Laravel.

```php
<?php

use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/posts/{post:slug}', [PostController::class, 'show'])->name('posts.show');
```

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class PostController extends Controller
{
    public function show(Post $post): View
    {
        return view('posts.show', compact('post'));
    }
}
```

And then the other concepts you already saw, passing the data to blade. In the blade, we have `@if` and sections [snorts] and others, some more syntax options like in every framework, but in this course, I don't want to stay too much on the details. I want to give you the overview of how the things work. So, the main things that you need to know for such project, public website with data from the database, you need to know the same routing, controllers, and blade views. And for the data, you need to be familiar with models, database migrations, and if you want some fake data, factories and seeders.

And now, I will show you the third project with starter kit. How does it work if you want to have authenticated users? So, in case of `laravel new`, we will choose one of them. And if you are not a JavaScript developer, so you don't want to learn or use React, Vue, or Svelte, Livewire is your best bet. Even if you don't know Livewire, this is kind of a Laravel way to have dynamic websites without JavaScript, but you may choose Livewire starter kit and then continue using Laravel controllers inside. This is exactly what I want to show you. So, kind of the quickest way to start with Laravel. So, we choose Livewire, we choose Laravel's built-in authentication. For single-file Livewire components, this is debatable for Livewire users, but I will choose no. I have separate courses on Livewire on Laravel Daily website, so you may go into those deeper. Again, we install Laravel Boost, and Laravel Boost with Livewire starter kit, it will also install Livewire skills and guidelines if you want to use Livewire deeper. And again, we choose to run `npm install` and `npm run build`. And for Laravel Boost, same thing, but with one new addition. So, if Boost detects that some third-party package has its own guidelines, you may want to tick that box or tick it off. So, Laravel Fortify is a first-party package, but still it's a separate package for authentication, and let's choose to install those guidelines as well. For everything else, it's the defaults, but as you can see here, there are skills and guidelines. For example, for Livewire, here we have Livewire development as a skill, and also Flex library as part of Livewire. So, this is the example how Laravel Boost guidelines and `cloud.md` and `agents.md` and skills depend on the packages of Laravel ecosystem that you choose during installation. But of course, you may add more in the future on top, but this is outside of this course.

So, now we have the project, we may go to that in browser, we may register. In this case, we have SQLite database, we create an account, and we have empty dashboard. So, we have a new user registered, authenticated, and now we build the functionality. And again, I will prompt Cloud Code for this. I want to build two CRUDS for same or similar blog, so managing the categories and managing the posts. So, I want to show you the forms, the validation, the whole life cycle of so-called CRUD. So, let's prompt for that. This will be a bit longer prompt, it will work probably for 5 minutes or so. So, I will come back at the end and comment the code step by step. Or actually, I thought it would be beneficial to watch it in action and again comment what it does, like a developer would write that manually. So, first again, we have the database `make:model`, `make:controller`, and `make:request`. So, this is a new thing for form requests, we will have the validation files, and I will comment on them in a minute. So, it generated the files with `php artisan make:` something commands. Again, as I said, there are a lot of `php artisan` commands, and then it fills the files with exactly the fields in migrations, the model. Again, this is how you see the same things for the second time, it's kind of repeating. So, then the factory for title and factory for post data, then seeder for five categories, seeder for three posts for each category. You can kind of read it in almost English language without even knowing the exact syntax.

Then, in the form request for storing the category, we will have validation rules, and `authorize()` returning `true` means all authenticated users may access that action. Similar update category and store post request, more validation rules, and also you may specify different custom messages for validation errors.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:categories,slug'],
        ];
    }
}
```

And then, the controller. For category controller, you will see in action so-called resource controllers. So, if you have the full CRUD, typically in Laravel, there are seven methods. For that, I will open the official documentation of Laravel. So, basically, these are the methods of controller. So, `index` to list the data, `create` for the form, `store` to submit the form, then `show` individual record, `edit` that record, the form, `update` action, and delete action `destroy`. So, this is exactly what AI Agent is generating now. For index, we have list of categories with the blade view, again, dot separated for the folder. So, there will be a folder of categories, and then separate blade files for each page, then store method, show, and others. So, this is for the categories, and then almost identical structurally for the post. So, this is the CRUD, how it works with Laravel, and after some action.

Okay, so the agent jumped to automated tests. The tests will not be covered by this course, I have separate courses on automated tests, but it's great that AI Agent runs the test and ensures that the functionality actually works, including Laravel Pint. There's Laravel Pint package for code styling, and we have the summary. Now, let's see how it works in action, and then we'll look at the code. So, if we refresh our dashboard now, we should see categories here, and I see the styling off, which means that the agent didn't run `npm install` and `npm run build`, and you can do that in Cloud Code, kind of a side tip, by doing exclamation mark `!`, and then you can run bash commands like `npm install` and `npm run build` in my case. You can do `npm run dev` as well. And now, if we refresh the website, yep, we have some styling. So, this is the list of categories, no categories found.

And now it's time to look at the code. So, these are the changes in Git, look at how many files. So, this was a bigger change, like 5 minutes for AI Agent. And if we take a look at category seeder, we do have category seeder and post seeder, but the main database seeder was not changed. So, this is how the main database seeder looks by default in Laravel, demo user with `test@example.com`. So, in this case, let's manually add this code, or actually, VS Code will auto-complete that. Or actually, we don't need the default seeder, so let's comment that out, and now we can open the terminal here in VS Code and run `php artisan db:seed`. And now, if we refresh the page, yep, we do have demo categories. So, this is how our CRUD works. We can add a new category, we can edit any category, dot dot dot, and we can delete, probably with confirmation, indeed. So, that's how it works. For the post, there should be probably a drop-down for category. Yes, so the list of categories is passed to the create form of post, and let's see that in the code.

So, in the `routes/web.php`, we see a bit more code than in the projects before because it's starter kit, and we have so-called middlewares. So, middleware in Laravel is a way to protect the route or route group in this case with some kind of rules. And the most popular one is `auth`, and also `verified` means email verified, which may or may not be enabled in the user model. That's a separate topic. And the dashboard is powered by default starter kit, and these are our routes. It's not `Route::get()`, this is what I meant by resource controller, it's `Route::resource()`, and then automatically that route resource powers all those seven methods that I mentioned. So, `index`, `create`, `store`, `edit`, `update`, and `destroy`. Only `show` method is missing because it's not needed in the CRUD.

```php
<?php

use App\Http\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('categories', CategoryController::class)->except(['show']);
});
```

With this, you basically saw it all in action. So, controllers and blade views are not new to you. What is new is `store` method. So, to create the data in the database, we use the same Eloquent model, `Category::create()`, and then we pass the array. The array may be just key and value, but also `$request->validated()` means that the form was actually validated, and this is where we have those form requests separate classes that you saw already by AI Agent. So, these are validation rules, and only those fields are passed to the model to create the actual record in the database. And then, after you store, you return not the blade view, but you return redirect to wherever you want, to the route name, which is automatically, by the way, assigned. Again, in the resource controller, automatic route names are these. So, resource name and then `.index`, `.create`, and others. So, you redirect to that page with success message that is then shown in the blade.

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return redirect()->route('categories.index')->with('success', 'Category created successfully.');
    }
}
```

With edit category, you see the same route model binding we discussed earlier in the previous project. And by default, that route model binding, if you don't specify the slug, it's by `$id` field, by primary key. So, if we go to categories and click edit, the parameter is `/1/edit`, which is automatically parsed by Laravel controller with route model binding. And also, you see `compact()` here, this is a PHP function to avoid key and value pairs if they are repeating. It's just kind of a shorter way to do the same array. And then, other Eloquent model operations is `Category::update()` and `Category::delete()`, which basically means exactly what the name says, update or delete the record in the database.

So, that's basically all you need to know to create such CRUD-like projects with Laravel. So, choose the starter kit, Livewire is the quickest to start with if you don't want JavaScript, and then inside, you create routes, controllers, resource controllers in this case, the same blade views with Tailwind, the same Eloquent models for operations with the database, and form request for validations. And as you saw throughout all this course, you can ask AI agent to generate a lot of those things, at least the first version. So, for all of those three demo projects, I will not only put them on GitHub, but also in that repository, I will put the original prompts in markdown. So, you may understand the origins better, where do those things come from, and how they were prompted. So, yeah, this is where I want to end this course, because I think you have enough of the overview of the concept understanding about Laravel front-end mentals, and then you may want to dive deeper into separate topics of how Laravel works with APIs, for example, what are other starter kits, and how Laravel works with React, Vue, or Livewire, how automated testing works, and a lot of details. We have the courses about that on Laravel Daily website, so browse around and choose which projects you want to dive deeper into. But for now, that's it for this time, and see you guys in other videos.

---
