# Laravel Collections

Hello guys. Today I want to talk to you about Laravel collections, and I have quite a lot of examples gathered at mylaravelexamples.com related to collection methods. And I've picked five of them, more popular ones with examples, so I would explain how they work, what are the actual usage examples of that. It will be `each`, `map`, `filter`, `push`, and also `mapWithKeys`.

Let's take a look how they work in real projects. And the first example is `map` method, and I have it as an example of Titan Nova packages with this sentence: so collection and then mapping through collection.

```php
<?php

namespace App\Nova;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Project
{
    public static array $projectTypes = [
        'Base Resource',
        'Resource Tool',
    ];

    public function getSlugs(): array
    {
        return collect(static::$projectTypes)
            ->map(function ($type) {
                return Str::slug($type);
            })
            ->toArray();
    }
}

```

If we click link to GitHub and open that full file, I will zoom it in a bit. So this is the array of project types, and then inside of that function, what do we do? First, transform the array into collection, Laravel collection. And then `map` means that we are going through each of the items and then transform it into something else. So the result of `map` is another collection with each collection item being equal to this what is returned. So basically, we're transforming this array to array of slugs, so `base-resource`, `resource-tool`, and stuff like that, and then we're transforming it back to the array.

And to demonstrate you the exact behavior, I've opened my Tinkerwell locally. You can use just general `artisan tinker` instead of Tinkerwell—this is more visual for you guys on YouTube. So I've recreated the same class, and if I launch that, the result is this: so array of `base-resource`, something. So if you, for example, do something here that is the result of sluggable string, string turn into slug. If, for example, we change this return, for example to `aaa.` something, everything will be prefixed with `aaa`. So see what `map` does. It's kind of like `foreach`, transforming this array or this collection into something else that you want.

And collection methods like `map` allow you to not use the `foreach` loop. So for example, older version of doing the same thing would be, for example:

```php
<?php

$slugs = [];

foreach (static::$projectTypes as $type) {
    $slugs[] = Str::slug($type);
}

return $slugs;

```

Same result, but with a bit more code instead of having one sentence. And also collection methods are good for chaining them, so you can do `map`, then you can do `toArray`, and then you can do something else, all in one sentence. So `map` is just one example.

Let me go to other examples. Another similar method to `map` is `mapWithKeys`. So what if you want to return the new collection with keys? So not just the values, but the keys. And this is an example from Christoph's LaraStreamers project, also open sourced on GitHub, and the link is here, and I will link, by the way, all of that in the description below. And here you have `mapWithKeys` from the collection of streams of items, and then you do some magic here, and then you return the date as key and item as value.

An example of that in my local, I've used the same, almost the same as project types in the previous, just a minute ago, but transformed it in a multi-dimensional array, or in fact it's transformed to collection. And what if you want to return not just sluggable those, but with IDs like this on the right?

```php
<?php

use Illuminate\Support\Collection;

$types = collect([
    ['id' => 1, 'name' => 'Base Resource'],
    ['id' => 2, 'name' => 'Resource Tool'],
]);

$result = $types->mapWithKeys(function ($item) {
    return [$item['id'] => $item['name']];
});

```

So you do `mapWithKeys`, and inside of that you return the array of key, which is name ID in this case, with value of whatever you want.

The method number three that we will take a look at is `filter`. And here's an example of Andrew Schmelyun Laravel job board where it's the list of listings of like job board ads, and then it's filtered by some conditions. So there is a listings collection get from the database, and then `filter`. And `filter` method accepts the item of the collection and should return `true` or `false`. If it returns `true`, then nothing happens. If it returns `false`, then that item is taken away, deleted from that collection.

So in this case, in listings collection, if that collection contains, if the title contains the query, the search query, then it is `true`, okay? If the company contains the query, it's also `true`. If the location contains query, it's also `true`. Otherwise, it's `false`.

```php
<?php

use App\Models\Listing;
use Illuminate\Support\Collection;

class ListingController
{
    public function search(Collection $listings, string $query): Collection
    {
        return $listings->filter(function (Listing $listing) use ($query) {
            if (str_contains(strtolower($listing->title), strtolower($query))) {
                return true;
            }

            if (str_contains(strtolower($listing->company), strtolower($query))) {
                return true;
            }

            if (str_contains(strtolower($listing->location), strtolower($query))) {
                return true;
            }

            return false;
        });
    }
}

```

And I have cloned that project locally. Here's how it looks, the job board. So I have added the search item, or let's start from the home page. So there are 49 jobs seeded, and if we search for example for "qui", there are 13 jobs because the filter works for us.

So let's try to play around with that. Here's my code in the PhpStorm. We can actually make it a bit shorter. So return `true` with three `if` statements, we could combine that into one: so return this or that or the other, so three conditions: listings company, location, or title. And then probably we shouldn't have those `if` statements.

```php
<?php

return $listings->filter(function (Listing $listing) use ($query) {
    $search = strtolower($query);

    return str_contains(strtolower($listing->title), $search)
        || str_contains(strtolower($listing->company), $search)
        || str_contains(strtolower($listing->location), $search);
});

```

And let's see if we didn't break anything. Refresh: same result, 13 jobs. So this is a bit shorter, but you get the idea. You should return `true` or `false` depending on some condition—in this case, lowering the title, whatever is uppercase or lowercase, and comparing that to the search query.

Keep in mind that all of those collection functions accept anonymous function closure function, and if you want to pass parameters into that, like in this case `$query`, you should use `use`. Because if we don't do that, then the `$query` parameter, `$query` variable would be undefined, although it is defined in the same method, in the same class. But inside of anonymous function, it is not seen until you actually pass it with `use` like this.

The next method that I wanted to show is `each`, and I usually see that actually in the seeders of the data, like in this job board as well.

```php
<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tags = Tag::factory(5)->create();

        User::factory(20)->create()->each(function (User $user) use ($tags) {
            Listing::factory(2)->create([
                'user_id' => $user->id,
            ])->each(function (Listing $listing) use ($tags) {
                $listing->tags()->attach(
                    $tags->random(2)
                );
            });
        });
    }
}

```

So this one, `each` on the collection is basically a shorter version of `foreach`. It would be `foreach` in Laravel or in Eloquent or in just PHP. So user factory create creates 20 users, and then for each of that user, and then function `$user` is a parameter, also we use `use` like in the example before that. And then for each of the user, we do some other action, so we create a listing. And then also there's `each` inside of that, so even third level. So for each of the user, we create the listing, and then for each of the listing, again function `$listing` is the parameter, `use ($tags)`, so the same tags from here, and then we add the tags to the listings. So this is probably the best example of collection methods that are chained, so you can combine this into one sentence, which is pretty readable instead of doing `foreach` then `foreach` and then another `foreach`.

Finally, I want to briefly show you the method `push`, which means that you can push some item into your collection. So it's similar to the example where I showed `foreach` and then adding the item into the collection without collection methods. So this is kind of similar, and I would debate that this could be transformed into a `map` probably.

```php
<?php

use App\Models\User;
use Illuminate\Support\Collection;

$users = new Collection();

$memberships->each(function ($membership) use ($users) {
    $users->push($membership->user);
});

$uniqueUsers = $users->unique('username');

```

So basically, you have an empty collection, and then for each of another collection from the database, you push some value into this collection: so just the collection relationship value membership user to a specific array, or specific collection in fact, of users. And then with that collection, you can do whatever, like another collection method of `unique('username')`. And this is an example from AgoraKit open source repository.

So these are short examples of collection methods based on examples from open source repositories. And generally, using those collection methods are kind of debatable, so you totally can get away without them. You can do `foreach` and `if` statements and write step by step, or you can do it a bit shorter and chain the methods with collection methods.

And until pretty recently, I was pretty skeptical about those collection methods. I was preferring to do that old style with PHP and `foreach` and all of that, but lately I've seen quite a lot of cool examples of collection methods, especially when they are chained into one sentence, pretty readable and shorter code. So I thought I would shoot this video with some examples to maybe convince you to at least try or take a look at the documentation of collection methods, which is actually in Laravel documentation, it's Collections, and then you can go to Available Methods.

There are a lot of methods. So if you go to `mapWithKeys`, for example, you see this example, which is okay, but a better thing is to learn from real examples. That's why I've created that laravelexamples.com, which you can take a look, and one of the sections is Collection Methods. So I've gathered the examples from open source repositories, and check them out.

And if you want to support my mission of this Laravel examples and daily YouTube videos, you can check out one of the three products that you can see on the screen now: QuickAdminPanel generator, Livewire workout set of components, and my courses on Teachable.

And see you guys in the next daily video here on YouTube.

---
