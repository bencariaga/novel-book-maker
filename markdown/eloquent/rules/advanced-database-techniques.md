# Advanced Eloquent Query and Relationship Techniques

Hello guys! Today I want to tell you how to order the Eloquent records by relationship field, and there are two ways: one of them is more convenient but slower, another is faster but potentially less convenient, and I will show both.

So an example is a list of products and it's ordered by product name by default, but what if you want to order that by category, which is a relationship? So the database structure is `products` list with `category_id`, and category name is the field that you want to order by.

So by default, in the controller, for example, you have something like this: so you get products with category, `orderBy()` name of the product in this case, and then in the Blade, you just show product with `$product->category->name`.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::with('category')
            ->orderBy('name')
            ->paginate(10);

        return view('products.index', compact('products'));
    }
}
```

So what if you want to order by this field? And by the way, if you think that you can do something like `category.name` because you have a relationship, that wouldn't work. If we refresh the page, there will be an error: `Unknown column 'category.name'`. Because in fact, when you do `Product::with('category')`, there are two queries that are executed: get all the products, and then get all the categories as a separate query. During the query of product, Eloquent doesn't know anything about any category, so that wouldn't work.

So what are our options? First, I will show you kind of a wrong way to do it, but in some cases, it is okay if you have a small amount of data and you don't care about performance at all. You can do, instead of `paginate()`, you can do `get()` all the records, so then that `$get` collection would contain all the products with categories, and then you have the collection which you can sort by, and there is a method called `sortBy()` in collection.

So if you order before the result, there's `orderBy()` on Eloquent, on query builder, but if you have a collection result, you can `sortBy()` category name. But then there is a problem that you cannot really easily use pagination anymore, and also a bigger problem is performance issue, because you get all the records from the database, doesn't matter if you need less than that—for example, if you have 10,000 products, you will get them all, which is a huge memory chunk, and only then you sort by and, for example, take 100.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::with('category')
            ->get()
            ->sortBy('category.name');

        return view('products.index', compact('products'));
    }
}
```

For example, let's try it out if it works. Refresh, and it works, the category is ordered, but it's really slow—it's 0.8 of a second or 0.9 of a second with a lot of models being used and 79 megabytes of RAM, which is a huge number. So this is kind of a wrong way, but if you have like 100 records in the database only, and you don't care about performance that much, this is a way that is working.

Now let's get to the ways that are better. First way is a subquery. So `orderBy()` can accept a field from the database, so subquery of category, selecting the name, and the condition of `whereColumn()` of `category_id` equals to `products.category_id`. So you can order by subquery, and then it works. Let me show you.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::with('category')
            ->orderBy(Category::select('name')
                ->whereColumn('categories.id', 'products.category_id')
            )
            ->paginate(10);

        return view('products.index', compact('products'));
    }
}
```

So we refresh the page, it's successfully ordered by category, a bit faster with 0.6 of a second and much less memory, 5 megabytes of RAM, because we download all the products and download all the categories, we load only the things that we need. And the query, the SQL query—and by the way, I'm using Laravel Debugbar package to watch all the queries—and our main query is this one: so `select * from products order by (select name from categories where categories.id = products.category_id)`. And this query takes .6 of a second, and by the way, in the database I have 50,000 products, so it's quite a big database.

So subquery, as you can see, is a working and a good way to order by relationship, but there's a better way, or at least better way in terms of performance: it's instead of Eloquent, you should use `join()`.

So instead of this, you do this: `Product::join('categories', ...)` `orderBy('categories.name')`, because when you join the categories, the categories already exist within the same query, so you can order by that with a simple Eloquent or query builder `orderBy()`. And then you need to specify the fields so `products.name` wouldn't collide with `categories.name`.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::join('categories', 'categories.id', '=', 'products.category_id')
            ->orderBy('categories.name')
            ->select('products.*', 'categories.name as category_name')
            ->paginate(10);

        return view('products.index', compact('products'));
    }
}
```

And then you need to change the Blade from `$product->category->name` loading to `$product->category_name`.

```blade
{{-- Before --}}
<td>{{ $product->category->name }}</td>

{{-- After --}}
<td>{{ $product->category_name }}</td>
```

And it works! And let's take a look at the performance. We refresh to remember: three queries, 100 models, 0.6 of a second, right? We refresh and see the performance: 46 milliseconds instead of 600 milliseconds! And this is all because we use inner join instead of subselect subquery. So this query takes 2 milliseconds instead of 600 milliseconds.

So whenever you want to order by relationship, my first advice would be to use `join()` instead of some subquery or `sortBy()`. So this is the most performant way.

I also mentioned previously that it's not the most convenient way because the code is longer, so you need to actually manually join, and if there are more tables, you need to join them also. Also, you would have to select the fields instead of Eloquent doing that by magic for you. So if you have `Product::with('category')`, then you can refer to `$product->category->name` automatically. In here, you don't have `$product->category`, so you need to specify what you need to load, and it kind of brings you down to almost raw SQL query level, so joining the tables. But performance is the reward for you that you get for writing a bit more code.

That's it for now, but also I have a bit of a surprise for you upcoming in a day or two. So this project that I've shown you, I will show you live coding mode how I created this dummy project in 10 minutes or so. So I will shoot this video next, and I will publish it in a few days. So if you want to get that, subscribe to the channel, and see you guys in other videos!

---

---

Hello guys! Today I want to show you how to solve one problem in many-to-many or `belongsToMany()` relationships—that is, if you want to add an extra field to the pivot table. I will show you how to do that on a database level, in the Eloquent model, and also in the form (this is most important, probably).

So this is our starting position. This is generated by our QuickAdminPanel: so we have recipes and we have ingredients. Recipe belongs to many ingredients, and when you create a recipe, you may choose many ingredients, and then if you save, what happens in the database? If we refresh, there's a recipe "soup", and then there's a pivot table `ingredient_recipe`. So we save three ingredients into `recipe_id` 1.

And in the code, this is what, again, our QuickAdminPanel generates by default. We have a select with `ingredients[]` as an array. We also use the `select2` JavaScript library to make it more pretty, but from the HTML point of view, it's an array:

```blade
<div class="form-group">
    <label for="ingredients">{{ trans('cruds.recipe.fields.ingredient') }}</label>
    <select class="form-control select2" name="ingredients[]" id="ingredients" multiple>
        @foreach ($ingredients as $id => $ingredient)
            <option value="{{ $id }}">{{ $ingredient }}</option>
        @endforeach
    </select>
</div>
```

And then in the controller, when storing the data, we store the recipe and then we store ingredients with the `sync()` Eloquent function used for `belongsToMany()`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecipeRequest;
use App\Models\Recipe;

class RecipesController extends Controller
{
    public function store(StoreRecipeRequest $request)
    {
        $recipe = Recipe::create($request->all());
        $recipe->ingredients()->sync($request->input('ingredients', []));

        return redirect()->route('admin.recipes.index');
    }
}
```

So if we go to `Recipe`, we see `ingredients` as `belongsToMany()`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Recipe extends Model
{
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class);
    }
}
```

But in reality, when creating recipes here in the form, you probably want to specify how much of each ingredient is involved in the recipe: so how many grams or kilograms or items or quantity. So let's add that `amount` field to the database, to the Eloquent model, and then to the form.

So first, we need that field in the database, and we do:

```bash
php artisan make:migration add_amount_to_ingredient_recipe_table
```

And then we should have the migration generated: `database/migrations`... here's our new migration, and we add one field. Let it be `string`, because `amount` could be in something like grams or kilograms or text:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingredient_recipe', function (Blueprint $table) {
            $table->string('amount')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ingredient_recipe', function (Blueprint $table) {
            $table->dropColumn('amount');
        });
    }
};
```

Then we need to add that in the Eloquent model. So for `Recipe` `belongsToMany()`, we need to specify `withPivot()` and then what fields are inside of that pivot table. So we have only one, `amount`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Recipe extends Model
{
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class)->withPivot('amount');
    }
}
```

And now we're ready on the database level!

Now the `create.blade.php` form will change from just a select to a checkbox for each ingredient and then an input field for each ingredient. So I've prepared that code in the background to save you time: we have a table, for each of the ingredients we have a table cell with a checkbox with `data-id` which we will use in JavaScript to check the event of checking and unchecking, and then we have a text box input with the same `data-id` for the amount, and by default it is disabled:

```blade
<table class="table table-bordered">
    <tbody>
        @foreach ($ingredients as $ingredient)
            <tr>
                <td>
                    <input type="checkbox" name="ingredients[{{ $ingredient->id }}]" class="ingredient-enable" data-id="{{ $ingredient->id }}" />
                    {{ $ingredient->name }}
                </td>
                <td>
                    <input type="text" name="amounts[{{ $ingredient->id }}]" class="ingredient-amount form-control" data-id="{{ $ingredient->id }}" disabled />
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
```

Visually, it looks like this: so again, we add a recipe "soup", for example, and then we can add meat, potato, or whatever, and ingredients in the controller come and create `Ingredient::all()`.

Next step is to make them clickable, so whenever you click, the amount should be undisabled. And in the `create.blade.php`, we will add a section at the bottom for scripts: so `@section('scripts')`. It's a jQuery code (you can do it with whatever other JS framework or without a framework; it's a pretty simple effect). So whenever the `.ingredient-enable` class checkbox is clicked, we get the `data-id` and we enable or disable the text box and set the value:

```blade
@section ('scripts')
    <script>
        $(document).ready(function () {
            $('.ingredient-enable').change(function () {
                let id = $(this).data('id');
                let amountInput = $('.ingredient-amount[data-id="' + id + '"]');

                if ($(this).is(':checked')) {
                    amountInput.prop('disabled', false);
                } else {
                    amountInput.prop('disabled', true).val('');
                }
            });
        });
    </script>
@endsection
```

And that `@section('scripts')` comes from the main blade file, so that `create.blade.php` extends `layouts.admin`. And if we go to that `admin`, at the very bottom there's `@yield('scripts')` for whatever custom JavaScript we want. In our case, for QuickAdminPanel generated code, it's jQuery with DataTables with quite a lot of JavaScript for that, but we can add more JavaScript in whatever blade we want.

So if we refresh the page, we enable and the amount is enabled; if we uncheck, the amount is disabled. And not even that: we can add the amount, we uncheck, and this should be empty.

And now, finally, how to save the data?

So from the create form, we have ingredients as an array, but not only any array: it has the element keys defined by `ingredient_id`. So it's not just `0`, `1`, `2`, and `3`; it has exactly the IDs that we need to sync.

So in the controller, instead of just `$recipe->ingredients()->sync($request->input('ingredients', []))`, like this, we need to form the ingredients. And those ingredients will be... you may perform a `foreach` operation or some other structure, but I will use Eloquent collections: so put the array into a collection like this, and then I will use a method from collection called `map()`: `function ($ingredient)` return `amount` equals `$ingredient` like this, and then we sync ingredients.

In official Laravel documentation, it's this syntax: so we can sync `belongsToMany()` with ID and then array of additional fields. That's what we defined in `withPivot()` here, so any field that is described here can be used like this here.

So to make sure, I will do `dd($ingredients);` and let's see what we have in our form. Let's refresh. Let's add a soup with meat and potatoes: 3 potatoes and 200 grams of meat. And the result is two items: ID 1 with amount 200 grams and ID 2 with amount 3. And this is exactly what we need:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecipeRequest;
use App\Models\Recipe;

class RecipesController extends Controller
{
    public function store(StoreRecipeRequest $request)
    {
        $recipe = Recipe::create($request->all());

        $ingredients = collect($request->input('ingredients', []))
            ->mapWithKeys(function ($ingredientId) use ($request) {
                return [$ingredientId => ['amount' => $request->input('amounts.' . $ingredientId)]];
            });

        dd($ingredients);

        $recipe->ingredients()->sync($ingredients);

        return redirect()->route('admin.recipes.index');
    }
}
```

So let's delete that `dd()` and let's refresh. And we have an error! Of course, we haven't run the migrations:

```bash
php artisan migrate
```

That's a typical error I make in a lot of my videos, forgetting to run migrations! Okay, so two recipes were saved without ingredients, and here we have with ingredients.

And let's check the database if it was saved correctly. We refresh, and as you can see, the amount is present!

So this is how you can transform the simple pivot table with multiple select to a form with checkboxes and syncing extra values. I've described that in more details in a blog article for our QuickAdminPanel, also describing the edit and update (some more refactoring needed), so it's all detailed here with the code so you can copy from here. I will link that article in the description of this video.

And generally, I suggest you use our QuickAdminPanel to generate code, and by doing this, you support this channel. And then the more money QuickAdminPanel makes, the more time I personally have to shoot free videos like this one.

See you guys in other videos!

---

Hello, guys! Today's video will be another case of helping someone on the Laracasts forum to group the data and work with Eloquent, because I'm a fan of practical learning. So, let's learn on that practical example from a real project.

In short, the task is to query the relationship three levels deep. And I have already answered on Laracasts, and I will link that in the description of this video—the link to the post itself. But now I will summarize.

So, for that Nilo Leon, for that person, they have model `Customer`s. Then `Customer` `hasMany()` `Claim`s. It's probably some kind of insurance project. Then `Claim`s model—every `Claim` may `haveMany()` `Refund`s. So, I imagine a person claiming something with a lot of refunds, potentially. And then every `Refund` may belong to `Service` with `belongsToMany()` relationship. So, for example, the refund is one hundred dollars: for service one it's twenty dollars, for service two it's a full refund or something like that. So, a pretty realistic scenario.

Now, the task is to write a query of all customers that have successful refunds for a certain service. So, it's querying the customer—so, level one—querying that by condition with level four relationship, and there are two tables between those. How to query that?

And as usual, there are multiple ways to do that. So, I will present my own way, what I came up with after 30 minutes of playing around with Eloquent queries. And I have recreated that database in a simplified way, missing a lot of columns, but keeping the relationship columns, the main ones, with customers having `cliente`. `cliente` is probably customer number or something. Then there are claims which belongs to a customer. Then there are refunds belong to claim, and then there are services with the pivot table of `refund_service`.

Probably it would be better to understand visually, so I've created MySQL Workbench chart or database schema visually. So, this is how it looks, probably you will understand it a bit better. So, customers have many claims, claim has many refunds, and then refunds may have multiple services with a pivot table. And our task is to query the client of customers filtering by `service_id`, by this ID or by this `service_id`.

So, if I had to write plain SQL query for that, it will be customers `JOIN`ing, `JOIN`ing, `JOIN`, `WHERE`, and quite a lot of complexity. And let's see what I came up with.

This is the controller code, and it looks like a pretty short way to execute that long SQL query, right?

```php
<?php

namespace App\Http\Controllers;

use App\Models\Customer;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::select('cliente')
            ->whereHas('refunds', function ($query) {
                $query->whereHas('services', function ($q) {
                    $q->where('services.id', 1);
                });
            })
            ->withCount(['refunds' => function ($query) {
                $query->whereHas('services', function ($q) {
                    $q->where('services.id', 1);
                });
            }])
            ->get();

        return $customers;
    }
}
```

But there are quite a lot of things happening under the hood, so let me explain. We are querying customers with only one field `cliente` with count of the refunds, and we are filtering only those customers that have refunds service with ID 1. So, two things here: filter out wrong customers and return the amount of refunds for each of them.

But there was one additional change to Eloquent model that I have done to achieve that. The relationship goes customers, claims, refunds, services, and in this query there are no claims mentioned, right? So, where have they gone?

So, in addition to the relationship customer claims, I did another one: `hasManyThrough()` of refunds. In Eloquent, there's a function `hasManyThrough()`, so you can create a relationship two levels deep. So, customers have many refunds through the model claims. I will add the article to the official documentation in Laravel about `hasManyThrough()` in the description of this video.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Customer extends Model
{
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function refunds(): HasManyThrough
    {
        return $this->hasManyThrough(Refund::class, Claim::class);
    }
}
```

The main reason to create that function was that it was impossible to use `withCount()` with a relationship two levels deep. So, if you do `claims.refunds`, it wouldn't work. It would show this error: `Undefined method`. But if you have this with `hasManyThrough()`, it works, and I will also link the `withCount()` documentation in the description as well.

And the result of that, as you can see, for each statement `withCount('refunds')` turns into `refunds_count` automatically returned. And if we launch that in a browser, we see something like this: so client with number 56789 have two refunds with service one, and this one has one refund.

I'm not sure if you noticed, customers has three records, so there are three customers and one of them is filtered out. So, all three of them have claims with `customer_id` 1, 2, or 3, and then all of those claims have refunds, but only three of those refunds have `service_id` 1, which is exactly what we're filtering by. And if we trace back those three, two customers, this is exactly what we get: two here and one here.

And just out of curiosity, I've installed Laravel Debugbar to see what queries executed under the hood. So, if we take a look here, let's see: `SELECT cliente FROM customers` joining the claims and refunds and selecting the count as `refunds_count`, and also checking `WHERE EXISTS`, and that `WHERE EXISTS` has a subquery and `EXISTS` because it's two or three levels deep. So, it's pretty complex, and maybe it can be optimized even more because some parts I see they are repeating.

So, maybe it's better... let's actually experiment! Let's remove that, refresh our page, we should have more simple query, but now that one customer isn't filtered out. So, let's try to load that `withCount()`, because `withCount()` can accept a parameter. So, if we do `refunds` and then have a callback function... I thought I prepared this video beforehand, but now as I'm talking, I will try to refactor that even better in live mode, kind of. So, we can put `whereHas()` here on `$query`, `whereHas()`... comment that like this, and probably this one isn't needed.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Customer;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::select('cliente')
            ->withCount(['refunds' => function ($query) {
                $query->whereHas('services', function ($q) {
                    $q->where('services.id', 1);
                });
            }])
            ->get();

        return $customers;
    }
}
```

And let's see what we have now. As you can see, now it has zero. So, what we're left to do here is to filter that out, but we need to do that after the `get()`, because `refunds_count` is a calculatable field, not directly existing in the database. So, instead of doing `where()` here, we need to do that after that. So:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Customer;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::select('cliente')
            ->withCount(['refunds' => function ($query) {
                $query->whereHas('services', function ($q) {
                    $q->where('services.id', 1);
                });
            }])
            ->get()
            ->where('refunds_count', '>', 0);

        return $customers;
    }
}
```

And now if we refresh, we're back to the same result, but with more simple query. So, we change the last filtering of `0` or not `0` from Eloquent query to the collection filtering. It would be pretty similar as doing that `if`—so if `$customer->refunds_count` is bigger than `0`, then do that. And then we can comment that `get()` and do the same result, but I'm just doing that directly on the collection with `where()` statement.

Let's do undo, undo, undo, and this is our final version. What do you think about my filtering? Did you like the first version or the second version better? And maybe have more tips to optimize that even more? Share in the comments below, because as I said, there are multiple ways to query the database in Eloquent and collections and all of that. So, let's all learn Laravel and Eloquent together by sharing tips to each other! And I will continue doing that on this YouTube channel, so you should subscribe and tell your friends to subscribe, and I will keep shooting the videos almost daily now.

See you guys in other videos!

---

Hello, guys! When talking about databases in Laravel, we usually talk about Eloquent or Query Builder, but there's one topic not enough discussed, which is database transactions. A lot of developers don't use them, don't understand how and why to use them. So in this video, I will show you an example where you need to use database transaction to avoid critical errors.

Imagine a situation where you have transactions in your database: transactions and accounts. In the database schema, it's account, so account means one person, one credit card or something like that. And then you have transactions history of what was actually done, like money added, money withdrawn, some spending, some expense, something like that.

And when that transaction is registered, you actually need to do two things. For example, amount for shopping: you save the transaction, and in the database what should happen is refresh, register the transaction, and also updating the balance of the account—so this number.

And in the code, it looks like this one. So controller `store()` method does two things: creates the transaction and updates the balance.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function store(Request $request, Account $account)
    {
        $transactionAmount = $request->input('amount');

        Transaction::create([
            'account_id' => $account->id,
            'amount' => $transactionAmount,
            'description' => $request->input('description'),
        ]);

        $account->update([
            'balance' => $account->balance + $transactionAmount,
        ]);

        return redirect()->route('transactions.index');
    }
}
```

And that works pretty well unless someone does some mistake in one of the actions. Imagine in this case that transaction is created successfully, but updating the balance fails for some reason. Then there will be mismatch in numbers which will cause huge errors for that person. Imagine if it was like banking system or some point like that.

So for these cases where you have multiple operations which are depending on each other and cannot fail individually, you need database transactions.

First, let me show you what happens if you don't use transactions. Imagine a developer makes a mistake and makes a typo, so instead of `balance`, just mixes the letter—happens to everyone, right?

```php
<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function store(Request $request, Account $account)
    {
        $transactionAmount = $request->input('amount');

        Transaction::create([
            'account_id' => $account->id,
            'amount' => $transactionAmount,
            'description' => $request->input('description'),
        ]);

        $account->update([
            'balanc' => $account->balance + $transactionAmount,
        ]);

        return redirect()->route('transactions.index');
    }
}
```

And now if we try to save new transaction with whatever amount, whatever description, save transaction—it fails! And then you can catch that exception, stuff like that, but in the database, look what happens: transaction is saved, but balance isn't updated. So first query is executed successfully, second query fails, and then good luck trying to update all the numbers to be correct in the database, probably manually!

So to avoid that, it's pretty easy in Laravel to use database transactions. If we look at the official documentation of Laravel, all you actually need is wrap your functions, wrap your actions into `DB::transaction()`.

So we copy and paste here, delete the internals, and the internals will be these. Then also `use` statement `\DB` because it's a global facade. And then also PhpStorm underlines correctly the variables which are not accessible in the closure function, so you need to `use` them: so `use ($account, $transactionAmount, $request)`.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function store(Request $request, Account $account)
    {
        $transactionAmount = $request->input('amount');

        DB::transaction(function () use ($account, $transactionAmount, $request) {
            Transaction::create([
                'account_id' => $account->id,
                'amount' => $transactionAmount,
                'description' => $request->input('description'),
            ]);

            $account->update([
                'balanc' => $account->balance + $transactionAmount,
            ]);
        });

        return redirect()->route('transactions.index');
    }
}
```

We save, and let's try to do that again. Let's just refresh with the same data, continue... same error, you would think, right? But now let's take a look at transactions: there is no new transaction!

So again, once again, two transactions, refresh, error, but still two transactions! Which means that if some of the action fails, everything will be rolled back automatically. So that is the case how you use database transactions.

So short, quick lesson about databases. That said, subscribe to the channel to get daily videos because I'm shooting them daily now. Also hit the bell button to be notified of new videos via email, and see you guys in other videos!

---

---

Hello, guys! This is Povilas Korop from Laravel Daily team and YouTube channel Laravel Business. Today, I have an Eloquent query example for you: a real task, a real query that I gave to one of my junior developers.

I train and mentor a few potential developers on my team. Sometimes I give them small tasks here and there if it is a clear, small scope. So, example is `post_views` database table that you're looking right now. So, views of posts by users, and the task was to get four latest viewed posts.

The tricky part here is that I can view the post several times. In this case, for example, `post_id` 2 was viewed several times, and `post_id` 5 was viewed several times. So, in that case, the query results should be post 3, post 2, post 1, and 4. So, this should be cleared or grouped by, and it's not that easy to write that Eloquent or SQL query.

So, when I gave that task, that was out was this PHPStorm. So, this was the result of that junior developer:

```php
<?php

namespace App\Http\Controllers;

use App\Models\PostView;

class PostViewController extends Controller
{
    public function index()
    {
        $views = PostView::orderBy('updated_at', 'desc')
            ->has('post')
            ->with('post')
            ->get();

        $posts = collect();

        foreach ($views as $view) {
            if (! $posts->contains('id', $view->post->id)) {
                $posts->push($view->post);
            }
        }

        $result = $posts->take(4);

        return view('posts.index', compact('result'));
    }
}
```

Counting, getting all the posts ordered by `updated_at`, which is ok, fine—it's the same as `id` usually; checking that `has('post')`, that is not soft-deleted by getting that relationship with `post`; and then doing `foreach` in PHP, not in Eloquent or not in the database anymore, just checking if the `id` is not... it's not the same, so it's not in array, it's not in a collection, then we're pushing that record to the collection, and then after all of that, we're taking four results.

Yeah, you can maybe laugh at that, maybe comment on that. It works, it generally works, but I've seen too many examples over my years of developing of developers, especially junior developers, just doing the query or doing a few actions like that, they get the result and they're fine with that.

What happens in reality was described with this structure. What if there are millions of views? So, what if one user has viewed... I don't know, system is 10 years old, and they viewed 100 thousands of time? What happens? It gets all hundred thousand or million entries, then it goes `foreach` through all of them, and forms the array, the collection of another million. Well, it is grouped by, and then it takes four. So, million operations, million operations, and then to take four entries! Well, it's not exactly million operations, but I mean operation with millions of records. So, that is totally not efficient, and it would probably break and would be a performance issue in real-life system for millions of records. So, that's a problem.

Now, let me show you the solution. What's... what's the solution here? How to make it better and how to make it work?

So, we probably assume, and we know, that it should give one query, one Eloquent or `DB` table or `DB` query statement. And the tricky part here is that you have to use SQL. It's not... it's not just Eloquent. The basis of all the Eloquent queries, all the `DB` queries, is just SQL—well, MySQL or whatever database you prefer.

So, let's get to Sequel Pro. Sequel Pro prepare the query, which does exactly what we need:

```sql
SELECT user_id, post_id, MAX(id) as max_id
FROM post_views
WHERE user_id = 1
GROUP BY post_id
ORDER BY max_id DESC
LIMIT 4;
```

We're selecting `user_id` 1, same thing, grouping by `post_id`. And this is the most important part: `ORDER BY MAX(id)`. What it does: it groups records by post, and then for every post, there will be a few records, and that would be ordered by `MAX(id)`. Well, it's maybe hard to explain, but yeah, you can try it out. So, 3, 2, 1, and 4 is the result, and that is exactly what we need.

So, from this... from these two rows, only the latest one is taken, and this is, well, one entry... one entry per each row. If, for example, if we change that to 4, let's try it out. The result should be 3, 2, 4, and 5, right? Let's test it out on `user_id` 2: 4 and 5, yep, as needed!

So, that's step one: how to... how do you write that in SQL? Now, how to transform that to Eloquent? That's step two. And there will be also step three. And I have the result here, but I will show it to you one by one.

So, this... so, same, really similar query, the beginning of it:

```php
<?php

namespace App\Http\Controllers;

use App\Models\PostView;

class PostViewController extends Controller
{
    public function index()
    {
        $posts = PostView::where('user_id', 1)
            ->has('post')
            ->with('post')
            ->select('post_id')
            ->groupBy('post_id')
            ->orderByRaw('MAX(id) DESC')
            ->take(4)
            ->get()
            ->map(function ($item) {
                return $item->post;
            });

        return view('posts.index', compact('posts'));
    }
}
```

So, `where('user_id', 1)`, `has('post')`, `with('post')`... that is fine. This is important: `select('post_id')`. We need to select `post_id` and only `post_id`, because it's grouping by the column. So, if we select anything like that, so `id` and `post_id`, it will throw an error because of `GROUP BY` clause—some MySQL magic. So, yeah, that should be the result. So, we're selecting only `post_id`, but we're selecting it with `post`. So, the result will be selected `post_id` field with relationship to `post`.

Then, we're grouping by `post_id`, and this is the main part: `orderByRaw()` sentence. Not sure if you noticed, but in Eloquent, you can do not only `orderBy()`, but `orderByRaw()`. And in this case, we're ordering by whatever we need.

Then, we `take(4)`. So, instead of this thing after everything taking four, we're just limiting results to four. And then we're doing `get()`.

And this is the final part, the part three. As I said, we need in this result... the task is to get the posts, not the post IDs. So, in the first result by junior developer, the result was correct: it was actually the object of posts, not the views. So, we need to transform that somehow, and here we have collection, Eloquent collection... or like Laravel collection function called `map()`, which does mapping. Basically, it's the same as `foreach`, really similar. So, doing `foreach` through all those objects, and then transforming it to whatever we want. So, `$item->post` is exactly what contains the post, and this would be the actual result of that query.

So, instead of three operations—getting the records, doing `foreach`, and then taking them—we'll do that all in one query!

And I thought, in general, as a final note on this video, I thought that writing Eloquent queries is probably the most tricky part of junior developer path, because it's not documented like that anywhere—it's just bits and pieces here and there. So, you have to stick it all together and try to write efficient queries, then debug them with Debugbar, and basically deliver the results.

So, I'm thinking: was it interesting for you? Should I shoot more videos like this with practical examples? Or maybe should, of course, just specifically on that: on writing efficient `SELECT` queries with things like `GROUP BY` and for more difficult structures? If so, then write in the comments on YouTube video. And yeah, see you in the next videos!

---

---

## Chapter 34: Polymorphic Relations in Eloquent – Photos for Posts and Products

In this lesson, we're going to talk about polymorphic relations in Eloquent. It's a pretty difficult topic; it's kind of within the basic relationship types of Eloquent, but a lot of people don't really understand how are they used and when are they used instead of doing like `belongsTo()` relationship.

So, let me show you a real example, and I have a project for you here. We have two database tables: `posts` and `products`. They are really, really simple—only one field, `posts` title, and `product` name, and timestamps. Now, you have to add a third table called `photos`, and the interesting, tricky part is that a photo can belong to a post or to a product. So, like, photo can be for basically anything—it could be `Post`, it could be `Product`, it could be `User` in the future, or something else. So, photos would be kind of relationship to any table potentially. And how you can do that? Let's get into some coding or options.

So, first thing: how you would do that would be database table `posts_photos` or actually, yeah, `photos_posts`, something like that. So, `post_photos`, and then do something like:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_photos', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('post_id')->constrained();
            $table->timestamps();
        });
    }
};
```

And then another table like `product_photos` or `products_photos`, similar, but just `product_id`. And that is fine, and you can get away with that until you have a third table or a fourth table. So, what would you do then? So, `users_photos`, and then another table, `users_photos`, and `user_id`. What if in the future there are like comments photos, profile photos, whatever?

So, for those types of relationships, you can use polymorphic relations, or kind of an intermediate way would be to have one table, `photos`, and combine all the fields into one table:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->foreignId('user_id')->nullable()->constrained();
            $table->foreignId('product_id')->nullable()->constrained();
            $table->foreignId('post_id')->nullable()->constrained();
            $table->timestamps();
        });
    }
};
```

So, `user_id`, `product_id`, or `post_id`... `post_id`, `product_id`, or `user_id`. And all of those three would be foreign keys to separate tables, and all of them will be nullable. So, at each point, with every row, only one of them would be filled in. This is okay, but then you have two problems: first, you have three fields, and for every field, for every potential relationship, you have to add one more field, and then you have kind of too many columns which you don't actually use and don't actually need—so, three columns instead of one.

So, for that, polymorphic relations are used. And the polymorphic way of doing that is to have two fields which would represent any... any column, which would be `imageable_id` and `imageable_type`. So, this is actually `photo` photo—it would be a better name. So, `imageable` is the relationship name, then `-able` is kind of a reserved word, reserved part of the word, and then you specify `id` and `type`. An `id` would refer to the `id` of any of those tables (`posts`, `products`, or `users`), and `type` would define the model—so, which belongs to photo, to product, to post, or to user.

This is how it looks in a real database, as I've showed you. So, this is table `photos` in my case in my project—I will show you how it looks in the code later—but let's start from the database. So, `imageable_id` 9 and `imageable_type` `App\Models\Post` means that this photo belongs to table `posts` with `id` 9. Similarly, `imageable_type` `App\Models\Product` and `imageable_id` 7 means that it's product with `id` 7. And with this structure, you can specify photos for any type of model, anytime in the future, without changing the structure of the database. You just specify the model here, a product, which corresponds to your Eloquent model in Laravel.

This is our PHPStorm and the code, and let's start from the database structure in migration. So, this is the schema for `photos` for our polymorphic relations table:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->morphs('imageable');
            $table->timestamps();
        });
    }
};
```

And these are two fields that we care about: that's `imageable_id` and `imageable_type`. And `imageable_id` is integer, and `imageable_type` is a string. And notice one important thing: there is no actual foreign key here, because it can relate to any table, so you cannot directly relate the foreign key to a specific table. So, that's a kind of a trick of polymorphic relationships, which are not exactly relationships on a database layer level—some even call them like fake relations or something like that.

So, this is the structure. And then in the model, you do this: so, you put the `$fillable` in here, and then you specify the relationship with exactly the same name as the column prefix. So, this prefix `imageable` should correspond to the same name of the function, and then you specify `morphTo()`.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Photo extends Model
{
    protected $fillable = ['filename', 'imageable_id', 'imageable_type'];

    public function imageable(): MorphTo
    {
        return $this->morphTo();
    }
}
```

In this case, you don't have to specify any parameters. Like `belongsTo()`, you have to specify model; `morphTo()`, you don't have to specify model, because it's part of this function, and it can relate to any model depending on the column value.

And other models, we do the separate things. So, it's pretty similar to `belongsTo()` and `hasMany()` relationships or one-to-many, but instead of `hasMany()`, we're doing `morphMany()`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Post extends Model
{
    protected $fillable = ['title'];

    public function photos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'imageable');
    }
}
```

This function means kind of that it's morphed to a `Photo` model, which is this one, with field called `imageable`—it's not field, it's a relationship name. It's a little more complicated than `hasMany()`, but well, you get the idea. So, `Post` `morphMany()` to `Photo`s, and `Product` also `morphMany()` to the same photo, to the same relationship:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Product extends Model
{
    protected $fillable = ['name'];

    public function photos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'imageable');
    }
}
```

So, basically, this line is copied and pasted from this model to this model, and this is the structure on Eloquent and database migration levels.

Finally, let's take a look how to use the relationship. So, we've set all up, now how to use it? Here's my project visually: it's a list of posts related to photos, and also lists of products with the same thing—so, product list with photos and post list with photos. And controller code is pretty simple: so, get all posts with that relationship `photos`, which we've described here `morphMany()`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;

class PostController extends Controller
{
    public function index()
    {
        $posts = Post::with('photos')->get();

        return view('posts.index', compact('posts'));
    }
}
```

In the Blade... so, on the Blade list, you just do pretty much the same thing as you would do with `hasMany()`, with one-to-many relationship:

```blade
@foreach ($posts as $post)
    <h2>{{ $post->title }}</h2>
    @foreach ($post->photos as $photo)
        <img src="{{ $photo->filename }}" alt="Photo" />
    @endforeach
@endforeach
```

For each `$post->photos`, and then `$photo` is the object of model called `Photo`, which you can use any fields of—you have access to that `filename` field, and you can do whatever you want with it. So, similar with `ProductController`. `ProductController` also same thing: get products with photos and view them as a table.

Final thing: how to create the record? It's also really simple. Create post form... actually, it should work, create post form: `Post::create()`, I think it should. `Post::create()` has a `title`, and then you can specify file—for simplicity, I didn't do the upload, but comma-separated list. So, here we go, it saved the record, and how did it save that? This is the code:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function store(Request $request)
    {
        $post = Post::create([
            'title' => $request->input('title'),
        ]);

        $photos = explode(',', $request->input('photos'));

        foreach ($photos as $photoFilename) {
            $post->photos()->create([
                'filename' => trim($photoFilename),
            ]);
        }

        return redirect()->route('posts.index');
    }
}
```

So, you create the post, then you have the photos as array, and then for each of those arrays, you create a new record and `Photo` with those two fields specified. So, these two fields are what's important for us: so `post_id`, and then you specify that it is a post photo, not a product photo, not a user photo, but specifically post photo.

And in our database table, it is saved as a record, so we have two records for the same post, and it's related by polymorphic relationship to post photo, to post.

So, in a nutshell, this is the theory behind polymorphic relationships. Again, I will recap: you should use that if you have a relationship to potentially many tables, two or more, and it may be more convenient way to handle it.

---
