# Blade, Routing, Slugs, Dates, and Mail Previews

## Advanced Blade `@foreach` Loop Techniques and `@each` Directive

Hello, guys! Today, I want to talk to you about the good old `@foreach` loop in Blade—this one—and I see quite a lot of people don't know some tricks what you can do inside of it. So, I will show you how to check what is the number of item, I will show you how to stop the `@foreach` loop on some condition, and also I will show you how this block can be replaced with one line, and it won't be `@include`. Let's go!

So first, what do we have here? If there is at least one product, then we show the table row for the product; otherwise, we show "no products found". And it looks like this. It is one of my components in the Livewire Kit project, but you don't have to know anything about Livewire; it's just simple Blade just inside of Livewire.

And now let's say we want to emphasize some line. So, let me say the first line. There is a variable for that: `$loop->first`.

```blade
@foreach ($products as $product)
    <tr class="{{ $loop->first ? 'bg-info' : '' }}">
        <td>{{ $product->name }}</td>
        <td>{{ $product->price }}</td>
    </tr>
@endforeach
```

And `@if` class, for example, `bg-info`. And let's refresh. As you can see, the first line is emphasized.

So inside of every `@foreach` Blade directive in Laravel, there is a variable called `$loop` with a lot of properties inside of it: `$loop->first`, `$loop->last`, `$loop->odd`, `$loop->even` like this. Also, probably more practical is the number, so `iteration`. If `iteration` is `2`, then it's the second line. If `iteration` is `4`, then it's the fourth line. Or, if you prefer to count from zero, there's `index`, so `index` `4` will be row number 5 because it counts from 0.

It's all written in the Blade documentation, so let's take a look. There's a whole section, "The Loop Variable". I will link that in the description of this video. So, all those examples: `first`, `last`, a few more properties like `remaining`, `count`, `depth`, but they are more rarely used. So generally, whenever you have `@foreach`, you have `$loop` inside of it automatically.

Also, you can stop the `@foreach` on some condition. So if, for example, `$product->price` is bigger than, let's say, `100`:

```blade
@foreach ($products as $product)
    @if ($product->price > 100)
        @break
    @endif

    <tr>
        <td>{{ $product->name }}</td>
        <td>{{ $product->price }}</td>
    </tr>
@endforeach
```

And `@if` and you can do `@break` like this. We refresh our page, and it stops when the price is 1000.

Next, let's shorten that `@foreach` with `@if`. First, instead of checking if there is a product, there is a separate command called `@forelse`. So instead of `@foreach`, we're changing that to `@forelse`, and then `@endforelse` like this. And then this part becomes inside of `@forelse`, called `@empty`:

```blade
@forelse ($products as $product)
    <tr>
        <td>{{ $product->name }}</td>
        <td>{{ $product->price }}</td>
    </tr>
@empty
    <tr>
        <td colspan="2">No products found</td>
    </tr>
@endforelse
```

Cut, paste here, and then we don't need that `@if`, we don't need that `@if`. Let's reformat, and it looks like this. So it's the same `@if` `@foreach`, just a bit shorter, a few lines. And if we refresh the page, of course, we have products, but if we have any search, something, there's no products found. That's a Livewire thing performing the search, but if there is no product, it's calling the `@empty` Blade.

Next, let me shorten it down and include this and this as separate Blades. Temporarily, we will make it even shorter with one command. So instead of the row, we do `@include`, and I've prepared that already. And view is `livewire.bootstrap.product`, so one single product looks like this. And we include that as `livewire.bootstrap`:

```blade
@forelse ($products as $product)
    @include ('livewire.bootstrap.product', ['product' => $product])
@empty
    @include ('livewire.bootstrap.no-products')
@endforelse
```

PhpStorm has some autocomplete for that `product`, and with a parameter of `'product' => $product` from here. So this variable is passed into `@include`, and we don't need that actually. Let's leave it, and let's see if we have two lines. So let me remove that, and we have two lines: `@foreach` and... if we delete that, we have only one `@include`. Okay, refresh. Good!

Now, this can be replaced by another `@include`, which is `no-products`. I've prepared that already, so let's copy this line, paste here, and `no-products`. And we don't have any parameters there, just `no-products`, and we remove this one. So again, search by non-existing thing: "no products found", still working.

And now, I told you it will be one line without `@include`. So there is a separate command called `@each`:

```blade
@each ('livewire.bootstrap.product', $products, 'product', 'livewire.bootstrap.no-products')
```

`@each` Blade file name, iterating `$products` with a variable name inside of that will be `'product'`, and another parameter what view to show if there are no products, so empty, and the view is this one like this. Let's close the sidebar so it would be visible.

So instead of `@foreach` or `@forelse`, we have `@each` with these parameters. Let me refresh, and we should have two lines, as you can see. That is done by `@each`—five records—and that is done by our old code. So we delete that `@forelse` and `@include`, we have `@each`, we refresh, and we have the same result: "no products found". If there's something existing, then it shows only the Barbie. Again, that search is performed by Livewire, but you don't need to know about that. What you need to know is there's one product, and it's launching this `product` for that.

If you want to have more lessons on Laravel or similar topics, subscribe to the channel! And you can support the channel financially by doing one of two things: use our Laravel QuickAdminPanel generator, or enroll in one of my courses at laraveldaily.teachable.com, or subscribe to the membership of that courses for the whole year, because I have a lot of courses coming. The next one is on Jetstream, and a lot more to come in 2021. See you guys in other videos!

---

---

## Making Links Active: URL and Route Name Detection Techniques

Hello guys, in this short video I want to revisit kind of a classical old topic of Laravel or any web development but from different angles. So we will talk about how to make the link active, so we will talk about URLs, routing, requests, Blade components, and Blade `@class` directive with various examples. Let's go step by step.

The first most simple example: you have a list with link and you need to add a CSS class by URL. And this is the code in the Blade: you have a link to the route and then you check the URL with asterisk `*`.

```blade
<a
    href="{{ route('tasks.index') }}"
    @class ([
       'px-3 py-2 text-sm font-medium rounded-md',
       'bg-gray-900 text-white' => request()->is('tasks*'),
       'text-gray-300 hover:bg-gray-700 hover:text-white' => ! request()->is('tasks*'),
   ])
>
    Tasks
</a>
```

And there are three tips, three lessons for you here. First, `request()->is()` checks for URL which returns `true` or `false`. So tasks could be also without asterisk. If we refresh, it still is active, but on the dashboard it's not active, so that works. Then tip number two is asterisk `*`, which means that whatever happens after `tasks`, for example you have a `create` form which I haven't implemented in this project, but the link is still active because this is a wildcard asterisk `*`. And then the third thing is `@class` Blade directive. Did you know about that? So `@class` allows you to add set of classes, especially useful when using Tailwind with a lot of CSS classes. So these classes, this set, will be executed anyway and then another set of key-value pair, this will be added only if this condition is `true`. In other words, this is the default CSS, this is additional CSS for active links.

Example number two, almost identical, also `tasks.index`, also `@class` Blade directive, but the check of condition is `request()->routeIs()`. And this is if you want to check the route name. So for example in my case I have a controller with `tasks.index` as a name:

```php
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
```

And then that link will be active on `tasks.*` whatever in the route name. For example if I rename that to `task.index` and then if we rename that to `task.index` with links, as you can see the link checking the URL is active, but the link checking the route name isn't active anymore. So `request()->is()` is `true`, `request()->routeIs()` isn't `true` anymore. And personally I prefer working with route names instead of URLs because URLs may change in the future, this is more realistic than changing route names.

Now let's go one level deeper and talk about the second level menu. For example, that would be tasks and then submenu here or dropdown menu or something like this: tasks active, inactive, or all by default. How do you make these active or inactive? Here's the code. As you saw already, there's `tasks/{status}` parameter in the routes:

```php
Route::get('/tasks/{status?}', [TaskController::class, 'index'])->name('tasks.index');
```

And then in the index of that task we have this: so active and inactive are passed as parameter and then we check by `request('status')` or actually you can pass that from the controller or globally that `request('status')` corresponds to `inactive` here.

```blade
<a
    href="{{ route('tasks.index', ['status' => 'inactive']) }}"
    @class ([
       'px-3 py-2 text-sm font-medium rounded-md',
       'bg-gray-900 text-white' => request('status') === 'inactive',
   ])
>
    Inactive Tasks
</a>
```

And again we're using the same `@class` Blade directive just with different condition. And also at the bottom for all, we're using `@class` but with a more complex conditions. You can combine `request()->routeIs('tasks.index')` and `$status` is empty. So in that case if you click all or if you click just tasks, it doesn't contain the `$status` as a parameter and this condition becomes `true`.

Finally, let me show you how to use that in Blade components. And this is example from Laravel Breeze, which is actually the foundation of this project, and it has Blade component inside called `nav-link` navigation link, and one of the property of that component is `active`.

```blade
<x-nav-link :href="route('tasks.index')" :active="request()->routeIs('tasks.*')">{{ __('Tasks') }}</x-nav-link>
```

So here's how you do it for repeated links, which probably is the primary use case for Blade components: so you provide the value boolean `true` or `false` into a property called `active`. Sorry for my voice, third video in a row for today, I feel it's a bit shaky. Anyway, the component itself is in the `resources/views/components/nav-link.blade.php` here and it looks like this: accepts the property `active` and then depending on the `active` `true` or `false`, it fills in the classes with various sets of Tailwind CSS classes, and then it merges the classes with whatever you pass as a `class` on top of `x-nav-link` calling here.

```blade
@props (['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-indigo-400 text-sm font-medium leading-5 text-gray-900 focus:outline-none focus:border-indigo-700 transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-gray-500 hover:text-gray-700 hover:border-gray-300 focus:outline-none focus:text-gray-700 focus:border-gray-300 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
```

So you could pass a class here, for example `mt-4` or whatever, and we refresh and we have the margin here. So you have classes from Blade file merged with Blade component. So yeah, these are various ways how to make the current link active with Tailwind, Blade, and components. Did I miss anything? Then comment below, or if you have any related questions to requests or whatever topic that I covered in this video, also use the comment section below. Subscribe to the channel to get more videos like this one and see you guys in other videos!

---

---

## Generating SEO-Friendly Slugs in Laravel

Hello guys, today we will talk about friendly URLs for SEO and a part of it called slug. So if you have a blog post for example and if you want to enter "best title of my blog", so slug will be generated automatically and would look friendly both to the visitors of your website and for Google as search engine. So how to achieve that? So this example is a part of bigger demo project, but I want to focus in this video on this particular part.

So how does it work in the code? First we open our Blade file `create.blade.php`, and I'll have two inputs for `title` and for the `slug`. Nothing too difficult here, some more error management logic, translations, but more or less it's HTML, so two fields here. And in the database we also have two fields: `title` and `slug`.

```blade
<form action="{{ route('admin.posts.store') }}" method="POST">
    @csrf
    <div>
        <label for="title">Title</label>
        <input type="text" name="title" id="title" value="{{ old('title') }}" />
    </div>

    <div>
        <label for="slug">Slug</label>
        <input type="text" name="slug" id="slug" value="{{ old('slug') }}" />
    </div>

    <button type="submit">Save</button>
</form>
```

Now how to generate that slug from the title? At the bottom of that Blade file there is a jQuery script. So on any change of the `title`, there is an API call for `check_slug` which returns the slug and fills it in. So let's see again how it works under the hood. I will open the developer console, so for example I change that, then as you can see there's API call which returns "best title of my blog ever" and it fills it in.

```javascript
$('#title').change(function() {
    $.get('{{ route('admin.posts.check_slug') }}',
        { title: $(this).val() },
        function(data) {
            $('#slug').val(data.slug);
        }
    );
});
```

Next point, what is inside of that route? We go to our routes `web.php`, and here's the line that we are interested in: POST `check_slug`. And it has a name, and by the way that name is different from this one because it has `admin` prefix, and `admin` is somewhere here prefix in a route group. So this is our name and `checkSlug` in `PostController`.

```php
<?php

use App\Http\Controllers\Admin\PostController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
    Route::post('posts/check_slug', [PostController::class, 'checkSlug'])->name('posts.check_slug');
});
```

We open our `PostController` and this is `checkSlug`. And what we're doing here is using a package if we click here, you can see the package `cviebrock/eloquent-sluggable` (`SlugService::createSlug`), and it does all the magic for us, so we don't need to actually query the slug, what is available, what is +1 or something, it's all done with a package.

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Cviebrock\EloquentSluggable\Services\SlugService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function checkSlug(Request $request): JsonResponse
    {
        $slug = SlugService::createSlug(Post::class, 'slug', $request->title);

        return response()->json(['slug' => $slug]);
    }
}
```

If we open `composer.json`, it is here inside of the `composer.json`. To tell that package how to generate the slug, all we need to do is in our model `Post.php` we need to use that `Sluggable` and use that as a trait, and then specify method called `sluggable()` that says that we need to generate field called `slug` from the source called `title`. So package would check automatically, query the database what slugs are available for the posts.

```php
<?php

namespace App\Models;

use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use Sluggable;

    protected $fillable = ['title', 'slug'];

    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'title'
            ]
        ];
    }
}
```

And final thing we need to do here, on saving the post here in `store()` method, we need to add this, so slug would be unique for all the `posts` table. But that's not all, that package also tries to avoid duplications. So if we copy that, so if we save that post and then try to add another post with the same title, see what happens: see `-1` at the end. So that package helps us to avoid same slugs even if the title is the same. In my case I allow to edit the slug however you want, but you can make it read-only for example. And if we do duplicate the same slug, then Laravel validation comes in: "The slug has already been taken." So this comes from Form Request class:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:posts,slug'],
        ];
    }
}
```

So this is probably the most simple way how you can take care of the slugs and then form your front-end URLs like `/posts/{slug}`. If you are interested in more tips like this one, I've picked a special video for you about translating your Eloquent models, so making your fields multi-language for the same blog for example, so the link will be in the corner, so check that out! And also subscribe to the channel, hit the bell button to be notified of new videos, and see you guys in other videos!

---

## Date Formatting with Eloquent Accessors and Mutators

Hello guys, today I want to give you a short lesson about date picker and date formatting formats of the date in Laravel. So example is a birthdate field, for example in your register form or whatever, and in the database you need that to be year, month, day, right? Because it's MySQL, that's the format of the date in database. But visually you need to use, for example, some other date format. It depends on the country, on the region, and for date picker, for example, it's this format: so month, day, year like this. And this is actually a default format of jQuery UI Datepicker. So if you don't specify an option for date format, it actually is month, day, year by default.

And let's say you want it this way: so for your users, for your visitors on the web, that should be the format, and in the database it should still stay year, month, day. So we will use Eloquent accessors and mutators to change the value before saving the database and every time it gets from the database.

So first things first: in the database migration, I added a `date` field, simple `date` field:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('birthdate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('birthdate');
        });
    }
};
```

Then in the `register` Blade, which is from Laravel UI by the way, Laravel UI package based on Bootstrap and jQuery, so we added a field `birthdate` with `datepicker` class:

```blade
<div class="form-group row">
    <label for="birthdate" class="col-md-4 col-form-label text-md-right">Birthdate</label>
    <div class="col-md-6">
        <input id="birthdate" type="text" class="form-control datepicker" name="birthdate" value="{{ old('birthdate') }}" />
    </div>
</div>
```

And then in the main `app` Blade at the bottom, I just copied and paste jQuery Datepicker without any options:

```blade
<script>
    $(function () {
        $('.datepicker').datepicker();
    });
</script>
```

So by default it is month, day, year. So we need to transform that from one date format to another date format, and you can do that in controller, wherever you're saving that form. In my case, it would be `RegisterController`. So for example, here in `RegisterController`, `$birthdate` could be `Carbon::createFromFormat()` and then make another format.

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    use RegistersUsers;

    protected function create(array $data)
    {
        $birthdate = Carbon::createFromFormat('m/d/Y', $data['birthdate'])->format('Y-m-d');

        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'birthdate' => $birthdate,
        ]);
    }
}
```

But what if that date is also managed from the other form and you may forget to do the same transformation there? So the most stable and logical solution would be Eloquent models. So we go to Eloquent model of `User`, we add the fillable `birthdate`, and we have `setBirthdateAttribute`. So whenever a new record is being saved or in fact updated, whenever it is changed in the database, it will assign `birthdate` value to `Carbon::createFromFormat()`, this. So this value will come from the form, and then format it to the one that you need.

```php
<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'birthdate',
    ];

    public function setBirthdateAttribute($value): void
    {
        $this->attributes['birthdate'] = Carbon::createFromFormat('m/d/Y', $value)->format('Y-m-d');
    }
}
```

So if we save that, I will show you Fake Filler Chrome extension, and then we pass the date and we're logged in and refresh the database. As you can see, the `birthdate` is formatted correctly.

Now what if you want to show that `birthdate` somewhere or make that editable, so already existing, and you need to pass that to the page, but format it with the visual date format with month, day, year? So we need to do the reverse operation. And I have a special page for that: profile. So in the profile Blade, I have a special profile Blade. It's almost the same as registration, also `birthdate`, also `datepicker`, and the value of that is `auth()->user()->birthdate`. So in the Blade, I don't do any transformations. Instead, I do that in the model as well.

So in the model below, `getBirthdateAttribute`. So `setBirthdateAttribute` is for setting the value into the database, and that `birthdate` should be camelCase—our real value is snake_case in this case, it should be upper case letter for each of the parts of the variable, so `setBirthdateAttribute`—and then `getBirthdateAttribute` gets the value from the database from this format, and then formats it to another format.

```php
<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'birthdate',
    ];

    public function setBirthdateAttribute($value): void
    {
        $this->attributes['birthdate'] = Carbon::createFromFormat('m/d/Y', $value)->format('Y-m-d');
    }

    public function getBirthdateAttribute($value): ?string
    {
        return $value ? Carbon::createFromFormat('Y-m-d', $value)->format('m/d/Y') : null;
    }
}
```

If you want that format to be changeable, possibly this could be somewhere in the config file to avoid this duplication, especially if you use that on more fields than this one, but for this simple example it's okay. And then I don't need to change anything in Blade, that's the beauty of the solution! I can change that date to whatever I want, I save, it's saved successfully, and in the database everything is still good.

And I will link to the official Laravel documentation on accessors and mutators in the description of this video. And if you want to have more videos like this one, subscribe to the channel and tell your friends to subscribe. And by the way, I have a special course on Eloquent. It's quite an old one, but like 95% of that is still relevant: Eloquent: Expert Level. It's one of my most popular ones on Teachable platform. I have 12 courses, so this is I think number two in popularity and in revenue for me, so you can check that out. I will link that as well in the description below, and see you guys in other videos!

---

## Previewing Mailables and Notifications in Browser

Hello guys. When working with emails in Laravel, did you know that you can preview the emails quickly without actually sending the emails or without external packages? Just show them in the browser whether it's mailable or email notification. This is an example and this is based on a tweet I shared a while ago which became pretty popular. So I decided to expand this example in this video and show you the mailable and the notification and how to set it up.

And this is the code roughly similar to the tweet. So if environment is local, so you shouldn't of course show that on production, you have the URLs, you can make it dynamic with variables. So in this case we create a fake `Order` and then we return the mailable class with parameter of that `$order`.

```php
<?php

use App\Mail\OrderShipped;
use App\Models\Order;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;

Route::get('/preview-mail', function () {
    if (App::environment('local')) {
        $order = Order::factory()->make();

        return new OrderShipped($order);
    }

    abort(404);
});
```

And in that mailable we accept that `$order` with constructor property promotion from PHP 8, and then the mailable syntax, relatively new syntax from Laravel 10 from what I remember, with `envelope()` and `content()`, and the content is just regular Blade `order-shipped`.

```php
<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderShipped extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Order Shipped',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.shipped',
        );
    }
}
```

So, regular Blade with HTML with all the email content in HTML containing all the order data as well. So, it's not a fake preview, not a static preview. It's a real email with real order as a parameter just called directly from route GET. And if you return mailable, it will be rendered as HTML in your browser.

In a similar fashion, you can do the same thing with notifications. So, same example, `Order` and `User`. And you may want to send the notification to a specific user. So this line would actually send the notification. So we will comment that out. But to return that notification into the browser, you just call notification `toMail()` and provide the `$user` because it may contain some data for rendering.

```php
<?php

use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderProcessed;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;

Route::get('/preview-notification', function () {
    if (App::environment('local')) {
        $user = User::factory()->make();
        $order = Order::factory()->make();

        $notification = new OrderProcessed($order);

        // $user->notify($notification);

        return $notification->toMail($user);
    }

    abort(404);
});
```

And this is the result. In the browser `/preview-notification` URL, the default template of Laravel notifications email design. So if we take a look inside of that notification class which may be configured via email but also via some other drivers on top, and with email we just construct the email with this common syntax. Let me close the sidebar. So subject, line, line, line, line, action.

```php
<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderProcessed extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Order Processed')
            ->line('Your order #' . $this->order->id . ' has been processed.')
            ->action('View Order', url('/orders/' . $this->order->id))
            ->line('Thank you for using our application!');
    }
}
```

So nothing really too fancy here. But again if you return the notification like this, notification `toMail()`, then it will be previewed in the browser with the result HTML. So you may take a look at the design with the actual data inside.

That's it for the demo. What do you think about this local preview of emails? Do you use those or do you use some external tools like Mailtrap or whatever to test your emails? Let's share our experience in the comments below.

And also I want to remind you I send a weekly newsletter about Laravel news and links on Laravel Daily. You can click newsletter on top to subscribe and to see past issues and read them. So for example, the latest one at the moment at the time of shooting this video is this. So links to my YouTube channel, videos from the community, all the news and others. So to get to that list of links every Thursday for free, just subscribe to the free newsletter. No membership required. It's available to everyone and the link will be in the description below. That's it for this time and see you guys in other videos!
