# Livewire

## Package Review: PowerGrid Livewire DataTables

Hello, guys! Today, we'll have a package review called PowerGrid Livewire DataTables. It will generate a data table, a beautiful data table based on Laravel Livewire, which will look something like this with filtering, edit buttons, downloading of Excel and CSV, search, sort, and stuff like that. It's pretty easy to use, so let's review Livewire PowerGrid in this demo video.

To install that, before that, we need to install Livewire. So, I have a demo project with just a simple page, which should have contained a users table in the controller. Let's imagine I planned the list of users paginated, and I thought to create a Blade table in `index.blade.php`, which is intentionally empty now.

So, let's install that package and see how it works. It's pretty easy if you use the default stuff, and then we will dive into a few customizations.

```bash
composer require livewire/livewire
```

First, then we go into the documentation of the package itself and do:

```bash
composer require power-components/livewire-powergrid
```

Then we publish the config. Let's publish everything: the config, the templates, maybe the views like this, languages, whatever; maybe in the future we will need it.

```bash
php artisan vendor:publish --tag=livewire-powergrid-config
```

Then in the configure section, you need to add not only Livewire styles and Livewire scripts, but also PowerGrid styles and PowerGrid scripts. So, in our main `app.blade.php`, which is the main layout, in the top section beforehand, we copy and paste `@livewireStyles` and PowerGrid styles, and at the bottom, `@livewireScripts` and PowerGrid scripts before `</body>` like this:

```html
<!DOCTYPE html>
<html>
<head>
    <!-- ... -->
    @livewireStyles
    @powerGridStyles
</head>
<body>
    <!-- ... -->

    @livewireScripts
    @powerGridScripts
</body>
</html>
```

Then we could configure Alpine.js, but it is configured by default, so we don't change anything here. We can choose our theme; by default, it's Tailwind CSS or Bootstrap 5. I will leave the default Tailwind CSS because I used Laravel Breeze as a starter kit for this project, and that's all the settings we need for now for our demo project.

Now, how to create that PowerGrid table? There's an Artisan command called `php artisan powergrid:create`. So, I paste it here, and it will open a wizard:

What would be the name of your component? It doesn't matter that much; let me call it `Users`.

Where would be the data from? So, it would be from model `User`, so we choose model.

Then we specify the model name, which is the same as the example, show models: `User`.

Should it create columns based on the `$fillable` property? In my `$fillable` property, I do have everything filled in the `User` model if we open it up: I have `name`, `email`, `password`, and also `role_id`. So, okay, I want those columns to be used, so yes.

And that's it! It created a file `app/Http/Livewire/Users.php`. It's a Livewire component, but in fact, it's a PowerGrid component, and to use it, all we need to do is copy `<livewire:users />` from here and paste it wherever we want. In our case, it's `index.blade.php`, so instead of that text, we do:

```html
<livewire:users />
```

We refresh the page. In my case, I have seeded a few users, like 10 or so, and we have a table. Pretty simple, right?

So, I didn't configure anything basically, but I still can search. For example, if I do "test" here, it is searchable, and then I can remove that filter. I can search for the `email` as well and other fields, and it still works. Then I can also go to the second page. I can also download the CSV or Excel, so it all works.

So, see how easy it is to use that package!

But there are a few customizations I would like to make. For example, `role_id` comes by default from the database table of `users`, and instead of having `1` or `2`, I would like to use the role name. How does that package handle relationships by default?

If we open that component of `Users.php`, the data source is defined as this:

```php
public function datasource(): ?Builder
{
    return User::query();
}
```

User query, but if you want to add more fields, you can join. So, you need to manually specify the join. In our case, it would be:

```php
public function datasource(): ?Builder
{
    return User::query()
        ->join('roles', 'users.role_id', '=', 'roles.id')
        ->select('users.*', 'roles.name as role');
}
```

And then you define the columns. The columns are defined in two places actually: `addColumns()` to just list off the columns, and then each column is defined with its own conditions and what to search for and stuff like that.

So, we change `role_id` to the field called `role` like this. We don't need any input range for search, so instead of `role_id`, we have `role`, and in here we also rename that to `role`.

If we refresh the table now—we refresh, and we have an error. Of course, the select should have a comma like this: list of users, and then `roles.name`. Now we refresh, and it should work. Yep, and we do have "user" or "admin" here.

So, this is how to deal if you want to have relationships in the table.

Next, I want to show you a few customizations of that table, additional features, and I love the approach of the packages that include those customizations in the example. For example, it generated a Livewire component, and the `actions()` method is here as well, but commented out. So, all you need to do is actually uncomment those methods.

Actions for the row: what could it be? Edit and destroy, right? So, we will enable edit, and I will just comment out the destroy. For edit, it would be just an edit button that would lead to a certain route. In my case, the route is `users.edit` with `$id` as a parameter.

```php
public function actions(): array
{
    return [
        Button::make('edit', 'Edit')
            ->class('bg-indigo-500 text-white font-bold py-2 px-4 rounded')
            ->route('users.edit', ['user' => 'id'])
            ->target('_self'),
    ];
}
```

We also need to include that button like this. PHPStorm will add that in the `use` section for me on top, and that's it! We refresh the table, and we have the edit button. I haven't created the controller, so it would throw an error.

Another thing: by default, it's showing in `target="_blank"`, so we can define, for example, for every button `target('_self')`. There are more features on how you can customize the button, so if you refresh now, it opens in the same browser tab, so no `target="_blank"`.

Okay, so this is how you can define the buttons for the row.

Now, the buttons for the column and editing the column itself inline: how to do that? Easy! It's also commented out at the bottom. So, there's an `update()` method, and there's also `updateMessages()`. So, let's return them to live:

```php
public function update(array $data): bool
{
    return User::query()->find($data['id'])->update([
        $data['field'] => $data['value'],
    ]);
}
```

PHPStorm underlines this one, so this should probably be included like this.

Then, to enable a certain field to be updated, all we need to do is, in the column, add for example:

```php
Column::make('Name', 'name')
    ->sortable()
    ->searchable()
    ->editOnClick(auth()->user()->is_admin),
```

Let's make `name` edit on click. You can also pass the parameter of `true` or `false` about permissions, so whether the logged-in user has the permission to edit. So, for example, `auth()->user()->is_admin` or something, or `role_id == 'admin'` or something like that. If that returns `true`, then it will be possible to edit that.

So, if we refresh the page now, refresh the table, you can see it's underlined, right? And when we click here, we can edit it inside: "test user 2", for example. And when we click Enter, it is updated in the database!

The only downside here I've noticed is that it doesn't refresh the table itself, so the updated data would be refreshed only if I click refresh in a browser. Maybe there is a method to refresh that automatically, but I haven't found that in the documentation. But still, inline editing works, and again, it is all configured for you; you just need to uncomment some things and find one method to use in the documentation.

Documentation is pretty good actually, so you can find more features and configurations here if you want to play around with that component.

But if you're not that familiar with Livewire and how it works, I have a course for you. I have a course—one of my 22 courses—and it's called *Practical Laravel Livewire From Scratch*, this one. So, you can take that course to understand how Livewire works. Or, if you want more examples, not only just the data table, I have a special project where I gathered 33 Livewire components with various functionalities like uploading, downvoting posts without reloading the page, also there's a data table (but it's more simple than this component), then there's LiveChart, then there's bulk editing, and stuff like that.

So, if you want to dive deep into 33 components, go to livewirekit.com!

And that's it for this time. See you guys in other videos!

---

## LaraGrid Package Demonstration

Hello guys. In this video, I want to demonstrate to you a package called LaraGrid, Laravel and Livewire table like Excel. So, this was showed to me by the author Vikas on Twitter. So, he made it first as raw Laravel code probably for internal project, but then made it as a package with Fable. So, yeah, AI helps with that and this is pretty impressive actually. So, you can have just a table with filters, but also you can have Excel sheets to enter the data. So, let me show you both with a demo. First, there's official demo at `grid.laravel.cloud` where you can see the table and the booking entry form and see the code and play around with it, but I've made my own demo. So, this is the table of data and there's also a form for new order inside of Laravel starter kit Livewire version because LaraGrid is well powered by Livewire.

And let me show you how it works, but before I do that, personal news, I will attend Laravel Live Denmark in a month. I didn't plan that, but I negotiated those two days with my wife actually. So, this is personal good news. It's not a sponsorship or anything, but I advise you if you want to meet me and other people like these. So, impressive list of speakers. So, Taylor Otwell and DHH on stage probably for the first time ever at Laracons and then also they announced recently Aaron Francis will be there. So, yeah, the list of not even speakers. You can actually talk to all those people in the hallway, which is probably my favorite part of the conference. So, yeah, I think tickets are still available. So, I will be in Copenhagen in a month and I hope I'll see you there.

Now, let's get back to LaraGrid. So, this is kind of a typical data table with typical things like you can filter by text with customer, then status for example confirmed. Also, you can save the views. So, this is not really something extraordinary, but it just works as a data table. Also, you can export the data to CSV, Excel, and PDF, but data tables existed since like forever, so I would not call it the strength of LaraGrid, but I will still show you the code briefly.

So, this is Livewire component. So, you have `WithLaraGrid`, and then you build your well, grid like this:

```php
<?php

namespace App\Livewire;

use App\Models\Order;
use Livewire\Component;
use LaraGrid\LaraGrid;
use LaraGrid\Traits\WithLaraGrid;
use LaraGrid\Columns\TextColumn;

class OrdersTable extends Component
{
    use WithLaraGrid;

    public function grid(): LaraGrid
    {
        return LaraGrid::make()
            ->query(Order::query())
            ->columns([
                TextColumn::make('customer.name'),
            ]);
    }
}
```

`Grid::make()`, `query()`, then `authorize()`, and then all the typical keywords kind of similar even to Filament in a way. So, filters, columns, and for each column there's a class, `TextColumn`. There's also computed column and other types of columns. You can read about those in the docs. I don't want to stop on the syntax too much. I want to show the functionality. Then there's `Action::make()`. It does actually remind me of Filament quite a lot. But generally, there are a lot of things to customize, as you can see. So, theme, striped, header, and stuff like that. And also, of course, you can offload some logic to private functions inside of the same Livewire component. So, `statusBadge()` and `orderQuery()` are used inside of here. So, the `statusBadge()` in computed column, and `orderQuery()` should be here on top like this. And then you render the blade like in a typical Livewire component, and inside of that `index.blade.php`, you call `<x-laragrid />`. Again, a lot of things under the hood in syntax. You can read them in the docs, but you get the idea. It's kind of cool.

But what is even cooler is this one. Let me add a new order. Let's choose some customer. Let's leave the notes empty, and now let's start typing. I click on a product and then start typing "A", and then enter, and look what happens here. Automatically completed. Does feel like Excel or Google Sheets. I click right arrow, I hit `2`, enter, and it's updated. So, keyboard navigation is one of the powerful features here. So, I can navigate to put on discount, for example, write discount `10%` and this is again recalculated VAT, for example, also `10%`. So, yeah, it's all dynamic and this is the calculated column and calculated at the bottom the total amount. So, let's add another product, click here, start typing "A" again, and let's add some other quantity like `3`, enter. And what if I made some mistake? I hit `Control`+`Z`. See, it's back. So, there's even undo with a typical keyboard combination. And there are more keyboard shortcuts. Again, you can read them in the docs, but it does feel like Excel sheet. I like the feeling, the emotion, basically. So, that may be impressive for your customers, for your users if you add that package to your projects like e-commerce or something like that.

And the code for that form is another Livewire component created in the same folder, extends Livewire `Component`, and again with `WithLaraGrid`. But in this case, the syntax is a bit different. So, there's `save()` function, we'll get to that in a minute, but this is `Grid::make()` and we have default rows. You saw four empty rows, then new rows using so default values for the new row, and then columns. And this is where the logic is more complicated. Search select columns. You saw that I started typing and then it started searching for the product. And then probably the most interesting part is formula column, the last column which makes the calculations. And this is how you write that formula like this, in just plain language, basically, with column names. And there's also footer aggregation of all the values of that line total in formula column.

And then again, you render Livewire component, there's a private function for `productOptions()`, and inside of that blade file, in addition to typical Tailwind and Livewire and Flux components with starter kit, there's `wire:submit="save"`. And again, I will show you that in a minute, but the main thing with rendering data grid is the same thing as Laravel grid. It's just we need to add `$rows` lines to save those lines in the create component. `$lines` should be a private property like this, or public property I meant, not private:

```php
<?php

namespace App\Livewire;

use Livewire\Component;
use LaraGrid\Traits\WithLaraGrid;

class CreateOrder extends Component
{
    use WithLaraGrid;

    public array $lines = [];

    public function save()
    {
        // ...
    }
}
```

And now saving part comes with that `wire:submit`. So this is outside of that grid, but `wire:submit="save"`, and then it accepts the grid rows of lines. Then we validate those with typical Laravel validator. In this case it wasn't form request, and then we have action class `CreateOrder` to well, get the lines into the database like this.

So if I now hit create order on the bottom right, our order should be in the table. This is the one on top. It's in the database. So yeah, very cool data table plus data form excel sheet, whatever you call it package with Laravel and Livewire. I advise you to at least try it out if you have that use case. This was very impressive, but maybe I missed something. We can discuss in the comments below what other alternatives you have for such use case, or what other packages would you use instead. That's it for this time, and see you guys in other videos.

---

---

## Livewire Fundamentals: Building a Dynamic Comment System

Hello guys. Today I want to quickly demonstrate Livewire to you—to those of you who haven't tried and haven't seen. With this, I continue my tradition on this channel to take something complex, some topic, and then try to demonstrate and explain it in 10 minutes roughly.

And here's our demo. We have a comment form down below, and your goal is to submit that form and then refresh the comment list here including this number, and also refresh this number on top for the blog comment count, and do that without full page refresh. Let me demonstrate how it works, and then we'll dive into the code.

So, name and comment. We submit the comment. It appears here. The number here is updated, and the number here is updated, all without full page refresh. This is done with Livewire, and let me show you how.

So, here's our initial project without Livewire yet: the page of a blog post. Currently, in the code, we have this route:

```php
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
```

In `PostController`, we have the `show()` method. We'll load the comments to avoid the N+1 query problem:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;

class PostController extends Controller
{
    public function show(Post $post)
    {
        $post->load('comments');

        return view('posts.show', compact('post'));
    }
}
```

And then in the Blade, we have only one page for the demonstration, so I don't have any layout. It's all in one Blade file. And in here, we have post comments count on top, and then down below we display the comments and the form below.

And this is the main thing: what should be the action of that form? You basically have three options. Option number one is to submit to some Laravel route with full page refresh and redirect back. Option number two would be to introduce some kind of JavaScript for this component and reload the data for the comments dynamically. And the third option is Livewire, which would allow this to become one Livewire component without writing any JavaScript. Let me show you.

First, we install Livewire just by:

```bash
composer require livewire/livewire
```

And that will be the only command that you need to run. There's no config or publishing or anything by default.

Next, we create a Livewire component specifically for that section for displaying comments and the comments form. So, we run:

```bash
php artisan make:livewire PostComments
```

Okay, and it generates two files. One file will be the component class with the logic for what will be the variables—the properties—and then the Blade file, which is the same language as default Laravel Blade. This is one of the reasons why Livewire is better for backenders, for Laravel developers who are familiar with Laravel and don't want to go outside of the Laravel comfort zone.

So, it will be the same Blade, and now, instead of all of that HTML comment section—so display comments and comment form—we will cut it from here like this, and instead, we'll load that as a Livewire component:

```html
<livewire:post-comments :post="$post" />
```

Then we go inside of that `post-comments.blade.php` file, and inside of the `<div>` that has been generated, we paste the same HTML from our main Blade.

And then we need to pass the parameter of `$post`, which is done in the `show.blade.php` file like `:post="$post"`. Then to make that parameter available in the Blade, we need to go to the class of that Livewire component and define the public property of `$post` like this:

```php
<?php

namespace App\Livewire;

use App\Models\Post;
use Livewire\Component;

class PostComments extends Component
{
    public Post $post;

    public function render()
    {
        return view('livewire.post-comments');
    }
}
```

`public Post $post;` like this, and Livewire will be smart enough to catch that without any assignment or any constructors.

And if we refresh the page, nothing changed; it still works! So those post comments now come from the Livewire Blade, and this is our first step, so we are already using Livewire.

Now, in the form, instead of `type="text"` `name="..."`, we will assign that to Livewire properties. We define two properties in this component: `$name` for the name of a user—let's assign that to empty by default—and `$comment` for the comment text:

```php
<?php

namespace App\Livewire;

use App\Models\Post;
use Livewire\Component;

class PostComments extends Component
{
    public Post $post;
    public string $name = '';
    public string $comment = '';

    // ...
}
```

And then instead of `name="name"`, we will assign that with `wire:model="name"`. Same here: `wire:model="comment"`. Which means that whenever we change the data in here in the Livewire Blade, it will automatically change the value in this component, and then in this component, we may define the method to save that data. Let me demonstrate.

Instead of `action="..."`, or instead of `action` altogether, we will not submit the form the usual way. We will do `wire:submit="saveComment"`:

```html
<form wire:submit="saveComment">
    <input type="text" wire:model="name" />
    <textarea wire:model="comment"></textarea>
    <button type="submit">Submit Comment</button>
</form>
```

And now we need to create that method in this `PostComments` class:

```php
public function saveComment(): void
{
    $this->post->comments()->create([
        'username' => $this->name,
        'body' => $this->comment,
    ]);

    $this->reset('name', 'comment');
}
```

And what we will do here are Eloquent operations. So, `comment()->create()`, and in the `Comment` model, we have `post_id`, `username`, and `body`. So `post_id` will be `$this->post->id` from this object, right? Then `username` will be `$this->name`, so that will be automatically passed, and `body` as `$this->comment` like this. We return `void` here in this method.

And finally, after saving this form, we reset the values to their default: `$this->reset('name', 'comment')`. Those will be reset to empty values.

And by the way, I didn't mention: the `render()` function is optional, but it defines which Blade file is rendered. If it's according to the Livewire standards like in this case—so `livewire` subfolder and then Blade name corresponds to class name just with dashes—then we can even skip the `render()` and it will still work.

So, let's refresh the page and let's submit the form. So, I've entered name and comment. We submit comment, and we get an error: `body`. And of course, it's not `$comment`, it's `body`. Okay, I refresh the page, try it again, submit comment, and see: new comment here refreshed, and these values are reset without full page refresh! Only this part refreshed, including this number of comments.

So you see Livewire magic in action. I achieved that without writing any line of JavaScript, and this is the main idea. You use Livewire for smaller parts of your application, so the main application could be Laravel typical MVC, and only for those parts that need to be dynamic, you define the component with its variables, or you pass variables from controller from Blade, and then you perform all the dynamic operations only within that component in Livewire.

Also, what I wanted to show you is there may be more Livewire components on the same page. For example, here we have one comment, so we would probably want that number to also refresh when the new comment appears, right? So, we can make this number a Livewire component—a small component—and dispatch the event from here, and that will be automatically caught in this component. Let me show you.

So, we make another Livewire component: `PostCommentCount`. And in our `show.blade.php`, we go here, and instead of that `<div>`, we actually do:

```html
<livewire:post-comment-count :count="$post->comments->count()" />
```

Pass `count` with the value of `$post->comments->count()` right away, and then we cut this part, go to Blade—which is, by the way, powered by the Laravel IDEA plugin for PHPStorm; it allows you to navigate to Livewire components—and then instead of that, we just do `$count` because that will be a parameter. So, `$count` here.

And now, if we go to the component class:

```php
<?php

namespace App\Livewire;

use Livewire\Attributes\On;
use Livewire\Component;

class PostCommentCount extends Component
{
    public int $count = 0;

    #[On('commentAdded')]
    public function incrementCommentCount(): void
    {
        $this->count++;
    }
}
```

And now, in our `PostComments` component, after `comment()->create()` and before the `$this->reset()`, we need to dispatch the event:

```php
$this->dispatch('commentAdded');
```

`$this->dispatch()` and let's call the event `commentAdded`, something like this.

And then everywhere else on the page, in all other Livewire components, you can listen to that event, catch it, and react. For example, you can create a method called `refreshCount()`, which would refresh the count of comments from the database. Or for simplicity, let's do just `$this->count++`, which will be fired only in case of `commentAdded`. And of course, it should be `$this->count++`, and let's rename it to `incrementCommentCount()` like this, and let it be `void`.

And then here on top, we add a PHP attribute called `#[On]` from Livewire attributes here, and we add the name of the event, which is `commentAdded`, and then this would automatically re-trigger rendering and update that number.

Let's try! I have refreshed the page: two comments here, and let's add a new one. So I hit submit comment: I see three here, and we navigate on top: three here as well, again without full page refresh; only this part was refreshed.

Let me demonstrate. This is important for you to understand how Livewire works. So if we open the Network tab of development tools, and if we try to add one more comment, see what happens. I submit comment, then the general Livewire update is fired, and then the response of that event is the HTML part `<div>` of only that part, and then Livewire re-renders only that part of the page.

So you can see display comments HTML comment, which means it comes from this Blade, so it starts only here; it doesn't download any full HTML. And then there's another update in this case for refreshing the `<div>` of comments count for comments.

So this is how Livewire works under the hood, and basically, in my opinion, that's all you need to know about Livewire to understand whether you want to use it or not.

Of course, there are many more features. In the official docs, you may see properties, actions, forms, events, and others. And in my course that I recently updated, *Livewire 3 for Beginners*, I also talk about form validation, full page components which are used in Laravel 12 starter kit, also `wire:navigate` for SPA behavior. But those are, in my opinion, kind of cherries on top if you want to go deeper into Livewire.

But in many cases in our team, in our projects, this is exactly how we use Livewire: only for small components on the page, a few properties, a few functions to change something, and that's it.

So this is why I called this video "Main Things You Need to Know", so you would be able to make a decision how to submit that form dynamically, whether you want to go full page refresh or JavaScript—so learn Vue or React and then deal with NPM commands, recompiling, and writing more code, to be honest—or you may be sold on Livewire, which I'm a big fan of, to be honest.

My goal here was to demonstrate. Did I succeed? Let me know in the comments below! And I will put the code of that project in the repository, and the link will be in the description below.

That's it for this time, and see you guys in other videos!

---

---

## Five Laravel Livewire Code Shortening Tricks and Alpine.js Integration

Hello guys, in this quick video, I want to show you four tricks to make your Laravel Livewire code shorter. In some cases, Livewire may help you to automatically guess something instead of you typing that, and also, at the end of this video, I will show you how you may use Alpine.js instead of Livewire to avoid additional server requests.

So this is the example based on Laravel Livewire starter kit, and we added a new menu item, "Tasks", with the list. If you're not familiar with the Livewire starter kit, on our Laravel Daily courses page, we have three starter kits covered, including Livewire with an example to create CRUD on top of the starter kit. But now, let's get back to the tricks.

So that page is powered in the routes by the `Tasks` Livewire component; it doesn't have any controllers:

```php
use App\Livewire\Tasks\ListTasks;
use Illuminate\Support\Facades\Route;

Route::get('/tasks', ListTasks::class)->name('tasks.index');
```

And if we have `ListTasks` component and we scroll down, we see `render()`, a typical method for rendering the Blade view:

```php
<?php

namespace App\Livewire\Tasks;

use Livewire\Component;

class ListTasks extends Component
{
    public function render()
    {
        return view('livewire.tasks.list-tasks');
    }
}
```

Now, look what happens if I delete that `render()` method. I save the file, I refresh the page, and it still works! Dashboard, Tasks—it still works without `render()`. So the thing is that `render()` is optional.

Let's get it back. And if your Blade file corresponds to the file name of the Blade component—which is inside of `app/Livewire/Tasks/` subfolder and then has a camelCase structure which corresponds to the subfolder and the same multi-word structure with a dash and lowercase—then you don't need the `render()`. This is automatically how Livewire would guess which Blade file to load.

Another example of this is in the table: we have a link to `tasks.show`, `Task`, and if we click here, there's another Livewire component to show task, and as you can see, `render()` is commented out, but it still works.

Another example—let's not run away from that component—it's `mount()`. So in the table of the tasks, there is a link to `tasks.show` with a parameter of the `$task` object, which is again powered in the routes by `{task}` here:

```php
use App\Livewire\Tasks\ShowTask;
use Illuminate\Support\Facades\Route;

Route::get('/tasks/{task}', ShowTask::class)->name('tasks.show');
```

And if we're passing a parameter to the Livewire component, we need to accept it in `mount()`:

```php
<?php

namespace App\Livewire\Tasks;

use App\Models\Task;
use Livewire\Component;

class ShowTask extends Component
{
    public Task $task;

    public function mount(Task $task): void
    {
        $this->task = $task;
    }
}
```

Now look what happens if I delete that `mount()`. I refresh the page, and again, it still works without any `mount()`! So Livewire automatically performs route model binding if you provide the type-hint like this:

```php
<?php

namespace App\Livewire\Tasks;

use App\Models\Task;
use Livewire\Component;

class ShowTask extends Component
{
    public Task $task;
}
```

It's kind of similar to PHP constructor property promotion, but basically, if you're passing the full object like you would do in a `show()` method or `edit()` method with route model binding in controllers, then this definition would be enough. Just out of curiosity, let's delete the type-hint and refresh the page. We refresh, and now it doesn't work anymore! So this is exactly how you need to define that property.

The third trick is about URL parameters. So for search, if you want to perform live search, here's how you would do it in most cases: in `list-tasks`, on top, we have `wire:model.live="search"` to the `$search` property, which is defined in the Livewire component like this, and then an `updated()` method: if property `$search`, then we may redirect to the route. That is if you want that search to be in the URL, so if you start typing, then the search performs with the query of `search=v`.

That's maybe not the best example with a redirect, but what I wanted to show you is this PHP attribute `#[Url]`. So we define the `$search` as a property, then we define that it's in the URL:

```php
<?php

namespace App\Livewire\Tasks;

use App\Models\Task;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class ListTasks extends Component
{
    #[Url]
    public string $search = '';

    #[Computed]
    public function tasks()
    {
        return Task::query()
            ->when($this->search, fn ($query) => $query->where('title', 'like', '%'.$this->search.'%'))
            ->get();
    }
}
```

Then we don't need the `mount()` anymore because we have the default value here. We don't need `updated()` anymore because we don't need any redirects, and then we have a computed property to get the tasks.

So what happens then? When the search value changes, then it comes into the URL on top, and then this is re-performed using this `$search`. Let me demonstrate: `v` works, `o` works, and see in the URL, it's saved as well. In the docs of Livewire, it's called URL Query Parameters, and the example is pretty similar with `wire:model.live="search"` and defining that as `#[Url]` here.

And then the final kind of trick I want to show you is with this `$showCompleted`. So in the task table, you may see the button "Show only completed". This is the status here, and it shows or hides the tasks that are in progress. And I will show you four ways how you can do that.

First is this button with `wire:click="toggleShowCompleted"`, which is a method inside of the same controller. If we go up, this is here:

```php
public function toggleShowCompleted(): void
{
    $this->showCompleted = ! $this->showCompleted;
}
```

So we just change the value `true` to `false` and `false` to `true`, and then `render()` happens again as well as the computed property of this `$showCompleted` inside the query, so the table is refreshed as well.

But did you know that you don't need to create a specific method if you need to just toggle the value of some property? Here's another option: `$set`:

```html
<button wire:click="$set('showCompleted', {{ $showCompleted ? 'false' : 'true' }})">
    Show {{ $showCompleted ? 'All' : 'Only Completed' }}
</button>
```

So we don't call the method, and we just set the key/value to `false` or to `true` depending on the current value. And if we test it, we click "Show", "Show All", it still works! So it doesn't get back to the Livewire component itself. We may even delete or comment out that method, and it would still work. So you can use `$set` if you want to set any value to any property of the component.

But in this case, for toggling, it's even shorter! There's a specific toggle syntax, `$toggle`, where you just pass the name of the property:

```html
<button wire:click="$toggle('showCompleted')">
    Show {{ $showCompleted ? 'All' : 'Only Completed' }}
</button>
```

And then it toggles `true` or `false` just from that short syntax. We refresh the page: "Show only completed", "Show all", still works!

However, in some cases, if you want to just show or hide some part of the page without requiring the database, you may use Alpine.js instead. So let me show you, for example, the page of the task with fake values, and this is the description, and we show the first 50 characters. But if you want to show more or show less, there's a button for that.

And how you would do that in Livewire is something like this: so `ShowTask`, there's `$showFullDescription` variable property which is here, and again with `$toggle`, we can call the method or do `$set` or `$toggle` with dollar signs here, and then we have `@if` statements which description to show, full or short.

But the problem here is that we don't really do anything with the database; we're just showing or hiding some kind of HTML block. But if you're calling the method from the Livewire component, let's take a look at the Network console in the browser. We refresh the page, so this is the full refresh with Livewire. When we click "Show more", see: new request to the server, because it gets back to the Livewire component, changes the value, and re-renders the full page. Same happens with "Show less": it changes the value and refreshes the page.

But for this case, we don't really need a server request; we just show or hide something locally on this page, right? We could use plain JavaScript for that, but a more convenient version of plain JavaScript in Livewire is called Alpine.js, which is actually included by default with Livewire, so you don't need to install anything or do some including of script from CDN.

Let me show you. So instead of `@if` statements here in the Blade, we will define a variable locally in the Blade with Alpine and then use the syntax `x-show` as an `@if` statement. So instead of all of that, we have this similar `<div>`, but we define a variable, and this is the main purpose, the main use case of Alpine: a small piece of JavaScript within a specific block, a specific `<div>` somewhere on the page where you have some local JavaScript dynamic behavior with a variable useful only for that block and nowhere else.

So there's no separate JavaScript file, there's no NPM command, there's no recompiling, nothing! So you define the variable here with a default value:

```html
<div x-data="{ full: false }">
    <div x-show="! full">
        {{ Str::limit($task->description, 50) }}
        <button type="button" @click="full = true">Show More</button>
    </div>

    <div x-show="full">
        {{ $task->description }}
        <button type="button" @click="full = false">Show Less</button>
    </div>
</div>
```

And then you can use that variable inside that block with, for example, `x-show`, which is, as I said, the same as `if`: if this condition, then we show that block. So this block would be shown in case of `full` `false`, this will be shown in case of `full` `true`. And then `@click` would be similar to `wire:click` in Livewire, but in this case, we just need to change the value, which can be done inline like this.

So now, if we refresh the page, we click "Show more", we click "Show less", it still works! But as you can see, nothing in the Network tab, and that's the main point. So one of the main criticism points with Livewire is too many server requests, and in some cases, you can avoid those requests not only by optimizing the Livewire component, but also by using Alpine.js instead if you don't actually need any new data from the server.

You can read about Alpine.js in its documentation; I will link that in the description below. Or we have a course on Laravel Daily, a pretty old one from a few years ago, a video course 1 hour long, but Alpine.js didn't change since then. It's kind of a small JavaScript library for this specific case of doing something within one block of HTML.

So yeah, what do you think about those Livewire tricks? Did you know all of them or was something new? Let's discuss in the comments below! That's it for this time, and see you guys in other videos!

---

## Livewire 4 Beta Overview and Upgrade Guide

Hello guys. In this video we'll talk about Livewire 4 beta. It was revealed in summer during Laracon US by Caleb and then released the beta version during Wire Life event just a few weeks ago. In this video, I will try to recap what you need to know, what are the changes, what are the new features, what is the upgrade process and we'll try to upgrade one of the projects from Livewire 3 to Livewire 4. So, short practical recap, but I will put the links to both of those videos in the description below. You should watch them in full for the full context. The word of warning, it's still a beta version. In the docs, it's clearly marked on top. So, things might still change before the official release. So, this video is kind of a short teaser of what's to come, but I will have more in-depth videos when Livewire 4 is officially released and probably will update the courses on Laravel Daily as well. But in this video we'll talk about three ways how to structure Livewire components in V4, new features to improve reactivity, user experience and overall speed with Livewire. Also, we'll try to upgrade Livewire 3 to Livewire 4 project and at the end of this video we'll talk about Laravel Blade, which may change in the future because of Livewire.

So, let's start with how you would generate components in Livewire 4 and now we have three ways. So, in Livewire 3 there was `make:livewire` with classes and also there was Volt way. In Livewire 4, the first way mentioned in the docs is this:

```shell
php artisan make:livewire post-create
```

`make:livewire post-create` and if you don't add any other flags, it generates so-called single file component. So, if we run exactly that in the terminal, look what happens. We have one file generated without any class and it is in `resources/views/components/⚡post-create.blade.php` but with flash emoji as a prefix. That flash emoji means that it's a Livewire component. Instead of having `resources/views/livewire`, it's all in the `components` and that flash emoji is for differentiation of this as Livewire and then inside you have everything in one file. So, if I understand correctly, this replaces Volt or in other words, Volt becomes the first option. So, this is the single file component.

```php
<?php

use Livewire\Volt\Component;

new class extends Component {
    public string $title = '';

    public function save(): void
    {
        // ...
    }
};
?>

<div>
    <form wire:submit="save">
        <input type="text" wire:model="title">
        <button type="submit">Save</button>
    </form>
</div>
```

Another option to generate components is multi-file components. So, if we scroll down the docs, we have this flag:

```shell
php artisan make:livewire post-create --mfc
```

If we run that with `--mfc`, look what happens then. Again, `resources/views/components`, but now we have folder and subfolder. Again, with flash emoji as a prefix, but it is customizable. You can configure it to not generate that prefix and then we have separate Blade file and `create.php` class. But they are co-located in the same `resources/views/components`. So, in other words, the whole idea for Livewire is to live in `resources/views/components` and not in the `app/Livewire` folder.

But you can still do the old way. It's fully supported in Livewire 4. It's just kind of hidden low or much lower in the docs. You have to scroll way, way down and here you have class-based components. So, nothing really is deprecated or taken away. You can still generate the same old Livewire, just add `--class`.

```shell
php artisan make:livewire post-create --class
```

So, if I run that in the terminal, then it would generate a typical `resources/views/livewire/create-post.blade.php` like this and then separate class in `app/Livewire/CreatePost.php`. So, good old Livewire 3 still available in Livewire 4. So, this is kind of the main change of Livewire 4 you need to kind of prepare yourself for. You would need to either adopt the new structure or add `--class` to keep the old one.

And now let's move from the components to two new features, which I think are very important in Livewire 4 for better user experience. I'm talking about islands and deferred rendering. So, imagine you have a web page with quite a few Livewire components, but some of them are slower to, for example, get more data or perform some Eloquent queries in the background. And yes, now you can actually put them into the background separately defining the component to be reloaded without the full page reload, which was the main problem for performance in Livewire 3. So, whenever something is reloaded, basically usually full page is reloaded. Now, look at this example. If I refresh the page, I've put `sleep()` directly in the code, so this loads first, then another should load in a few seconds, this one and that one. And now if I click refresh chart, only this chart is refreshed because it's an island. Let me show you the code.

So, this is the dashboard Blade component, single file component and inside we have three Livewire components. So, chart, revenue and expenses. Those are all single file components. This is where flash emoji is visible and probably more useful to differentiate from `button.blade.php` and for example, `revenue.blade.php` and the `mount()` I've put `sleep(3)` and this is the thing, new `defer` class. What it does, if we look at the docs, the basic usage is something like this and then this is the main thing. The component initially renders as empty `div` and then loads immediately after page finishes loading.

```php
<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Defer;

#[Defer]
class Revenue extends Component
{
    public function mount(): void
    {
        sleep(3);
    }

    public function render()
    {
        return view('livewire.revenue');
    }
}
```

So, as you can see, the full page is loaded before the revenue is rendered with numbers. Similar thing, `expenses.blade.php` `sleep(2)` new `defer` class. There may be also placeholder for empty state and you saw a minute ago how it works visually.

Now, with this Livewire island, if we go to revenue chart, which is also a single file component, but also we have `sleep(4)` and we have the chart here and this is the main thing. Island with placeholder, with `div`, with some Alpine.js inside. This is not that relevant. This is for the chart and then we have button with `wire:click="refresh"`.

```blade
<x-island placeholder="chart-loading">
    <div>
        <canvas id="revenueChart"></canvas>
        <button wire:click="$refresh">Refresh Chart</button>
    </div>
</x-island>
```

And in Livewire 4, as you saw already, refresh chart would refresh only that part of the page, only that component, that island. So, those two new features are great additions to Livewire 4. Those impressed me the most because I saw many people struggling with performance of Livewire page if you have a lot of Livewire components on the same page. Now, the user experience may be much better, much more reactive, similar or close to JavaScript reactivity.

And now let me show you the upgrade guide. Let's try to upgrade Livewire 3 version starter kit. This is the default Laravel starter kit, the Livewire version. Let's try the upgrade. Will it work from the first time? And upgrade guide clearly says with exclamation mark that Livewire 4 is currently in beta, so be careful using that, but you can still try it out and I'll show you what to be cautious about. So, `composer require`:

```shell
composer require livewire/livewire:^4.0@beta
```

and then it is successful and what do we need to do? `config:clear` and `view:clear` just in case, but probably it will not make huge difference in this case:

```shell
php artisan config:clear
php artisan view:clear
```

and then you should go through high impact changes and other changes, but I will demonstrate that if we go to dashboard, we refresh and it works. But if we go to profile of settings, this is where we get the error with layouts. And this is where you need to read the upgrade guide or the V4 documentation. Layout configuration changed a little. So, there is `layout` and `component_layout`, which is by default `layouts.app`. The default Livewire 3 starter kit with Laravel 12 implies that there's `resources/views/components/layouts/app.blade.php`. This is the main layout, which was the default and still is default in Livewire 3, but in Livewire 4, the default is different. So, you either need to move your layout in this location or you need to publish the config, which I, to be honest, rarely did in Livewire 3 because it was always the default. So, there was basically nothing to change, but if you're upgrading to Livewire 4, you should run `php artisan livewire:publish --config`:

```shell
php artisan livewire:publish --config
```

and then in the config of Livewire, there are a few things you need to change. So, `component_layout` by default `layouts.app`, which you may change here or `component_namespaces.layouts`. This is another place to change that. You should change that to `resources/views/components/layouts`, which is in Livewire starter kit at the moment and now for refresh the page, it all starts working with other pages as well.

```php
return [
    'layout' => 'components.layouts.app',
];
```

This is, of course, if you use Livewire components as full page components with layouts. And in general, I do recommend, as always with upgrading any framework, any version, to read the full upgrade guide because you may find a few things which are important for your specific projects.

But generally, it seems like layouts become also kind of first party citizens because in the installation of Livewire 4, after `composer require`, the next thing recommended is to create a layout file. So, probably what Caleb recommends and what becomes kind of the preferred way to use Livewire is full page components with layouts. In Livewire 3, for example, in the installation you have only `composer require`, only `livewire:publish`, so nothing about layouts specifically yet and the topic of layouts is touched mostly in the full page components section, which is much later in the docs. So here for full page components, also same Livewire layout and the settings, but I think the change of that to the first part of the docs is pretty significant and kind of embodies the vision of how Caleb imagines how people should use Livewire. This is my interpretation personally.

And the final thing I want to mention in this video is Laravel Blade, which is discussed quite a lot in the podcast by Ian Landsman and Aaron Francis in attended Laracon conference. So here at the 10th minute mark, they discuss how new package Blaze may change the way how Laravel Blade is rendered in general. In this case by Caleb, it's done for Livewire and I haven't found Blaze in action in anywhere in the docs except for interview with Caleb on Laravel blog, which mentions that Blaze compiler makes Blade components render 20 times faster. And he showed that on stage of Laracon US. So I do recommend you to watch the full video. And also I found one Medium article mentioning the times of initial load time, which is much faster. But we'll see and I will test it when Livewire 4 comes out.

```blade
@blaze
<div>
    <h1>{{ $title }}</h1>
    <p>{{ $content }}</p>
</div>
```

But basically the idea is that if you have of Blade components on the same page, which may happen with Livewire, then Blaze compiler would work with Blade to be much more efficient. And this is why I mentioned that podcast by Ian and Aaron, mostly technical because they discuss, they predict that Blaze may become or should become in the future first-party citizen inside of Laravel. Because kind of this is how Blade should work by default because the same problem was with Filament actually, where Dan Harrin needed to change how Blade files work inside of Filament to render the tables with a lot of rows. So he worked on optimization kind of around the current Blade implementation. So the problem is real and maybe we will see changes in the future for that, not only within Livewire 4, but also with Laravel itself. We'll see.

And actually I need to correct myself. While talking to you, I noticed that the Blaze is linked here. So I googled and didn't find it, but here the link is to Livewire Blaze, which has precompiled Blade components and you can read more about that on GitHub. I will link that in the description below. So yeah, these are kind of the main things I wanted to show and the main question remains when. So when Livewire 4 will be officially released and out of beta. Unfortunately, I don't have the answer. I haven't found anywhere where Caleb mentioned any date, but what I do know for sure is that he's working on it pretty actively. Because for example, in current version 4 docs, some things don't load well yet. For example, if you go to layout, currently at the time of shooting this video, it throws server error, but maybe by the time this video is published, that error would be fixed. Because if we take a look on GitHub for the same layout page corresponding to the documentation, there was a commit related to that page just 18 hours ago. So the work is very much in progress and I hope we see Livewire 4 out of beta still in 2025.

And actually I personally care about the release date because I had an idea. So I have Livewirekit.com, pretty old Livewire set of components version 3 and version 4. So I was thinking to recreate those components with Livewire 4 for Black Friday and even include that into the mix of deals. But I think while it's still in beta, it's a bit too early. So I will be waiting for the beta tag to be dropped and Kit will be updated to V4, probably with single page components, but I'm not sure yet which way will I go. But of course I will inform you on this channel. So subscribe to Laravel Daily YouTube channel for all the news about Livewire 4 out of beta and Livewire Kit upgraded and anything related to Livewire. I'm a big fan and I will follow the news pretty closely. But for now, what do you think about Livewire 4 beta? Do you like new features? Do you like the changes? Which way of creating components you will choose in the future? Let's discuss all of that in the comments below. That's it for this time and see you guys in other videos.

---

## Livewire 4 Islands Feature Demonstration

Hello guys. Today I decided to release another lesson from my newest course about Livewire 4 because I really want to show my favorite feature of Livewire 4, which is islands. What that is, what it does, and why it is so important for Livewire performance, especially for bigger pages with a lot of components and a lot of dynamic elements. Watch this video. And if you want the full course of seven lessons, what is new with Livewire 4, the link will be in the description below. And until tomorrow, there's currently a promotion 40% off yearly or lifetime membership on Laravel Daily. And if you think that there will be no courses watched because AI will take over, wait for it. I have so many plans for 2026. I will review the new Laravel AI SDK that will be launched in February. Also native PHP version two and version three. Then there's Laravel 13 coming. AI will not know about any of them right away. So, your support for Laravel Daily will motivate me to continue with courses. And now back to Livewire. After watching this video, comment below. Do you like Islands as much as I did?

In this video, I want to show you islands, the new Livewire 4 feature that people are very excited about. So, one of the problems in Livewire 3 and before that was performance on dynamic elements that cause the refresh of full component. If something needs to change and if that full component contains for example heavy Eloquent query or database operation then the whole page is unstable for a while. Now with islands you can isolate different parts of your component to be refreshed and managed separately without full component refresh. Let me show you that in action with quite a few interesting details and options. And on the right you see the network tab and I will show you exactly when network requests are happening.

So here I have a demo Livewire component `TicketsDashboard` to basically show the latest tickets for agent for example for support agent. This is a single file component in Livewire 4 and we have SQL query Eloquent query and for example let's add 2 seconds of `sleep()` on top and then at the bottom in the Blade part you just have `@foreach` in the table or in `div`s whatever you want nothing really too fancy here:

```php
<?php

use function Livewire\Volt\{state};
use App\Models\Ticket;

state(['tickets' => function () {
    sleep(2);
    return Ticket::latest()->get();
}]);

?>

<div>
    <h2>Agent Dashboard</h2>

    <table>
        @foreach ($tickets as $ticket)
            <tr>
                <td>{{ $ticket->subject }}</td>
            </tr>
        @endforeach
    </table>
</div>
```

So now if I just refresh that page see on the right how much time it takes to load the dashboard and only then the data appears for new people visiting that in the browser. Look at the experience. I hit enter, a second, a two, and only then things appearing. Wouldn't it be cool to show agent dashboard right away and load the data a bit later when it arrives?

So, this will be one of the examples of island and let me go step by step. So, somewhere in the Blade where you pass the data, you may add something like this `@island` and then at the end `@endisland` like this:

```blade
@island
    <table>
        @foreach ($tickets as $ticket)
            <tr>
                <td>{{ $ticket->subject }}</td>
            </tr>
        @endforeach
    </table>
@endisland
```

And that already would isolate that part of the Blade. But it will not solve the problem right away because if I refresh the page, it's still same 2 seconds. But I can add one parameter. So `@island(defer: true)` like this. And now look what happens if I refresh the page. I refresh this is loaded automatically. And then in a few seconds the data much much better user experience.

```blade
@island(defer: true)
    <table>
        @foreach ($tickets as $ticket)
            <tr>
                <td>{{ $ticket->subject }}</td>
            </tr>
        @endforeach
    </table>
@endisland
```

But this is just the beginning with an island. Let me show you some more. Let's imagine that your data is somewhere down below the page. And when the page is loaded, it doesn't even need to be loaded until someone scrolls down. So, for example, I added a lot of breaking space to make it lower. And let's change `defer: true` to `lazy: true`. Look what happens now. I refresh the page. Nothing happens. And there's no even update. But when I scroll down, then in a few seconds, the data appears. Maybe it's not the best example in terms of UI because it appeared kind of not the full on the page and of course it's zoomed in. So in Chrome on 150% but you get the idea. The actual updating of the data of that component happens only on scroll.

```blade
@island(lazy: true)
    <table>
        @foreach ($tickets as $ticket)
            <tr>
                <td>{{ $ticket->subject }}</td>
            </tr>
        @endforeach
    </table>
@endisland
```

But let's get back to `defer`. I like it better personally kind of more natural. Next thing you may add a placeholder while the data is loading. So I will paste it from my notes. So this is the code inside of island. You just add `@placeholder` with static text or for example we have `animate-pulse` here in this case and now look what happens when I refresh the page we have placeholder here right so this is even better experience people know what to expect what kind of table or something like that:

```blade
@island(defer: true)
    @placeholder
        <div class="animate-pulse">Loading tickets...</div>
    @endplaceholder

    <table>
        @foreach ($tickets as $ticket)
            <tr>
                <td>{{ $ticket->subject }}</td>
            </tr>
        @endforeach
    </table>
@endisland
```

Next use case what if you want to update the island data from outside of it somewhere here on top you would have refresh button or something like that for that let me introduce named islands so in our island we define I I will paste it from my notes. Define the name. For example, `latest-tickets-island`. And from somewhere outside of it, we will trigger the refresh. So I will replace just latest tickets with something from my notes again, which is the button refresh with `wire:click="$refresh"`. And as you can see, `wire:island="latest-tickets-island"` with the name of that latest ticket island at the bottom. And also we have two SVGs. And let me show you that all in action:

```blade
<button wire:click="$refresh" wire:island="latest-tickets-island">
    Refresh Data
</button>

@island(name: 'latest-tickets-island', defer: true)
    <table>
        @foreach ($tickets as $ticket)
            <tr>
                <td>{{ $ticket->subject }}</td>
            </tr>
        @endforeach
    </table>
@endisland
```

By the way, I'm pasting a lot of things from my notes, but you will have the access to the full repository. The link will be at the bottom of this lesson. So now if we refresh the page, we have something like this. First two seconds to load. And now what happens when we hit refresh for example, let me remove that `sleep(2)`, but let's add a ticket in the database. So now in the database in the background, I added a new ticket record with a subject new ticket. And now if we hit refresh, it should appear on the top. And the important part in the update Livewire, let's make it a bit bigger. The preview the HTML result from the server is component snapshot with what is returned from the server only that island should be returned not the full page. Probably in the response it will be seen better. So returns null island fragments. This is where you can see only the island being returned. So yeah, the ticket it starts with the ticket and not with the full agent dashboard header and even that is not all with the islands.

You can introduce `wire:poll` the same old `wire:poll` inside of the island. So for example here somewhere you can do `div` `wire:poll="60s"` for example 60 seconds and then cursor will suggest to add a `div` at the bottom. Great:

```blade
@island(name: 'latest-tickets-island', defer: true)
    <div wire:poll.2s>
        <table>
            @foreach ($tickets as $ticket)
                <tr>
                    <td>{{ $ticket->subject }}</td>
                </tr>
            @endforeach
        </table>
    </div>
@endisland
```

So yeah, this means that this part will be refreshed every 60 seconds or let's make it two seconds just for the case of demo and let's refresh the full page and see what happens here on the right. We should see update every two seconds and again each update will return only the island contents or in fact the contents of that specific part. So this is the functionality of island really really good addition to Livewire. One of the things that people were waiting for.

But now a few important considerations when to use islands and what would not work with islands. For example, if you have external variable outside of island, for example, you would have something like this local variable outside of the island and you try to load it here. Is this available in the island? We refresh our page and `Undefined variable $localVariable`:

```php
@php
    $localVariable = 'Some data';
@endphp

@island(defer: true)
    {{-- This will throw an error: Undefined variable $localVariable --}}
    <div>{{ $localVariable }}</div>
@endisland
```

Also another thing you cannot use islands in the `@foreach` loop. So you cannot do `@foreach` something and then island inside. That would not work:

```blade
{{-- DO NOT DO THIS --}}
@foreach ($items as $item)
    @island
        <div>{{ $item->name }}</div>
    @endisland
@endforeach
```

Instead what does work and you see that already `@foreach` inside of one island for the data. So that works but not the other way around. So yeah, use islands whenever you want to defer the loading of some data probably with something like this with placeholder so that your users of your website would not wait for a long time until the data loads everywhere. There.

---

## Five Practical Livewire 4 Examples

Hello guys, in this video I will show you five practical Livewire version 4 examples from our upgraded practical examples of Livewire which was previously known as Livewire Kit, a separate website with Livewire V3 and V2 components which were recently merged into Laravel Daily Membership. So members can access project examples repositories and one of those repositories is this 43-in-1 repository and even that 43 contains three options of components in each folder. So you can see the titles of components and here are a few screenshots from a few components and some of them I will show in this video. So this is the private repository which you can get access to if you're a Laravel Daily Premium member and I've chosen five examples to show you.

First, three-level parent-child dropdown with this example of three dropdowns depending on each other. Also we'll take a look at this one multi-step form. So what if you want to divide the form into tabs or steps or in this case it's just a set of buttons with some calculation in the end. The next example I've chosen is invoice form. A more complex example with a lot of dynamic things like dropdown here, quantity here and calculations here. And I will show you the code of all of them in this video later. Also, I've chosen price calculator to choose products here and then have also live recalculations on the right side. And finally, I'll show you draft autosave for blogs or just post writings. So, you start writing title and post text and every 10 seconds it is saved in the database. And for each of those components, we have single file, multi-file approach, and class-based approach, all available in Livewire 4.

So now let's dive into the code of those examples. So the first example is three-level dependent dropdown. So for example, if you want to enter a company and you want to choose United States for example and then United States have well states, then you choose the state and then you choose the city and then it saves the company all without page refresh with Livewire, and this is the code. So all examples come with three routes or three options of components as in Livewire 4: single files, multi-files, and good old class-based components approach. So if we take a look at that class, it will be familiar if you worked with Livewire 2 or 3: similar properties, validation, mounting the first data, and then computed properties which are loaded on the fly and then updated methods. So `updatedSelectedCountry`: if we update the country, then we select the state and provide that selected state is `null`. If we update the state, then if the state is not empty, we go for cities and choose the first by default, and then we store the company with the data and then reset the data except those two variables.

```php
<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Computed;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\Company;

class DependentDropdown extends Component
{
    public string $name = '';
    public ?int $selectedCountry = null;
    public ?int $selectedState = null;
    public ?int $selectedCity = null;

    public function mount(): void
    {
        // Initial setup if needed
    }

    #[Computed]
    public function countries()
    {
        return Country::all();
    }

    #[Computed]
    public function states()
    {
        return $this->selectedCountry 
            ? State::where('country_id', $this->selectedCountry)->get() 
            : collect();
    }

    #[Computed]
    public function cities()
    {
        return $this->selectedState 
            ? City::where('state_id', $this->selectedState)->get() 
            : collect();
    }

    public function updatedSelectedCountry($value): void
    {
        $this->selectedState = null;
        $this->selectedCity = null;
    }

    public function updatedSelectedState($value): void
    {
        if (! empty($value)) {
            $this->selectedCity = $this->cities->first()?->id;
        }
    }

    public function storeCompany(): void
    {
        Company::create([
            'name' => $this->name,
            'country_id' => $this->selectedCountry,
            'state_id' => $this->selectedState,
            'city_id' => $this->selectedCity,
        ]);

        $this->reset(['name', 'selectedCity']);
    }

    public function render()
    {
        return view('livewire.dependent-dropdown');
    }
}
```

In the Blade part of the component, we have form `wire:submit` to store the company and the form contains input `wire:model="name"` and then three more `wire:model`s with `wire:model.live` in this case `selectedCountry`. Then we have `selectedState` `wire:model.live` and also `wire:model="selectedCity"` which doesn't require `.live` anymore because it doesn't refresh any other dropdown or input. And then down below there's a submit button with `wire:loading.attr="disabled"` while saving the data. And basically that's it. And then companies list that comes dynamically from the server. So yeah this is good old class-based approach as in Livewire 3 and earlier.

Now let's take a look at single file component which looks like this. Basically all that class is coming as a header of that Blade file, just `new class` anonymous class and then the logic is pretty much the same, almost copy paste, and also the same Blade that you saw earlier, almost identical or in fact maybe even exactly identical. So if your component is shorter or if you're fine with scrolling up and down if needed then you may use the default single file components with that flash lightning emoji in the beginning in Livewire 4.

```blade
<?php

use function Livewire\Volt\{state, computed, updated};
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\Company;

state([
    'name' => '',
    'selectedCountry' => null,
    'selectedState' => null,
    'selectedCity' => null,
]);

$countries = computed(fn () => Country::all());
$states = computed(fn () => $this->selectedCountry ? State::where('country_id', $this->selectedCountry)->get() : collect());
$cities = computed(fn () => $this->selectedState ? City::where('state_id', $this->selectedState)->get() : collect());

updated(['selectedCountry' => function () {
    $this->selectedState = null;
    $this->selectedCity = null;
}]);

$storeCompany = function () {
    Company::create([
        'name' => $this->name,
        'country_id' => $this->selectedCountry,
        'state_id' => $this->selectedState,
        'city_id' => $this->selectedCity,
    ]);

    $this->reset(['name', 'selectedCity']);
};

?>

<div>
    <form wire:submit="storeCompany">
        <input type="text" wire:model="name">
        
        <select wire:model.live="selectedCountry">
            <option value="">Select Country</option>
            @foreach ($this->countries as $country)
                <option value="{{ $country->id }}">{{ $country->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="selectedState">
            <option value="">Select State</option>
            @foreach ($this->states as $state)
                <option value="{{ $state->id }}">{{ $state->name }}</option>
            @endforeach
        </select>

        <select wire:model="selectedCity">
            <option value="">Select City</option>
            @foreach ($this->cities as $city)
                <option value="{{ $city->id }}">{{ $city->name }}</option>
            @endforeach
        </select>

        <button type="submit" wire:loading.attr="disabled">Save Company</button>
    </form>
</div>
```

And now if we go to multi-file companies, let's take a look at the folder structure. We have multi-file companies Blade and then PHP file inside of the folder again with flash lightning `⚡multifile-companies`. So basically multi-file component approach is one folder with multiple files. In this case PHP is also anonymous class and the file name should be the same as the folder name just without the flash emoji. And then yeah inside it's all the same thing, just in Blade inside of that folder.

The next example is multi-step form. So for example, if you want to divide the form into steps and those steps number two and three are disabled by default until the first step is filled. In fact, if you refresh, this should be not selected yet. So you choose United States and then city where you're moving to, for example, United Kingdom and then London. And then you provide some numbers for adults and children. And then there's some formula at the end with some price. This is kind of a almost fake example, but you get the idea of multi-step form, and then you can go between the steps as you already have filled all the form. So let me show you the code.

So here's the `routes/web.php` and for all components, as I mentioned, there are three routes for three types of components, but from this example and others I will show just single file approach as it is default in Livewire 4. So I guess Livewire 3 version would be familiar to most of you and maybe you will find some new things in the single file approach with emoji. So yeah we have anonymous class again with a lot of properties of the variables and then we have the rules of validation and then in the `mount` we load the countries and the cities and we have computed properties again with similar logic like in the first example of depending dropdown. Then we have a function `changeStep`. Then we have the function updating price to make sure it's integer. And then next step is causing validation using those step rules. And then we calculate max step which defines where we can go and navigate.

And then the HTML part, the Blade part with three buttons. These are buttons on top with `wire:click.prevent` calling the function `changeStep` with a parameter that you saw above. Also we have border or not border. So basically playing with Tailwind classes based on the `currentStep` variable and then if `currentStep` is this then we have select with `wire:model.live` again and also if for `currentStep` 2 and `currentStep` 3. So basically `@else` nothing really too fancy, but this is an example of very simple multi-step form in Livewire.

```blade
<?php

use function Livewire\Volt\{state, rules, mount};

state([
    'currentStep' => 1,
    'maxStep' => 1,
    'country' => '',
    'city' => '',
    'adults' => 1,
    'children' => 0,
    'totalPrice' => 0,
]);

rules([
    1 => ['country' => 'required'],
    2 => ['city' => 'required'],
    3 => ['adults' => 'numeric|min:1', 'children' => 'numeric|min:0'],
]);

$changeStep = function ($step) {
    if ($step <= $this->maxStep) {
        $this->currentStep = $step;
    }
};

$nextStep = function () {
    $this->validate($this->rules[$this->currentStep] ?? []);
    $this->currentStep++;
    $this->maxStep = max($this->maxStep, $this->currentStep);
};

?>

<div>
    <button wire:click.prevent="changeStep(1)" class="{{ $currentStep === 1 ? 'border-blue-500' : '' }}">Step 1</button>
    <button wire:click.prevent="changeStep(2)" @disabled($maxStep < 2) class="{{ $currentStep === 2 ? 'border-blue-500' : '' }}">Step 2</button>
    <button wire:click.prevent="changeStep(3)" @disabled($maxStep < 3) class="{{ $currentStep === 3 ? 'border-blue-500' : '' }}">Step 3</button>

    @if ($currentStep === 1)
        <select wire:model.live="country">
            <option value="">Select Country</option>
            <option value="US">United States</option>
            <option value="UK">United Kingdom</option>
        </select>
        <button wire:click="nextStep">Next</button>
    @elseif ($currentStep === 2)
        <select wire:model.live="city">
            <option value="">Select City</option>
            <option value="London">London</option>
            <option value="NY">New York</option>
        </select>
        <button wire:click="nextStep">Next</button>
    @elseif ($currentStep === 3)
        <input type="number" wire:model="adults">
        <input type="number" wire:model="children">
        <button wire:click="nextStep">Calculate</button>
    @endif
</div>
```

The next example number three is more complex. So we will create invoice with products and auto-calculate the total price. So for example if we enter name and email and then we can add a product. We choose the product from the list and then the quantity is two for example. We save and then these are calculated below. Also taxes are automatically recalculating the grand total. Then we can save the invoice and it appears on the list kind of the table and we can also edit that invoice later for example improve something here, increase the quantity, and then we save the invoice and then it is refreshed.

Again `routes/web.php` and again three versions of component types, but in this case we use `Route::livewire()` for full page components and these are Livewire pages, so single index, single create, and single edit in the pages namespace. So let's take a look at single create and here interestingly we have empty class and then we have header of the page and then inside we have the actual component which is reused: `single-invoice-form` is reused in both create and edit Blade down below here with optional parameter of invoice and inside of that `single-invoice-form`. This is where the logic happens.

```php
use App\Livewire\Pages\Invoices\SingleCreate;
use App\Livewire\Pages\Invoices\SingleEdit;
use Illuminate\Support\Facades\Route;

Route::livewire('/invoices/create', SingleCreate::class);
Route::livewire('/invoices/{invoice}/edit', SingleEdit::class);
```

And here we have the usual: the component with properties and validations and mounting the data. And then computed properties for products, for subtotal, and for total. And then we're playing with invoice products array all the time with filling in with product and quantity and price for specific product. Also we have `is_saved` parameter for each product to update the data. Also when we remove the product, we unset that from array and then we finally save the invoice to the database. So that's the PHP part, 136 lines of code, and then we have Blade part for the main invoice data. We have `wire:model="customer_name"` and `wire:model="customer_email"` here `wire:model` and then down below we have invoice items with `@foreach` of products to choose the details for each product. So for example, we have select `wire:model.live` again for `product_id` and then when we set `product_id`, then it recalculates other parts of the form. Then we have `wire:model` array and then index that we're playing with quantity and also the buttons of save product and remove product. `wire:click` calls the methods that you already saw above and then we can add more products and at the end we have calculations of subtotal and then input another input with `wire:model.live="taxes"` which then calls the total recalculation of this final number. So yeah, for such long components I probably would not choose the single file approach. I prefer to shift between the files instead of scrolling up and down with the logic and the presentation parts, but it's again your personal preference. Livewire 4 supports three types of components as I showed in the first example.

The next example is a typical shopping cart in e-commerce project. So for example, you have a catalog or a list. Then you click add to cart. Then you change the quantity here and then you choose the country of shipping. Then it recalculates the total cost by country and you also may choose the shipping which can just show the price for shipping or you may want to recalculate total cost as well which we did not in this example. So let me show you the code.

So again we start with `routes/web.php` with `Route::livewire()` full page component with single products and here we have, as you can see, Livewire attributes `#[On]` which is the event that will be called on increasing the quantity. It would add to cart which saves the data in the database creating the cart or incrementing the quantity, and also another event dispatch to update the cart, and then we have other single cart products component. So here we have the list of products and then on the right we have the cart. So actually it is three components in one main full page component.

```php
<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\On;

class ProductCatalog extends Component
{
    #[On('increase-quantity')]
    public function addToCart(int $productId): void
    {
        // Add to cart logic
        $this->dispatch('update-cart');
    }

    public function render()
    {
        return view('livewire.product-catalog');
    }
}
```

So if we take a look at single cart products, the products list. So also same things like update selected country then we update the taxes all the properties are computed which means that with `wire:model.live` they would refresh. Then we have cart items from database mapped with collection. And we have dispatching the event of increase quantity. You saw that already. Dispatching the event of update cart. So this is how Livewire components communicate with each other. If for example each component is on its own place on the web page. So this component may call the event that would be listened to in that component on the right.

And also this small component is interesting. If we take a look at single cart, it's a very small component with just `#[On('update-cart')]` `$refresh`. And since cart amount is a computed property, it would refresh the count in the cart from the database each time when `update-cart` from everywhere is dispatched. And this cart amount then is shown here in the top right corner. And then we also have the main table which is in the main single page component. And then we also have the table of products kind of like catalog which is a `@foreach` in the same single file main component. So `@foreach` of the products and then if you choose something it's calling `addToCart` method which, if we scroll up as you saw, it performs the cart update operation and then dispatches the event which refreshes this part because it listens to that event.

And the final example number five that I wanted to show you is about autosaving the draft of the blog post. So you start typing. You start typing post text and then at some point it will get saved in the database without you doing anything manually. As you can see, we have "saved at" and it happens every some seconds that you may want to configure. So that post is already saved in the database as you can see, just without `published_at`. And then if we change something here, add something here. At some point it will get refreshed. We refresh that. And yeah, as you can see `updated_at` is changed and post text contains our new changes. Let's take a look at the code.

As usual, routes with three types of components and we are interested in this single create. We have saved post object by default empty for now. Then we have title and post text and published with validation. And then we have the function `draft` which basically well saves the draft. If it's a post ID zero which is by default, then we create the post and create the revision. So in addition to just saving the post in the database, we have `post_revisions` database table and this will actually get triggered only if there are real changes and also there's `publish` method to actually submit the form and save post changes which is for update also have private function or two private functions which are called only inside of other public functions or in fact `savePostChanges` is also a private function. This is not strictly necessary, but for theory of object-oriented programming it's kind of a good habit.

And here we have new Livewire 4 function called island which means it will be refreshed separately with `wire:poll` inside of that island draft. So this function will get called every 10 seconds by default. And if we scroll up, this one is called every 10 seconds. So this is the actual magic of saving post draft every 10 seconds or whatever you configure as that parameter and then all the other form is basically simple `wire:submit`, `wire:model="title"`, `wire:model="postText"`, and `wire:model="publish"`. So nothing really fancy in the form itself. And in that save draft top right corner this is where the actual magic happens. As you saw, every 10 seconds it is saved and then shows the new timestamp. So yeah, this is a good example of Livewire 4 island function.

```blade
@island(name: 'draft-status')
    <div wire:poll.10s="draft">
        @if ($savedPost)
            Saved at: {{ $savedPost->updated_at->format('H:i:s') }}
        @endif
    </div>
@endisland
```

So yeah, this was the demonstration of five randomly picked examples from that repository of 43 Livewire 4 examples. Again, here's the list and again you can get the access if you are a premium member of Laravel Daily website. By doing that, you're supporting my job with this YouTube channel and more courses and content in the future. So, I really appreciate your support. I want to continue this job for basically as long as I can. So yeah, that's it for this time and see you guys in other videos.

---

---

## Wire Elements Spotlight Package Review

Hello guys! Today I want to review and demonstrate a package called Wire Elements Spotlight, based on Laravel Livewire and Alpine, to add a new functionality to any website: to launch some command or search with a keyboard combination and typing something. Similar on macOS, I can just click `Command` + `Space` and there's a Spotlight search, and I can type Camtasia, which is the software where I record this video. So similar thing is on Mac for years and years, and there's also additional tool called Alfred which is mega popular for Mac users.

So how to add that in any web project, which is not really a web experience historically, but you can add it easily to your website? And I asked my colleague Naused to create a demo project for exactly that. So imagine your Laravel project: you can click `Cmd` + `Shift` or `Ctrl` + `K`, then you would be asked "What do you want to do?", and we added a new command called "Search for a user". So you type in "Search", then you hit `Enter`, and then you search for a user, for example "test", and then you go to that user, click `Enter`, and you land into the profile of that user. Cool, right?

Now how does it work? To install Spotlight, all you need to do is `composer require`:

```bash
composer require wire-elements/spotlight
```

And you have to have Livewire installed before that and Alpine as well. And in addition to Livewire scripts and Livewire styles, you need to add this in your main `app.blade.php` or somewhere in your main Blade:

```blade
@livewireScripts
<livewire:spotlight />
```

So in our demo project—here's a GitHub, I won't publish that GitHub in this case because you can quickly reproduce it yourselves if you want—so you add Livewire scripts and Livewire styles as default Livewire requires, and then add this line, and then you have that Spotlight installed.

And then you launch a command:

```bash
php artisan make:spotlight-command SearchUser
```

`name` which will become a command that could be called with these keyboard shortcuts, whether on Mac or Windows. So in our case, we had a command "Search for a user" which has this code. It looks pretty complex, but it's really similar to one of the examples in the official README file:

```php
<?php

namespace App\Spotlight;

use App\Models\User;
use LivewireUI\Spotlight\Spotlight;
use LivewireUI\Spotlight\SpotlightCommand;
use LivewireUI\Spotlight\SpotlightCommandDependencies;
use LivewireUI\Spotlight\SpotlightCommandDependency;
use LivewireUI\Spotlight\SpotlightSearchResult;

class SearchUser extends SpotlightCommand
{
    protected string $name = 'Search for a user';

    protected string $description = 'Search for users and go to their profile';

    public function dependencies(): ?SpotlightCommandDependencies
    {
        return SpotlightCommandDependencies::collection([
            SpotlightCommandDependency::make('user')
                ->setPlaceholder('Which user do you want to search?')
                ->setSearchRestricted(),
        ]);
    }

    public function searchUser(string $query): SpotlightSearchResult
    {
        return User::where('name', 'like', "%{$query}%")
            ->get()
            ->map(function (User $user) {
                return new SpotlightSearchResult(
                    $user->id,
                    $user->name,
                    $user->email
                );
            });
    }

    public function execute(Spotlight $spotlight, User $user): void
    {
        $spotlight->redirect(route('users.show', $user));
    }
}
```

So every Spotlight command needs to have `execute()`. So `execute()` could be just some action, or for example you can create the dependency of that command. So in our case, there's a dependency for search for users. If we go back to our GitHub code, so in the main Spotlight command, there's dependencies on `SpotlightCommandDependency::make('user')`, and this is `searchUser()` which implements the actual search with `SpotlightSearchResult`.

Again, it may sound pretty complex, but it will be really easy if you get familiar with everything in the README file with all the examples. So basically the `execute()` command of the component itself, it's redirecting to the user, but before redirecting, it kind of asks for a parameter. So `dependencies()` is a parameter of that command with a placeholder question returning the search result, and that search result is actually `User`. So you may get a few `User` objects as a result `User` models, and then when you click on any of them, the user, the exact `$user` is called as a parameter here and redirects to the specific user page.

That's kind of it! A quick demo. Again, get familiar with how that works in the official README—there are more features and configurations, so browse through that. And I guess there are quite a lot of applications how you can apply that in your project. If you have any ideas or if you have already implemented it somewhere, shoot your ideas in the comments below.

And if you want more examples about Livewire without that Spotlight, I have my own Livewire Kit with 33 components with various functionalities like live validation, charts, multi-step forms, pagination, parent-child dropdowns, and stuff like that. So you can get it all at [livewirekit.com](https://livewirekit.com/)!

And see you guys in other videos!

---

---

## Livewire Notifications with Toastr and SweetAlert

Hello guys! In this video you will see another free lesson that I decided to release for free on YouTube from my newest course, *Advanced Laravel Livewire*. It will be about notifications with two different libraries: Toastr or SweetAlert, and what is the difference between them and which one is better. Maybe I will show both in this example with Livewire. So how to call that notification from Livewire, how to emit the event, how to catch that. After watching this video you may want to enroll into full course. So the list of lessons is on the left here, it's quite a quick course, just over one hour, with all the advanced tips and tricks on Livewire that I've gathered over a year of working with Livewire, both working myself and reviewing the projects by others. So enroll in full course at laravel-daily.teachable.com in a specific course, or subscribe to the yearly membership to get all the courses and everything I will release for a year ahead. Now let me take a look at notifications in Livewire. Enjoy!

In this video let me take a look at how Livewire interacts with JavaScript based on examples of two libraries for notifications: Toastr and SweetAlert. So you can fire the event from Livewire component and catch that in the JavaScript in Blade. So here's my demo example and how it works: you add a record, you add a post, and then in the top right corner you see Toastr in this example notification that record was added successfully. And then later I will show you the second example of more complicated and more configurable SweetAlert, which also doesn't have dependency on jQuery.

So let's start with the Toastr. In the Blade file of Livewire component we have `wire:submit.prevent="storePost"`:

```blade
<form wire:submit.prevent="storePost">
    <input type="text" wire:model="title" />
    <button type="submit">Save Post</button>
</form>
```

And in case of Toastr, we use it like this: so after creating the record, we use `dispatchBrowserEvent`. We can name the event however we want, so event name, and then pass the parameters of whatever we want there, there are no rules here, so the array of parameters:

```php
<?php

namespace App\Http\Livewire;

use Livewire\Component;

class Posts extends Component
{
    public string $title = '';

    public function storePost(): void
    {
        // Store the post logic...

        $this->dispatchBrowserEvent('toaster', [
            'message' => 'Record was added successfully!'
        ]);
    }
}
```

And then in the Blade, in the main Blade, not in Livewire Blade—so I have Tailwind Blade as the main layout component—and down at the bottom below `@livewireScripts` I have this: so first I load jQuery because it's a dependency of a Toastr library, then I load the Toastr from CDN, and then I add this: so have `window.addEventListener`, then you repeat the same event name, it could be just `toaster` or `toaster:info` or whatever, and then you have a function of actually showing the Toastr. You can check out the Toastr documentation for all the other events like Toastr error or warning from what I remember. And then you have `event.detail` which contains all that array, so in this case we're passing `message` and it becomes `event.detail.message`.

```blade
@livewireScripts
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
    window.addEventListener('toaster', event => {
        toastr.success(event.detail.message);
    });
</script>
```

So that's it for those simple notification libraries. You don't need to have `wire:ignore` or any other magic, you just dispatch the event, dispatch the browser event from Livewire component, and then you catch that event in a JavaScript.

Now let's take a look at a bit more complicated example. So same example usually, but after adding the post we have SweetAlert "Record added successfully", and also we have the confirmation with SweetAlert. Toastr doesn't have that feature of confirmation, but SweetAlert does. When you click delete, "Are you sure?", you can cancel or you can click OK to delete that record.

So how does that work for SweetAlert? The same logic of `dispatchBrowserEvent`, and I call that event `swal:modal`. `swal` stands for SweetAlert, and there are more parameters potentially here:

```php
<?php

namespace App\Http\Livewire;

use App\Models\Post;
use Livewire\Component;

class Posts extends Component
{
    public function storePost(): void
    {
        // Store post logic...

        $this->dispatchBrowserEvent('swal:modal', [
            'type' => 'success',
            'title' => 'Record added successfully',
            'text' => '',
        ]);
    }
}
```

And in the main Blade file we also add event listener with just different name and its different syntax to call the SweetAlert message. The method is `swal()` with a bit more parameters:

```blade
<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
<script>
    window.addEventListener('swal:modal', event => {
        swal({
            title: event.detail.title,
            text: event.detail.text,
            icon: event.detail.type,
        });
    });
</script>
```

So this is to show the notification. What about the confirmation? There is a `deleteConfirm` method in the Livewire component, and also `delete`. How they are called from the Blade component: in the delete button we have `wire:click="deleteConfirm({{ $post->id }})"`. So first we don't call the `delete` directly, we call `deleteConfirm` which dispatches browser event `swal:confirm`. It's different event from `swal:modal`, but pretty similar parameters, and one of the parameters is the `$id` of the record:

```php
<?php

namespace App\Http\Livewire;

use App\Models\Post;
use Livewire\Component;

class Posts extends Component
{
    protected $listeners = ['delete'];

    public function deleteConfirm(int $id): void
    {
        $this->dispatchBrowserEvent('swal:confirm', [
            'type' => 'warning',
            'title' => 'Are you sure?',
            'text' => '',
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        Post::findOrFail($id)->delete();
    }
}
```

Now in the main Blade file we also add event listener, but with a bit more logic. After calling the SweetAlert we have `.then()`, and you can check the SweetAlert documentation for more details on how it works and what are the parameters. But the main thing with Livewire is this line: so if we do want to delete, we can call the Livewire from JavaScript, so the other way around. So from Livewire we dispatch the browser event that is caught in the JavaScript, and if something needs to happen back in Livewire component, we can fire `Livewire.emit('delete', event.detail.id)` with `event.detail.id` as a parameter:

```blade
<script>
    window.addEventListener('swal:confirm', event => {
        swal({
            title: event.detail.title,
            text: event.detail.text,
            icon: event.detail.type,
            buttons: true,
            dangerMode: true,
        }).then((willDelete) => {
            if (willDelete) {
                window.Livewire.emit('delete', event.detail.id);
            }
        });
    });
</script>
```

And then in the `Posts` main Livewire component we have `listeners` `delete` which would automatically call the method called `delete`, this one. So this is how you can dispatch browser event from Livewire, catch it in JavaScript, and then call something back if you need Livewire component again.

---

## Laravel Notify Package Review

Hello guys, in this quick video I want to demonstrate to you a Laravel package called Laravel Notify by Arthur Monney here which is not a new package, but recently version 3 was released and I noticed I haven't reviewed it on this YouTube channel, so kind of filling the gap.

So I've made this demo project based on Laravel starter kit with Livewire version, but Livewire doesn't have anything to do with that. Look at Laravel Notify in action. So for example, you want to submit a feedback, something something, you submit the feedback and you get "Feedback submitted", and then admin has a form to approve or reject feedback from the users. And look at what happens: "Approved successfully" and redirected back.

So this is Laravel Notify quickly in action. But then also on the feedback form there's notification types demo. So look in the top right corner what happens when I click various buttons:

* This is the default `toast` notification.
* This is so-called `connectify` title and message together.
* This is `smiley` notification.
* Then there's `emotify` with emoticons.
* And then two kind of extra fun types of notifications, probably for some internal systems on top of just boring toast. So, `drakify` success, then Drake approves the notification, approves the action, and then the opposite thing is `drakify` error where Drake says something like this. And then you can also click to close that notification.

So yeah, this is how notifications look like. And to install that package, it's really easy. Just `composer require` and vendor publish the assets:

```bash
composer require mckenziearts/laravel-notify
php artisan vendor:publish --provider="Mckenziearts\Notify\LaravelNotifyServiceProvider"
```

Also you need to configure Tailwind to have the CSS ready, and then you have `<x-notify::notify />` somewhere in your Blade. So in my case for example, there's `sidebar.blade.php`, and at the very bottom there's `<x-notify::notify />`:

```blade
<div>
    <!-- Sidebar navigation content -->

    <x-notify::notify />
</div>
```

And then here's the code of Livewire component in this case, but it could be a controller powering this set of buttons at the bottom. So show regular toast is just `notify()` and then title, message, send, and then you redirect back to whatever should be the page, and in this case we have `notify()->success()`:

```php
<?php

namespace App\Http\Livewire;

use Livewire\Component;

class FeedbackForm extends Component
{
    public string $feedback = '';

    public function submit()
    {
        // Process feedback logic...

        notify()->success('Feedback submitted successfully!');

        return redirect()->back();
    }
}
```

So now if we take a look at the documentation of the package, there's `notify()->success()`, then there's `notify()->error()` for example, or other types, also more parameters that you can customize. But for example in my demo, it can be model `connect`. So we have `NotificationModel` enum from the package. So these are the types of notification models. So you can set one of those, you can set title and message. So this is the `drakify` and this is the `smiley` model, and then there's also `emotify`:

```php
<?php

namespace App\Http\Livewire;

use Livewire\Component;

class NotificationDemo extends Component
{
    public function showConnectify()
    {
        connectify('success', 'Connection Established', 'You are now connected to the server.');

        return redirect()->back();
    }

    public function showDrakify()
    {
        drakify('success'); // or drakify('error')

        return redirect()->back();
    }

    public function showSmiley()
    {
        smilify('success', 'You are awesome!');

        return redirect()->back();
    }

    public function showEmotify()
    {
        emotify('success', 'You are awesome!');

        return redirect()->back();
    }
}
```

For more configuration options, just read the README. It's pretty long with a lot of options and configurations available. But yeah, all in all, pretty good package with already almost 2,000 stars on GitHub.

So what do you guys think? Are you maybe already using that package or maybe you're using something else for such toast notifications in Laravel? Let's discuss in the comments below.

And also this package is listed on Laravel Daily in the resources section, Best Laravel Packages. So we can search for `notify`. It is in the section of flash alerts notifications. So there's a separate category of such packages, so maybe you can try one of those as well. And I will link the list of those packages on Laravel Daily in the description below. Currently 236 I consider best Laravel packages, manually curated over the years by myself and my team. And if you see any package missing here, just reply in the comments below and I may add it to the list.

That's it for this time and see you guys in other videos!

---

## Livewire SweetAlert Dialogues Component

Hello guys, on this channel we continue the tradition of having at least one video per week about Livewire, and today I want to present another new component on my Livewire Kit, which is called SweetAlert Dialogues.

So it's quite a simple demo of how to use browser events and `window.Livewire` events to have something like this. So here's a quick demo: list of posts, and then whenever you create a new post, something, you add a post and there is a SweetAlert dialogue for success. And then another example is if you want to delete the post, there's a confirmation dialog of "Are you sure?". If you're not sure, nothing is happening, but if you confirm, the post is deleted.

So how to create that in the code? In the Blade file, we just load Livewire component like this:

```blade
<livewire:posts />
```

And what's inside of that `posts`? Let's take a look at the Blade first. Blade of the Livewire component has two parts: the form with submit `storePost` method, and then inside of that table down below we have `foreach` of the post, and then delete button with `wire:click="deleteConfirm({{ $post->id }})"`.

```blade
<div>
    <form wire:submit.prevent="storePost">
        <input type="text" wire:model="title" />
        <button type="submit">Add Post</button>
    </form>

    <table>
        @foreach ($posts as $post)
            <tr>
                <td>{{ $post->title }}</td>
                <td>
                    <button wire:click="deleteConfirm({{ $post->id }})">Delete</button>
                </td>
            </tr>
        @endforeach
    </table>
</div>
```

Now let's take a look at Livewire component. The `render()` part is simple, just list the posts and show them. `storePost()` is validate, creating the post, and then the main thing of this component: `dispatchBrowserEvent`. So in Livewire, you can dispatch browser event with some name and then some parameters, and it is caught in your Blade file.

```php
<?php

namespace App\Http\Livewire;

use App\Models\Post;
use Livewire\Component;

class Posts extends Component
{
    public string $title = '';

    protected array $rules = [
        'title' => 'required',
    ];

    protected $listeners = ['delete'];

    public function render()
    {
        return view('livewire.posts', [
            'posts' => Post::all(),
        ]);
    }

    public function storePost(): void
    {
        $this->validate();

        Post::create([
            'title' => $this->title,
        ]);

        $this->dispatchBrowserEvent('swal:modal', [
            'type' => 'success',
            'title' => 'Post created successfully!',
            'text' => '',
        ]);

        $this->title = '';
    }

    public function deleteConfirm(int $id): void
    {
        $this->dispatchBrowserEvent('swal:confirm', [
            'type' => 'warning',
            'title' => 'Are you sure?',
            'text' => '',
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        Post::findOrFail($id)->delete();
    }
}
```

You need to specify the JavaScript in here. Down below, before the `</body>` and `</html>`, we have loaded SweetAlert from CDN in this example, and then we add event listener `swal:modal`, which is exactly the same event as in here, `swal:modal` with parameters. And in here, we call the JavaScript function `swal()` for SweetAlert with exactly the details you want. And `event.detail` is what contains the actual details for `title`, `text`, and `type`—so these ones.

And then there's another example. So when we `deleteConfirm`, which is in here in `posts` Blade, `wire:click="deleteConfirm({{ $post->id }})"`, we're also dispatching the browser event with `swal:confirm`. But in this case, we are firing an event back. We go `swal:confirm` SweetAlert, and then we have `.then()`—this is a syntax from SweetAlert. If `willDelete`, then we do this. So `window.Livewire.emit()` basically does the same as this `emit()` if you would do that in Livewire component, not in Blade. So the same `event.detail.id`, we pass that as a parameter, and then `delete` is called by the same Livewire component. Back at the top, there's the `protected $listeners = ['delete']`, which will in itself fire a method `delete` with the parameter that would be caught automatically.

```blade
@livewireScripts
<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
<script>
    window.addEventListener('swal:modal', event => {
        swal({
            title: event.detail.title,
            text: event.detail.text,
            icon: event.detail.type,
        });
    });

    window.addEventListener('swal:confirm', event => {
        swal({
            title: event.detail.title,
            text: event.detail.text,
            icon: event.detail.type,
            buttons: true,
            dangerMode: true,
        }).then((willDelete) => {
            if (willDelete) {
                window.Livewire.emit('delete', event.detail.id);
            }
        });
    });
</script>
```

So that's it! Pretty simple, right? But you need to know how to pass those parameters, how to do with that syntax, and it's pretty sweet that you can mix Livewire thing from the component and browser events like this. Event listeners, they work both with Livewire components between each other, or like this in the Blade and in JavaScript.

If you want more examples of Livewire, my Livewire Kit currently contains 24 different components, you can see here on the screen. So go to livewirekit.com and check them out. And by purchasing the Livewire Kit—currently at $19, but the price will go up pretty soon—then you support this channel, and then I have more time to shoot free daily videos like this one. See you guys in other videos!

---

## SweetAlert Package for Laravel

Hello guys, this is Povilas Korop from Laravel Daily and YouTube channel Laravel Business, and today I have a package review for you. SweetAlert is a pretty popular JavaScript library to well, alert about something, and it got pretty popular in backend solutions as well. So there's a package to use SweetAlert in Laravel 5 that's pretty popular already—so 250 stars—and the popularity, the reason of that I think, is simplicity. So you don't have to do any `npm` commands or install anything on the front end, it's all done in Laravel.

So let's try it out and see what happens. We go to documentation, and in installation—I've done that already—so `composer require`, I've done that. Configuration: since I'm using Laravel 5.8, I don't need to register anything anywhere. And then we need to include it in the view. And this is my demo project based on our QuickAdminPanel as I always often do, just Cities CRUD: so create, read, update, and delete. And what we will do here is add a SweetAlert success message after a new city is added. So we'll be "Add new city", we will just enter some city, and after that it redirects to the `index`, and then we will add alert there instead of doing like message on top somewhere or like `<div class="alert">`, we will use `alert()` like this.

So where do we add this? In your master layout, in my case. We go to PhpStorm, this is the `index.blade.php` of my Cities list where I actually have to add it, and it extends `layouts.admin`. So we go to `layouts.admin`, and there are quite a few JavaScript things here, again generated by our QuickAdminPanel, and we need to add this one somewhere:

```blade
@include('sweetalert::alert')
```

So I guess it's somewhere in the JavaScript section as a separate `<script>` thing, so something like that. And by the way, what I've done also is published: so this thing `vendor:publish`, this command copied two files into my public folders—not `public`, but publicly available. So this is the resource file, so this is actually what has been included here: so `@include('sweetalert::alert')`, so actually including this one: so `<script>` and then fire the `swal`. And then this one `vendor/sweetalert/sweetalert.all.js` is also published in here: so `public/vendor`, it's not the `vendor` folder, don't mix those, so it's `public/vendor`. So it's publicly available, so you don't load anything from CDN or elsewhere, you load the JS from your local machine.

So this is done. Now it's included, and next: how do we use that? Let's go through documentation: use the facade, okay, we will copy that into our controller. So `CitiesController` is a typical CRUD-based controller, again generated. So we use this one, save it:

```php
<?php

namespace App\Http\Controllers;

use RealRashid\SweetAlert\Facades\Alert;

class CitiesController extends Controller
{
    // ...
}
```

And then in controller method, we use `Alert::success()`—okay, `Alert::success()` for example here. Let's try to do it in any case. So technically we should load if `session('success_message')`, then we load `Alert`, but let me try it out if it works at all. So `Alert::success()` without changing anything, and we will build on top of that:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use RealRashid\SweetAlert\Facades\Alert;

class CitiesController extends Controller
{
    public function index()
    {
        Alert::success('Success Title', 'Success Message');

        return view('cities.index');
    }
}
```

So Cities list, do we have alert? Yes, we have success title and success message, and we can click anywhere to dismiss it, so that works. Now let's customize it. It's not exactly customization: so when do we actually need that to show the success message? In `store()` here. So storing the city, we should redirect to route with something: so `with('success_message', ...)` in our case, `with('success_message')` for example "Successfully added":

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCityRequest;
use App\Models\City;

class CitiesController extends Controller
{
    public function store(StoreCityRequest $request)
    {
        City::create($request->validated());

        return redirect()->route('cities.index')
            ->with('success_message', 'Successfully added');
    }
}
```

And that `with('success_message')` becomes flashed, it's called flash session message, which is checked like this: if `session('success_message')`, then we load it. So `with('success_message')` is camelCase and this is snake_case—it becomes snake_case—and it's valid only for one page load, so that's why it's flashed. So if you load session again, this will be false. And actually let's change that success message to this: so success and then we load actually the message. Let me try it out:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use RealRashid\SweetAlert\Facades\Alert;

class CitiesController extends Controller
{
    public function index()
    {
        if (session('success_message')) {
            Alert::success(session('success_message'));
        }

        return view('cities.index');
    }
}
```

So if we load the page again, it shouldn't come up because there's no session, but if we add any city like for example Manchester, we save it and we should see the alert. But again, if we reload the page, we shouldn't see it because the session is flashed, and second time it doesn't appear, okay.

So this is our next step, we actually include this one. Now how do we make sure that this is loaded on any controller, in any—it's not only City, the same logic should appear everywhere. So if we redirect `with('success_message')` from any controller, any `store()` or `update()` or `destroy()` method, we just load this and it should appear, right? So this should be probably done elsewhere, somewhere in base controller or base class, so somewhere here, it extends `Controller`. Let's click it in PhpStorm.

And where there's no method to add it globally, what is a global method for any controller or any class actually? It's `__construct()`. So we have a constructor and technically we should do this: so copy here and load it here. But—and of course `Alert`, sorry—so this copy from the particular controller `CitiesController` to here, but that wouldn't work because from Laravel 5.3 there's no session in `__construct()` methods. There's no session, there's no authentication, so you won't be able to use `Auth::user()`. But there is a trick to that: you can use middleware. So I think if I'm not mistaken by syntax, `$this->middleware()`, and then you pass a function, callback function with `$request` I think it is, and `$next`. And then inside of that function you do have session, so you copy that here and then return `$next($request)`. I think that's the syntax, I think yeah.

This is the middleware, and now it should work. Let me double check that and let's try it out:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use RealRashid\SweetAlert\Facades\Alert;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (session('success_message')) {
                Alert::success(session('success_message'));
            }

            return $next($request);
        });
    }
}
```

So again we load the Cities, the alert shouldn't appear—"Function name must be a string", oh sorry, it's probably `$next($request)`. Okay, break he exists. Anyway, I will dive into the article that shows me `$next($request)` of course, I tried to do that from memory but I failed, that's the beauty of live coding! So I did check that from the article by Joseph Silber, kudos to him. So `$this->middleware(function ($request, $next) { return $next($request); });`, yeah, everything else should be okay.

Okay, we get back to the page, there should be no errors anymore, but no alert. And we add the city like I don't know, Moscow, and alert appeared! And if we look here, it's not here.

And then final thing what we can do here is customize that `with('success_message')` to be taken from the translations or to whatever config. So "Successfully added" should be a configurable message, so I will take it from translations: `__('global.data_saved_successfully')` function, and I have a file called `global`. I'll show it, and let's call that `data_saved_successfully`, all right. So if you want to change that key somewhere at some point, you can do that. So `global.php` is a file in my `resources/lang` folder. Actually I have that already, so "Data saved successfully", this will be the key:

```php
<?php

return [
    'data_saved_successfully' => 'Data saved successfully.',
];
```

And let's try that again. Let me try that again, add a city: my hometown, Vilnius from Lithuania. And it is here, "Data saved successfully"! So this text is actually taken from translation files now. And if we change that to for example this, some city, running out of memory cities—data saved successfully! You see exclamation mark is here already.

So this was a quick tutorial and also review of the package, how you can easily add SweetAlert into your Laravel project without touching any JavaScript or any front end. You just do some `composer require` commands, some magic in controller, and then move that into global stuff with help of middleware and translations.

I hope it was helpful. Please subscribe to this channel Laravel Business or hit that bell button that you would be notified of new videos. See you in the next videos!

---

## Wire Elements Modal with Livewire

Hello guys! Today I want to quickly show you how to use Wire Elements Modal with Laravel Livewire and how easy it is. So if you have, for example, a Laravel table, you can click "Edit User", then enter some information—`updated...` in the modal—and then the table would be refreshed.

To implement that in Livewire and Wire Elements Modal, all you need to do is a few things actually. Of course, you need to install Laravel Livewire first, which is `composer require livewire/livewire`:

```bash
composer require livewire/livewire
```

And then you need to put in your main layout Blade file `@livewireStyles` at the top in the `<head>` section and `@livewireScripts` at the bottom. So that's the part to install Livewire if you haven't already.

And then with Wire Elements Modal, you just do `composer require` that package:

```bash
composer require wire-elements/modal
```

And then add `@livewire('livewire-ui-modal')` at the bottom like this, like I did here:

```blade
<!DOCTYPE html>
<html>
<head>
    @livewireStyles
</head>
<body>
    {{ $slot }}

    @livewireScripts
    @livewire('livewire-ui-modal')
</body>
</html>
```

Then also you need Alpine.js for that, which is just adding that from CDN and nothing else. So you shouldn't even care how Alpine works, you just add this line. You can choose version 3 or version 2 Alpine, which are both good for this case:

```blade
<script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
```

And then to create the modal itself, all you need to do is create a component like you would do regularly with `php artisan make:livewire`, and then change the `extends Component` to extends `ModalComponent`. And I did exactly that for `EditUser` Livewire component, which is a modal component:

```php
<?php

namespace App\Http\Livewire;

use App\Models\User;
use LivewireUI\Modal\ModalComponent;

class EditUser extends ModalComponent
{
    public User $user;

    protected array $rules = [
        'user.name' => 'required',
        'user.email' => 'required|email',
    ];

    public function mount(User $user): void
    {
        $this->user = $user;
    }

    public function render()
    {
        return view('livewire.edit-user');
    }
}
```

And we're working with the `$user` object here. The edit form is rendered in the `render()` section `livewire.edit-user`. Then in that Blade file, all the inputs that you have, you do `wire:model` to `user.` whatever field that is. So in my case it's `user.name` and `user.email`:

```blade
<div>
    <form wire:submit.prevent="update">
        <input type="text" wire:model="user.name" />
        <input type="email" wire:model="user.email" />
        <button type="submit">Save</button>
    </form>
</div>
```

And then to open that modal and to pass the parameter, there are a few ways how to do that. So here's the official documentation, and here's what I did in the `index` Blade—so that's already a Livewire component in itself, the table. One of the options is `Livewire.emit('openModal', ...)` event, open modal and the name of the modal component, and then JSON passing the `$user`:

```blade
<button wire:click="$emit('openModal', 'edit-user', {{ json_encode(['user' => $user->id]) }})">
    Edit User
</button>
```

And then in that modal `edit-user` Blade, the form itself prevents submit to the `update` method, and `update` method in the component has this: so typical Livewire operation `$this->validate()`, and the `$rules` are here—`user.name` required, `user.email` required, and stuff like that. Then we save the `$user` and we close modal with events, which means updating the table:

```php
<?php

namespace App\Http\Livewire;

use App\Models\User;
use LivewireUI\Modal\ModalComponent;

class EditUser extends ModalComponent
{
    public User $user;

    protected array $rules = [
        'user.name' => 'required',
        'user.email' => 'required|email',
    ];

    public function update(): void
    {
        $this->validate();

        $this->user->save();

        $this->closeModalWithEvents([
            IndexUsers::class => 'userUpdated',
        ]);
    }

    public function render()
    {
        return view('livewire.edit-user');
    }
}
```

`IndexUsers` is another Livewire component, updating the table without page refresh. `userUpdated`—if we go back to `IndexUsers`, we have the listener of `userUpdated`, just calls the `render()` again, so it takes the data from the database again and refreshes the table:

```php
<?php

namespace App\Http\Livewire;

use App\Models\User;
use Livewire\Component;

class IndexUsers extends Component
{
    protected $listeners = ['userUpdated' => '$refresh'];

    public function render()
    {
        return view('livewire.index-users', [
            'users' => User::all(),
        ]);
    }
}
```

I would say this is pretty easy to use! So great package, great component from this guy, from Philo Hermans from the Netherlands. And it has even more features that I didn't try myself: so it has, if we scroll a bit down, child modal. So you can have modal which calls another modal, kind of like *The Matrix* within *The Matrix*—I've just recently watched *Matrix Resurrections*, so I have a lot of references for that. Or maybe you're a fan of another movie, *Inception*, with a few levels. So this is the same thing. So you can read all about that: how to close child, how to do some other stuff. The documentation is pretty great.

And if you want more examples of Livewire, of such or similar components, I have my own Livewire Kit with 35 components, currently priced at $29 for all of them. But I will raise the price when I reach 39 components sometime in 2022, the price will be $39. But it is still a great deal in my opinion! It's not a recurring price, it's one-time price to get all the components and everything I will release in the future, because you will get access to the GitHub repository.

That's it for this time, and see you guys in other videos!

---

## Livewire Application Form Builder Component

Hello guys, today I want to present a new Livewire component, 30th Livewire component on my livewirekit.com, and this is Application Form Builder. I received this email with a question of how to deal in Livewire with thing like this. So the form looks like this: there is some kind of a drop-down choice which should automatically refresh the text area, and you can delete that row. It's not in English, it's in Spanish from what I understand. So you can add a row, delete a row, and automatically fill in the text area by the value of drop-down value.

And I've recreated that locally and created a component out of that. So typical questionnaire or application form where you have question after question, you can add more questions, you can delete a question, and stuff like that. And then you can choose from the template which is seeded in the database in the template folder, and when you choose the template, the value of that template is automatically filled in, but you can still edit that out or change the value. And if you delete that and save the whole form, it's just saved successfully and refresh the whole form.

So how does it look in the code? And let's start with the models. There's a model called `Template`, Eloquent model `Form`, and `FormQuestion`. `Form` and `FormQuestion` is just `hasMany` relationship: we will save the main form, and every form will have many questions, so it `hasMany` relationship. And then the `Template` is just the `name` and the `text`, and the `name` will be the value of the drop-down, the visible value, and the `text` will be what will go inside of that text area.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Form extends Model
{
    protected $fillable = ['id'];

    public function questions(): HasMany
    {
        return $this->hasMany(FormQuestion::class);
    }
}
```

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    protected $fillable = ['name', 'text'];
}
```

So in the database I've seeded four templates as an example. And then if we go to our Blade, the main Blade of the Laravel—so it's not even Livewire yet—I have a Tailwind Blade, and for every component on Livewire Kit there's a Tailwind Blade and Bootstrap Blade, so two front-end framework versions. And then wherever you need that form, you just load Livewire component which is called `form-create`:

```blade
<livewire:form-create />
```

In that component, `FormCreate` component, what properties do you have, what variables? `$templates` is the drop-down values, it's an array, so every row will have an array of templates and array of questions, or in fact each row will be an element of that array. `$allTemplates` will load from the database once in the `mount()` method, and then in the `render()` of `FormCreate` we use those `$allTemplates`.

Let's take a look at the Blade file. So we have the main form with an event of `saveForm`. We will get to that in a minute. If the form is saved, we will show an application form saved successfully success message. And then the questions table, and we do `foreach` of the `$questions`, which is by default array with one element in the very beginning, so we create one element, one row, which is shown here. And then for each of the questions, that is `wire:model` to `$templates` with the same index. This index is actually important, and the first element has `0` index. So this visual template drop-down is `wire:model` to `$templates` array, and then the text area is `wire:model` to `$questions` array. So there are two properties, these: `$templates` and `$questions`.

And then when we want to add a question, there is a button `wire:click="addQuestion"`, which just adds another element to the `$questions` array with empty string, that's it. And then `removeQuestion`—that's why index is important, which question to remove—`wire:click.prevent` the button of `removeQuestion`. So visually this one removes the question with index, and then we remove that from the array, and then `array_values()` makes it reconstructing the array again with keys from `0` to the last one again.

```blade
<div>
    @if ($saved)
        <div>Application form saved successfully.</div>
    @endif

    <form wire:submit.prevent="saveForm">
        @foreach ($questions as $index => $question)
            <div>
                <select wire:model="templates.{{ $index }}">
                    <option value="">-- Select Template --</option>
                    @foreach ($allTemplates as $template)
                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                    @endforeach
                </select>

                <textarea wire:model="questions.{{ $index }}"></textarea>

                <button type="button" wire:click.prevent="removeQuestion({{ $index }})">Remove</button>
            </div>
        @endforeach

        <button type="button" wire:click="addQuestion">Add Question</button>
        <button type="submit">Save Form</button>
    </form>
</div>
```

And then `updated()` is the method which actually refreshes this text area. So whenever this is changed, then `updated` hook is fired—it's Livewire hook `updated`—and it has name and value, or key and value. And whenever something is updated, we immediately go to this `$saved = false`, which hides the message on the top, and then we try to process that key. And that key is with dot notation, so if we go to `create` Blade, `templates.something.index`. So if we have two-part key and the first part is `templates`, then we get to the second key, which is second part, `$parts[1]`, which will be the key, the index of the question. And we refresh that question with the template value from the database, but we don't need to load it from the database again because we do have `$allTemplates` here—remember we mounted them in the very beginning in the constructor, so I call it of Livewire component.

So we work with that collection, and we just go `where('id', $value)`—value and this is where value comes in, the ID of that drop-down—and we get `first()` value and the `text`. And if that `text` is not empty, if it exists, then we assign that to the question. And then the `render()` is happening automatically and refreshes the form by filling in the value of `wire:model` here, so text area gets its value.

And finally, on `saveForm()`, all we need to do is create the `Form` without any parameters. That `Form` actually is Eloquent model, it's not any package or anything, it's just Eloquent model. Maybe it could be called `ApplicationForm` if you want it to be more clear, but I left it as `Form`. And then for each of the array of the questions, we create it with `hasMany` relationship by filling in one field, and then we reset the values and show success message. That's basically it!

```php
<?php

namespace App\Http\Livewire;

use App\Models\Form;
use App\Models\Template;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class FormCreate extends Component
{
    public array $questions = [''];
    public array $templates = [];
    public Collection $allTemplates;
    public bool $saved = false;

    public function mount(): void
    {
        $this->allTemplates = Template::all();
    }

    public function addQuestion(): void
    {
        $this->questions[] = '';
    }

    public function removeQuestion(int $index): void
    {
        unset($this->questions[$index]);
        unset($this->templates[$index]);

        $this->questions = array_values($this->questions);
        $this->templates = array_values($this->templates);
    }

    public function updated($propertyName, $value): void
    {
        $this->saved = false;

        $parts = explode('.', $propertyName);

        if ($parts[0] === 'templates' && isset($parts[1])) {
            $index = $parts[1];
            $template = $this->allTemplates->where('id', $value)->first();

            if ($template) {
                $this->questions[$index] = $template->text;
            }
        }
    }

    public function saveForm(): void
    {
        $form = Form::create();

        foreach ($this->questions as $questionText) {
            $form->questions()->create([
                'question_text' => $questionText,
            ]);
        }

        $this->reset(['questions', 'templates']);
        $this->questions = [''];
        $this->saved = true;
    }

    public function render()
    {
        return view('livewire.form-create');
    }
}
```

Quite a small component, but this is what I'm doing here on Livewire Kit. There are 32 components altogether, and they are mostly showing the core possibilities of some scenarios like data tables, form with live validation, charts, and stuff like that. And whenever you download that code, you can then adapt it to your needs, your models: what do you want to do after saving the form, do you want to redirect something, do you want to use something like SweetAlert or whatever. This is up to you. So my goal is to show you the core of how to move the data and how to save the data, and this is all in the Livewire Kit component.

Again, you can check out all the components at livewirekit.com. There are 32 altogether, and the price for that is $29 for all of them, so it's a one-time price which gets you all the components to download once. And also, if you are filling in your GitHub username here in the payment form—so here, GitHub username—you will get invited into GitHub repository where you will receive all the other components in the future which I will create in the upcoming future.

If you have any ideas for new components on Livewire Kit which don't exist yet here in the list, then shoot in the comments or email me directly, <povilas@laraveldaily.com>. I quite like playing around with Livewire and create more kits for you or more videos on this YouTube channel showing the Livewire. And see you guys in those other videos!

---

## Optimizing Excel Import/Export with Laravel Excel and Livewire

Hello guys, in this video I want to show you how to work with exporting and importing Excel files with Laravel Excel package for bigger files specifically. And there's no one way to do that, so I will show my vision and vision of my teammate who created part of that demo project, and you may find a different way, so shoot in the comments your any ideas or any counter comments to my ideas and let's discuss.

So first, how it works by default: so export and import. So in the `HomeController` where we have that `export` and `import` methods, they are pretty simple. First, in the routes `web.php` we have route GET to export and route POST to import:

```php
<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/export', [HomeController::class, 'export'])->name('export');
Route::post('/import', [HomeController::class, 'import'])->name('import');
```

Then each of them has its own class for export and import which is from Laravel Excel, and it is optimized quite a bit for the performance. So for transactions export, well first, database structure: here's the database structure of `Transaction` with a relationship to `$user_id` as well. So it is optimized in a way that in `Transaction` query the `user` relation is eager loaded, and then the transaction is mapped with `username` and all of those fields, so it's pretty fast. And for 10,000 records which I have in my local database, I click export and let's count the seconds: one, two, two seconds, so it's pretty quick.

```php
<?php

namespace App\Exports;

use App\Models\Transaction;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;

class TransactionsExport implements FromQuery, WithMapping
{
    public function query()
    {
        return Transaction::with('user');
    }

    public function map($transaction): array
    {
        return [
            $transaction->id,
            $transaction->user->name,
            $transaction->amount,
            $transaction->created_at,
        ];
    }
}
```

And let's try to import the same file in the CSV format, and the import looks like this. So `TransactionImport` is also optimized in terms of query: so the user should be mapped to the `$user_id` instead of username. So CSV file contains the username, but it should be mapped to `$user_id`, and for that we one time we query the database and get all the users, `pluck()` them by name—and I have a separate video on `pluck()`, what does that mean, and I have linked that in the description below—but basically you have one query to `User` and then you use the collection result to map the user. And also there's a `chunk()` by 5000 which makes it also chunkable by parts.

```php
<?php

namespace App\Imports;

use App\Models\Transaction;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class TransactionImport implements ToCollection, WithChunkReading
{
    private $users;

    public function __construct()
    {
        $this->users = \App\Models\User::pluck('id', 'name');
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            Transaction::create([
                'user_id' => $this->users[$row[0]] ?? null,
                'amount' => $row[1],
            ]);
        }
    }

    public function chunkSize(): int
    {
        return 5000;
    }
}
```

So if I click import and I choose the same CSV, this one, again let's count the time: one, two, three, four, five, six, seven, eight, nine, nine. Of course it's slower, the importing is slower than export, but it's still okay. It's not reaching 30 seconds limit of PHP script running or something like that. So it is okay for 10,000 records, but what if we have a million? Then multiply those seconds by a hundred and then you will totally run into issues.

So how to deal with that? And we're not only optimizing for the speed and the performance, but more, even more for user experience, so user wouldn't have even to wait for a second or two and they would be informed what is actually happening, export or import, while they wait for whatever is the amount of time to wait.

And generally Laravel Excel package has a few methods to help us with that: so you can add jobs to the queue, for example `InvoicesExport`, you can queue that and change the export notification, something like that, so send an email when it's done. So you can do the queued import for the Excel as well and it would be added also to the queue, but this method has nothing to do with informing the user while they wait.

So we will implement it a bit differently without Laravel Excel queue methods, with general Laravel queues, jobs, and job batching. And for informing the user, for refreshing the current status of the batch, we will use Laravel Livewire. You can do it with Vue.js or something like that, so refresh the status every two seconds or so.

So in the Blade file, instead of the old HTML, we have Livewire components `export` and `import`. And first actually I'll show you how it works: so I refresh the page, I click the export and it says "Exporting, please wait". And the job of export is actually in the queue, it isn't started yet. So I'm using database queue driver, and if we go to jobs, I have the payload of `App\Jobs\ExportJob`, so I have a separate export job and I need to start the queue. It could be started automatically or it could be running `php artisan queue:work`. Now it is processing, and while it is processing nothing really changes, but when it's done it says "Done" and "Download file here" which downloads the file. So this is a much better user experience, don't you think?

So you wait for a few seconds, and for example let's refresh actually here, and let's leave the `queue:work` running. So I don't do anything, I click export: "Exporting, please wait". Every two seconds the system checks the status of the batch, and when it's done, which is in five seconds or so, the file is ready for download.

Similar for the import: we choose the file, we choose the latest CSV, we import, and "Importing, please wait". Meanwhile in the queue, what we have: import job processing. It will take a bit longer of course, so first two jobs are like two seconds, and what do we have for the import job: it should be around 15 seconds, I would assume 14 seconds. And when it is done, "Finished importing", it could potentially have a link to like refresh the page or something, but that's your choice.

So how does it work under the hood? So if we take a look at Livewire component `Export`, what does it have? It has the `export` method which is actually called on—actually let's open `export` Blade of that Livewire, and that click of export fires the method `export` in the component:

```blade
<div>
    @if ($exporting && !$exportFinished)
        <div wire:poll.2000ms="updateExportProgress">
            Exporting, please wait...
        </div>
    @endif

    @if ($exportFinished)
        <div>
            Done! <button wire:click="downloadExport">Download file here</button>
        </div>
    @endif

    @if (!$exporting && !$exportFinished)
        <button wire:click="export">Export</button>
    @endif
</div>
```

This is what is happening. So we have batching of the job, or actually batch of one job, but batch is still important and I will get back to that in a minute. So have `ExportJob`, it uses the same `TransactionsExport` class, the one that we've seen before, so we are reusing the same export classes of Laravel Excel for the same export and import, we are just doing that in a job. And we store the file, for example it's hard-coded file at the moment, you can customize that somehow. But you fire the job in a `Bus::batch()`, then you get the `$batchId` which is Laravel function for job batches, and we have two status kind of status variables: `$exporting` and `$exportFinished`.

And then in the Blade of that Livewire component, we have if it's still exporting and not finished, we show "Exporting, please wait", and if it is finished, download the file. Important bit here is `updateExportProgress`: `wire:poll` is Livewire feature which refreshes the full component every two seconds by default, but you can customize that with `wire:poll` from our member, `.500ms` or something like that, just check the documentation for that syntax. So `wire:poll` refreshes the component every two seconds calling the method `updateExportProgress`.

And `updateExportProgress` is this one: it queries the export batch whether it's finished or not. `exportBatch` is a property here: `$exportBatch`, we're getting `$batchId` and find batch by its ID via `Bus::findBatch()`, so it's also a Laravel queue, Laravel Bus function, and this returns true or false, finished or not. So every two seconds this refreshes, and then in turn re-renders the whole export. So every two seconds basically on the screen we see finished or not, and as soon as it is finished, `downloadExport` is another Livewire method, but it can be even not Livewire, so download the CSV. Of course it could be more customizable for CSV like variable file name and stuff like that, but the methodology, you see the pattern here and you see the logic.

```php
<?php

namespace App\Http\Livewire;

use App\Jobs\ExportJob;
use Illuminate\Support\Facades\Bus;
use Livewire\Component;

class Export extends Component
{
    public bool $exporting = false;
    public bool $exportFinished = false;
    public ?string $batchId = null;

    public function export(): void
    {
        $this->exporting = true;
        $this->exportFinished = false;

        $batch = Bus::batch([
            new ExportJob(),
        ])->dispatch();

        $this->batchId = $batch->id;
    }

    public function updateExportProgress(): void
    {
        $batch = Bus::findBatch($this->batchId);

        if ($batch && $batch->finished()) {
            $this->exportFinished = true;
            $this->exporting = false;
        }
    }

    public function downloadExport()
    {
        return response()->download(storage_path('app/public/transactions.csv'));
    }

    public function render()
    {
        return view('livewire.export');
    }
}
```

Very similar things are happening in Livewire `Import` component, so let's open it up. It has a bit more logic because it's dealing with file uploads, but the `import` method is doing roughly the same thing, so validating the file. This is not strictly Livewire thing. The main thing is here: again, `Bus::batch()` of `ImportJob`. `$importFilePath` is the result of where the file is stored, again we're dealing with `$batchId`. And inside of that `ImportJob`, all it does, it's the same thing: we're using the same `TransactionImport` class that we saw previously, even without bus batching. So we're firing that Excel import in a job, we pass the upload file as a parameter here, that's also important to notice.

And then same thing: `updateImportProgress`, if it's finished or not. If it's finished, then we delete the temporary file, and `$importing = false` and `$importFinished = true`. And then the same `importBatch` property deals with `$batchId`.

```php
<?php

namespace App\Http\Livewire;

use App\Jobs\ImportJob;
use Illuminate\Support\Facades\Bus;
use Livewire\Component;
use Livewire\WithFileUploads;

class Import extends Component
{
    use WithFileUploads;

    public $file;
    public bool $importing = false;
    public bool $importFinished = false;
    public ?string $batchId = null;

    public function import(): void
    {
        $this->validate([
            'file' => 'required|mimes:csv,xlsx',
        ]);

        $filePath = $this->file->store('imports');

        $this->importing = true;
        $this->importFinished = false;

        $batch = Bus::batch([
            new ImportJob($filePath),
        ])->dispatch();

        $this->batchId = $batch->id;
    }

    public function updateImportProgress(): void
    {
        $batch = Bus::findBatch($this->batchId);

        if ($batch && $batch->finished()) {
            $this->importFinished = true;
            $this->importing = false;
        }
    }

    public function render()
    {
        return view('livewire.import');
    }
}
```

And in the `import` Blade, if we open that up of Livewire, it's really similar: so `wire:submit.prevent="import"` which actually fires the `import` when the file is uploaded. Then if it's still importing and not finished, we show "Importing, please wait" and do `wire:poll` every two seconds to update the progress, and if it's finished, it's finished importing.

```blade
<div>
    <form wire:submit.prevent="import">
        <input type="file" wire:model="file" />
        <button type="submit">Import</button>
    </form>

    @if ($importing && !$importFinished)
        <div wire:poll.2000ms="updateImportProgress">
            Importing, please wait...
        </div>
    @endif

    @if ($importFinished)
        <div>Finished importing!</div>
    @endif
</div>
```

I will put all that code in the repository for you to check and to try it out and play around. Also I have a separate video about bus batching with queues in Laravel, so I will link that in the description below. And also have a separate course on the queues in Laravel, which is on my laravel-daily.teachable.com platform with 20 more courses. So if you want all of them, a better way is to subscribe to yearly membership for just $99 per year, you will get all the courses and everything upcoming in a year ahead.

That's it for this time, and see you guys in other videos!

---

## Livewire Wizard Package for Multi-Step Forms

Hello guys, today I want to demonstrate you and showcase you a new package that I found online: Livewire Wizard by Vildan Bina from Kossova, and it allows you to transform your form into several steps. So if you scroll down the GitHub README, this is how it should look: so steps on top, and then some fields on the first step, on the second step, and stuff like that. And I decided to ask my colleague Nadius to transform a default Laravel Breeze registration page. So I found an example image online: so four fields, why don't we transform this—will be the first step `name`, then `email` will be the second step, and the passwords will be the third step.

And the result is like this: first I will demonstrate you and then I will show you the code. We register, as you can see the form is with three steps. I will use Fake Filler Chrome extension to fill in the `name`, then `email`, then passwords, and submit. And now I'm in in the Laravel project dashboard.

So how does it work? So if you read the official documentation, after you do `composer require`—of course you need to install Livewire beforehand, and also it requires Alpine.js version 2 or 3, it doesn't really matter as I understand—and also it generates the form based on Tailwind CSS. Now usage: you need to create a Livewire component, so `make:livewire wizard` for example, and then that component should extend `WizardComponent` from that package, so this one. And then there are some things that you need to specify in the component. The main thing probably is the `$model`, so that package assumes that all your form is related to one model which will be saved at the end. And if it is edit form, for example, you can find the whole object of that Eloquent model by this property `$findOrNew`, `$this->userId` for example. And then you can call that wizard like this with the parameter of `$userId` ID 3:

```blade
<livewire:wizard :user-id="3" />
```

And the step of the wizard is a separate class that you need to create manually, for example at `App\Steps`, and then each step defines a few things: the view, the Blade view, then what fields are inside of that Blade view. And the whole wizard is working with a thing called `$state`, so you need to merge to the `$state` the result of the fields. Then you may choose `$icon`, then you may choose `$title`. At the end, and then you can put the validation rules here for `state.name.field`. And then if that step is the last one, you need to add a `save()` method, which means you actually save the whole thing.

Now how did it work in my case of registration? So we installed the default Laravel Breeze, but instead of those form fields, we add `livewire:register-wizard`:

```blade
<livewire:register-wizard />
```

And this `RegisterWizard` is in `App\Http\Livewire\RegisterWizard`, and inside we define the steps, we define that we're working with `User` model, we define the steps. And each step, for example `NameStep`, they are all in `App\Steps` folder. And here I define the view, and that view `name-step` for example, it's just copy and paste from the Laravel Breeze Blade file with `wire:model="state.name"`, that's the only difference probably. And similarly `EmailStep`, almost the same, and `PasswordStep`, almost the same, it's just `wire:model` to `state.something`.

And then if we go back to our `NameStep`, as I showed from the documentation, we merge only the `name` field here, the `$icon` is `check`, and the `$validate` `state.name`, we list all the potential validation rules, and the `$title` is `Name`. Those validation rules were previously in the Laravel Breeze `RegisteredUserController`, so this is how it validated all the fields. So we just transform this into one step, this into another step, and this to third step.

And then at the end in the `PasswordStep`, we define the `save()` method, which is almost identical to the Laravel Breeze: we create a user, we call the event, so basically copy and paste or cut and paste from here. So it all worked, the package worked well except for one thing that I have commented out. And let's get back here, and I will show you on the `EmailStep`: the default validation rule is `unique:users`, so `email` should be unique, right?

```php
<?php

namespace App\Steps;

use VildanBina\LivewireWizard\Components\Step;

class EmailStep extends Step
{
    protected string $view = 'steps.email-step';

    public function mount(): void
    {
        $this->mergeState([
            'email' => $this->model->email,
        ]);
    }

    public function validate(): array
    {
        return [
            'state.email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
        ];
    }
}
```

If I add that to the `state.email` and try to register—so register, the `name` should be okay, then I put in the `email`, and then I get an error: column not found: unknown column `state.email` in `where` clause. So by default that `unique` rule is trying to work with `state.email`, and I'm not sure how to fix it. Maybe it is under documentation, maybe there's GitHub issue already created around that, but I just wanted to show you that this package is still in early stages. And if you notice something that doesn't work for your form, for your case, report to the author of the package and fix that together as a team effort.

But generally it's really convenient package to have multi-step form in Livewire. Speaking of Livewire, I have my own set of components, including multi-step form here, but not as Laravel package, but more as an example of a components. You may check that out as well, and check out other 39 components which has a symbolic price of $39 at the moment at livewirekit.com. By purchasing that, you're supporting this YouTube channel so I can continue daily videos for you guys. See you in those other videos!

---

## Perceived Performance Optimization with Livewire Lazy Loading

Hello guys. In this video I will talk about e-commerce home page performance. This is kind of a part two of a video I had on this channel already, e-shop home page speed optimization, because the thing is with speed, the clients may mean different kind of speed. So, this is based on Upwork job with the goal to improve the performance and make it similar to gaming marketplaces such as Eneba. And this was the result of my first video. I optimized the database queries and introduced caching for this home page, which makes the back end faster. But maybe what the clients actually mean is, if we go to that Eneba home page, look at how it loads. I refresh and see those placeholders. They load a bit later. So, there's such a thing as perceived speed and perceived performance for the end user. So, the home page with design elements feels instant, feels much faster, although some of the data comes later. And this is the header of the website. If we scroll down, some data may come even later when we scroll down after placeholders are replaced with real images and real database queries. So, I decided to introduce something like that in the same project with perceived performance and speed with Livewire. And this video on YouTube will be a shortened free version of this optimization video. The full 12-minute video with more Livewire tricks is on Laravel Daily for premium members, where I keep posting not only courses, but expanded videos on some topics. So, the link to the full video will be in the description below, but I still try to make this free YouTube video as useful as possible. So, let's dive into the code.

So, here are the changes. If we look at `HomeController`, that `HomeController` basically is stripped to the minimum. So, no queries, no cache, nothing in the home page. All we have on the home page in controller is just loading the view `home`. That's it. So, no querying for the data in the controller.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home');
    }
}
```

And then that `home` Blade, instead of having all the data inside, has Livewire components. So, Livewire component for hero, Livewire component for each section of the games, which is home page categories, and then product section with different attributes. And also there are things like `lazy` in this case. And for example, for home page hero, it's `defer`, which also changes the behavior.

```blade
<div>
    <livewire:hero defer />

    <livewire:product-section category="hot-deals" lazy />

    <livewire:product-section category="best-sellers" lazy />
</div>
```

So, now look at this result. So, if we load that page before Livewire changes, it loads in the network tab, we can see 93 milliseconds, but that is with a lot of cached data and all the images are loaded right away. So, it's all in one go, which is optimized already, but the total finish of the page is 19 seconds with images. And now look what happens when I refresh that with Livewire. I've moved that network tab to the left side. I refresh that. And now see, it's finished in 781 milliseconds. The main document is 81 milliseconds, but the thing is it loaded only part of the documents. And then if we go to fetch tab, you see three Livewire update calls. So, separately three Livewire components loaded some data. Now look what happens if I scroll down. I scroll down, hot deals are already loaded, one of the components, but if I scroll down, best sellers are loaded a bit later when I scroll down only. So, there are two kind of levels of optimizations. Some top part is loaded a bit later, but immediately with Livewire, and then some other parts are loaded when you scroll down. And each of them, as you can see, is in 70 milliseconds or so. And this is example with Livewire, but the same behavior can be, of course, achieved with JavaScript, with React, or Vue.js, or whatever you want. This is the perceived speed and perceived optimization I was talking about.

Now, let me show you the code. If we take a look at that `HeroComponent`, which is loaded right away, but also with Livewire component, we have the class of `HeroComponent`, we have the Blade view rendered, but before that we have `placeholder()`. So, for example, let's put `sleep(2)` seconds here, and now let's refresh the page, and look what happens. Placeholder, and then after 2 seconds, the data appears. So, for Livewire components, you can define the actual rendering Blade, and then placeholder separately. So, this is static HTML without any data, and this is the Blade with actual data, which is `$statsProducts`, `$statsOffers`, and stuff like that.

```php
<?php

namespace App\Http\Livewire;

use Livewire\Component;

class HeroComponent extends Component
{
    public function placeholder()
    {
        return view('livewire.placeholders.hero');
    }

    public function render()
    {
        sleep(2);

        return view('livewire.hero', [
            'statsProducts' => 1500,
            'statsOffers' => 3500,
        ]);
    }
}
```

Now, in our new `home` Blade, which is empty and loading Livewire components, there are `defer` and `lazy`. So, if we remove `defer`, and we put the `sleep()` again for 2 seconds here, look what happens. I refresh the page, and it's loading for 2 seconds. So, you don't actually win anything, you wait for 2 seconds for that Livewire component to load with the same time as the full home page. So, this is what `defer` does. It well, defer the loading, so the home page is loading, and Livewire component inside is a separate mechanism, which may load later.

So, such behavior of `lazy` and deferred loading of components, this is a general thing on the web, not necessarily with Livewire, or React, or Vue, or whatever. This is the general logic. For user experience, it's probably better in most cases to have some things added and loaded later, but also it has a few downsides as well, so you need to be careful with that. First, you have more HTTP requests. And also, don't forget SEO. For public pages like this one, like home pages for e-shops, it may be important for SEO crawlers and AI agents to have the text right away.

So, yeah, this is the end of the free version of this video here on YouTube. What do you think about such kind of optimizations? What do the clients actually mean by optimizing the performance? And do you often use such techniques of deferred loading? And again, if you want the full video, the link to that will be in the description below, 12-minute video where you will see the internal code of home page data class, difference between `lazy` and `defer` with Livewire, and more benchmarks before and after. And reminder, by purchasing Laravel Daily Premium membership, you're supporting this YouTube channel to continue with free videos in the future. So, I appreciate your support. That's it for this time, and see you guys in other videos.

---
