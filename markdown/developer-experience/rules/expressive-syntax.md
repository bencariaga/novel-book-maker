# Expressive Laravel Syntax and One-Liners

Hello guys! Everyone likes shorter code, right? But it still has to be readable, so Laravel has a lot of helpers and small details that you should know to be able to write so-called one-liners or one sentences, so to speak. So instead of having two sentences or instead of having an `if` statement or instead of having a loop, it is possible to sometimes get away with one line or one sentence of code. In this video, I will show you a few of such examples from various topics.

Let's go with number one: shorter way to write `abort(404)` if something is not found in Eloquent. So sometimes I see something like this: find by `$id`, and if there is no record found, `abort(404)`.

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;

class UserController extends Controller
{
    public function show(int $id)
    {
        $user = User::find($id);

        if (! $user) {
            abort(404);
        }

        return view('users.show', compact('user'));
    }
}

```

In Eloquent, there's a shorter way to do that. So for example, if the user is found, it shows the profile, but if the ID is not found, it shows a 404 page. It works okay, but you can get rid of this `if` statement and do `findOrFail()`. It will have the same result: that `findOrFail()` will show exactly 404. Refresh the page, nothing changes, and user 1 still shows the page. So that's a shorter one-liner:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;

class UserController extends Controller
{
    public function show(int $id)
    {
        $user = User::findOrFail($id);

        return view('users.show', compact('user'));
    }
}

```

Very similar situation: what if you're looking for the first record by some condition, and then if it's not found, 404? Again, Eloquent can help you with `firstOrFail()`. So there's `findOrFail()`, and there's also `firstOrFail()`. So same thing, you don't need to have an `if` statement, so this is a one-liner to go with:

```php
<?php

$user = User::where('email', $request->email)->firstOrFail();

```

Another example I see quite often is these three sentences: getting the first of something, if it exists, it's okay, if it doesn't exist, then we create a record.

```php
<?php

$user = User::where('username', $request->username)->first();

if (! $user) {
    $user = User::create([
        'username' => $request->username,
        'email' => $request->email,
        'password' => bcrypt($request->password),
    ]);
}

```

So the result of all of that should be the record, either newly created or already existing. And for that, again, Eloquent has a method that can allow you to do that in one line: `firstOrCreate()`, like this. And it has two parameters: condition and new record fields. So condition should be an array, and then new fields should be an array. So the first array should be `username` is `$request->username`—these—and we don't need a `where()` condition anymore. So `User::firstOrCreate()`, `username` equals `$request->username`, and if it's not found by `username`, then we put in all the elements of the second array into this parameter, and that's it! So instead of three sentences, we have one sentence in Eloquent:

```php
<?php

$user = User::firstOrCreate(
    ['username' => $request->username],
    [
        'email' => $request->email,
        'password' => bcrypt($request->password),
    ]
);

```

A very similar example is for updating or creating a record: so if it's found by `username`, then we update some data, otherwise we create the whole record including that field. This example is pretty artificial and not really realistic—so to update email and password on the username—but still, structurally, let's take a look. Similar to `firstOrCreate()`, there's also `updateOrCreate()`. So `updateOrCreate()`, and again, it has two parameters of arrays: first, what to search for—so only `username`, let's just copy this into here and remove all the others, so no email and password—so we search for `username`, and if it's found, then we have email and password to be updated:

```php
<?php

$user = User::updateOrCreate(
    ['username' => $request->username],
    [
        'email' => $request->email,
        'password' => bcrypt($request->password),
    ]
);

```

So it works like this: if the record by the first conditions is found, then it is updated with those fields in the second array. If it's not found, then it is created; the whole record is created with all the merged attributes of all two arrays. So instead of `if`/`else`, we have something like this.

Another shorter one-liner: this example will be from a one-liner to a shorter one-liner. I often see that when creating a task, people are providing the parent ID directly in the array:

```php
<?php

Task::create([
    'user_id' => auth()->id(),
    'title' => $request->title,
]);

```

There is a shorter way to do that if you use a `HasMany` relationship. So in this example, `Task` belongs to a `User`, and then `User` has many `Task`s. So if we go to the `User` model, create the relationship of `hasMany(Task::class)`, return this `HasMany` class like this:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Model
{
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}

```

Then what we can do is to use a parent record, which in our case is `auth()->user()`, which returns the `User` model object, and then go `tasks()->create()` like this:

```php
<?php

auth()->user()->tasks()->create([
    'title' => $request->title,
]);

```

So we don't need to specify `user_id` anymore—it comes from `auth()->user()`—and then we need to provide only one parameter of the data, or like one less parameter in the array. So you don't need to provide the parent ID record; it's a bit shorter.

Next one-liner I will show directly from my GitHub repository with Laravel tips, and there are a total of 126 tips, so I will link that in the description below for those of you who haven't seen that. And I thought to show it from GitHub because it would take quite a lot of time to set up the whole situation locally; I better spend that time shooting the next video!

So, a one-liner with a pivot table with an extra relationship: imagine a scenario where `User` belongs to many `Role`s, pretty typical, but `User` may have different roles in different teams. So for example, `role_user` is a pivot table of `Role` and `User`, and then inside of that pivot table, there is a `team_id` field belonging to a `Team`, or it could be a company or something like that.

So if you specify the pivot table as a separate Eloquent model which extends not `Model`, but extends `Pivot`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class RoleUser extends Pivot
{
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}

```

Inside of that, you can define a `belongsTo()` relationship, and then this one-liner is the result. First time I've seen it and I've done it, it felt like totally like a joke that this line would actually work, but it does work:

```php
<?php

$teamName = $user->roles()->first()->pivot->team->name;

```

So we get the user, we get user roles, we get the first role which returns us the object of `Role`, then we get the `pivot` table from that, then we get the relationship to the `team` from this, and then we get the team `name`.

Next one-liner is for those of you who use factories for seeding some fake data, and in Laravel 8, it became a really short syntax to create records with `HasMany` relationships. So for example, if you want to seed a user with three random posts, you just use `has()`, then parent factory, child factory, count of how many records you want—done! Isn't it a short one-liner?

```php
<?php

User::factory()->has(Post::factory()->count(3))->create();

```

But it can be even shorter with magic methods like this:

```php
<?php

User::factory()->hasPosts(3)->create();

```

So create a user with three posts, which is a `HasMany` relationship like this, and there are a few parameters that you can provide: there is a state, or you can provide an additional array, or even pass parameters to that callback function. So a lot of stuff, but if you want to seed the factory relationship of parent and children, this is the way to go.

Finally, I want to show you a tweet with a one-liner using Laravel Collections. It is a very old topic, but I still see a lot of people doing long loops and `if` statements instead of using collections for some operations. So in this case, as you can see on the left, there is a `foreach` and `if`, and then if loop `last` or not `last`, then showing the comma or showing the "and" word. Instead of that, this is the result one-liner:

```php
<?php

$names = collect(['Alice', 'Bob', 'Charlie'])->join(', ', ' and ');

```

And if we follow that link from that tweet, there's a lot of available methods for manipulating collections. To be honest, the examples on the official documentation are not that realistic—it's not Eloquent records or something, it's more like numbers or "foo" or something. So if you want to dig deeper, search more about Eloquent collection examples and methods, or you can find a book on collections; I think it is called *Refactoring to Collections* by Adam Wathan. It's really old—it was released in 2016—but nothing changed in collection syntax since then. So if you want to avoid loops of `foreach`, `for`, and `if` statements, and want to have one-liners like this one, I suggest you at least try using collections.

If you have any more examples of one-liners, let's share them together with the audience, whether it's written by you or you saw something on Twitter or GitHub or some gist or whatever—share them below! Also share your ideas on what you'd like to see in next daily videos, because I'm shooting them daily now. I don't promise that I accept all the ideas because I have dozens of them every day, but still, I listen to you, I read the comments, so please be active!

If you want to support this channel, this daily video mission, subscribe to the channel and check out one of the three products that you can see on the screen. These are the products from my team and myself, and the more financial support I get there, the more time I personally have to go to the office every morning and shoot these daily videos like this one.

See you guys in other videos!

---
