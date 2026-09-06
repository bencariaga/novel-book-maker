# Roles, Permissions, Gates, and Policies

Hello guys! I received quite a lot of questions and comments on this YouTube channel about gates, permissions, roles, and authorization-related topics in Laravel. So, I decided to shoot a separate video covering the basics of how to use gates, policies, permissions, and roles in Laravel.

In whatever starter kit you use, whether it's Laravel Breeze, UI, or Jetstream, the basis is still the same. We will cover a few different examples in this video, such as the separation of the user and admin areas, or having the same area and using gates for separating who can do what. For example, a simple user can view the data, and an admin can manage the data. We'll look at how to make those buttons visible and protect that on the back end as well.

So, let's go!

---

## Separate Admin and User Areas

Our first example about roles is: What if you want a totally separate admin area and user area with totally different functionality, URLs, functions, and everything?

For example, an admin could see the tasks for all users in a database of tasks at the URL `admin/tasks`, and that menu is only for the admin. Separately, in a different browser, a user has their own `/user/tasks` with only their tasks. They are separate controllers, separate routes, and separate everything.

How do you implement that? I've performed that based on the Laravel Breeze starter kit, and let me show you the code quickly.

### Database Structure & Relationships

Regarding the database structure, we have a `Task` model. Every task may belong to a user, and then a user has many tasks; it's a `belongsTo` and `hasMany` relationship.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
```

Then, in the `users` table, we have a field called `is_admin`. It's basically a boolean field for the user whether they are an admin or not. As simple as that! We don't have any roles; we have two roles: admin and not admin. It is described in one field in a separate migration:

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
            $table->boolean('is_admin')->default(false);
        });
    }
};
```

### Creating Custom Middleware

Then, we use that `is_admin` field in the middleware. I've created `IsAdminMiddleware` custom class with this check:

```bash
php artisan make:middleware IsAdminMiddleware
```

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check() || ! auth()->user()->is_admin) {
            abort(403);
        }

        return $next($request);
    }
}
```

If there's no user or if the user is not an admin, we abort with forbidden code `403`. Then, I register that middleware in the `app/Http/Kernel.php` file like this:

```php
<?php

protected $middlewareAliases = [
    'is_admin' => \App\Http\Middleware\IsAdminMiddleware::class,
];
```

Now I have a name `is_admin` which I can use in the routes.

### Routing & Controllers Setup

Let's look at the routes in `routes/web.php`. I've created two routes for the task list: one for the admin and one for the user. I've created two controllers specifically with the same name of file and class, but with different namespaces.

It's a pretty typical scenario: if you are separating admin and user, you should separate everything—subfolders, namespaces, routes, views, everything.

```php
<?php

use App\Http\Controllers\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\User\TaskController as UserTaskController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::middleware(['is_admin'])
        ->prefix('admin')
        ->as('admin.')
        ->group(function () {
            Route::get('tasks', [AdminTaskController::class, 'index'])->name('tasks.index');
        });

    Route::prefix('user')
        ->as('user.')
        ->group(function () {
            Route::get('tasks', [UserTaskController::class, 'index'])->name('tasks.index');
        });
});
```

First, you have one route group of middleware `auth`. Basically, logged-in users access all of those. Then, you have two subgroups: one subgroup is for admin, and another is for user.

What are the parameters of that route group?

* `prefix('admin')` stands for the URL prefix, which means that if I open that in the browser, the URL is `/admin/tasks`. For the user group, the prefix is `user`.
* Here, I use that middleware `is_admin` which I mentioned just a minute ago, which means that all of those routes inside here will be accessible only for an administrator.
* Also, there's a third parameter `as('admin.')` just for route names. In the navigation or anywhere, I can reference that route as `admin.` as a prefix, so then I don't need to repeat the name of `admin.tasks.index`. Instead of doing that here, I do that for all the route groups, and then inside, I do controllers as I want.

This is just an example of one controller: `AdminTaskController`. If we take a look at the controller subfolder, there's an `Admin` subfolder and a `User` subfolder. Inside of that controller, we see the namespace `App\Http\Controllers\Admin`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(): View
    {
        $tasks = Task::with('user')->orderBy('due_date')->get();

        return view('admin.tasks.index', compact('tasks'));
    }
}
```

```php
<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(): View
    {
        $tasks = auth()->user()->tasks;

        return view('user.tasks.index', compact('tasks'));
    }
}
```

Again, it's a simplified example, but in the future, that `Admin` subfolder may have 50 controllers, and `User` may have 50 controllers, but they are totally separate in their subfolder and namespace.

For the admin, we get all the tasks ordered by due date with the user and show that to the admin. Again, the views are also separated into `admin.tasks.index` and `user.tasks.index`. On the left-hand side, under `resources/views`, there's `admin/tasks/index.blade.php` and `user/tasks/index.blade.php`.

Both of them actually are simple tables extending the same `layouts.app` layout by Laravel Breeze, but the admin sees the user, and a simple user sees only their tasks, so they don't see the user column. In `UserTaskController`, I see `auth()->user()->tasks`, so only my own tasks by the logged-in user.

This is, in short, how you separate two totally different areas: admin area and user area. They may have different designs! For example, in `resources/views/admin/tasks/index.blade.php`, you may extend not `x-app-layout` from Laravel Breeze, but you can create a separate `layouts/admin.blade.php` or something like that. All the files inside `resources/views/admin` could have a different layout.

---

## Single Page with Gates & Blade `@can` Directives

Our second example about roles and permissions is: What if you have one page, but with different permissions for different users?

We will base it on the same `is_admin` field in the database. Again, two roles—users and admins—but we don't have roles as a database model or database table; instead, we have the `is_admin` field. We will use gates with `@can` in Blade to visualize the buttons.

Here, I'm logged in as a simple user, and I just see the task list. But if I'm logged in as an admin, I see three buttons: "Add new task", "Edit", and "Delete".

How do you implement that? In the Blade file, we have `@can` with different permissions. Basically, Laravel gates are another word for permission.

```blade
@can('tasks_create')
    <a href="{{ route('tasks.create') }}" class="btn btn-primary">Add new task</a>
@endcan

@foreach ($tasks as $task)
    <tr>
        <td>{{ $task->title }}</td>
        <td>
            @can('tasks_edit')
                <a href="{{ route('tasks.edit', $task) }}" class="btn btn-sm btn-info">Edit</a>
            @endcan
            @can('tasks_delete')
                <form action="{{ route('tasks.destroy', $task) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            @endcan
        </td>
    </tr>
@endforeach
```

`tasks_create` is a permission name I came up with myself; it's not from Laravel. Then, for every row, there are two more permissions: `tasks_edit` and `tasks_delete`.

Where do I define them? I define them in `AuthServiceProvider`. In the `AuthServiceProvider` `boot()` method, you define as many permissions as you want:

```php
<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('tasks_create', fn (User $user) => $user->is_admin);
        Gate::define('tasks_edit', fn (User $user) => $user->is_admin);
        Gate::define('tasks_delete', fn (User $user) => $user->is_admin);
    }
}
```

This callback function should return `true` or `false`. This short function syntax appeared in PHP 7.4 and is just a shorter way of doing the same thing as:

```php
Gate::define('tasks_create', function (User $user) {
    return $user->is_admin;
});
```

To save some characters, you can do it in a shorter way with arrow functions. Basically, you define as many permissions as you want. You don't have any middleware; the routes are the same. A route with middleware `auth` leads to the same controller method, and the method is only one: `TaskController::class, 'index'`. So, there's no permission for the list, but there are permissions using the `can` Blade directive in the view.

Now, of course, protection should come not only in the Blade view with `@can` (not just showing and hiding buttons), but also from the back end. If someone guesses the URL, the protection should be here as well. You can reuse the same gates with `$this->authorize()` at the beginning of every method:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class TaskController extends Controller
{
    public function create(): View
    {
        $this->authorize('tasks_create');

        return view('tasks.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('tasks_create');

        // Store logic...

        return redirect()->route('tasks.index');
    }

    public function edit(Task $task): View
    {
        $this->authorize('tasks_edit');

        return view('tasks.edit', compact('task'));
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('tasks_delete');

        $task->delete();

        return redirect()->route('tasks.index');
    }
}
```

`tasks_create` is the same ability name as in the `@can` directive in index. `tasks_delete`, `tasks_create`, and `tasks_edit` are used all over the controller. In the `create()` and `store()` methods of a typical resource controller, for edit we authorize `tasks_edit`, and for destroy it's `tasks_delete`. Each permission and ability is for its respective function.

If I log in as a user and I don't see the button, but I guess the URL of `tasks/create`, I still get a `403` HTTP response code because in the controller we have `$this->authorize()` on that line.

If you have just a few permissions for different functions, you can define them in `AuthServiceProvider` and reuse them across your entire application.

---

## Organizing Permissions with Laravel Policies

Our third example is similar to the second example, but for bigger applications.

Imagine if you define the gates one by one in `AuthServiceProvider` and you have around 20 CRUDs with different abilities. It may end up being quite a big list in the end. How do you make it shorter?

To do that, Laravel has a concept of policies—basically grouping those permissions by model. We can create one policy called `TaskPolicy` and assign those methods inside.

We run the Artisan command:

```bash
php artisan make:policy TaskPolicy --model=Task
```

Inside of that, we have these methods that I've defined already: `create()`, `update()`, and `delete()`. They all return basically the same thing as those gates (`is_admin` or not):

```php
<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, Task $task): bool
    {
        return $user->is_admin || (auth()->check() && $task->user_id === $user->id);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->is_admin;
    }
}
```

We can delete the gates! The policies are auto-discovered. If your policy follows the naming rules of `Model` -> `ModelPolicy`, it will be auto-discovered, so you don't need to register it anywhere manually.

Then, the syntax changes in `TaskController`. Instead of `$this->authorize('tasks_create')`, we authorize `create` with the ability and the `Task` model class:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class TaskController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', Task::class);

        return view('tasks.create');
    }

    public function edit(Task $task): View
    {
        $this->authorize('update', $task);

        return view('tasks.edit', compact('task'));
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return redirect()->route('tasks.index');
    }
}
```

What class or Eloquent model is our target? `create` here is the same name as the `create()` method in the policy. Also, we can authorize not just creating *any* task, but whether I can update a *specific* task. Not just the `Task::class` class name, but a specific `$task` instance!

For edit, same thing: `update` on a specific task; and for delete: `delete` on a specific task. What this allows us to do is customize the policy methods with another parameter of a specific task.

For example, I can update the task if I'm an administrator or if the task belongs to me (`$task->user_id === $user->id`). Let's check if the user is authenticated, and then verify if `user_id` matches.

Now, if I refresh the table as a simple user, I should see some buttons here! For those tasks that are assigned to me, I can edit them.

Also, in the Blade index file, we change the syntax to `@can('update', $task)`, `@can('delete', $task)` for a specific task, or `@can('create', App\Models\Task::class)` by providing the class name:

```blade
@can('create', App\Models\Task::class)
    <a href="{{ route('tasks.create') }}" class="btn btn-primary">Add new task</a>
@endcan

@foreach ($tasks as $task)
    <tr>
        <td>{{ $task->title }}</td>
        <td>
            @can('update', $task)
                <a href="{{ route('tasks.edit', $task) }}" class="btn btn-sm btn-info">Edit</a>
            @endcan
            @can('delete', $task)
                <form action="{{ route('tasks.destroy', $task) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            @endcan
        </td>
    </tr>
@endforeach
```

If you have permissions or gates related to one Eloquent model with typical resource tasks like `update`, `delete`, `create`, and stuff like that, you can group them into policies to manage them more conveniently instead of listing all of them in `AuthServiceProvider`.

---

## Implementing Roles with a `roles` Table & Class Constants

Here is where we get to the concept of roles. What if you have not only `admin` and `user`, but some other roles like `manager` or `supervisor`?

You would probably need to create a separate `roles` table (e.g., `user`, `administrator`, and `manager`) and assign a `role_id` foreign key field to the `users` table. In addition to or instead of `is_admin`, you would have `role_id = 2` for administrator, and then, for example, 10 simple users with `role_id = 1`.

How do you check those roles? In fact, there's no difference in how you check them inside policies or gates; you just change the condition! Instead of having `$user->is_admin` in the policy, you would have something like this:

```php
<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function create(User $user): bool
    {
        return $user->role_id === Role::IS_ADMIN;
    }

    public function update(User $user, Task $task): bool
    {
        return in_array($user->role_id, [Role::IS_ADMIN, Role::IS_MANAGER])
            || $task->user_id === $user->id;
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->role_id === Role::IS_ADMIN;
    }
}
```

For example, `create()` can be done only by an admin, but updating can be done by an array of roles (`role_id` in `2` or `3`): Is it an admin, a manager, or the author of the task itself?

Nothing really changes in the controllers or Blade views; you just use the same abilities to check creating, updating, and deleting tasks.

Now, this approach with hardcoded ID numbers has a bit of an inconvenience or disadvantage: you need to deal with raw numbers here. For any new developer, it would not be clear whether `2` is admin or not. Of course, you could check `$user->role->name`, but that means it has to load an additional relationship, which may present a performance issue.

A better way—if you know what the IDs of the roles are because you seeded them in database seeders—is assigning them to constants! In my case, I've seeded roles like `user`, `administrator`, and `manager`. In a fresh database, they should have IDs `1`, `2`, and `3`. You can assign them as constants in the `Role` model:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const IS_USER = 1;
    public const IS_ADMIN = 2;
    public const IS_MANAGER = 3;
}
```

Then, instead of those raw numbers anywhere you need them (for example, in the policies), you can write `Role::IS_ADMIN`, and this is much more readable! Same here: `Role::IS_ADMIN` or `Role::IS_MANAGER`. You don't need inline comments anymore!

This is a more readable way, and we implemented roles without too many changes in the policies and gates themselves—just checking the permission not by the `is_admin` field, but instead by the `role_id` field.

If you want one user to have multiple roles, of course, you would need a `belongsToMany` relationship and a `role_user` pivot table. Then, you would have a different condition checking whether at least one role of the user corresponds to the allowed roles.

---

## Conclusion & Next Steps

This covers the basics of roles and permissions that come built into Laravel without any extra packages or starter kits! I've used Laravel Breeze here only as an example; the exact same logic works with Laravel Jetstream, Laravel UI, or your own custom starter kit because controllers, policies, gates, and providers exist in any setup.

Your personal implementation would change only where you use `@can` or other syntax commands, but how you create roles/permissions and how you check them happens inside standard Laravel files no matter what starter kit you use.

Of course, roles and permissions can get much more complex, and I talk more about that in my course on [laravel-daily.teachable.com](https://www.google.com/search?q=https://laravel-daily.teachable.com/). If you scroll down, there is a course about *Practical Roles and Permissions in Laravel*. It's a quick course, but it touches on more complex scenarios:

* **Multiple organizations vs. single organization:** Dividing users into teams, organizations, or locations. This involves much more logic.
* **Dynamic permissions saved in the database:** This is where you could use packages like `spatie/laravel-permission` or `bouncer`.

You can enroll in a single course, or you can opt in for a yearly membership where you get access to all 19+ courses and everything I release a year ahead.

If I haven't covered something important about roles and permissions and you have questions, shoot them in the comments! I may shoot a Part 2 of this video for free on YouTube. Help me with your ideas to shoot more videos on this channel, and see you guys in other videos!

---

---

Hello guys! Today, we are reviewing a package—a really popular package called `laravel-permission` by Spatie, and we will review it based on the example of another open-source project, Mealing, which I started reviewing earlier this week. Without further ado, let's get into it!

---

## Why Use Spatie's `laravel-permission` Package?

First, a quick overview: why would you need `laravel-permission` instead of default Laravel features?

In default Laravel, you define the gates (`Gate::define()`). You do it somewhere, for example, in a service provider, and then you authorize a specific user, for example, like this:

```php
<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('edit-settings', function (User $user) {
            return $user->is_admin;
        });
    }
}
```

Then in your controller or application logic, you check whether the gate allows or denies the action:

```php
<?php

use Illuminate\Support\Facades\Gate;

if (Gate::allows('edit-settings')) {
    // Perform action...
}
```

The `laravel-permission` package allows you to define the gates immediately, and they will be stored in the database, so you don't need any service providers or custom storage logic for the gates. The gates will be automatically registered when you use this syntax, which is much more readable:

```php
<?php

// Assigning a permission directly to a user
$user->givePermissionTo('edit articles');

// Assigning a role to a user
$user->assignRole('writer');

// Giving a permission to a role
$role->givePermissionTo('edit articles');
```

So you can give permission to a user, assign a role to a user, or give permission to a specific role.

You can use this package for roles only or for permissions, so there are different layers of authorization you can use:

* You can use simple roles like `admin` or simple `user` and just check which role the user has.
* Or you can go deeper into granular permissions for certain objects, like `managing posts` or `managing projects`.
* Even within the same object, you can allow some users to create projects, but not to delete those projects.

Generally, you can use Spatie permissions for both: only roles, or roles with permissions.

---

## Installation & Database Structure

Installation of the package is very simple. You just run:

```bash
composer require spatie/laravel-permission
```

Optionally, you may publish the configuration file, but what you have to publish are the migration files:

```bash
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
```

And then run the migrations:

```bash
php artisan migrate
```

It creates several tables. If I open my database viewer, the `users` table doesn't change anything here, but the package adds:

* `roles`
* `permissions`
* `model_has_permissions`
* `model_has_roles` (using polymorphic relations)
* `role_has_permissions`

In this example project, the application assigns a lot of permissions to the roles. A few tables are added on top of `users`, so it doesn't change anything in your existing database tables. The package creates its own ecosystem of tables.

---

## Model Setup & User Registration

In the documentation for basic usage, we see that we need to add a `HasRoles` trait to our `User` model, which is done right here in this example project:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;

    // ...
}
```

And that's all you need to do! From here, you can assign permissions or roles to users.

Where do new users get their roles? In the `CreateNewUser` action class in this repository. The author uses Laravel Fortify, but it doesn't really matter—wherever you have the registration of the user, you can assign a role like this:

```php
<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateNewUser
{
    public function create(array $input): User
    {
        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        $user->assignRole('user');

        return $user;
    }
}
```

You just refer to the role by its `string` name without any `role_id` parameter or anything.

---

## Seeding Roles and Permissions

There are three seeder files which are important for us where permissions get stored.

### 1. `PermissionSeeder`

In `PermissionSeeder`, what do we see here? We have an `array` of permissions, and as you can see, each section has five different sub-permissions for roles: managing roles, managing users, managing ingredients, meals, comments, and allergens.

`access` is general access to the whole menu item/section, and then whether that user can `create`, `show` or `view`, `edit`, or `delete` the record.

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'user_management_access',
            'user_create',
            'user_show',
            'user_edit',
            'user_delete',
            'ingredient_access',
            'ingredient_create',
            'ingredient_show',
            'ingredient_edit',
            'ingredient_delete',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        $role = Role::create(['name' => 'super-admin']);

        $userRole = Role::create(['name' => 'user']);
        $userRole->givePermissionTo([
            'ingredient_access',
            'ingredient_create',
        ]);
    }
}
```

We create the permissions in the database manually, and then for user permissions, we give permissions to the role.

In the original code, the variables were a bit unclear (creating a role, but naming it like a user variable). We give permissions to the role, not to the specific user directly! We create the `super-admin` role (and we will get to that in a minute), then we create a role for a simple `user`, and then we assign permissions to that role.

As you can see, a simple `user` doesn't have permissions for things like user management, role management, or permission management—only ingredients, meals, and comments, and for ingredients, only `ingredient_create`. In other words, whenever a user gets assigned the `user` role, they automatically inherit those permissions from `PermissionSeeder`.

### 2. `MenuPermissionSeeder`

There's also `MenuPermissionSeeder`, which runs a bit later (though it could have been merged into `PermissionSeeder`):

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class MenuPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::findByName('user');
        $role->givePermissionTo('menu_access');
    }
}
```

`Role::findByName()` is a static method provided by Spatie's package to find a role model instance by name. (Again, my advice is to name variables accurately so they aren't misleading!)

### 3. `AdminPermissionSeeder` & The Gate Trick

There's a third seeder which is `AdminPermissionSeeder`. When reviewing this project, I was expecting to find separate permissions for the admin, but there's only `admin_access` created—that's it! So how does the admin get full access?

Here we find an interesting trick around Laravel gates—kind of overriding them!

While reviewing this project, I found that `admin_access` is actually never used anywhere, so probably the author changed their mind about using that specific permission string. Instead, if we look at `PermissionSeeder`, there's an interesting comment:

> `// Gets all permissions via Gate::before in AuthServiceProvider`

I could have easily missed that comment; I noticed it pretty accidentally! Let's see what is inside `AuthServiceProvider`:

```php
<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::before(function (User $user, string $ability) {
            if ($user->hasRole('super-admin')) {
                return true;
            }

            return null;
        });
    }
}
```

This `Gate::before()` method in the `boot()` method is the most important part! It intercepts and overrides any gate check.

Before checking any specific gate, Laravel checks if the user has the `super-admin` role. If the user is a `super-admin`, it returns `true` immediately for any ability! Whether it's managing users, deleting meals, or editing settings, a super admin gets access to everything.

Otherwise, if the user is not a super admin, the closure returns `null`. When `Gate::before()` returns `null`, Laravel ignores the override and falls back to the standard permission checks (the role-permission system we just reviewed).

This is a neat way to grant global permissions to a specific role or user without manually assigning every single permission string to them. (For example, you could check for a specific developer `$user->id`, though I wouldn't generally advise hardcoding IDs).

---

## Authorizing Actions in Controllers & Views

Finally, we get to how to check permissions.

Spatie's package is built seamlessly on top of default Laravel authorization features. Although you use package-specific helper methods to assign permissions (like `$user->givePermissionTo()` or `$user->assignRole()`), under the hood, permissions are registered as standard Laravel gates.

This means you can use native Laravel checking mechanisms:

* `Gate::denies()` / `Gate::allows()`
* `$user->can('permission_name')`
* `@can('permission_name')` Blade directive

Here is an example using `Gate::denies()`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AllergenController extends Controller
{
    public function index()
    {
        if (Gate::denies('allergen_access')) {
            abort(Response::HTTP_FORBIDDEN);
        }

        // Return view...
    }
}
```

There is an even cleaner way to write this in your controller using `$this->authorize()`:

```php
<?php

namespace App\Http\Controllers;

class AllergenController extends Controller
{
    public function index()
    {
        $this->authorize('allergen_access');

        // Return view...
    }
}
```

`$this->authorize()` will check the permission through Spatie's registered gate, and if the user does not have access, it automatically throws an `Illuminate\Auth\Access\AuthorizationException`, which Laravel renders as a `403 Forbidden` response page.

---

## Conclusion & Resources

That's basically all you need to know to get started with Spatie's `laravel-permission` package!

If you want to dive deeper into Laravel authorization overall (gates, policies, and how the underlying system works), I have a dedicated video on YouTube with over 25,000 views that covers those foundations step-by-step.

Also, a while back, I wrote an article on Laravel News about authorization packages, comparing `laravel-permission` by Spatie with Joseph Silber's `bouncer` package. Both packages are actively supported and widely used in the Laravel community.

If you enjoy videos like this and want to see more daily content, consider subscribing to the channel and supporting my work through one of our products:

* **QuickAdminPanel**: Admin panel generator for Laravel
* **Laravel Livewire Kit**: A collection of reusable Livewire components
* **Laravel Daily Courses**: 19+ practical Laravel courses on Teachable

See you guys in the next video!

---

Hello guys! Roles and permissions are crucial for every Laravel application, and in this video, I will show you three mistakes that juniors typically do with roles and permissions, kind of best practices and not-so-good practices.

The first two examples will be based on the `spatie/laravel-permission` package, including their own best practices described in the docs, and then the third example will be about Filament. Let's dive in!

---

## Checking Roles Instead of Permissions

The first mistake that I want to talk about is described in the `spatie/laravel-permission` library documentation in the best practices section: "Roles vs Permissions". It's about thinking about roles versus permissions.

This is a big text, and I will link that in the description below and you may read it. But this is in bold, the most important part: you scan and in controllers or in Blade views, **do not check for roles. Check for permissions for that action**, and then a role may or may not exist in the layer of a Laravel gate or policy.

Let me demonstrate. I will show you the wrong approach and the right approach.

### The Wrong Approach

The wrong approach may be working for smaller projects. If you don't need much flexibility or you don't expect your project to grow, it still may work, but it's not flexible enough. That is the main thing.

So, if you check a role here in a controller, for example:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index()
    {
        if (! auth()->user()->hasRole('admin')) {
            abort(403);
        }

        // ...
    }

    public function create()
    {
        if (auth()->user()->hasRole('editor') || auth()->user()->hasRole('admin')) {
            // ...
        }
    }

    public function destroy(Post $post)
    {
        if (! auth()->user()->hasRole('editor')) {
            if ($post->user_id !== auth()->id() && ! $post->is_published) {
                abort(403);
            }
        }

        $post->delete();
    }
}
```

If `auth()->user()->hasRole()`, using the Spatie permission package here, then you abort by role. Similarly, in `create()`, if the user has a role, then do this or that. But what if you add a new role to your system? Then you have to go everywhere in your controllers and change that condition. Or what if some condition doesn't depend only on the role? There are more nuances, like in this example from the `destroy()` method of the same controller: if not an editor, but some other role (in this case, writer), if the post doesn't belong to that author and it is not published, then don't allow to destroy it. So the condition gets complex, and then your controllers get more complex. Then, if you need to make some changes, you will need to find in which controller and in which method it is performed.

A similar thing happens in Blade if `auth()->user()->hasRole('admin')` or `hasRole('editor')` to show or hide a button:

```blade
@if (auth()->user()->hasRole('admin') || auth()->user()->hasRole('editor'))
    <a href="{{ route('posts.create') }}">Create Post</a>
@endif

@foreach ($posts as $post)
    @if (auth()->user()->hasRole('admin') || ($post->user_id === auth()->id() && ! $post->is_published))
        <form action="{{ route('posts.destroy', $post) }}" method="POST">
            @csrf
            @method('DELETE')
            <button type="submit">Delete</button>
        </form>
    @endif
@endforeach
```

Here's the same thing in the table if you check for edit, publish, or delete actions: if you do that by roles, here's a condition if a user has a role or something, or if a post belongs to a user or not—basically a big `@if` statement if you choose to check by role.

### The Right Approach

Instead, what you should do in this case, as Spatie permission documentation says, is use `@can` and use specific permissions for a specific object or model:

```blade
@can('create posts')
    <a href="{{ route('posts.create') }}">Create Post</a>
@endcan

@foreach ($posts as $post)
    @can('delete', $post)
        <form action="{{ route('posts.destroy', $post) }}" method="POST">
            @csrf
            @method('DELETE')
            <button type="submit">Delete</button>
        </form>
    @endcan
@endforeach
```

So `@can('update')`, `@can('publish')`, `@can('delete')`. Then, not only is the code clearer for anyone who is reading it, but also all the permissions are in the policy ideally, or defined as gates. A policy is more structured, and I will show you that in a minute. Then, if you need to change some permission, you directly go to policies because you know that's the place where you find the permissions, and also you don't need to duplicate the condition.

In the controller, instead of checking roles directly, you use `$this->authorize()` or `Gate::authorize()`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    public function destroy(Post $post)
    {
        Gate::authorize('delete', $post);

        $post->delete();
        
        return redirect()->route('posts.index');
    }
}
```

Instead, you should do `Gate::authorize()` here in the controllers and `@can` in Blade. Then, in the policy layer, since I'm using Spatie permission here, it is just `$user->can()` for those permissions (`create posts`, `update posts`):

```php
<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->can('update posts') && ($user->id === $post->user_id || $user->hasRole('editor'));
    }

    public function delete(User $user, Post $post): bool
    {
        if ($user->can('delete posts')) {
            return true;
        }

        return $user->hasRole('writer') && $post->user_id === $user->id && ! $post->is_published;
    }
}
```

So you can define all the conditions that you want here in the policy, and here you can get as complex as you need. As a side effect, it's also one of the ways to simplify the controllers. One of the MVC principles says that the logic should not be in the controller, so the controller should be shorter. So if you're checking for roles in the controller, it may get longer, and you should do that in policies ideally instead.

So this is mistake number one.

---

## Not Writing Automated Tests for All Roles and Permissions

Mistake number two is not writing automated tests for all the roles and permissions. Usually, what I see in the tests, if they exist at all—so mistake number 2.0 is not writing tests at all. But if you do write tests, I often see people trying to save time to test the ideal scenario only, or one role only.

For example: writer can access posts index. So you create the writer. In this case, AI generated this method for me to set up roles and permissions above:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PostPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $writerRole = Role::create(['name' => 'writer']);
        $editorRole = Role::create(['name' => 'editor']);

        Permission::create(['name' => 'view posts']);
        Permission::create(['name' => 'create posts']);
        Permission::create(['name' => 'delete posts']);

        $writerRole->givePermissionTo(['view posts', 'create posts']);
        $editorRole->givePermissionTo(['view posts', 'create posts', 'delete posts']);
    }

    public function test_writer_can_access_posts_index(): void
    {
        $writer = User::factory()->create();
        $writer->assignRole('writer');

        $response = $this->actingAs($writer)->get(route('posts.index'));

        $response->assertStatus(200);
    }
}
```

So we have roles and permissions from there, and then if we go back to the same place, we create the writer, and then acting as writer, we get the route and assert it is okay. This is where many developers stop—page okay, page okay.

But have you checked other scenarios? Have you checked the same page with other roles? Here's a typical list of features that you should be testing, actually:

* Can writer store a post?
* Can writer access edit page?
* Cannot access edit page for another user's post. (This is a different scenario: can update their own, but cannot update another user's post.)
* Writer can delete unpublished post, but cannot delete published posts. (Another branch in two conditions.)
* Test the same checks for the editor role.

In this case, I have two roles in the database, and roughly the same checks for the editor role:

```php
<?php

public function test_writer_cannot_delete_published_post(): void
{
    $writer = User::factory()->create();
    $writer->assignRole('writer');

    $post = Post::factory()->create([
        'user_id' => $writer->id,
        'is_published' => true,
    ]);

    $response = $this->actingAs($writer)->delete(route('posts.destroy', $post));

    $response->assertStatus(403);
}

public function test_editor_can_delete_published_post(): void
{
    $editor = User::factory()->create();
    $editor->assignRole('editor');

    $post = Post::factory()->create(['is_published' => true]);

    $response = $this->actingAs($editor)->delete(route('posts.destroy', $post));

    $response->assertStatus(302);
    $this->assertDatabaseMissing('posts', ['id' => $post->id]);
}
```

And then if we run the test `php artisan test`, we should see something like this: some tests for non-authenticated users, and then writer can or cannot do this and that, and editor can or cannot do this or that—so 25 tests covering the permissions.

Again, from what I've seen from junior developers, they save time by not testing all the scenarios for all the roles with all the conditions, and the usual excuse is: "We don't have time to test everything automatically or to write automated tests."

Guess what? The code above was 99% written by Cursor AI for me. I did have to make some manual tweaks, and also the final result is not in one prompt—it's more like five prompts with all the changes—but still, in terms of time to generate this, it took me like 10 minutes.

Permissions are such a crucial thing for any application. It's one of the highest security risks; it's one of the most impactful. So if someone accesses something they shouldn't, then the results may be unpredictable. And the worst part is that permission errors do not throw any exceptions! So if someone accesses something they shouldn't, you wouldn't see that in your Bugsnag or Sentry or whatever software, because it's not an exception. So such unauthorized access cases are kind of invisible; you wouldn't see them. That's why automated tests are even more crucial for this case.

---

## Protecting Only the Frontend UI, Not the Backend

The third mistake, I will show it on the example of Filament. This is kind of a classical mistake that I hope no one does in this audience, but it's still worth repeating. This is a mistake of checking the permission only for a visible item, like a link or a button, but not checking that on the back end.

This is an example from Filament for one of my recent courses on Filament 3. For example, you have a button to edit users, and you want to restrict it only for admins. In Filament, there's `EditAction::make()`. Outside of Filament, it can be just a link or a button in Blade, and you can attach `visible()` here:

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('email'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (): bool => auth()->user()->is_admin),
            ]);
    }
}
```

`visible()` for someone—for example, `auth()->user()->is_admin` would be the condition. I refresh, and I still see that. But if I change my user in the database to not be an admin (I will update it here in live mode), now I refresh the page, and that edit button is gone, so `visible` is false.

But if I know the direct URL, like `/admin/users/1/edit`, then I can still access the page and edit that user!

So this is a classical example of protecting the visible button or link, and not protecting that in the policy. It should be, again, in the policy: return `$user->is_admin` on this level instead of just showing or hiding the button:

```php
<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function update(User $user, User $model): bool
    {
        return $user->is_admin;
    }
}
```

In fact, Filament is designed to auto-discover policies! So then in the resource, you don't even need to provide visibility. It would automatically check the `update()` method of the policy, and if we refresh the table, the edit button is still missing.

So this is one of the cool features of Filament, and if you haven't seen my course on Filament 3, this is the one with 24 lessons, and I will link that one in the description below.

---

So yeah, what do you think about those roles and permissions? Is that part clearer now about best practices preached by Spatie and others, and do you agree? Of course, everywhere there are exceptions, and let's discuss in the comments below what you would do differently in what scenario.

That's it for this time, and see you guys in other videos!

---

Hello guys, I recently received this comment on YouTube. So the person is asking when to use the `spatie/laravel-permission` package over the default core gates and policies of Laravel. Valid question. So let me try to explain in this video.

Recently, I reshot the video version of roles and permissions in the Laravel 12 course, where I do talk about `spatie/laravel-permission` and complex scenarios. But I realized that the course is more about how to use the package, but I didn't fully answer the "when." So let's look at a few examples in this video. I've prepared kind of a presentation for you, almost.

---

## Simple Project: Default Gates & Policies

Let's take a look at a simple project with Laravel where you would probably not use `spatie/laravel-permission`.

A simple blog with three roles: `admin`, `author`, and `reader`. The permissions are around the posts: who can access what, the comments, and the user management. The thing is that in most cases, it's true or false based on the role. So it's not really dynamic. There are no more roles planned, no more permissions planned, because it's a simple blog post. Everything is pretty static, and for that, it would be totally fine to define these gates in `AppServiceProvider`.

```php
<?php

namespace App\Providers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('edit-post', function (User $user, Post $post) {
            return $user->id === $post->user_id || $user->role === 'admin';
        });

        Gate::define('delete-post', function (User $user, Post $post) {
            return $user->id === $post->user_id || $user->role === 'admin';
        });

        Gate::define('view-draft', function (User $user) {
            return in_array($user->role, ['admin', 'author']);
        });

        Gate::define('manage-comments', function (User $user) {
            return in_array($user->role, ['admin', 'author']);
        });

        Gate::define('manage-users', function (User $user) {
            return $user->role === 'admin';
        });
    }
}
```

So who can edit posts, who can delete posts, and, for example, who can view drafts; and similarly, a few lines about comments (who can do what) and a few lines about user management (which may even be one role of who can manage users, which will be the `admin`). That's it.

And then in the Blade file, for example, on the bottom, you can see you just call the name of that permission or that gate:

```blade
@can('manage-users')
    <a href="{{ route('users.index') }}">User Management</a>
@endcan

@can('edit-post', $post)
    <a href="{{ route('posts.edit', $post) }}">Edit Post</a>
@endcan
```

And that's it! You do the same in the controller or wherever else you need to check the permission, and that's it. So no policies and no Spatie package. In other words, a simple project.

Then, the only thing you need to do is to add a global scope. Do not forget to implement this part of the roles and permissions matrix: "own only." So authors would see only their posts by `user_id`, for example:

```php
<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class AuthorScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (auth()->check() && auth()->user()->role === 'author') {
            $builder->where('user_id', auth()->id());
        }
    }
}
```

---

## Complex Project: When to Use `spatie/laravel-permission`

Now imagine a more complex project, for project management, for example, where there are more roles: `project_manager`, `team_lead`, `developer`, `client`; and there is a potential for more roles like `accountant` or `branch_manager` or something like that.

Then there are more entities, objects, and models to manage: projects, tasks, teams, reporting, communication (for example, file management). Not everything is a CRUD here. So reporting is totally a separate logic with who can access what, and as you can see, it's more granular, with not just true or false, but more complex logic.

So for that, if you try to define the gates like this in `AppServiceProvider`, that would be a huge file, and even if you divide them into policies, that logic would be pretty complex.

For that, you would want to use the `spatie/laravel-permission` package to store those permissions in the database instead of the code.

```php
<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->hasPermissionTo('view projects');
    }

    public function update(User $user, Project $project): bool
    {
        return $user->hasPermissionTo('edit projects');
    }

    public function generateReport(User $user, Project $project): bool
    {
        return $user->hasPermissionTo('generate project reports');
    }
}
```

Complexity of the project is just one metric, but another reason to use a package is dynamic behavior. If you want some admin or different users to manage those permissions and assign them to different roles dynamically, you would have some kind of admin panel, like one we had in a recent project, for example. You edit a user or edit a role, and then there are checkboxes for various permissions or roles, or dropdowns, something like this: manageable by an admin dynamically.

Then, by definition, you cannot store that in the code—it would be in the database, right? So then `spatie/laravel-permission` is your best choice.

---

## Database Queries & Caching Behavior

Now speaking about the database, you would think that if you store the permissions in the database and check them every time on every page or every request, you would have performance issues. You may be partially right.

If we visit any other page of the same project, and I've installed Laravel Debugbar, if we take a look at the queries to check the roles and permissions, the Spatie package launches two queries to the database: first, a check for the role with `user_id` `1`, and then a check for permissions with `user_id` `1`.

But then also, as you can see, "select from cache"—and this is interesting. Not sure why, I don't know the answer, but it says in the documentation of Spatie permission that roles and permission data are cached to speed up performance. But then my question is: in my testing, why are those queries performed? Because if we take a look at the cache, we have some data. I'm using the database driver for caching. We have `spatie.permission.cache` with quite a lot of JSON things. It's probably caching the roles and permissions, but doesn't cache the user data. So that's why we do need to requery by model ID. At least this is my understanding. Correct me if I'm wrong.

Also, what cache helps with is to automatically reload the relationship if you do something like this:

```php
<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

$user = User::find(1);
$role = Role::findByName('editor');

// Assigning or revoking permissions automatically reloads relations and syncs cache
$role->givePermissionTo('edit posts');
$user->assignRole($role);
```

So if you do some assignment or revoking of permissions, then the cache would help you to avoid extra problems.

Generally, this is kind of a correct approach, in my opinion: to query the database on every page to check the permissions is a good security practice. Otherwise, if you take it from cache somewhere every time, you may bump into a situation where some access is revoked, but it's still accessible from the cache. I don't know, this is my opinion and my interpretation. We can discuss in the comments below!

---

## Global Scopes with Spatie Permission

Finally, if you use the `spatie/laravel-permission` package like this, and the policy would have `hasPermissionTo()` and others, you still need to add a global scope for Eloquent queries for that model.

Because what the package does is check the permission when the person is already visiting the page to edit the post or list the posts, but it doesn't filter the data—you need to take care of that yourself.

This is where I get back to the image of the global scope:

```php
<?php

namespace App\Models;

use App\Models\Scopes\ProjectAccessScope;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope(new ProjectAccessScope);
    }
}
```

So if you do want to give the access of the data to someone—only their posts or their records—do that, for example, in a global scope. You can do that in controllers as well, with some filtering or in other ways, but `spatie/laravel-permission` does not cover that part. This is just outside of their scope of what they want to do.

---

So yeah, what do you think about my kind of interpretation of when to use that package? Am I right here? Or maybe I missed something important? We can discuss in the comments below.

Have you ever had a situation where you used that package but then regretted it? Or vice versa? Share your stories as well in the comments!

And again, if you want the overview of roles and permissions in Laravel, my recently refilmed, reshot 1-hour course is freshly available to you, and I will link that in the description below.

That's it for this time, and see you guys in other videos!

---

---

Hello guys. In projects with roles and permissions, typical behavior is this. Some administrator assigns the role to users and that role contains all the permissions inside. But what if you want to assign the user some permissions on top of their role? For example, like this. You may trust some specific person to be not only the editor, but also, for example, manage the settings. Like this, you update the user and then you assign permissions, so they are added and also see the menu items of page settings, for example. Let me show you how it works with the package Spatie Laravel Permissions. So here's what happens in the database. We have `roles` table, then we have `permissions` table and then typically what you have is `role_has_permissions` pivot table, like this. But what I have added with those checkboxes is `model_has_permissions`. So `permission_id` is granted to `model_type` `User` with `model_id` two.

This code is a follow-up to previous video on my channel about roles and permissions from WordPress. And if you haven't seen that, I will link that in the description below. So we added that functionality of using permissions like this. In the `edit` form of `UserController`, we'll load all the possible permissions for the checkboxes.

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Spatie\Permission\Models\Permission;

class UserController extends Controller
{
    public function edit(User $user)
    {
        $permissions = Permission::all();

        return view('users.edit', compact('user', 'permissions'));
    }
}
```

And then in the users `edit`, we have our checkbox component, our own Blade component, and it is checked—the checkbox is checked—if `user` permissions contains that `permission_id`. Those permissions come from Spatie package.

```blade
@foreach($permissions as $permission)
    <x-checkbox 
        name="permissions[]" 
        value="{{ $permission->id }}" 
        :checked="$user->permissions->contains($permission->id)" 
    />
@endforeach
```

And then in the `update` method of that controller, we don't just sync roles, again this is Spatie package function, but also sync permissions from that array of checkboxes.

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Models\User;

class UserController extends Controller
{
    public function update(UpdateUserRequest $request, User $user)
    {
        $user->syncRoles($request->input('roles', []));
        $user->syncPermissions($request->input('permissions', []));

        return redirect()->route('users.index');
    }
}
```

And this is why when you check the permission, you should check for permission and not the role. So `Gate::authorize('update', $user)`, or for example, who can even see that item of user management, for example, here on the left `users.index` is authorized to view permission of `User` class and if we go to sidebar that menu item is also visible to view `User` class which is resolved by policy.

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', User::class);

        return view('users.index');
    }
}
```

So there's `UserPolicy` and this method decides whether it's true or false and this is has permission `users_view` and here Spatie package checks whether that permission is assigned directly in `model_has_permissions` as we did now or via role with user has roles and role has permissions.

```php
<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('users_view');
    }
}
```

The main thing here as a Spatie package authors say in the documentation, it's better to check `@can` like we're doing here, `can('update')`, `can('view list')`, `can` do something in both Blade and in the controller instead of doing `hasRole()` directly.

And also want to show you how automated tests work then in the `UserFactory`, we have methods like `admin()` and `editor()` and others assigning the role after creating but also a method with permissions to assign the permissions that we may want to pass as a parameter.

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function editor(): static
    {
        return $this->afterCreating(function (User $user) {
            $user->assignRole('editor');
        });
    }

    public function withPermissions(array $permissions): static
    {
        return $this->afterCreating(function (User $user) use ($permissions) {
            $user->givePermissionTo($permissions);
        });
    }
}
```

And then for example in the test about page settings whether someone can access that, we have this method admin can open page settings page but not only admin, we use Pest `with()` datasets function here to launch the same test on multiple data cases. So one data case is creating the admin but also another case is creating the editor but with permissions for specifically that settings view.

```php
<?php

use App\Models\User;

dataset('settings_users', [
    'admin' => fn () => User::factory()->admin()->create(),
    'editor with permission' => fn () => User::factory()->editor()->withPermissions(['settings_view'])->create(),
]);

test('user can open page settings page', function (User $user) {
    $response = $this->actingAs($user)->get(route('settings.index'));

    $response->assertStatus(200);
})->with('settings_users');
```

And then the same pattern is repeated in other methods with permissions here and then also in the CRUD actions test of for example posts method can view posts in the list admin editor or author with permissions.

So yeah, this is how you would assign permissions on top of roles and this thing by the way this mini admin panel is built on top of our Laravel Daily starter kit, which is free. It's a community starter kit and I would advise to try it out. I will link that in the description below.

And also, if you want to know more about roles and permissions in Laravel, recently I've reshot a video version of the course roles and permissions updated to Laravel 12. It's 1-hour long video course now with text-based version and repositories, of course, covering two projects. First is the overview simple case with gates, policies package. And then the second one, which I'm pretty proud of, is this is the video version and then in the text version, we implement roughly this project with clinic management with multiple roles, teams, and permissions that could be described in this matrix of roles and permissions. Pretty complex real-life scenario.

So, if you want to get that with the repository and all the explanations, I will link the full course in the description below. That's it for this time and see you guys in other videos.

---

---

Hello guys, today I want to show demonstrate to you a Laravel package called Tyro by Hasin Hayder from Bangladesh and it is presented as a powerful authentication authorization role and privilege solution. Interestingly, I saw this package roughly a month ago in an article on Laravel News as production ready APIs package. So in this video I will actually try to show both in a demo project. We will create API with roles and permissions. So the package has actually a lot of features. You can see the list here. 40 plus Artisan commands is impressive alone. But let's try to scratch the surface and see what it does in a nutshell. For that we will run two commands. `composer require` and `php artisan tyro:install`. So here I am in a totally fresh Laravel 12 project. I run `composer require` and then as you can see the dependency is `laravel/sanctum`. And now if run `php artisan tyro:install` running install API for us like we would run install API from Laravel and see there are quite a few database tables created with that and let's seed Tyro roles I will choose yes and yeah we have seeders for roles privileges which is the same as permissions in this case and users install complete what now the next step is to prepare your `User` model which is again Artisan command which adds `HasTyroRoles` inside. You can add it manually. So the end result should be something like this. `User` model has Tyro in the `use` section and in here:

```php
<?php

namespace App\Models;

use HasinHayder\Tyro\Concerns\HasTyroRoles;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasTyroRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];
}
```

By the way, side note, I'm trying VS Code as my editor because I was using Cursor. But then notice that I may not need a subscription of Cursor since I'm using Claude Code for agentic coding and for viewing and editing code. I think VS Code as a free solution could be just enough. So this video is shot with VS Code. Now if we take a look at the database, here's what was seeded. So we have roles from the system. Then we have privileges and a privilege role. Pivot table with timestamps. And then we have users default Tyro admin and also user roles which is untypical pivot table name. It would be `role_user` but in this case it's `user_roles` with foreign keys to both of those `users` and `roles` tables. Now how can we log in with that Tyro admin? Let's try the API route. According to the docs of Tyro, we can do something like this. Login API route with `email` and `password`. And here I am in my Postman API client and I will send the `POST` request with those values. And we get the token. And with that token, I guess we need to copy that and then make all the requests with that token. And for that I created specifically one API route or in fact one API CRUD post controller index store and others in the `routes/api.php`:

```php
<?php

use App\Http\Controllers\Api\PostController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/posts', [PostController::class, 'index']);
    
    Route::middleware(['privilege:posts.create'])->group(function () {
        Route::post('/posts', [PostController::class, 'store']);
    });
});
```

which is just simple getting the posts which are in the database the `Post` model nothing really fancy there's also resource `Route::apiResource()` here but we're not talking about API functionality we're talking about privileges so let's try to get the posts list with that admin user so here's my request `GET /api/posts`. And in the authorization Bearer token, I pasted the one that I got from the login we send and we get the data as we're logged in as that admin. The post are already in the database and look like this. So exactly what is expected. But now let's try to create a new post with admin and later we will try to create a new post with regular user which I seeded from Laravel `test@example.com` who doesn't have the role of admin or its privileges with privileges. There's also API to manage those privileges. You can create privileges from the admin but I will do that manually in the database. So just in that database table I will duplicate that line and do `posts.create` and slug `create.post` description create post something like that and we will give that privilege `id` 6 to the role of super admin. So duplicate that one and privilege 6. Okay to store the post the rules are in the `PostRequest`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'body' => 'required|string',
        ];
    }
}
```

So we have `title` and `body`. So this is my Postman request to create the post again with authorization with Bearer token with body `title` and `body` and let's see if it is successful and it is we have new `id` of the post. Now let's try to do the same with a simple user. So demo post 2 and demo full text 2 but the login will be with different user. So I change the credentials to `test@example.com` from Laravel. We have the token of test user and we paste that token into create post here in the authorization Bearer token. And now if we send let's clear the response and we send and we should get 403. And of course it returns HTML which means I forgot to pass `Accept: application/json` which I tend to do in Postman. we send now and this is the API response access denied 403 forbidden because that user doesn't have that privilege but if we try to get the post with the same users credentials we do have those posts because in the `routes/api.php` that route is protected only by Sanctum and storing post is protected by privileges so yeah a quick demo of that Tyro package but documentation is huge a lot of various features and options and a lot of things to read and not only in the GitHub. They also have documentation as a separate website. So, default roles are listed here. So, I will link all of that in the description below if you want to try it out. I would say it's like a package of Spatie Laravel permissions, but also more features like user suspension here and a few more details. Again, read that in the docs. What do you think? Would you use something like that in your projects? Apparently, a lot of people are happy with the package because more than 500 GitHub stars should mean something. And also, I added this package to the list of best Laravel packages cured over the years. So, I remind you there's this page on Laravel Daily grouped and categorized and showing the GitHub stars and links to the packages all for free and also related videos. If you have something about that package, the videos are here in the description. So, I will link that page in the description below.

---

Hello guys, today let's talk about admin Eloquent model and this line of code. So if your application has regular users and admin users, for some developers it's tempting to use guards for the roles and permissions, and then in the routes we have something like this:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:admin'])->group(function () {
    // Admin routes
});
```

`auth:admin` as a middleware and then there's a separate regular `User` model of Eloquent generated with Laravel default. In this video I will try to explain my opinion, personal opinion, why it is wrong in many cases, not in all the cases, there are exceptions, but in most cases, especially for junior developers, they should not confuse guards with roles and permissions. And I recently tweeted about it quoting the docs of Laravel that guards and providers of user or configuration of Laravel should not be confused with role and permissions, because for role and permissions there are Gates, policies, and separate packages. And of course, it's very hard to explain my thoughts in tweet, so I decided to shoot this video to explain a bit deeper. So look what happens if you separate users into users and admins. This is by the way the code of one junior developer who asked to review his code, and this is one of the topics I found to talk about. So there's `User` model with guard name `web`, and as you can see, `$fillable`, `$hidden`, `$casts`, `getRouteKeyName()`, `booted()`, `getByUsername()`, quite a lot of functions in addition to default `User` of Laravel. Now if you have a separate authenticatable model, look what is inside: `$fillable`, `$hidden` same, `$casts` same function, same `booted()` with just different model as a parameter, same `getByUsername()` just with different Eloquent model, and there can be more functionality. So see the problem repeating code then in two models:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function getRouteKeyName(): string
    {
        return 'username';
    }

    public static function booted(): void
    {
        static::creating(function ($model) {
            // Duplicate logic
        });
    }

    public static function getByUsername(string $username): ?static
    {
        return static::where('username', $username)->first();
    }
}
```

and then another example, for example if you want to install the API in your project, you run `php artisan install:api` as per Laravel 11 documentation and no migration, and look at the final message, and I have moved the terminal to the left so you would see that: please add the `HasApiTokens` to your `User` model. Now, which model? We have two. And then more example, if you want to add functionality like for example activity log by Spatie package, it requires to add the behavior of like `created_by_user_id` and `updated_by_user_id` which should be a trait into a `User` model. Which model? So my point is that if you have more than one model with the user behavior with login and sessions and general behavior of the user, then you will have a lot of duplicated code in both models, and in some cases, for example if you have separate table with foreign key to users, you would need to create either two foreign keys so `user_id` and `admin_id` or some kind of polymorphic relationships just for that. So in most cases what does make sense is to have one `User` model and then add roles and permissions on top with Gates, policies, and packages like Spatie Laravel permission. And if you have separate columns, different columns for admins and users, then on top of `User` model users database table, you could create another table of profile like admins and customers or whatever with the foreign key to the users table with `User` model having `hasOne()` relationship to either of those tables:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Model
{
    public function adminProfile(): HasOne
    {
        return $this->hasOne(AdminProfile::class);
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }
}
```

Now if we talk about the case where `Admin` model does make sense as a separate guard is when you have some kind of legal requirement or compliance requirement to separate the data just to comply with requirements, similar to for example in hospitals in the database doctor information should be separate from patient information. So you could apply a similar logic here for admins and users. So in some cases those tables should be separate by definition, or if they are very different, then it may make sense to separate them. But when you are making the decision to use the guards, and often that decision is made in the beginning of this project, please be aware that from now on you and your team needs to support two Eloquent models separately with almost the same core behavior. And another thing I noticed just now cause `HasFactory` is underlined in the `Admin` model, so PhpStorm says that you cannot find the factory class because `UserFactory` exists for the `User` model by default with Laravel. Now for `Admin`, you would need to create another separate `AdminFactory` or not. So in each step that involves those models, you would have to make kind of a decision, a crossroad of whether to do something combined or separately, which in long term in my opinion would lead to more confusion to the team. What do you think? Do you agree with my opinion? This is still a personal opinion. Have you had the scenario where you added `Admin` as a separate Eloquent model also extending authenticatable with similar behavior, and what was your impression and what was your experience with that project long term? Let's discuss in the comments below. That's it for this time, and see you guys in other videos.

---

Hello guys, in this quick video I want to show a practical example of policies in Laravel for roles and permissions and two examples from open-source project called Pinkary which is a project well public on the internet but which has open-source code on GitHub. So I want to emphasize two things: how you generally would use policy and how the documentation doesn't emphasize one thing, how you can use policies. So typically in the docs of Laravel for policy methods, the example is update a certain record like can a user update the post, and this is exactly how general policy is generated. So for example, if you do `php artisan make:policy` for a certain model and then you open that policy—that model actually doesn't exist, it's just an example—so what are the methods generated? `viewAny` like view the menu item, then `view` certain project, `create`, `update`, `delete`, and `restore` and `forceDelete`. So basically CRUD methods, and this is exactly one of the typical example I wanted to show from Pinkary project. So if you go to homepage, you click any post, which is called question in this project, you have ID of the question and the policy of who can see that question is this. So we have `QuestionPolicy` `view` method whether the user can view the question, so to check if that question is not ignored or reported and check for the answer and the user of that question:

```php
<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    public function view(?User $user, Question $question): bool
    {
        if ($question->isIgnored() || $question->isReported()) {
            return false;
        }

        return true;
    }
}
```

And then in the `QuestionController` for that route, that policy is used with this line of code: `Gate::authorize('view', $question)` or:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    public function show(Question $question)
    {
        Gate::authorize('view', $question);

        return view('questions.show', [
            'question' => $question,
        ]);
    }
}
```

which is the method name for specific question. So that `view` corresponds to the method name of `view` here and that again is one of the typical examples generated by Laravel itself with `make:policy` Artisan command. So that's example number one. But example number two is what documentation doesn't emphasize: that you can add whatever methods you want on top of those typical existing generated methods. So for example, if I want to pin the question—Pinkary has such a feature—I cannot pin someone else's question. I need to go to my profile and among my answers I have this pin and unpin functionality. And that `pin` is also a method in the policy. In the same `QuestionPolicy`, one of the functions is `pin` with the condition of user for that question:

```php
<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    public function pin(User $user, Question $question): bool
    {
        return $user->id === $question->user_id;
    }
}
```

So I cannot pin someone else's question to my own account. And then that `pin` method is used in a few places. So I've searched for `pin` in the whole code of Pinkary—GitHub search is great for that—and in the Livewire component, which may be a controller, doesn't really matter that much, we have this `authorize` or `Gate::authorize` again method name and the model. And also on the frontend to show or hide that ability is this in the Blade:

```blade
@can('pin', $question)
    <button wire:click="pin">Pin Question</button>
@endcan
```

or `auth()->user()->can('pin', $question)`. So yeah, the same policy method is used both on the frontend and on the backend. So what I wanted to emphasize with this video is in the policy you shouldn't stop with the typical methods of Laravel. You can add whatever methods for more actions that you want from that model, and then use them as a typical policy method in your controllers and Blade files. If you want to learn more about roles and permissions in Laravel, recently we released a new course, Roles and Permissions in Laravel, that's the name, with two sections. First section is like simple cases of Gates, policies, and Spatie permission package for example, and then the second section is a big complex case of a project with multi-roles, multi-clinics, multi-teams with repository available on GitHub. So I will link that course in the description below. That's it for this time and see you guys in other videos.

---

Hello guys, I recently worked with a project that has a lot of `abort_if` statements in the `edit`, `update`, and `destroy` methods of the controller. So you can see the same check `abort_if`, and if something doesn't belong to the same team as the logged-in user, then the response is forbidden, which is a 403 status code. And in this video, I want to show you how to make this code shorter, more elegant by changing it in two ways with—instead of this `abort_if`—with policies or Global Scopes in Eloquent.

So here's the situation visually, the scenario: so task list, if I click edit, I can edit my own team tasks. But what if I change that URL ID from task number four to task number three? This is where I get that 403 forbidden because of that syntax of edit check `abort_if`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function edit(Task $task)
    {
        abort_if($task->team_id !== auth()->user()->team_id, 403);

        return view('tasks.edit', compact('task'));
    }

    public function update(Request $request, Task $task)
    {
        abort_if($task->team_id !== auth()->user()->team_id, 403);

        $task->update($request->validated());

        return redirect()->route('tasks.index');
    }

    public function destroy(Task $task)
    {
        abort_if($task->team_id !== auth()->user()->team_id, 403);

        $task->delete();

        return redirect()->route('tasks.index');
    }
}
```

But this would be more elegant if that check would be elsewhere, not in the controller, especially since it's a repeating check.

So one of the ways to refactor that is to use policy. So we can run something like `php artisan make:policy TaskPolicy --model=Task`, and the methods are described here. We don't need those `view` methods, but in our case we need `edit`, `delete`, and `destroy`. So `create` isn't an option here, so `update` and `delete`. So let me copy that `$task->team_id`, the whole code, and we return `$task->team_id`, and that `auth()->user()` is changed by `$user`.

So this is the policy for updating the task and also deleting the task, the same thing. `store` and `forceDelete` isn't a thing here; we don't use soft deletes. So this is where we get `update` and `delete` policy:

```php
<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function update(User $user, Task $task): bool
    {
        return $task->team_id === $user->team_id;
    }

    public function delete(User $user, Task $task): bool
    {
        return $task->team_id === $user->team_id;
    }
}
```

And then we can change those `abort_if` into a shorter syntax of `Gate::authorize('update', $task)` like this, like this:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function edit(Task $task)
    {
        Gate::authorize('update', $task);

        return view('tasks.edit', compact('task'));
    }

    public function update(Request $request, Task $task)
    {
        Gate::authorize('update', $task);

        $task->update($request->validated());

        return redirect()->route('tasks.index');
    }

    public function destroy(Task $task)
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return redirect()->route('tasks.index');
    }
}
```

And then the same `Gate::authorize` instead of `abort_if`, and in here we have method of—was it `delete` or `destroy`? The method is `delete`, like this. And also of course the condition should be different: so return that `$task->team_id === $user->team_id`, then it returns `true` as authorized.

And now the same scenario: I can edit my own task with ID 4, but if I change that to 3, the action is forbidden, 403. And actually even the message text is different from policy versus `abort` 403: instead of "Forbidden", it says "This action is unauthorized."

So this is one way to authorize that, but maybe also you don't want to have 403 forbidden as a response, but show page not found (404) as if that record wouldn't even exist. So if someone was trying to guess the IDs, they would get 404, and they wouldn't even know if that record exists but not permitted to see, or it doesn't exist at all—kind of an extra security measure.

So one way of doing that is to add Global Scope in the `Task` model. For example, in the `booted()` method, you can add Global Scope, and then all the Eloquent queries would be having a `team_id` as a parameter, and then the result of that page would be 404 not found:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('team', function (Builder $builder) {
            if (auth()->check()) {
                $builder->where('team_id', auth()->user()->team_id);
            }
        });
    }
}
```

Or also according to the Laravel docs, you can specify that in the policy. So in the `update` method, for example, you can do—let's try to copy that code, and instead of Global Scope, let's comment that out, and in the policy we would have this: so if we have correct `team_id`, then `Response::allow()`, and we need to autocomplete `Response`. And then instead of `deny()`, you can have `Response::denyWithStatus(404)` or `denyAsNotFound()`. There's a separate method for that, and we also need to change the return type from `bool` to `Response` here to make it all work:

```php
<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    public function update(User $user, Task $task): Response
    {
        return $task->team_id === $user->team_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Task $task): Response
    {
        return $task->team_id === $user->team_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
```

Now if I refresh that, `/tasks/3/edit` would still return 404, and `/tasks/4/edit` with correct ID would still return the form.

So yeah, these are the ways how you can kind of refactor longer `abort_if` from the controller methods into policies or Global Scopes with different status codes and pages returned. What do you think? What is your preference? What are you using in those cases? Let's discuss in the comments below. That's it for this time, and see you guys in another video.

---

Hello guys, today we have another video browsing through the source of Forge server management because I think that one of the best ways to learn is actually read someone else's code. I personally like some of the solutions, you may dislike them, and we can have conversations in the comments, and topic of today is policies.

I quite like the solution by Pascal, by the author of using the policies here, and for example, managing servers is protected by this `ServerPolicy` with methods—typical methods for policies like `viewAny` and `view`. So who can view server information? And here what is checked, it's not the role, it's that the user is on the team who created that server, the server belongs to the team, and also there's no request to uninstall the server, whatever that means. I don't know enough context, but I guess it's a pretty important check if it is in the policy:

```php
<?php

namespace App\Policies;

use App\Models\Server;
use App\Models\User;

class ServerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    public function view(User $user, Server $server): bool
    {
        return $user->currentTeam->id === $server->team_id && ! $server->isUninstalling();
    }
}
```

And the same thing with manage server, create server, right? Actually `create` is true for everyone, but `update` and `delete` all are limited to current team without request to uninstall.

And I will return to that `manage` method in a minute, but first, how that policy is used: then in the `AuthServiceProvider`, there's array of `$policies` tying the Eloquent models to their own policies:

```php
<?php

namespace App\Providers;

use App\Models\Server;
use App\Policies\ServerPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Server::class => ServerPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
```

And then automatically—the brilliant part of that solution—in the controllers, to activate that policy only one line is needed: this one in the constructor of the controller, `$this->authorizeResource()`. This is a resourceful controller with `index`, `create`, `store`, and other methods typical to CRUD and `Route::resource()`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Server;

class ServerController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Server::class, 'server');
    }
}
```

And those resource methods are powered by default policy methods like `view`, `update`, and others. So if you set up all that properly in the policies, then in your controller you would just need to authorize the resource and you wouldn't need to add any check in individual methods.

Now if we go back to that `manage` method, this is not a standard method of policies, it's not resourceful method, it doesn't belong to the CRUD. So there's `create`, `update`, and `delete`. What is `manage`? `manage` is a custom implementation in that project which is used not in the `ServerController`, but in other controllers. If we open up `routes/web.php` file of the project, we can see `can:manage` here:

```php
<?php

use App\Http\Controllers\ServerDatabaseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:manage,server'])->group(function () {
    Route::get('/servers/{server}/databases', [ServerDatabaseController::class, 'index']);
});
```

So on top of `authorizeResource()` in the controllers, for example, if I `can:manage` server, if I have the permission, then I can manage more things around that server. So server daemons, databases, file sites, and other stuff in addition to can I manage the crons or databases of that server. Also, does that server belong to my team? Maybe in some cases it's a duplicate check which is not needed, but the whole architectural solution looks quite well to me personally.

Do you use policies in the same fashion or if not, why not? But maybe use Gates individually instead and don't group them into policies, that's totally fine. Maybe use a package like Spatie Laravel Permission or Bouncer or whatever, that also is totally fine. Roles and permissions are quite a broad topic in Laravel with many implementations. I have a separate video, 16 minutes long I think, it is one of the most popular videos on this channel and I will link that in the description below. It explains my general philosophy and step-by-step how it works in Laravel, all those roles and permissions features.

That's it for this time, and see you guys in other videos.

---

Hello guys, today I want to show you code example from our own Laravel Daily.com, from one of the refactorings. When we introduced team plans in Laravel Daily membership, we needed to refactor some user logic, and my colleague David added this pull request with some changes from our team, and I wanted to show you the part of refactoring into policies—so how policies could be useful instead of having functions like this one.

So when we launched Laravel Daily.com, it was a pretty quick launch for version 1. For some features we just launched without too much thinking, so it was as straightforward as this one. So in the `Lesson` model: can lesson be completed by current user, can it be downloaded, and can it be seen?

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    public function canBeCompleted(): bool
    {
        return auth()->check() && ($this->is_free || auth()->user()->hasPurchasedCourse($this->course) || auth()->user()->hasActiveSubscription());
    }

    public function canBeDownloaded(): bool
    {
        return auth()->check() && $this->has_video && (auth()->user()->hasPurchasedCourse($this->course) || auth()->user()->hasActiveSubscription());
    }

    public function canBeSeen(): bool
    {
        return $this->is_free || (auth()->check() && (auth()->user()->hasPurchasedCourse($this->course) || auth()->user()->hasActiveSubscription()));
    }
}
```

So those functions inside, they had the logic of `auth()` check, and is free lesson, and is course bought by current student, is the subscription active, and also if the lesson has video. So these were inside of the model, and then we call those functions elsewhere, for example like this:

```blade
@if (!$lesson->canBeSeen())
    <x-locked-lesson />
@endif
```

So if the lesson cannot be seen, then we show locked lesson. Also similarly for posts: so post can be seen here, post can be seen. So those functions were used in controllers and in the Blade. But the separation of concern says that permissions should be not in the model, and policy is one of the best ways to separate that logic into what is supposed to be about permissions and roles: policies.

So we change that to—instead of post can be seen and lesson can be seen—to something like this:

```blade
@can('view', $lesson)
    <x-lesson-content :lesson="$lesson" />
@else
    <x-locked-lesson />
@endcan
```

So as a result, the code of using those checks is shorter, is just `can` instead of `if` longer future, and in some cases it led to refactoring and deleting the full block of `if` statement in favor of policy. And the policy itself looks like this:

```php
<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;

class LessonPolicy
{
    public function complete(User $user, Lesson $lesson): bool
    {
        return $lesson->is_free || $user->hasPurchasedCourse($lesson->course) || $user->hasActiveSubscription() || $user->belongsToTeamWithSubscription();
    }

    public function download(User $user, Lesson $lesson): bool
    {
        return $lesson->has_video && ($user->hasPurchasedCourse($lesson->course) || $user->hasActiveSubscription() || $user->belongsToTeamWithSubscription());
    }

    public function view(?User $user, Lesson $lesson): bool
    {
        if ($lesson->is_free) {
            return true;
        }

        if (!$user) {
            return false;
        }

        return $user->hasPurchasedCourse($lesson->course) || $user->hasActiveSubscription() || $user->belongsToTeamWithSubscription();
    }
}
```

So `LessonPolicy` `complete`, `download`, and `view`. So if I'm using that code as a user, as a future developer, or myself in the future, I read `can('complete', $lesson)`, `can('download', $lesson)`, `can('view', $lesson)` in the Blade or elsewhere. And what's under the hood—team subscription, video or not—this is inside of the policy, not inside of the model anymore.

Another example in the courses show: `if ($lesson->canBeCompleted())` is replaced with `@can('complete', $lesson)`, which is more readable I guess. Another example in the lessons list: if the lesson can be completed here and here, in both places we change that to `can`.

And why am I showing you this? What is the main message? It seems like a small change to save like, I don't know, 10 lines of code—10 symbols of code I mean in each line—but this is more like an example of when your permissions get more complicated, like in our case we introduce the team plans for team subscriptions, it's better to refactor them in its own layer instead of adding more checks in the model.

And I'm a big fan of such approach in general in projects. So the first version can be launched without too much thinking with straightforward code wherever you feel like it, and then when it gets complicated, you need to spend time on refactoring, introducing maybe more layers: Services, policies, or whatever is the layer. So if some bug appears in the permissions, then the policies would be the first thing that developer would check, not the model, not scrolling through model through 100 lines of code.

Again, maybe this code, maybe this example is not that powerful, but with our own small example I wanted to talk about the message of: don't forget to spend some time on refactoring the old code while introducing new features. What do you think about this approach? Have you used policies? Maybe you've done something similar in your projects? Share your experience in the comments below, and see you guys in other videos.

---

---

Hello guys, in this video I want to show you one security issue example and why it is bad to validate the data in Blade, so showing or hiding some options in Blade, and why it should validate on the back end instead and how exactly.

So imagine a scenario, a demo project of managing the orders, and when editing the order you can change the status: status pending, in progress, or paid for example. And according to your logic, only administrator user, so some kind of role admin, can set that to paid. If you are not an administrator user, you only see pending or in progress. So only administrator can confirm that the payment has been made.

And if I'm logged in as another user, as a simple user in another browser, I go to the same edit and I see only two statuses, so I don't even see that the status is paid or can be paid. And you would think that's enough, that simple user wouldn't be able to set that to paid.

In the code, if we open that Blade file `edit.blade.php`, there's a select drop-down with `@foreach` of all the statuses, and there is a check: we show the option if user is admin or if key is not paid, which means paid is not shown for a simple user:

```blade
<select name="status" id="status" class="form-control">
    @foreach (\App\Models\Order::STATUSES as $key => $label)
        @if (auth()->user()->is_admin || $key !== 'paid')
            <option value="{{ $key }}" {{ $order->status === $key ? 'selected' : '' }}>
                {{ $label }}
            </option>
        @endif
    @endforeach
</select>
```

So all the status select is just an array, a constant in the model. It can be from database for example, whatever, but the point here is that we're hiding the option for simple user, just hiding, but not validating that on the back end. So when saving the data in the controller, we do `$order->update($request->all())`, and we accept the status as it is:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateOrderRequest;
use App\Models\Order;

class OrderController extends Controller
{
    public function update(UpdateOrderRequest $request, Order $order)
    {
        $order->update($request->all());

        return redirect()->route('orders.index');
    }
}
```

What happens now? So in the form, I can actually guess what other values can be possible, and I can change that directly in the browser. You don't have to be a hacker to do that; you just need to know HTML. Take a look: Inspect Element in Firefox, you open that select and you see `value="pending"` and `value="in_progress"`. Hmm, what if I change that to, for example, `paid`?

So the text remains the same, it doesn't really matter. What matters is the value that comes to the back end. And we change that to `in_progress` which actually is `paid`, and we save and look: the status is `paid`, although I didn't have right to change that to `paid`. I just guessed that the status may be `paid`.

And if there is no validation on the backend, I can change that status to whatever. So for example, I could be doing something like `option="whatever_string"` and then change that to `in_progress`, save, and the status is empty, which means it's saved but it doesn't find the status. So god knows what happens now in the database or with that order.

So my point here is that if you have a specific set of values possible to be written, you have to validate it on the back end depending on the role or permission or whatever. And how to do that in the request file? I've commented that out, you should do something like this:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $statuses = ['pending', 'in_progress'];

        if (auth()->user()->is_admin) {
            $statuses[] = 'paid';
        }

        return [
            'status' => [
                'required',
                Rule::in($statuses),
            ],
        ];
    }
}
```

So rule `Rule::in()` array of statuses, and that array depends on your role or whatever, so pending and in progress. And if it is an admin, the statuses is paid. That `is_admin` thing, by the way, is from our QuickAdminPanel, it's a model attribute `getIsAdminAttribute()`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected function isAdmin(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->role_id === 1,
        );
    }
}
```

So basically `role_id` 1 is an admin in our system. Let's get back to here, and if we enable that and refresh the page, and we try to hack the same way, so Inspect Element and something like `paid`, we save and we have a validation error: "The selected status is invalid." It actually doesn't say which statuses can be possible, but maybe it's good in this case. Maybe in other cases you could customize that validation message. You can read the official Laravel documentation about how to customize validation messages, but in general, we're safe from someone hacking the state by editing HTML in a drop-down.

If you want to receive more quick tips like this one, quick videos, subscribe to the channel, tell your friends to subscribe, because I'm shooting videos almost daily now. And also, you can support this channel by doing one of two things: use our Laravel QuickAdminPanel generator, quickadminpanel.com, which is actually the basis of this demo video, and also enroll in one of my online courses at laraveldaily.teachable.com, and you will support this channel and give me more free time to shoot free videos like this one. See you guys in other videos!

---

Hello guys, today I want to quickly talk to you about the latest changes in Laravel 8 auth scaffolding. Because there was a lot of drama recently in recent weeks or even days about what Jetstream did wrong, why `laravel/ui` is deprecated, and what is Taylor thinking. So a lot of Reddit posts and Twitter comments, and Taylor reacted yesterday by going on YouTube Live and shooting this video, "Jetstream Discussion." So I totally recommend to watch that in full, one hour, and I will link that in the description. But if you don't have time, I want to summarize it for you in five minutes or less.

So five main things that you need to know about how to scaffold UI in Laravel 8. And first, I want to reiterate what was clear even before that video, even after the posts about tried out Jetstream won't be using it again. Jetstream is a completely bloated mess, recent events in Laravel ecosystem, so it's got to be personal. But the main technical thing that you need to know, if you have older projects before Laravel 8 and you're upgrading to Laravel 8, you don't need any of these new things in Laravel 8. You don't need to use Jetstream. You don't need to use Fortify. You don't need to change how auth works in your application. You don't need to learn Livewire or Inertia or Tailwind. The old core Laravel auth will still work.

So the things I will talk about next will apply only to new projects created on Laravel 8. So five things to list, as I mentioned:

First, `laravel/ui` is not going anywhere. The main negativity from the community came from the fact that `laravel/ui` README said that the project is not recommended for new projects. Instead, you should use Laravel Jetstream. And in the last few days, they changed the message. So there is a commit of actually changing the message. Instead of "should no longer be used," it says "very simple authentication." And not only that, with the help of the community, they returned the documentation. So it's a full README now on how to use `laravel/ui`. And Taylor, during this video, said that internally, in Laravel team, in their Slack channel, they committed that they will support this `laravel/ui` in Laravel 9, 10, or whatever, indefinitely.

Second thing, to use new Laravel Jetstream, you don't actually have to learn Livewire or Inertia. Taylor clarified again that these two stacks are used only for some parts of the application. So, for example, Livewire is used for the forms for better user experience, so it would feel like a JavaScript application. But on Twitter, Samuel Stroschein pointed out as well that if you take out the internals of Jetstream—so you remove all the updating profile and you leave only login and register forms—it has no Livewire, no Inertia, no framework at all. It's just Blade. The only difference is it's Tailwind. So if you don't log into update profile page, Laravel Jetstream is the same `laravel/ui`, just with Tailwind. And if you do want to use those features like update profile, then you do need to choose Livewire or Inertia. But it's not the requirement. That's the point.

Thing number three: Tailwind CSS versus Bootstrap. What should you do if you still want to use Bootstrap with Laravel 8? These are the options. Option one is still use the same `laravel/ui`. So generate UI with Bootstrap:

```bash
composer require laravel/ui
php artisan ui bootstrap --auth
```

That still will work. Another way is to use someone else's package from the community, they started appearing. For example, there is JetStrap, a package that replaces Tailwind CSS in Jetstream code to Bootstrap, and specifically Bootstrap 5, which is new. So that is even more interesting. Or there is another one called Fortify UI. Fortify is the backend that is powering Laravel 8, and we will talk about that in a second. But basically, you can take Fortify as a backend, and with this package, you can create presets to whatever framework you want, including Bootstrap. So to reiterate, if you want to use Bootstrap, use `laravel/ui`, use JetStrap, or create your own frontend using Fortify as the backend. Partly it can be done with Fortify UI package.

Thing number four: Laravel Fortify. Why does it exist? In addition to serving auth logic to Jetstream, it also was a new thing how to think about customization of auth. Because before Laravel 8, and it will still work in Laravel 8, but the thinking was if you want to customize something in login or register form, you need to override the trait methods or properties. And I have quite a few videos on that and articles. So for example, if you want to customize something like disable auto login, you need to find the trait place where it is set and then override that method or that property in the controller like this:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    use RegistersUsers;

    /**
     * The user has been registered.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $user
     * @return mixed
     */
    protected function registered(Request $request, $user)
    {
        // Custom logic overriding the trait
        return redirect($this->redirectPath());
    }
}
```

And Taylor wasn't a fan of that. So Fortify is a way how to make auth more customizable and configurable without overwriting the controllers.

And thing number five, takeaway number five from Taylor is he explained why Jetstream has so many Blade components for each of the input, `input-error`, modal, and button, and sections, and all of that. And that is actually, as it turns out, driven by Tailwind logic. So instead of writing a lot of classes on every component, best practice of Tailwind is to componentize everything. So turn everything into components, like `<x-button>` or `<x-input>`:

```blade
<x-button class="ms-4">
    {{ __('Log in') }}
</x-button>
```

And these are the list of the components available by default in Jetstream. And they are powered by Blade components, by the way.

And there were many more things that Taylor said during that one hour video. So I recommend you to watch that. But also I made a summary on Reddit, 14 answers on YouTube. So it's a bit more details on the same things I've mentioned in this video, so you can read that. I will link that in the comments.

And now what you think about those changes as Taylor explained it and reacted to the community? Do you like them? Will you use Jetstream or Fortify? And speaking of Fortify, I'm planning to shoot more videos on that, so how to customize Fortify. So if you want to get those videos, subscribe to the channel, and see you guys in other videos.

---

When submitting your form with form data, do you use `$request->all()` as I do? I like to do that; in fact, you have to be very careful with that. In this video, I will show you how someone can expose that and use that as a security issue, and also I will show you how to protect from that, and there are a few ways.

So we have a simple demo project of storing notes on the web. It's just a list of notes ordered by priority and date. So we have a field in the database, we have `note_text` and `priority` 0 and 1. Also in the `Note` model, we have both of those as `$fillable`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    protected $fillable = [
        'note_text',
        'priority',
    ];
}
```

And in the form, we can fill in new note with only one difference: `priority` field is only available to the administrator or to someone else, so publicly you can enter only `note_text`.

So, "fourth note" for example: I save note while doing `$request->all()` just like that, also validating with the request that `note_text` is required—that is fine. And then in the list, I ordered by `priority`, which is set by someone else, and also get the latest, which makes it order by `created_at` descending, and that's it:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Models\Note;

class NoteController extends Controller
{
    public function store(StoreNoteRequest $request)
    {
        Note::create($request->all());

        return redirect()->route('notes.index');
    }
}
```

But what if I can pass the `priority` field as a hidden field from the form? So basically I can guess what hidden fields are possible to pass to the form, and maybe set the priority even though I don't have rights to do that.

Now disclaimer: I'm showing that not to incentivize any hacking, but I'm showing that for you to protect your applications.

But let's do that. Here's a demo: so I go to new note, I see a form of `note_text`, and think what else can I pass here. Maybe there is a `priority` field for example, or maybe there is some I don't know, `user_id` or something. So I just click here to Inspect in a browser developer console, and here's a token field of CSRF field, which is coming from this form:

```blade
<form action="{{ route('notes.store') }}" method="POST">
    @csrf
    <input type="text" name="note_text" value="" />
    <button type="submit">Save Note</button>
</form>
```

So CSRF, which is fine, and let me add another hidden field. So we do copy, copy element, and somewhere else copy paste element, and let's rename that from token to `priority` and `value="1"`, okay? And then let's do "fifth note", "note trying priority", save note. And let's take a look at the database. All of those notes were `priority` 0. Refresh, and there we go: `priority` 1!

So as you just saw, someone can add any field and guess what fields you have in the database if there are `$fillable`, and they can overwrite their values or input some hidden data.

How to avoid that? First option is to not use `$request->all()`, so get only the fields that you actually need: `$request->only()`, and then you do the array:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Models\Note;

class NoteController extends Controller
{
    public function store(StoreNoteRequest $request)
    {
        Note::create($request->only(['note_text']));

        return redirect()->route('notes.index');
    }
}
```

So for example, in our case it's `note_text` and whatever else fields you have, so that's one option. But if you have many fields here like 10 fields, it's not really convenient, right?

Opposite direction is to use `$request->except()`: `except()`, and then also you can have an array that it's not possible to use `priority` here, for example, or maybe other some restricted fields:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Models\Note;

class NoteController extends Controller
{
    public function store(StoreNoteRequest $request)
    {
        Note::create($request->except(['priority']));

        return redirect()->route('notes.index');
    }
}
```

So that's another way. And there's a third way which is less known because it appeared only in Laravel 5.6 from what I remember: `validated()`. So `$request->validated()`. It exists only for Form Requests, so not for any request. `$request->validated()` returns all the validated fields from Form Request:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'note_text' => ['required', 'string'],
        ];
    }
}
```

So this array: so if `priority` is not in here, then `priority` won't be even set.

Actually let's, I'll show you `dd($request->validated())`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Models\Note;

class NoteController extends Controller
{
    public function store(StoreNoteRequest $request)
    {
        dd($request->validated());

        Note::create($request->validated());

        return redirect()->route('notes.index');
    }
}
```

Let's add a new note, enter something, and try to use the same trick: Inspect Element, adding another hidden field `priority` 1, and save note. See? We have only `note_text`. Doesn't matter what else we try to pass from the form or from POST request or API, only `$request->validated()` shows up.

So in that way, if you use `$request->validated()` instead of `$request->all()`, you would be mentally forced to validate everything. So all the fields should be validated, either with some rule or `required` or not or some more complicated logic.

Hope it was helpful! If you want to check out more about how we use requests, you can try to generate an admin panel at quickadminpanel.com, and you will see the best practices that we use inside our team to handle request validation and protect from issues like this one. Subscribe to the channel, and see you guys in other videos!

---

Hello guys, this is Povilas Korop from Laravel Daily team and YouTube channel, and today we will talk about two-factor authentication, which became really popular these days. A lot of famous websites are doing that – like I'm personally using DigitalOcean and GitHub with two-factor, and they send the code to me by email or SMS to log in. How to implement that in Laravel? And we will do that.

First, a demo. So I'm logging in to a form. This project is generated by QuickAdminPanel, but it doesn't matter – you can use Laravel's simple `make:auth` and two-factor authentication. I'm logged in, but I need to have a code which is sent by email. In this example video, it is already a created project, and I will demo you the code, explain everything, and put a link to GitHub. But basically, yeah, let's see what we have here. And here I have an email to Mailtrap – this is a default Laravel template, as you can see. So we copy the code here, verify, and then we are allowed to log in. And then if we click something, it's no more relevant – so the code is already accepted.

Now, how to implement that in Laravel? Okay, step by step. Here is the project.

First, we need to add two new fields to the `users` table – the default Laravel users table. So we add those fields to users: first, `two_factor_code` itself, which is a string, and our guess would be six digits number, but you can do whatever. And then when it actually expires – so in our case we will set that to expire in 10 minutes:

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
            $table->string('two_factor_code')->nullable();
            $table->timestamp('two_factor_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_code', 'two_factor_expires_at']);
        });
    }
};
```

In addition to those fields, we also need to add them to the `User` model – `two_factor_expires_at` would be a date, so it would be processed with Carbon later – and then into `$fillable`, so `two_factor_code` and `two_factor_expires_at` will be part of fillable:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'two_factor_code',
        'two_factor_expires_at',
    ];

    protected $casts = [
        'two_factor_expires_at' => 'datetime',
    ];
}
```

So that's step one.

Next, we go to `LoginController` and modify that. So if someone is logged in, we have this `authenticated` method – it's a method from the core of Laravel authentication – and we can override that. And here we have a few new things. So user generated two-factor code would be inside of `User` model – a method `generateTwoFactorCode()`. This one, so it's pretty simple: we generate the code, random number, we set the expire in 10 minutes. The only probably interesting thing is `timestamps = false` – so the decision is to not touch `updated_at` because if we just do `save`, `updated_at` would be updated on every generation of every code, which doesn't really make sense:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public function generateTwoFactorCode(): void
    {
        $this->timestamps = false;
        $this->two_factor_code = (string) random_int(100000, 999999);
        $this->two_factor_expires_at = now()->addMinutes(10);
        $this->save();
    }

    public function resetTwoFactorCode(): void
    {
        $this->timestamps = false;
        $this->two_factor_code = null;
        $this->two_factor_expires_at = null;
        $this->save();
    }
}
```

So this generates that code, and then we use Laravel notification system to notify the user – send email. And this notification class is doing nothing really fancy; it's just sending an email with that code, and you saw that email in Mailtrap. Interesting part here is maybe not everyone knows that `Notifiable` parameter is automatically set to whatever is the receiver, so `$user->notify()` becomes notifiable – we don't need to call `$user` or anything, it's inside of notifiable, and this code is coming from inside of the users table:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Notifications\TwoFactorCodeNotification;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    protected function authenticated(Request $request, $user)
    {
        $user->generateTwoFactorCode();
        $user->notify(new TwoFactorCodeNotification());
    }
}
```

Also we will need a route to verify, and because in that email I will show that again: `verify` – here, maybe that page isn't open anymore in the browser, so that link would lead to that page. And actually we need to show that page every time on every page until the code is actually verified. So for that we will use middleware.

If we go to a page, this middleware – what's the word? Two-factor – so this is the middleware that would check if the person is allowed to log in and to proceed further, or we need to show the verify index. So what is the logic here? If the user is logged in and `two_factor_code` isn't empty, then if it is expired – so we were kind of checking with `now()` – if it is expired, we will logout (reset means cleaning it up), we logout and redirect to login with message that the code is expired, please login again. And on login it would be set to another code. Reset means in general logic, so `two_factor_code` should be empty. If it's empty, then user is either locked out or logged in successfully. But if `two_factor_code` is present, then we need to redirect – so this part comes in then. And we need to always redirect to verify if it's not verify itself, so it wouldn't be an eternal loop:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TwoFactorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user && $user->two_factor_code) {
            if ($user->two_factor_expires_at->lt(now())) {
                $user->resetTwoFactorCode();
                auth()->logout();

                return redirect()->route('login')->with('message', 'The code expired. Please login again.');
            }

            if (! $request->routeIs('verify.*')) {
                return redirect()->route('verify.index');
            }
        }

        return $next($request);
    }
}
```

`resetTwoFactorCode()` is just resetting – you saw that already – just setting to `null`. It's pretty similar. Generate code or reset code – there are two methods in the `User` model. And we redirect to route `verify.index` whenever we need to verify.

Now if we go to our routes `web.php`, `verify.index` – well, we need to take care of these two things. But before that, the middleware – so middleware is called `TwoFactorMiddleware` class – we need to register that inside of `app/Http/Kernel.php` (or in modern Laravel applications via `bootstrap/app.php`). A lot of stuff here, but we need this. So we need to assign some name to that class; in our case the name will be `twofactor`. And then we can use that name. And in routes – basically in routes `web.php` – this is our main group for admin actions – that's again generated by QuickAdminPanel, but that could be your own internal routes. And the whole group is middleware by auth, but not only by auth, it's also two-factor. So we had two-factor middleware inside of whatever routes you want. In my case it's a route group:

```php
<?php

// In app/Http/Kernel.php or bootstrap/app.php
protected $middlewareAliases = [
    'twofactor' => \App\Http\Middleware\TwoFactorMiddleware::class,
];
```

Then in routes:

```php
<?php

use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'twofactor'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/verify', [TwoFactorController::class, 'index'])->name('verify.index');
    Route::post('/verify', [TwoFactorController::class, 'store'])->name('verify.store');
    Route::post('/verify/resend', [TwoFactorController::class, 'resend'])->name('verify.resend');
});
```

And then verification stuff – so two things basically: a resource for the page of index (for the form) and then store – store is checking actually what am I talking about? Let's see the code. `TwoFactorController` – so this one `index` would just show `auth.two-factor`, which is that page exactly – two-factor blade, two-factor verification form for the input – of SMS or email calling – and the message if it's recent. So that is the index. And `store` is actually the verification – `store` is to check the code. Checking the code is a little bit longer: we validate if it's integer and if it's present, and then we check with authenticated user – just if request is equal to the user's code. And if it is equal, then we set `two_factor_code` to empty, and then we redirect to home, or to admin, or to dashboard, or to whatever. If it's not, we redirect back that the code isn't correct:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    public function index()
    {
        return view('auth.two-factor');
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => ['required', 'integer'],
        ]);

        $user = auth()->user();

        if ($request->input('code') == $user->two_factor_code) {
            $user->resetTwoFactorCode();

            return redirect()->route('dashboard');
        }

        return redirect()->back()->with('message', 'The code is not correct.');
    }

    public function resend()
    {
        $user = auth()->user();
        $user->generateTwoFactorCode();
        $user->notify(new \App\Notifications\TwoFactorCodeNotification());

        return redirect()->back()->with('message', 'Two-factor code has been sent again.');
    }
}
```

And final thing is resend. So that blade file contents contains the link: "If you haven't received the code, please press here to resend." And all it does is generate another code, sends the same notification as the login controller, and redirects back with message: "Two-factor code has been sent again."

Probably final thing I want to mention – I'm not sure if you know that – so `with('message')` is actually with redirect functions in Laravel. You can do `with('whatever')` – I'm sorry, `with('whatever')` in caps lock – with first letter where? Actually, it becomes session `'whatever'`. So in our case `with('message')` becomes in Blade accessible with `session('message')` or `session()->get('message')`:

```blade
@if (session('message'))
    <div class="alert alert-info">
        {{ session('message') }}
    </div>
@endif
```

So that's probably the last part.

Now the final words: the GitHub repository will be available in the comments in the description of this YouTube video. Final thing I wanna mention here is this project sends the notification by email on any login attempt, which is not realistic – not a real‑life scenario always. So feel free to modify that. So on `LoginController`, modify that logic – for example, if user logs in with a new IP address or from another country, or from a new device – send the notification then, or every fifth time, or every tenth time, or for some users only. So feel free to modify this `LoginController` part and probably the two-factor middleware logic. Besides that, this logic – feel free to modify that to your existing situation, but the logic should be more or less the same.

So hope it was useful. If you want to help this YouTube channel, subscribe, hit the bell button for notifications to be notified of new videos, which I shoot quite a lot of them recently. And also check out our QuickAdminPanel – our Laravel QuickAdminPanel generator, which is kind of the basis of this project. It doesn't generate two-factor, but it generates an admin panel for projects like this one. Yep, so see you guys in other videos.

---
