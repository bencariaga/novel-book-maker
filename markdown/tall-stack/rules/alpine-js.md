# Alpine.js

## Alpine.js as an Alternative to Livewire for Dynamic Forms

Hello guys, today in this video I want to show you an example reminding you of some tech stack choice that is really underrated in Laravel community and in general in JavaScript world, which is Alpine.js. Usually, Alpine.js is tied together with Livewire because it comes from the same author, Caleb Porzio. In a typical `composer.json` of a Laravel project with Livewire starter kit, you may find this, which means that some Alpine is already under the hood.

Recently, I had a case which I want to show you where AI agent Claude Code generated this complex form for me with Alpine.js without Livewire. So, this is an example of how you can use a typical Blade form with Alpine on top for some dynamic behavior. This means if you have a regular Laravel project with Blade without React, without Vue.js, and you don't want to learn them, but you still want to have some JavaScript with some very small dynamic things on the website, Alpine.js is exactly for that case.

So, here's a form to add a recipe. This is a zoomed-in version. Let's fill something in with fake fill extension: some tags, some ingredients. And then I can add an ingredient. So, this is Alpine.js. We add something, something, quantity. This is probably too much zoomed in because dropdowns are on top of one another. Then, a similar thing: add step. So, this is Alpine.js as well.

And for example, if we save that, this is the page to view that recipe. And then in the edit form, you can choose more or less ingredients. So, for example, we can delete the ingredient, and for now it's deleted only with JavaScript. The submission of the form only then saves the data, updates the recipe, and then we have only one ingredient.

This is a Livewire starter kit. If you do something like that with Livewire—for example, add step and then you add a new item to the array of Livewire instructions—it will call server-side. This is how Livewire works. If you do that with Alpine, you're working with a local JavaScript array of instructions, and only then, after I submit the whole form, it gets submitted to the server. So basically, you're working locally with JavaScript, which is exactly the point of such a dynamic form.

So, let me show you the code of that page. This project itself is a Livewire starter kit, but this specific page is `RecipeController`, a regular controller in `routes/web.php`:

```php
use App\Http\Controllers\RecipeController;
use Illuminate\Support\Facades\Route;

Route::resource('recipes', RecipeController::class);
```

We have `Route::resource()`, and this is kind of a side note: you can use a Livewire starter kit, but inside of that, you can do Laravel controllers without any Livewire. This is one of the reasons why there's no Blade starter kit in Laravel 12; the Livewire starter kit is considered to be that thing.

So yeah, we have a controller with `create()` and then `edit()` forms with route model binding here, as you can see:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\Request;

class RecipeController extends Controller
{
    public function edit(Recipe $recipe)
    {
        return view('recipes.edit', compact('recipe'));
    }

    public function update(Request $request, Recipe $recipe)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'ingredients' => 'array',
            'instructions' => 'array',
        ]);

        $recipe->update($validated);

        return redirect()->route('recipes.show', $recipe);
    }
}
```

So, there is no Livewire here. And if we go to that `edit.blade.php`, it uses the same layout `layouts.app` from the Livewire starter kit. But inside of that file, you cannot find any `wire:...` attributes or directives. So, it's not Livewire; it's just Alpine.

And where do we see Alpine here? First, we see some PHP operations to have the collection map through recipe ingredients and recipe instructions. To be honest, I would probably move that to the controller method in the edit form. As I said, this code is not mine. It's written by Claude Code fully for one of the experiments. So, I sometimes feel in the shoes of a code reviewer, like I used to do more often on this channel, but I was reviewing junior code. Now, quite often I review AI-written code, which is quite good actually. But we have to pay attention to the details.

Unexpectedly, I didn't ask for that; Claude Code generated Alpine here like this:

```html
<form action="{{ route('recipes.update', $recipe) }}" method="POST" x-data="{
    ingredients: {{ Js::from($recipe->ingredients) }},
    instructions: {{ Js::from($recipe->instructions) }},
    addIngredient() {
        this.ingredients.push({ name: '', quantity: '' });
    },
    removeIngredient(index) {
        this.ingredients.splice(index, 1);
    }
}">
    @csrf
    @method('PUT')
    <!-- Form fields -->
</form>
```

So, we have a regular form with an `action` route. This is not a dynamic framework page—no React or Vue.js or Livewire. But inside we have local variables. This is how you define data in Alpine.js using `x-data`. So, we have `ingredients`, `instructions`, and then methods to add or remove something. And those methods work with local `this.instructions` and `this.ingredients`, and also moving instructions. So basically, these two local variables are the main things in that Alpine.js component. Whenever you have `x-data`, everything inside of that element is considered an Alpine.js component.

And then if we scroll down to ingredients, for example Flux button—it does use Flux components, the free version of Flux—here we find this `@click="addIngredient"`, and that `addIngredient` is the function defined earlier, as you saw in the Alpine.js component:

```html
<button type="button" @click="addIngredient">Add Ingredient</button>
```

So basically, if you haven't seen Alpine.js in action before, it's not using separate components; it's all kind of inline in the same `<div>` or `<form>` in this case, and the methods are defined on top, and then everywhere inside of that form, we can use those methods like this or perform some Alpine.js inline operations.

So, this is Alpine.js code for a loop for ingredient:

```html
<template x-for="(ingredient, index) in ingredients" :key="index">
    <div>
        <input type="text" :name="`ingredients[${index}][name]`" x-model="ingredient.name" />
        <input type="text" :name="`ingredients[${index}][quantity]`" x-model="ingredient.quantity" />
        <button type="button" @click="removeIngredient(index)">Remove</button>
    </div>
</template>
```

We show `x-model="ingredient.name"`, then `x-model="ingredient.quantity"`, and so on.

The main idea and benefit of Alpine.js in my opinion is it feels similar to React or Vue with syntaxes like this where you define the variable and the data binding with `x-model`, but it doesn't require extra components or thinking about the frontend build structure. It's all inside the same Blade file.

So, you saw the loop of ingredients, and then also at the bottom we have a button with `@click="removeIngredient(index)"`, which is another method inside of the same Alpine component. Same down below with instructions: `<template>` for instruction index, and then pretty similar code.

At the end of that whole page, we have just a regular `<form>`, and there's no custom JavaScript here at the bottom or on top. The same inputs which you dynamically work with in Alpine.js are provided as form data in a regular Laravel action to the `update()` method of `RecipeController`.

Here's that method which then performs the update with just regular `$request` and validated data.

So yeah, this is what I want to emphasize and show Alpine.js in action with the idea that you can use it outside of Livewire. You can install it separately without Livewire, or if you're using a Livewire starter kit which contains Alpine, you can create a regular Blade page and then add `x-data` with Alpine.js inside.

You can learn more about Alpine.js, of course, on its official website. This is a very simple example, like a Hello World counter:

```html
<div x-data="{ count: 0 }">
    <button @click="count++">Increment</button>
    <span x-text="count"></span>
</div>
```

So, you define `x-data` with data, and then inside you do `x-text` or whatever with Alpine. So, this actually works.

And then in the docs, we have more directives and more things you need to learn. Or you may prefer my way of teaching. I have a course on Alpine.js on Laravel Daily. Actually a very old course from 2022. But at the same time, Alpine didn't change since then. If you find in the course any details that are actually changed, please report in the comments. But from my understanding, Alpine.js is pretty stable for basically many years because it's a small library just for these types of operations.

So, if you prefer my way of teaching in video in 1 hour, I will link that course in the description below.

What do you think about Alpine.js? Are you using it in your projects, or what maybe are the reasons why you're not using that? Let's discuss all of that in the comments below. That's it for this time, and see you guys in other videos!

---

---

## Combining Alpine.js with Blade Components

Hello guys! What you're about to see now is another free lesson from my latest course about Alpine.js, and specifically about examples of how to use Alpine.js as part of Blade components. They can be stacked together in a really well-structured way, and I will show you a few examples from open-source projects on how they use that and how to use Alpine.js to be reusable in Blade.

If you want the full course about Alpine.js from scratch in a practical way, the link will be in the description below. And now, let's get into the video!

In this video, I want to expand on a topic which we have touched briefly in a previous lesson: how to use Alpine in Blade components. And I will show you two examples of that.

The first example is from the same Laravel.io portal. They have a Blade component called `community-member`. If we go to the Laravel.io homepage, this is one community member—each avatar is one random member from the community. And when you mouse over the member, it shows some information. So, that is done with Alpine.

Inside of the `community-member` Blade component, it has `<x-avatar>`—so showing the avatar. This is another Blade component with `@mouseover="active = memberId"`—and I will show you in a minute where that `$memberId` comes from—and `@mouseleave="active = false"`:

```html
<x-avatar 
    @mouseover="active = {{ $member->id }}" 
    @mouseleave="active = false" 
/>
```

Now, this `community-member` Blade component is used in another Blade component, kind of like a parent component called `community-members`—so the list, or in fact, five lists. So, there's members 0, 1, 2, 3, and 4, and each represents the row of avatars.

So, `@foreach` of the first row of avatars, it loads the `community-member` Blade component. And this is where the `x-data` is initialized as Alpine. So, by default, that Alpine component is all of the members' avatars, and by default, `active` is `false`, which means no member needs to show their information until someone mouses over them:

```html
<div x-data="{ active: false }">
    @foreach ($members as $member)
        <x-community-member :member="$member" />
    @endforeach
</div>
```

So, if we go back to the Blade component itself, this is what is happening: on mouseover, `active` variable equals `$member->id`, and that `$member->id` is passed here to the Blade component. And then this `active` variable equals `false` or a specific `$member->id`.

Then, that whole list of members is used in the `home.blade.php` like this, just `<x-community-members />`, which is taking half of the screen on the right.

So, this is an example of how you can use Alpine in the Blade component, which is used in another parent Blade component that is actually initializing `x-data`. And as you saw in previous lessons, the Alpine itself is initialized via `package.json` globally via NPM in Laravel.io.

Another interesting example of a Blade component comes from Laravel Jetstream. Whenever there's something submitted on some form, it shows the action message like "Saved", which disappears in a second or so. It is a simple, just text-based message, and this is inside of a Blade component called `action-message`.

The Alpine is only in itself inside, so we have `x-data` shown or not for that action message:

```html
<div x-data="{ shown: false, timeout: null }"
     x-init="@this.on('saved', () => { clearTimeout(timeout); shown = true; timeout = setTimeout(() => { shown = false }, 2000); })"
     x-show.transition.out.opacity.duration.1500ms="shown"
     style="display: none;">
    {{ $slot->isEmpty() ? 'Saved.' : $slot }}
</div>
```

And then it has quite a lot of JavaScript and complicated logic inside. So, it sets the timeout of two seconds, and then after those two seconds, `shown` is `false`, which means that `x-show` would be `false` if `shown` is `false`, which means it will disappear in one and a half seconds. It has also some transition elements, some effects, and also the Blade component's properties.

And `action-message` is used in whatever form. So, for example, for Livewire, it is used in updating the team name, so it shows "Saved" text and then disappears in a few seconds; update password form, the same logic; update profile information; log out other browser sessions; API token manager; and member manager.

So, to avoid repeating the same code, it does make a perfect sense to have it as a Blade component. And since it has Alpine logic for the dynamic effects, it makes sense to have `x-data` inside of that `action-message` component.

So, combining Blade components and Alpine effects is pretty powerful if you look at those examples.

---

---

## Using Alpine.js Instead of Livewire for Client-Side Toggle Behavior

Hello guys, a few weeks ago on this channel, I introduced a new Livewire component to generate passwords, and what it does is it generates the password, and then you can click show or hide to make the password visible.

But then in the comments, one of the YouTube viewers, Alex, commented this: that it's possible to create something like that with Alpine, at least part of that deal. So generate the password—it actually needs the backend logic to generate the password, but this one, this eye icon, doesn't really do any logic on the backend. It doesn't generate the password; it just works with show or hide, right? And we can do that in the browser with JavaScript, so for that, there is no need to use Livewire.

And in this video, I will show you how exactly—it's pretty easy, and I will use Alpine.js for that. You could use whatever, jQuery, plain JavaScript, whatever you want, but my example will be Alpine.js.

And the reason for that, if you open the console of the browser, so the Network tab, and if you see the network requests: so first, we load the page and there are requests for everything with CSS and everything. Then, when we click generate, there's a separate API request to generate in the Livewire component.

In the Blade file, there's `wire:click="toggleVisible"`, which is just a shortcut to update `$visible`, this parameter of the Livewire component, between `true` or `false`, so a real toggle:

```php
<?php

namespace App\Livewire;

use Livewire\Component;

class PasswordGenerator extends Component
{
    public bool $visible = false;

    public function toggleVisible(): void
    {
        $this->visible = ! $this->visible;
    }
}
```

And to do that, there is an API request, or in fact a server request, which redraws all the component. So why don't we do that in just Alpine.js?

And Alpine.js, for those of you who don't know, is from the same creator of Livewire, Caleb, and it's kind of a replacement of jQuery or plain JavaScript for small dynamic things like this one: show/hide something, open/close something. The goal of that is just you include Alpine from CDN—or you may choose not the CDN version, but anyway—the easiest way, you just include the script:

```html
<script src="//unpkg.com/alpinejs" defer></script>
```

And then in your HTML tags, in Blade in our case, you define some logic of open/close, show/hide, or something. So let me do exactly that. We copy that CDN link to the main Blade file, which is `tailwind.blade.php` in our case, so let's put it at the top here.

And then we add a variable for this specific `<div>` of button visible/invisible, so we define the Alpine variable of `x-data="{ show: false }"`: a structure of, for example, `show` `true` or `false`, `showPassword`.

And then we change this from the Blade and PHP parameter to just using the `show`, so `show` `text` or `password` like this:

```html
<div x-data="{ show: false }">
    <input :type="show ? 'text' : 'password'" />
</div>
```

And then we need to add this here, that's the final syntax. And then on the click of that button, instead of `wire:click="toggle"`, we would do `@click` in Alpine. We define the method of `show = ! show`, so `true` or `false`, the same toggle:

```html
<button type="button" @click="show = ! show">
    <!-- Icon -->
</button>
```

And we copy and paste the same thing to another icon, so it's visible or invisible. And we also change the class of `hidden`, visible or not visible with class, so we remove `hidden` / visible and we add `:class="{ 'hidden': ! show, 'block': show }"` like this, that should be the syntax:

```html
<svg :class="{ 'hidden': ! show, 'block': show }" ...></svg>
<svg :class="{ 'hidden': show, 'block': ! show }" ...></svg>
```

And then `hidden` class will be in case of `! show`, and then `block` class will be in case of `show` `true`. And we copy and paste, but with different opposite values into here: click, and then `hidden` `show`, `block` `! show`.

Let's refresh the page. We refresh the page, we generate the password, cool. Now we click: it is hidden. We click again: it is shown. Cool, right?

It's just the first setting is incorrect, so generate that should be hidden by default. So what we need to change here is `show: true` default to `show: false`. Refresh, generate, `show: false`, cool.

And now if we click here, you see there's no API request, there is no AJAX request to the server, and that was the actual goal: to avoid a server request for a simple behavior of just show and hide something.

What do you think about this tip and Alpine.js in general? It actually gets more and more popular, with version 3 recently released. I'm thinking maybe I should create a separate course on Alpine in 2022. Shoot in the comments if you would purchase that course, then maybe I will get that on that list.

And that's it for now, see you guys in other videos!

---

---

## Building a Live Search with Laravel Scout and Alpine.js

Hello guys! Typical e-shops with a lot of products have search something like this: so you start typing, and then you see potential categories and products with prices. So today I will show you a demo project how to do something like that with Laravel with Laravel Scout and Alpine.js.

So this is our demo project based on Laravel Breeze, and first I will demonstrate and then we'll dive into the code. So again, I start typing "Lego" and I see category of Lego or products, and when I click here I land on category of products.

And this project is a new addition to our new project example section on Laravel Daily website, so this one is premium and you can see it here among other premium projects, which are six at the moment, which is only for premium members. But in this video, as usual, I will show you the main things that you need to know even if you don't have the full access to that repository.

So let's dive into the code. First, the database structure and some fake or more realistic data: we have `products` table with `category_id`, and then `categories` table with 10 categories seeded.

Then we have the search route which will be called from Alpine.js, and first I will show you the back end.

```php
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/search', SearchController::class)->name('search');
```

So we get the search, and then inside of that `SearchController`, which is invocable, we get `request()->input('query')`. And with Laravel Scout, all we need to do is launch `Category::search()` or `Product::search()`.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $query = $request->input('query');

        $categories = Category::search($query)->take(5)->get();
        $products = Product::search($query)->take(5)->get();

        return response()->json([
            'categories' => $categories,
            'products' => $products,
        ]);
    }
}
```

Inside of the models we have `use Searchable;`, and we have used Laravel Scout `Searchable` trait here and here. `toSearchableArray()` is defined similarly to `Category` model, same with `Product` model, almost identical:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

class Product extends Model
{
    use Searchable;

    public function toSearchableArray(): array
    {
        return [
            'id' => (int) $this->id,
            'name' => $this->name,
        ];
    }
}
```

So we define what is returned from Laravel Scout, and then `SearchController` itself returns JSON. You could classify that as API technically, but for this simple demo we've put it in `routes/web.php`, which is also fine in my opinion. I used to be much more strict until I saw something like that in one of the repositories of Taylor and Laravel team—was it Horizon or Telescope, I don't remember—they also used API controller in the `routes/web.php`, so no big deal.

Now, for those of you who don't know what Laravel Scout is: it's a first-party package to provide full-text search to Eloquent models, and that search may be provided by your own internal database, which is a `database` driver supporting MySQL and PostgreSQL, or you can use external search like Algolia, Meilisearch, or Typesense. For this simple demo we use Scout driver `database`, which means it will search within the same database.

So according to the documentation of Laravel Scout, you just install:

```bash
composer require laravel/scout
```

And then use `Searchable`, and that is basically enough to use `Category::search()` or `Product::search()` from controller.

So that's the back end. Now the front end: how to put that input field here on top? We use Laravel Breeze as a starter kit, which has a few Blade components on its own, and inside of the navigation Blade we just add our own Blade component we called `<x-search />`.

Inside of that `x-search`, which is in `resources/views/components/search.blade.php`, we have this Alpine.js structure. Of course, using Alpine.js is just one of the possible options how to implement that—you can use Vue.js, React.js, but Alpine feels almost like native JavaScript and you can define the same thing inside of the Blade without installing the full framework with a lot of dependencies. So this is where Alpine shines for this specific case of small JavaScript portion.

And another reason why we chose Alpine.js: it is installed in Laravel Breeze by default. Here in `package.json` you can see `alpinejs`, and then in the `resources/js/app.js` you see Alpine initialized:

```javascript
import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();
```

So we didn't need to install anything on top.

Now, what is this Alpine.js structure? If you're not familiar with Alpine.js at all, I have special course on Laravel Daily, *Practical Alpine from Scratch*, 1-hour video course which is from 2022, but actually Alpine didn't change since then. It's a small, friendly, easy-to-use, quick-to-learn framework, and this is probably the best example to showcase that.

So you define `x-data` which contains both properties and methods. So properties are these: so we have `searchQuery`, we have the `results`, and `isLoading: false`. So we define the variables with their initial values. Then we have internal kind of private method of `resetSearch()`, and then we have `search()` which calls that URL that we provided, that kind of API which is actually in `routes/web.php`, and then assigns to `this.results` the result of that JSON.

```html
<div x-data="{
        searchQuery: '',
        results: { categories: [], products: [] },
        isLoading: false,
        resetSearch() {
            this.searchQuery = '';
            this.results = { categories: [], products: [] };
        },
        search() {
            if (this.searchQuery.length < 2) {
                this.resetSearch();
                return;
            }
            this.isLoading = true;
            fetch('/search?query=' + this.searchQuery)
                .then(response => response.json())
                .then(data => {
                    this.results = data;
                    this.isLoading = false;
                });
        }
     }"
     @click.away="resetSearch()"
     @keydown.escape="resetSearch()">
```

And also on the `div` we provide a few more Alpine kind of tricks: `@click.away` or `@keydown.escape` resets the search, which basically hides that input.

And then the input itself is this `x-text-input`, which is a Blade component of Laravel Breeze which looks like this: so it's basically just input with a lot of Tailwind classes, so nothing really fancy here. But the main part is `x-model`—it's kind of similar to `v-model` in Vue.js or `wire:model` in Livewire—with Alpine it's `x-model` binding this to the property defined in the same file above. And then here we call that `search()` function after 300 milliseconds after the user has finished typing something:

```html
<x-text-input 
    x-model="searchQuery" 
    x-on:input.debounce.300ms="search()" 
    type="text" 
    placeholder="Search products..." />
```

And then below that input we show the results, but with condition: the condition is defined as `x-show`. So if the query is at least two characters, then we show the results. `<template x-if="...">` if we have `categories.length` then we show the categories, and this is a syntax for loop of Alpine.js `x-for`, and we show category name `x-text` with link to the category page. Similarly `results.products.length`, `x-if` and `x-for`. And finally `x-show="isLoading"` in case the search call takes longer:

```html
<div x-show="searchQuery.length >= 2" class="absolute z-50 mt-2 w-full bg-white rounded-md shadow-lg">
    <template x-if="results.categories.length > 0">
        <div class="p-2 border-b">
            <div class="font-bold text-xs text-gray-400 uppercase">Categories</div>
            <template x-for="category in results.categories" :key="category.id">
                <a :href="'/categories/' + category.id" class="block px-4 py-2 hover:bg-gray-100" x-text="category.name"></a>
            </template>
        </div>
    </template>

    <template x-if="results.products.length > 0">
        <div class="p-2">
            <div class="font-bold text-xs text-gray-400 uppercase">Products</div>
            <template x-for="product in results.products" :key="product.id">
                <a :href="'/products/' + product.id" class="block px-4 py-2 hover:bg-gray-100" x-text="product.name"></a>
            </template>
        </div>
    </template>

    <div x-show="isLoading" class="p-4 text-sm text-gray-500">
        Loading...
    </div>
</div>
```

So again, if we start typing "Technic" for example, if I click away, then that is hidden and reset the search, and then we can again start typing for something else.

So yeah, basically that's all you need to know from that demo project! It's Alpine.js with Laravel Scout on the back end with a simple controller of Laravel. What do you think? Would you have done something differently or you want maybe us to expand on this with some more functionality? Then let's discuss in the comments below.

And as I mentioned, the full source, the access to the repository is available for premium members along with other premium projects in project examples section of Laravel Daily website. We will expand it with more demo projects, so if you have any ideas what you want to see there, also be active in the comments.

That's it for this time, and see you guys in other videos!

---
