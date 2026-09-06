# Spatie Packages for Laravel

## Spatie Laravel Query Builder – Advanced Filtering and Sorting

Hello guys, today I will show you a well-known package, Spatie Laravel Query Builder, in action in a real project with a simple data table, but without any JavaScript or Filament or anything like that. This will be powered by Spatie Query Builder with filters, sorting, and pagination at the bottom. This package handles all of that elegantly, and in the code of the controller, you would have something like this `QueryBuilder` and then a lot of functions from that package.

The backstory for that video is I received this email asking me how to use Spatie Query Builder and is it a good fit for cases like these, and I thought to answer that email with this video so it would be valuable for more people in my audience. And I thought this is kind of a typical scenario, typical question these days of whether this or that package is suitable for the needs of a specific project or customer. So I think I will do more such videos of packages in action, and if you want to suggest some specific package for that, shoot in the comments below.

So now let's dive into the code and first the demo of that project. So there's a data table and you can choose, for example, status of post. There's a filter. So when you submit, there may be some issues by the way with fake images not being pulled in. I didn't bother to make them work. It's not the point of this video. So we're back here, filter, and as you can see the URL is changing. Then you can sort by author and then those filters still stay active. And finally you can make pagination work. So page number two, and as you can see, both filters are still active and we are on page two of that filtered data. And on top we can add search here, for example, add filter, and then we have search in action as well. And then again we can sort by something like category, for example, and go to page two, which will bring us all those filters combined with search and page number two.

Now how does it look in the code? And by the way, I will put the repository on GitHub for free without any membership. The link to GitHub will be in the description below.

Now in the `PostController`, which is just `index()`, nothing really fancy here in the routes. So in the routes we have just `Route::get()`, nothing here, and instead of an Eloquent query to the database, all that controller does is just this post with `QueryBuilder` of Spatie.

The package is of course installed under the hood; it's just `composer require`. If you take a look at the installation on GitHub, it's just `composer require spatie/laravel-query-builder`. Of course, there's much more in the docs and you can read that, and I will link that in the description below. But basically, not much to configure in terms of the package. You just call `QueryBuilder`, specify the Eloquent model, and then chain method after method with parameters.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Illuminate\Contracts\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        $posts = QueryBuilder::for(Post::class)
            ->allowedFilters([
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($query) use ($value) {
                        $query->where('title', 'like', "%{$value}%")
                            ->orWhere('content', 'like', "%{$value}%")
                            ->orWhereHas('author', function ($query) use ($value) {
                                $query->where('name', 'like', "%{$value}%");
                            });
                    });
                }),
                AllowedFilter::exact('status_id'),
                AllowedFilter::exact('category_id'),
                AllowedFilter::exact('user_id'),
                AllowedFilter::scope('featured'),
            ])
            ->allowedSorts(['title', 'category_id', 'created_at'])
            ->defaultSort('-created_at')
            ->allowedIncludes(['author', 'category'])
            ->with(['author', 'category'])
            ->paginate(10)
            ->appends(request()->query());

        return view('posts.index', compact('posts'));
    }
}
```

So `allowedFilters()` would take care of the logic based on the URL parameters. As you can see in the `GET` request: `filter[search]=add`, then `filter[status_id]=2`, and then `sort=category_id`, and then also we have `page=2`. So `AllowedFilter` means that if you put any `GET` parameter with this name, it will apply this `where` logic. So this is a custom callback function for the logic to search for title, content, and author name. But then also there's filter for exact value for status, category, or user. And then also a few custom callbacks for published before and after, and also there's scope.

So on the top of the table, in addition to all those filters, we have these buttons. For example, featured only would add a filter with `featured=1` on top which would activate the scope from that Eloquent model which is called `published`. In the `Post` model, we have `scopeFeatured()`, which would by default include that `where` statement from the scope.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
```

Also there's the list of `allowedSorts()` in addition to filters. And if there's nothing to sort by, there's `defaultSort()`. Also you can use `with()` like an Eloquent query to avoid the N+1 query problem. So that `with()` and `paginate()` basically take care of the Eloquent part of N+1 query and pagination, and also `appends(request()->query())` makes sure that the pagination stays and all the parameter list stays from the previous filter. Also the method `allowedIncludes()` includes the same relationship as a `with()` statement. Here's the quote from the documentation: "Include relations based on request." So for example, include author or category.

And then also in the same `index()`, we get the data for those dropdowns.

And then on the Blade side, basically all you need to do in the form is just `method="GET"` to the same URL. So in this case, there's not even an `action` specified. It's just `method="GET"`, and then the Spatie package would take care of all the filters and parameters, and then you add all the inputs and selects. In this case we have some Blade components here, but it's actually `<input type="text">`, and the important part here is `filter[...]` and then you specify the array keys. So there's `filter[search]`, and then in another Blade component, `filterSelect` has `filter` and then a dynamic name because there are multiple selects on the same page. So that's the point of Blade components, the reusability. So `name="filter[category_id]"` is here and `name="filter[status_id]"` is here, and that's basically it. Button `type="submit"` and you go with the Spatie package.

Also there are quick filters, which is an interesting Laravel function, not sure if you're aware: `request()->fullUrlWithQuery()`. It adds a filter—this parameter—to the current full URL including all the current parameters of the `GET` request.

```blade
<a href="{{ request()->fullUrlWithQuery(['filter[featured]' => 1]) }}">
    Featured Only
</a>
```

Then for sorting in the table headers, we have `<th>` with a sortable header as another Blade component which is basically just a link, and then dynamically we decide what should be the next sort. So change ascending to descending, add the fields and stuff like that. So it's a dynamic logic inside of the same Blade component, and also showing the icon based on whether that column is active in sort and whether it's ascending or descending.

And at the end of the table, regular Laravel pagination, nothing really fancy here. If we have pages, we show them with `$posts->links()`:

```blade
{{ $posts->links() }}
```

So yeah, that's the demo with the code, and now let's try to run through the initial questions and tick the checkboxes as answers:

* **What package can do search functionality?** You saw that in the input search.
* **Filtering?** Dropdown filters, also saw that. Date ranges are also available. They are not implemented here on the front end, but they are in the `AllowedFilter` with callbacks.
* **Sorting?** You saw that sorting works with indicators. Of course, part of that job is not the Spatie package. The front end, the Blade, the icons, and the visuals are your custom work.
* **And then also proper pagination links?** Also check out.

Next question:

* **Standard `paginate()` method for Blade use works? Will pagination links automatically preserve filter?** Yes.
* **Any limitations for web instead of API?** No. The package works for both cases.

And the final overarching question is: **Can I use just that package or need to add raw query builder on top?**

As you saw, and I will show that again, this is the only query. There's no Eloquent or raw query or query builder inside except for of course those Eloquent conditions, but you don't directly call Eloquent or raw query or query builder. You just call the `QueryBuilder` from the package, from Spatie Query Builder.

So yeah, this is the demonstration of that package. Again, the link to the repository of the project and that package will be in the description below. And if you want other packages to be reviewed or if you want to discover new packages, there's a free page on our Laravel Daily site in the resources: "Best Laravel Packages", currently more than 200 packages categorized with links to their GitHub. And if you want me to review one of them in depth, then again, comment below.

That's it for this time, and see you guys in other videos!

---

## Filtering Many-to-Many Relationships with Child Locations – Custom vs. Spatie Query Builder

Hello guys, a few months ago I've noticed this tweet and finally I got the time to reply to it publicly. This is not a tweet addressed to me, that was a reply to Code with Derry, but I will help Derry to answer that. So this is the situation described by Robert. For example, if you have such database schema, how to filter things? For example, you have items with two many-to-many relationships, categories and locations, and also locations have `parent_id` relationship to itself, because there may be a location, for example, city, and branches in that city. So how to filter the items in location X including child locations, and have categories? I will show you two examples of that. I asked my colleague Nerijus to recreate that as a demo project with or without that Spatie package of Laravel Query Builder. Let me show you the result.

In the database, we have something like this: items, some of them visible `1` or `0`, then `item_location` with many-to-many, and each item has one location in my case. Also `category_item`, another pivot table with other categories. This is the API request with Postman. For example, you get the items with location ID. So if I get items by location ID, as you can see, it's returned with location ID 11. If I put 12 in here, probably nothing will be found because it is filtering only the visible items, and the next visible item from what I remember is in location 14. So this is filtering by location.

Similarly, we can filter by categories, comma-separated, and this is the syntax without any Laravel package. So I can filter like this, and then I have items with category 11, category 14, for example. In the code, we have this:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $items = Item::query()
            ->visible()
            ->when($request->filled('location'), function ($query) use ($request) {
                $query->whereRelation('locations', 'locations.id', $request->integer('location'));
            })
            ->when($request->filled('categories'), function ($query) use ($request) {
                $categories = explode(',', $request->string('categories'));
                
                $query->whereHas('categories', function ($query) use ($categories) {
                    $query->whereIn('categories.id', $categories);
                });
            })
            ->get();

        return response()->json($items);
    }
}
```

So we'll get the items, we start with the `query()`, and why is it beneficial to add that `query()`? I have a separate video on that, it's mostly for convenience. I will link that video in the description below. Then we have `visible()`, and `visible()` is a scope on Eloquent model `Item`. We have `scopeVisible()`, it's just to have a shorter, more readable code. So we could have also `where` statement in here as well, nothing really fancy.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }
}
```

And then two `when()` statements, one functions: so when we have location, then we filter by location with `whereRelation()`, which is a relatively new Laravel feature from what I remembered, it was Laravel 9 point something, 9.12 maybe. Also have a separate video on that one, I will also link that in the description below. So we'll filter by locations like this. If we have categories, we also filter the same way, just exploding the categories by comma and then doing `whereIn()`. So this is how you would do that, one of the ways how to do that without any package.

Another way is to have Spatie Laravel Query Builder. So let's take a look at that option. For those of you who don't know, Spatie Laravel Query Builder is a well-known package to filter data from the request. It allows you to filter whatever with whatever values that you provide as rules, so for example, `allowedFilters()` by name, then `allowedIncludes()` by post, and `allowedSorts()`, for example. So in our case, we can implement something like this:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $items = QueryBuilder::for(Item::class)
            ->with(['locations', 'categories'])
            ->allowedFilters([
                AllowedFilter::exact('location', 'locations.id'),
                AllowedFilter::exact('categories', 'categories.id'),
                AllowedFilter::scope('visible'),
            ])
            ->get();

        return response()->json($items);
    }
}
```

So we have `QueryBuilder` for `Item` class. This is the syntax according to that package. We load that with `locations` and `categories` as eager loading, and then we allow two filters: by location and by categories. The exact syntax means that it should be integers and not strings, to avoid things like location 1 matching location 1, 11, and 111. So we need `exact` here. Also we use the same scope `visible`, so that package allows you to also add your own scopes.

The result is the same, just the syntax of calling that package is a bit different. So instead of just `categories`, we need to use the `filter` variable, and then in that `filter` we add whatever we want. So this would be the example: `filter[categories]` as array. You launch that one, and you have the results with category 11, category 14, and nothing else. So items with category 12, 13, and 15 are probably invisible.

So this is how you would do the same thing with the package, a bit shorter code if you compare those two, but it's a personal preference whether to use that package or not.

Also one more thing, I'm leaving that for you to experiment: the question of `parent_id` in locations. So for example, if you filter by location with ID 11, how to also filter the other locations? So what I would do in this case is not making these queries more complex or adding some subqueries or subselects. I will just do it here: when we have categories, I would filter all the children of those categories or of those locations in fact, and would populate the array of all the IDs of all possible locations including parents and children, and then pass those as parameters in here or in here. You could experiment with that if you want in your free time.

So yeah, this is a short video answering the question by Robert. Of course, much later than the original tweet was posted, it was in my backlog of topics for a long time. I actually have a huge list of topics to shoot videos about, so this was one of the older ones. And if you want to get daily videos like this one about Eloquent performance and other stuff, of course, subscribe to the channel, and see you guys in other videos!

---

## Managing Global Settings with Spatie Valuestore

Hello guys, today let's talk about global settings of your Laravel projects, something like this: for example, you have global pagination number and global title of your project, how to make them editable in an easy way? I will show you one package for that. In fact, that package is not specifically for that. So when I try to make a research about global settings or settings in Laravel in general, there are a few packages about settings, but in this case, it's a bit more global, but really useful for such case. It's called Spatie ValueStore.

This is the package on GitHub: it easily stores some key-value values without any structure, without any database. It would be stored as JSON, and that's the main benefit of this package. You don't need to come up with any structure, you just save the value and get the value where you need it.

For example, in my demo project, there's a file called `config/settings.json`. I've just put it here. It's your personal preference where to put those settings, but it's a file on your file system, JSON with a few values.

And then I've created such controller where you can edit both of them. For example, let's put `..` in here and paginate by `5` for example, we save, and then that JSON is refreshed with the new values. So again, no database, no structure, it's just the values.

In that `SettingsController`, in the `index()` method for the form, we get the values from `ValueStore::make()` from whatever file you provide, in my case it's `config/settings.json`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Valuestore\Valuestore;

class SettingsController extends Controller
{
    public function index()
    {
        $valueStore = Valuestore::make(config_path('settings.json'));
        $settings = $valueStore->all();

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $valueStore = Valuestore::make(config_path('settings.json'));

        foreach ($request->except('_token') as $key => $value) {
            $valueStore->put($key, $value);
        }

        return redirect()->back();
    }
}
```

Then in the Blade of that, we do `foreach` of the values with `$key` and `$value` as `name`, and also `$valueStore->all()` is how you get the values, all of the values:

```blade
<form method="POST" action="{{ route('settings.update') }}">
    @csrf
    @foreach($settings as $key => $value)
        <div>
            <label for="{{ $key }}">{{ ucfirst($key) }}</label>
            <input type="text" name="{{ $key }}" id="{{ $key }}" value="{{ $value }}">
        </div>
    @endforeach
    <button type="submit">Save</button>
</form>
```

And then when submitting that form, this is what happens: again, we create the `Valuestore` object and then do `foreach` of the values `$valueStore->put()`, which would override those old values.

And then how do we get those values? How do we show them? For example, in another menu item called Users, it gets the users paginated by `5`, but if I change in settings `6` for example, Users is paginated by `6` now.

How does it work in the `UserController`? We just get the value from that `Valuestore` again, `Valuestore::make()` and then `get()` specific value that you need, and of course you can provide fallback value if you wish:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Spatie\Valuestore\Valuestore;

class UserController extends Controller
{
    public function index()
    {
        $valueStore = Valuestore::make(config_path('settings.json'));
        $paginationCount = $valueStore->get('pagination_count', 10);

        $users = User::paginate($paginationCount);

        return view('users.index', compact('users'));
    }
}
```

Or for example, for `config/app.php` as the main title of the page, there's something like this: in the config, you don't have `use`, so you need to provide the full path. So `Valuestore::make()` again and `get()` the title to be present in the meta title for example, or wherever:

```php
<?php

use Spatie\Valuestore\Valuestore;

return [
    'name' => Valuestore::make(config_path('settings.json'))->get('app_name', 'Laravel'),
];
```

So this is just a quick demo. See if you have some global settings which you want to change easily by admin or by someone else, Spatie `Valuestore` is pretty good candidate for that.

Do you know any other alternatives? What have you used for such global settings? Share in the comments below!

If you want to find more useful packages, I have a separate page on my Laravel Daily packages, currently 169 useful packages. And in general, I encourage you to subscribe to Laravel Daily membership, because I keep putting new courses like course for Pennant recently, or for Vue.js or Livewire, and also there are premium tutorials with a lot more things coming. So subscribe for monthly or yearly membership to get all of that in the future, and see you guys in other videos!

---

## Activity Logging with Spatie Laravel Activitylog – Active vs Automatic

Hello guys, in this video I will show you two main ways how to log activity with a well-known package Spatie Laravel Activitylog. The package is really popular and it seems to be very easy to use. So `activity()` log and then you get the activities, but actually when you try to use it in real projects, you get a lot of questions. So what to log exactly? How? What methods are required? What are optional and what would affect viewing the logs later?

And this video is the answer to the comment I got recently after I reviewed Spatie Query Builder package with example video. Antoine asked for something like that for Spatie Laravel Activitylog. So there you go. This will be an example of t-shirt eshop where we log something like adding products to the cart, for example, when the color and the size is chosen, or log product details change when the admin change them, like product description or something like that. As a result, in the database, we will have `activity_log` table, something like this, and I will explain various details and a lot of things like "did you know" along the way.

But actually, this video will be an excerpt from a longer video I've put on Laravel Daily .com as premium video. So this is my idea for now. Whenever I go deeper dive into some Laravel package or concept, I'll probably put it for premium members on Laravel Daily, if it's 30 minutes or longer or something like that. So in this case, I went 26 minutes and realized that it took me almost a week to prepare everything as I wanted. So I cannot publish it all for free on YouTube.

So in this video, I will show you two ways to log things in Activitylog. So this was exactly the question by Antoine: where to place the logging, is there best practice, and what to do with causer and custom messages? So that will be in the video, but in the premium full version, you will get the link to the repository. Also, I will show you the logging of events not related to Eloquent models, like how to log login when someone logs in or registers—that can be also Activitylog. And also I'll show you three ways to view the activity logs. Here's an example on Laravel Breeze I've built myself, and then also I'll show you two packages to do similar things.

So now let me show you Activitylog in action. The first example of Activitylog I will show is pretty straightforward. While adding the product to the cart, we have `activity()`, which is just helper of the package, log the text, and then on top you may add additional data. In this case, this happens if the cart product is existing already. Otherwise, similar `activity()` log just with quantity one.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function store(Request $request, Product $product)
    {
        // Adding product to cart logic...

        activity()
            ->performedOn($product)
            ->causedBy(auth()->user())
            ->withProperties([
                'size' => $request->input('size_name'),
                'color' => $request->input('color_name'),
                'quantity' => 1,
            ])
            ->log('Product added to cart');

        return redirect()->back();
    }
}
```

On the website, it looks like this: we choose the color, we choose the size, we add a product to cart. And then if we look at the database, we have this new record in the `activity_log` table: `description`, `subject_type`, `subject_id`, and then the `properties` as JSON.

In here, I want to emphasize a few things. First, you may want to do that shorter. So for example, `performedOn()` has an alias of just `on()`. `causedBy()` can be shortened by just `by()`, or if you don't provide `causedBy()`, it will be automatically the logged-in user. So in this case, we don't even need to provide that. And also in the log text, you may use placeholders like `:subject.name` or `:causer.name` like this. So `:subject.name` in this case will be replaced with product name which comes from this `on()` method.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function update(Request $request, Product $product)
    {
        // Updating existing cart product quantity...

        activity()
            ->on($product)
            ->withProperties([
                'size' => $request->input('size_name'),
                'color' => $request->input('color_name'),
                'quantity' => $newQuantity,
            ])
            ->log('Product :subject.name quantity increased');

        return redirect()->back();
    }
}
```

So now if we try to add one more of the same item, which is black and S size, in the database we have this: product classic cotton t-shirt quantity increased, with `causer_id` successfully set, and in the `properties` JSON we have new quantity as updated value.

One more thing I want to emphasize here: in the JSON, you can see size small and color black in text, as well as product name here. So this is kind of a tip for the future. In `properties` JSON, you should probably save the text values that you will want to see when viewing the logs. We'll talk about that later in this video. Instead of just saving IDs of `size_id`, `color_id`, or `product_id`, you may do that both in addition to that. But generally, in most cases, log viewers would be much more efficient if you just view the text instead of searching for them and doing additional SQL queries for size IDs or something like that. So that's why in here for color and size we do save names already from the beginning instead of just `color_id` and `size_id`.

The first two examples of Activitylog was actively logging something. But there's the opposite kind of event listener way, is to log something automatically on Eloquent model. So for example, in the product admin panel, the admin changes some description. For example, let's add a dot, update product information. And then in the database in the `activity_log`, we have two new rows. I intentionally left both event model approach and active approach.

So if we take a look at `ProductController`, this is the thing that we already saw: `activity()` log with `properties`. So nothing really too fancy here. Updated fields are coming from `$request->validated()`, which is this line in the database. But also you may do something like this automatically from the model.

So in the `Product` model, you may add `LogsActivity` trait from the package, this one, and then you may define what to log and when to log. So `getActivitylogOptions()` you return `LogOptions::defaults()` and then chain multiple methods. You may not do that, but there are multiple ways how to customize what and when to log. So for example, `logOnly(['name', 'description', 'price', 'is_active'])`. So for example, if someone changes other fields, they would not go into log. And then `logOnlyDirty()` means that it will show in the properties only the field that was actually changed. So in here you see `description`, and you don't see unchanged columns like `name` or `price`.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Product extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'description', 'price', 'is_active'])
            ->logOnlyDirty()
            ->useLogDescription('updated');
    }
}
```

Also it automatically fills in the description which is `updated`, and event name is in the same value in this case, but you may customize it. So if we take a look at the documentation of logging model events, this is pretty big page with a lot of methods like `logOnly()`. If we scroll down, let's take a look at the features like `recordEvents()`. You may enable or disable the Eloquent events like `created`, `updated`, `deleted`, and others. You can customize the description like this from `updated` to something like this, which may be beneficial for the same reason I mentioned before. So the text of the log should be as is in the log viewer and shouldn't need any transformations along the way. So instead of just `updated`, the description should be more human-friendly, and you can customize it here.

Also there are methods like `dontLogIfAttributesChangedOnly()`, and probably the opposite one. There's `logOnly()`, and you can also specify username as relationship for example. So yeah, quite a few customizations, but the question is when you would use this way.

Personally, in my experience, I would do that pretty rarely, because automatic logging on the Eloquent model means that wherever that activity comes from, the result would be roughly the same and kind of automatic. But in many cases, I prefer to log the activity from different places, for example, in a different way. So what if product is updated by admin, or what if product is updated by I don't know, warehouse for example? Or what if product stock is decreased automatically by someone making a purchase? That's another case, but technically on Eloquent level, it's the same meaning of decreasing product stock. And also quite often, the information of updated record is not only that record, but also some context from specific request, controller, or something which is outside of the same Eloquent model.

And the final argument against this approach—I'm not totally against that, in some cases it may be okay—but the behavior is hidden. So if someone joins your team, for example, and wants to see what is happening, that activity would be logged not actively from controller, but someone would need to know that there's a trait on the model that logs the data. It's the same as Eloquent observers. Some people don't like Eloquent observers as pattern, and prefer events calling the events and then listen to events actively, because then future developers reading that controller for example would see that there's event happening or activity happening. So in a way, fewer surprises for the developers, but this can be also classified as personal preference.

So yeah, this is the end of free YouTube version of this video. The full 26-minute video is on Laravel Daily .com for premium members, where you will get the repository, a few more examples of logging, and how to view logs with your custom code or some packages. The link to that will be in the description below, and let me know what you think about this format of free and premium content. I'm trying to strike the balance between the two. So, let me know in the comments below what you think and what you think about generally Spatie Activitylog. Do you use it, and what are your questions or caveats from using that?

---

## Exploring 15 Lesser-Known Spatie Packages

Hello guys, in this video let me talk about Spatie packages. Everyone knows Spatie company in the Laravel community, right? But probably most of you know their most popular packages like `laravel-permission`, `laravel-medialibrary`, `laravel-backup`, `laravel-activitylog`, and so on.

But in this video, let's dive a bit deeper on their website. Did you know a random fact that they have more than 500 packages? Impressive number. And I have browsed their library on their website and picked 15 packages and repositories by Spatie. Sometimes solo packages, some will be grouped together, and let's run through them in this video. And in the comments below, let me know which packages were new to you. I'm totally sure at least one will be a discovery for you.

So let me start with something a bit less known, but still popular: `laravel-tags`. If you have tags, for example, for products, or for categories, or something like that, or for news items or blog articles, we are using `laravel-tags` in our own Laravel Daily for tagging articles. It's one of those packages which you just attach to your Eloquent model and use the functionality. So you can create the item with tags, attach, detach, sync, and filter by tags, including the translations, including slugs, and sortable behavior. So everything you need about tags for your Eloquent models.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Tags\HasTags;

class Article extends Model
{
    use HasTags;
}
```

```php
<?php

use App\Models\Article;

$article = Article::create([
    'name' => 'Laravel Daily Article',
]);

// Attach tags
$article->attachTag('Laravel');
$article->attachTags(['PHP', 'Spatie']);

// Query articles with specific tags
$articles = Article::withAnyTags(['Laravel', 'Vue'])->get();
```

And by the way, I will link all those packages in the description below.

Package number two that I want to mention is `laravel-model-status`. Another package about Eloquent model. First when I saw it, I didn't see much value to be honest, because well, you can create `status` column and that's it. But it's very useful if you have status for your models with history. So here in the docs they say in case you need a history of status changes, and also you need to store some extra info, that package is very useful because then you can query, for example, latest status or also attach a reason to changing the status.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\ModelStatus\HasStatuses;

class Order extends Model
{
    use HasStatuses;
}
```

```php
<?php

use App\Models\Order;

$order = Order::find(1);

// Set a status with a reason
$order->setStatus('pending', 'Waiting for payment confirmation');
$order->setStatus('paid', 'Payment received via Stripe');

// Get current status and history
$currentStatus = $order->status;
$latestStatus = $order->latestStatus();
```

Package number three I want to show is `opening-hours`. So if you deal, for example, with directory of shops, or for example doctor's offices, or car repairs, or salons, or whatever, those opening hours are kind of pain in the neck, especially if you have something like this: hour is different by day of the week, and then they have a break in the middle of the day, and then there are exceptions for like public holidays or stuff like that. And that package not only allows to store that data properly, but also provides a few methods for querying, like for example `previousClose()`, `nextOpen()`, `isOpenOn()`, and a lot more functionality.

```php
<?php

use Spatie\OpeningHours\OpeningHours;

$openingHours = OpeningHours::create([
    'monday'    => ['09:00-12:00', '13:00-18:00'],
    'tuesday'   => ['09:00-12:00', '13:00-18:00'],
    'exceptions' => [
        '2026-12-25' => [], // Closed on Christmas Day
    ],
]);

$isOpen = $openingHours->isOpen();
$nextOpen = $openingHours->nextOpen(new DateTime());
```

Next, I want to show you the set of five packages which are packaged in a recent article they published on their blog of Spatie by Tim here. And this is a great kind of storytelling way of what you can use. For example, you can set up the form to have image upload at all. But of course, you're missing some functionality and you can add Spatie `image` here just to resize or crop images or do some manipulation. Then the next step would be to add the package `image-optimizer` if you want to optimize the file size. Then if we go down below, you may add Spatie `laravel-medialibrary`, a well-known package to well manage the media. Then if we scroll down, level five is Media Library Pro. So yeah, technically this article is about five levels, but there are four packages mentioned. And Media Library Pro is not a free one. And I have a review of Media Library Pro on this channel, pretty old one, and I'm not affiliated with that at all, but I will still put the review video in the description below. And as a result of that, you have a component to upload your files. So yeah, all in all Spatie have a lot of packages around images, optimizations, storing them, and stuff like that.

Next, I want to show you a set of three packages related to calendars. So, it seems like Spatie whenever they have a client and they need some functionality around something, they group that into packages and sometimes use a package inside of another package of their own, which kind of builds the ecosystem around, for example, functionality of calendar. So, one package is to work with Google Calendar directly to create the event for the calendar and provide some properties. But then there's another package called `icalendar-generator` to generate calendars in the well `iCal` format. And then there's also a more general `calendar-links`. So whenever someone books, for example, an appointment, you can help that user to add that event to their calendar, which may be a Google Calendar, Microsoft Outlook, or Apple Calendar. So Spatie have a package for that as well.

```php
<?php

use Spatie\CalendarLinks\Link;

$from = DateTime::createFromFormat('Y-m-d H:i', '2026-09-01 09:00');
$to = DateTime::createFromFormat('Y-m-d H:i', '2026-09-01 10:00');

$link = Link::create('Laravel Daily Consultation', $from, $to)
    ->description('1-on-1 Code Review Session')
    ->address('Online via Zoom');

$googleUrl = $link->google();
$icsUrl = $link->ics();
```

And finally, I want to mention some repositories which are not Laravel packages specifically. So for example, their website spatie.be: did you know that its source is published on GitHub? So you have spatie.be repository with all the source code. This is a Laravel application. So you can go and learn from the source of how Spatie guys built their own website. Also similarly, they have dashboard.spatie.be which they use themselves. I'm not sure how it is updated. Is it still supported? The last commit was last year, but also for learning purposes, it's a great repository. And finally, personal blog of Freek from Spatie also has its source on GitHub.

And by the way, if you want more open source projects, on Laravel Daily we have collected. So in the resources open-source projects, we have currently 67 projects built with Laravel. So you can use that for learning purposes, for example, newest added is this one, including, for example, recent Laravel Cloud pricing calculator. So, I will link that list as well in the description below.

And the final repository I want to mention in this video is that Spatie have a checklist of going live for their projects. It's a pretty old one, around 3 years ago it was published, so some things may be not relevant, but I want to quickly run through that and I want you to pay attention to the amount of details. Pretty sure your team or yourself would benefit from such list. Of course, adapted to your project. But for example, do you check front end things like fonts? Do you fix lint errors like this? For example, check for console errors. `console.log()` may be left in the source. So this is the front end, not that relevant for Laravel. This is kind of the general thing for CMS projects, for content projects.

But not only for those, for example, this point: do you check for error pages? Do you leave them as default with Laravel designs, or do you provide some more useful information for your users if they encounter in the page? Do they know what to do next? Some navigation, some more friendly error messages and stuff like that. Also quite often some strings are left untranslated if you use multi-language and stuff like that. So meta tags for sharing on Facebook and elsewhere.

For example, this one: have you checked that video is with sound? This is a very painful thing for me as a YouTuber. I've encountered it a few times.

And then the backend checklist, for example, open up Blender, which is discontinued from what I know. And then try to create new admin. Try password reset. Scan database if you haven't left URLs for development domain. For example, on WordPress, if you install WordPress locally, then in your database, there will be some local domains totally present in the config. So you need to double check that when going live.

And then a few more items about server, like for example, are backups enabled and do they actually work? That's another important point. And do you have all the tools set up and configured properly for monitoring after the website is going live?

So yeah, I advise you to build such checklist if you have multiple projects deploying. For example, if you have client work, agency work, your list may be different from Spatie, but you should have such list and use it properly for live launches.

So yeah, I've mentioned just a few packages or a dozen of packages by Spatie, but I will also link that page where you can browse for many more and read their own comments. And there are numbers for downloads and GitHub stars. Which ones I have not mentioned that you think are important? Share your personal favorites in the comments below. That's it for this time and see you guys in other videos!

---

## Generating PDFs with Tailwind CSS using Spatie Laravel PDF

Hello guys, for quite a long time creating PDFs in Laravel was really limited in terms of styling, and Spatie have released a new package called `laravel-pdf` to solve that. Under the hood, it uses their own `browsershot` package, which under the hood uses Chromium engine and Node library called Puppeteer, which all together combined allows you to use something like Tailwind CSS to create your PDF.

So this is the official tweet read by Freek Van der Herten, and you can see some of the syntax here on the screen, or you can browse through the official article which was released on January 2nd. So this is the syntax: you create PDF file from Laravel Blade, and then you can save it or download it however you want:

```php
<?php

use Spatie\LaravelPdf\Facades\Pdf;

Route::get('/invoice', function () {
    return Pdf::view('pdfs.invoice', ['invoice' => $invoice])
        ->format('a4')
        ->name('invoice-2026.pdf');
});
```

And the main thing about this package is not the syntax of PDF view, but the Blade part of it. So there's another article released a few weeks later specifically about invoices, and here's the HTML or Blade file which uses Tailwind from CDN with divs, `font-bold`, borders, `text-2xl`, and other stuff for the layout:

```blade
<!DOCTYPE html>
<html>
    <head>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>

    <body class="p-8 bg-gray-100">
        <div class="max-w-xl mx-auto bg-white p-6 rounded shadow">
            <h1 class="text-2xl font-bold mb-4">Invoice #1001</h1>
            <p class="text-gray-700">Thank you for your business!</p>
        </div>
    </body>
</html>
```

And the result is this PDF. This is not in a browser, this is a PDF file. And another example of using that PDF package comes from Joe Tannenbaum, who created his own CV as a PDF or exported the existing Blade file into this. So if you go to that URL, it would actually take some time to load, like 5 to 10 seconds, but this would be a PDF result, PDF of CV like this.

And I also tested it myself with a simple Tailwind. I asked ChatGPT to build a simple page for me with Tailwind, and this is the result of resume, web developer resume, nothing really fancy, but Tailwind styles included background, paddings, bold, list, and others. And I've pasted it into a Blade file `pdf.blade.php` in my project, so nothing really fancy, no really variables or anything. And in the routes, I've created two routes: one to show how it looks in the browser as a Blade, and then how it is saved as a PDF, and let's compare those.

By the way, to make the package work, you need to satisfy the requirements of `browsershot` package, which is here, which is `npm install puppeteer`. Without that Puppeteer, the package wouldn't work.

So this is the result of that simple template in a browser: so as you can see, colors, borders, some paddings, and stuff like that. And if we launch the same PDF route:

```php
<?php

use Illuminate\Support\Facades\Route;
use Spatie\LaravelPdf\Facades\Pdf;

Route::get('/download-resume', function () {
    Pdf::view('pdf')
        ->save(storage_path('app/public/resume.pdf'));

    return 'PDF saved!';
});
```

It takes roughly 5 seconds or so, yep success! And then in my PhpStorm, I have this PDF file exported, and if we open that, this is the result: the same PDF, almost identical as it was in the browser, with colors, paddings, borders, and other stuff. So pretty impressive!

So all in all, if you want to generate PDFs with styling, the new package of Spatie `laravel-pdf` should be a good choice. Try it out, or if you have tried it out, share in the comments below your experience, tips, or any other tools for PDFs in Laravel. Subscribe to the channel to get more videos on Laravel and related topics and packages, and see you guys in other videos!

---

## Configuring Database Backups with Spatie Laravel Backup and Slack Notifications

Hello guys, this is Povilas Korop from Laravel Daily team and YouTube channel, Laravel Business, and today I want to talk about backups, specifically about backing up your database with package Spatie Laravel Backup. It's hugely popular with 3,000 stars on GitHub, and I advise you to set up that backup package in the very beginning of every project. So it's almost to the point that you do `laravel new` and then install backup and then configure to backup your database once a day, and then you forget about it. You never know when you need that backup, and if it's set up from the beginning, you won't forget to set it up later.

So in this video, I will show you a real example. I will set it up on one of my demo projects. I will show you how to configure it to backup only database, because backup files doesn't make much sense, because files are usually in repository or somewhere. So I'll show you how to configure it to backup only the database, then how to run it once per day, and then how to inform Slack channel that backup was successful or not successful. Let's go!

So I have a demo project. This is one of my demo projects for QuickAdminPanel, and on that I will set up package here. So this is the installation instruction:

```bash
composer require spatie/laravel-backup
```

Okay, installation is done, and it also suggests installing this one to send notifications to Slack, and we will actually need that later:

```bash
composer require laravel/slack-notification-channel
```

So `composer require` this one as well. Okay, it is installed. Next thing we do according to installation, we publish the provider:

```bash
php artisan vendor:publish --provider="Spatie\Backup\BackupServiceProvider"
```

And this should get much quicker than installation. Okay, and now we have `config/backup.php` file, and this is pretty important. This is the file where we exactly will configure all we need. So let me go to the code, I have it opened already in my project: `config/backup.php`.

So what do we need here? Files: we need to exclude all the files, so we don't need to perform any file backup, only database. So for data, we specify:

```php
<?php

return [
    'backup' => [
        'source' => [
            'files' => [
                'include' => [],
            ],
            'databases' => [
                'mysql',
            ],
        ],
    ],
];
```

So we'll leave it as it is because in my `.env` file, it's actually known it's in `database.php`. It's `config/database.php` MySQL driver's default, this one, right? So this should be left as default, so we don't change anything here.

Also what we would change is notifications. So for example, we'll get that later, but for now it would automatically send the email. But now let me just comment it out to not send email, and let's try to run backup just now:

```bash
php artisan backup:run
```

And let's see what happens. Dumping database, zipping file to disk named `local`. Oh, that one, where to store the backups. Destination is disks `local`, and let's see where it actually stored.

Okay, so if we look at the folder structure of our project, it's in `storage` and then `Laravel` as default name application. So this is zip file. So if we unzip that, we have DB dumps and we have SQL file. If we open that with Sublime, for example, basically it's SQL dump. So if we run that as import for SQL, it would work. So this is how we run backup for only database locally.

Now, how to set it up to do daily? We go to `Kernel.php` for Console Kernel, and this is where you schedule every `artisan` command like nightly or hourly. And as an example, Laravel default suggests you to have command `inspire`, which actually exists by default to go funny inside of `artisan inspire` will give you an inspirational quote. "So very little is needed to make a happy life." So I'm wishing you that!

Anyway, we can schedule any command with `$schedule->command()`, and we need `backup:run` nightly. Nightly means every night, I think it's at midnight, simple like that. Or for some reason, it's `daily()`, probably is the correct word. I'm actually in web page, in the documentation, they suggest to do it like—you'll find it `daily()`—yep, `daily()` at some hour that you want, and then there's `backup:clean` as well to clean up older backups:

```php
<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('backup:clean')->daily()->at('01:00');
        $schedule->command('backup:run')->daily()->at('02:00');
    }
}
```

So that's all you need to run it.

Now let's set up the Slack notification. And here I am in my Slack directory for integrations, and I need to create incoming webhook, it's called. I choose the channel that I want to notify, and then add integration, and we will get the setup instructions, webhook URL, and this is exactly what we would need here.

So in here for backup, we would specify `BackupHasFailed` or actually in all of those would be Slack driver for notifications instead of mail. You can set it up by mail too, but I mean Slack is more common these days. And this is what we need: webhook URL, paste it here, channel is `#backups`, username, no, `Spatie Backup`, for example. And I can let it be something default, and let's try it out.

So on default successful backup, it should inform the Slack channel:

```php
<?php

return [
    'notifications' => [
        'notifications' => [
            \Spatie\Backup\Events\BackupHasFailed::class => ['slack'],
            \Spatie\Backup\Events\BackupWasSuccessful::class => ['slack'],
        ],

        'slack' => [
            'webhook_url' => 'https://hooks.slack.com/services/XXXXXX/YYYYYY/ZZZZZZ',
            'channel' => '#backups',
            'username' => 'Spatie Backup',
            'icon' => null,
        ],
    ],
];
```

Notification failed, and let's see. Probably there should be hash here for the channel, and let's try again. Failed. Maybe username, let me check. Using into my own... maybe it should be existing user, right?

Failed. Of course, it's `#backups`, backup! Yeah, backup completed, and it could go to Slack! There you go, I have successful new backup on a channel that I've just created, and it's also showing total storage used, backup name, and all of that data.

So this is how easy—well, relatively easy—you can set up the Slack notifications for successful or failed backup. For whatever reason, it would also notify Slack channel.

So I guess that's it for this video. I hope you will use database backups with this package or with anything else. If you want more videos like this one about Laravel, subscribe to the channel, and also visit our product Laravel Admin Panel Generator, QuickAdminPanel, to support this channel financially if you subscribe and like the product. See you guys in other videos!

---

## Spatie Laravel Sheets and Laravel Data – Building a Static Content Site without a Database

Hello guys. Today is the second video of two video series reviewing PHP operators project by Spatie, which is open source on GitHub. And yesterday we were talking about how this page is operating with Alpine.js. If you haven't watched that video, I will link that in the description below. And topic of today is how this project with PHP operators is operating without the database.

So all the content is in Markdown files like this. In the folder `resources/content`, there are a lot of `.md` files, and then they are parsed in the controller with two packages, `spatie/laravel-sheets` and `spatie/laravel-data`. So there's this `Sheets::get()` and at the bottom we have `Sheets::all()`, which is powered by, if we look at `composer.json`, `spatie/laravel-sheets`. And then there's additional transformation with `spatie/laravel-data`, which we'll talk about in a few minutes.

For now, let me focus on `spatie/laravel-sheets`. And the title of this package is a bit misleading. It may be Google Sheets, you would think, or Excel sheets. No. The purpose of that is to work with static content in plain text files, like for example, Markdown, like in this case. So generally you have a Markdown file, then you configure the sheet to read it with `Sheets::get()`, for example, and then there are additional features that I will show in a minute.

So when `Sheets::all()` is actually called, there's `config/sheets.php` file to define where those files are:

```php
<?php

return [
    'collections' => [
        'operators' => [
            'disk' => 'content',
            'path_parser' => App\Parsers\OperatorPathParser::class,
            'content_parser' => App\Parsers\OperatorContentParser::class,
        ],
    ],
];
```

Disk `content` corresponds to the name of disk in the config file `config/filesystems.php`. So there's `local`, `public`, and then there's `content`. So here we define that the resource path `content` will be full of Markdown files, which would be read here in the `Sheets::all()`. And those files would be returned as a collection of `Sheet` objects. And later we would need to transform it with `laravel-data` into specific DTO data objects.

But also in the configuration of the sheets, it doesn't only define the disk, but there are two parsers. And inside there's logic what should be the file structure and what should be inside of the file. Let me take a look. So, the `OperatorPathParser` is responsible for the name of each file. So, there's dash and each part of the file name before and after the dash has some meaning. So, `category-index-slug`, which corresponds to for example, `arithmetic-01-addition`. `arithmetic` is a category, `index` is `01`, and `slug` is `addition`.

And then another parser is `OperatorContentParser`. What is the logic inside of that file? What is the content? It's pretty complex logic, you can take a look at it on GitHub, but basically it returns `code` and `contents`, which should be visible here. So, this Markdown file is transformed into this HTML code later in Alpine.js. So, inside of `operators.blade.php`, there's this:

```blade
<div x-data="{ operator: {{ Json::encode($operator) }} }">
    <h1 x-text="operator.title"></h1>
    <p x-text="operator.teaser"></p>
    <div x-html="operator.contents"></div>
</div>
```

`operator.title`, `operator.teaser`, `operator.tags`, `operator.contents`, all of that comes from these keys. So, `teaser`, as you can see, `tags`, `title`, and so on.

And now we get back to transforming that `Sheet` objects into a separate data file called `OperatorData`. So, `OperatorData` is inside of `app/Data` folder, and it's a data object that works with `extends Data` supplied by `spatie/laravel-data` package. And these are the properties of that object. So, `$slug`, `$title`, `$teaser`, and so on:

```php
<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\Sheets\Sheet;

class OperatorData extends Data
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $teaser,
        public array $tags,
        public string $contents,
        public array $relatedOperators,
    ) {}

    public static function fromSheet(Sheet $sheet): self
    {
        return new self(
            slug: $sheet->slug,
            title: $sheet->title,
            teaser: $sheet->teaser,
            tags: $sheet->tags ?? [],
            contents: $sheet->contents,
            relatedOperators: static::mapRelated($sheet->related ?? []),
        );
    }
}
```

So, from the `Sheet` object, which is passed as a parameter here, most of those fields are transformed as is, but for example, for related tags or related operators rather, those are in Markdown file, these ones, and on the page here are the related below. So, five related operators. They are all defined by slug, and to parse those slugs, there's a map operator with function callback function. Again, you can take a look at the code on GitHub to understand it better, but basically every related variable should return `title` and `slug`.

And yeah, as a result of that, from controller to Blade view, we pass the array of operators, which are then transformed in the Blade view, and we talked about it in a previous video about Alpine.js. They are here:

```blade
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('operators', () => ({
            operators: {{ Illuminate\Support\Js::from($operators) }}
        }))
    })
</script>
```

Dollar `operators` transformed into JSON and then shown dynamically with Alpine.js.

So yeah, this is the overview of how you could use something like Markdown files structure in some folder and then parse it in your controllers and Blade view to avoid using the database at all. And then if you want to change something in some file or add something new, you work with Markdown and then push it to GitHub, so you have the history of all the changes instead of using the database. And also, it is technically faster.

And for extra speed, they also use `Cache::flexible()`. And if you haven't heard of `Cache::flexible()`, I have a separate video on my Laravel Daily channel, which is a pretty new feature in Laravel 11.23, and I will link that video in the description below.

So yeah, what do you think about this combination of `spatie/laravel-sheets` and `spatie/laravel-data` to parse Markdown into usable structure in the Blade? Or do you have other alternative packages or approaches for similar relatively static content? Let's discuss in the comments below. That's it for this time, and see you guys in other videos.

---

## Implementing One-Time Passwords with Spatie Laravel One-Time Passwords

Hello guys. Today I want to quickly demonstrate to you a new package from Spatie. Yes, they release even more packages! This one is called `laravel-one-time-passwords`. And here's a blog article by Freek, and I will link that in the description below.

And the timing of the release of that package is pretty good because recently on Laravel Daily, we released a project with Laravel Breeze with SMS one-time passwords. And I had a separate video about that on this channel. But here's the main thing: the registration form and then verification with one-time password. And I will put the link to that video in the description below.

But in that project, we didn't use any package for OTP storing or extra logic. It was just like generate the number and send it manually in controller. So I asked my colleague Narios to create a pull request using that Spatie package instead of our own logic. And in this video I will show you basically before and after what that package from Spatie allows you to do in a more convenient way.

So generally you can look at that package from two sides. First, it has one-time password storage and verification mechanism from the back end, and then also it ships with Livewire component which we did not use in our project, but just so you know, it does exist in the package.

And to use that package for one-time password, first, of course, `composer require` that Spatie package:

```bash
composer require spatie/laravel-one-time-passwords
```

So this is the `composer.json` change, and I will show you the GitHub changes before and after I left `after` file so you would get the story. Then of course that package has some configuration and there are a few values, but we didn't change anything specifically in migrations.

Now we can delete separate fields for one-time password and expiration in the `users` table, and instead the package ships with its own table for one-time passwords in the database. And that is probably a generally better practice to have one-time passwords separately. So that's the database structure.

Then in the `User` model, you need to add `HasOneTimePasswords` for user, which basically connects your `User` model to that database table with relationship:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\OneTimePasswords\Models\Concerns\HasOneTimePasswords;

class User extends Authenticatable
{
    use HasOneTimePasswords;
}
```

And now here's the main benefit of that package. So we did that manually, generating the SMS contents with one-time password and sending the notification. So we have a separate notification class. Instead, with that package, all you do is `sendOneTimePassword()`, and you don't care what happens inside: the package takes care of that for you. Generates the password, stores it in the database, and sends the notification.

And in our case, we had to do that in a few places. So `resend` function in the verification page was also shortened to `sendOneTimePassword()`:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OneTimePasswordVerificationController extends Controller
{
    public function resend(Request $request): RedirectResponse
    {
        $request->user()->sendOneTimePassword();

        return back()->with('status', 'otp-sent');
    }
}
```

And then our notification class, which used to be longer, extends not just `Notification` but extends that `OneTimePasswordNotification` from the package. And then we don't need any constructor, we don't need to pass the OTP, all we do is provide the content like this:

```php
<?php

namespace App\Notifications;

use Spatie\OneTimePasswords\Notifications\OneTimePasswordNotification;

class SendSmsOneTimePasswordNotification extends OneTimePasswordNotification
{
    public function toSms($notifiable): string
    {
        return "Your verification code is: {$this->oneTimePassword->code}";
    }
}
```

So this one password is already generated for us.

Then the verification procedure, which happens after you click "Verify Phone" on the screen, is also shortened with the package code. So instead of manually checking OTP code from the `users` table, we call the function called `$user->consumeOneTimePassword()`. And then if the result is not okay, which is very readable English sentence, we throw validation exception:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OneTimePasswordVerificationController extends Controller
{
    public function verify(Request $request)
    {
        $result = $request->user()->consumeOneTimePassword($request->code);

        if (! $result->isOk()) {
            throw ValidationException::withMessages([
                'code' => 'The provided one-time password is invalid or expired.',
            ]);
        }

        $request->user()->touch('phone_verified_at');

        return redirect()->route('dashboard');
    }
}
```

Otherwise, we `touch('phone_verified_at')`, which is also kind of a side tip. Instead of doing these two lines, Eloquent has a method called `touch()`, which just fills the field that you specify with current timestamp.

And the final thing that the package suggested to do is to clean one-time passwords every day or whenever you want. In `routes/console.php`, you can schedule the command, in our case daily:

```php
<?php

use Illuminate\Support\Facades\Schedule;
use Spatie\OneTimePasswords\Models\OneTimePassword;

Schedule::command('model:prune', [
    '--model' => [OneTimePassword::class],
])->daily();
```

And the `model:prune` command comes from Laravel. It's not the package command, but you specify the model, which is Spatie model, which would clean up that database table daily.

So yeah, what do you think about this package? Our usage was just one possible usage for SMS messages, but it doesn't necessarily have to be SMS. In this case, it's email within their Livewire component. And again, I will link that tutorial in the description below, and you may read more details.

Will you use that package or are you using something else currently? Let's discuss in the comments below. That's it for this time and see you guys in other videos!

---
