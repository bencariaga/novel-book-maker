# User Management and Logging

## Laravel Permission Package – Roles, Permissions, and Gate Overrides in a Real Project

Hello guys! Today we are reviewing a package, a really popular package, called `laravel-permission` by Spatie, and we will review it based on the example of another open-source project, Mealing, which I started reviewing earlier this week. And without further ado, let's get into it!

First, a quick overview: why would you need `laravel-permission` instead of default Laravel features? In default Laravel, you define the gates, so `Gate::define()`, you do it somewhere, for example, in a service provider, and then you authorize a specific user, for example, like this: if `Gate::allows()` or `Gate::denies()` or something like that.

```php
<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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

Laravel Permissions package allows you to define the gates immediately like this, and they will be stored in the database. So you don't need any service providers or any storage for the gates. The gates would be automatically created when you use this syntax, which is more readable. So you give permission to a user, you assign a role to a user, or you want to give permission to a specific role.

```php
<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

$role = Role::create(['name' => 'writer']);
$permission = Permission::create(['name' => 'edit articles']);

$role->givePermissionTo($permission);
$user->assignRole('writer');
$user->givePermissionTo('edit articles');
```

So you can use this package for roles only, or for permissions. So there are kind of layers for the authorizations you can use, like admin or simple user and just check which user it is, or you can go deeper into permissions for certain objects like managing posts or managing projects, or even within the same object, you can allow some user to create projects, but not to delete those. But generally, you can use Spatie permissions for both: only roles, or roles with permissions.

Installation of the package is very simple. You just do `composer require`, then you optionally may publish the provider, but you should publish—what you have to do is publish the migrations and then run the migrations here: `php artisan migrate`. Then it creates such tables. I will open my database: so `users` doesn't change anything here, but there is `model_has_permissions`, `model_has_roles`, and here we have polymorphic relations, and also `role_has_permissions`. So in this case, in this project, I assign a lot of permissions to the roles, and also there are permissions. So a few tables on top of `users`. It doesn't change anything in your existing database tables. The package creates its own kind of ecosystem of four tables.

And then in the documentation of basic usage, we see that we need to add a trait to our `User` model, which we did exactly here in this example project—or in fact, the author did, it wasn't me, Justin did: `HasRoles` here and `HasRoles` here, and that's all you need to do.

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;
}
```

From here, you can assign permissions or roles to the users. And where new users get their roles? In the create new user action here in this repository, Justin uses Laravel Fortify, but doesn't really matter. Wherever you have the registration of the user like this, you can do `$user->assignRole()`. So you just refer that as name without any role ID or anything, you just put in user.

```php
<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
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

Also, there are three seeder files which are important for us, where the permissions get stored. So in the seeder file of `PermissionSeeder`, what do we see here? We have array of permissions, and as you can see, each permission has five different sub-permissions for roles: managing roles, managing users, managing ingredients, meals, comments, and allergens. So `access` is general access to the whole menu item, to the section, and then whether that user can create, show or view, edit, or delete the record.

And then for each of the permissions, we create the permissions in the database manually, and then for user permissions, we assign—we give permission to the role. Here the variables are a bit unclear. We create the role, so it should have been `$role` and something like this. We give permissions to the role, not to the specific user. So we do create the role `super-admin`, and we will get to that in a minute. Then we create a role of a simple user, and then we assign the permission to that user. So as you can see, user doesn't have permissions for things like user management or role management or permission management, only ingredients and meal and comments, and for ingredients only create. In other words, whenever the user gets assigned the role, with that role they have those permissions from `PermissionSeeder`, these ones.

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
            'ingredients_access',
            'ingredients_create',
            'meals_access',
            'comments_access',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        $role = Role::create(['name' => 'user']);
        $role->givePermissionTo([
            'ingredients_access',
            'ingredients_create',
            'meals_access',
            'comments_access',
        ]);
    }
}
```

Then there's also `MenuPermissionSeeder`, which happens a bit later, but I guess it could have been merged into one seeder. So we assign the menu management to the user as well. `Role::findByName()` is already a method from Spatie package, so we find the role—actually it should have been again `$role`. My advice is to name the variables correctly, because otherwise they are misleading a bit. So we give permissions to role.

And then there's a third seeder, which is `AdminPermissionSeeder`, and when reviewing that project, I was expecting to find the separate permissions for the admin, but there's only permission create for admin access, that's it. So how does admin get the access? And here we will have an interesting hack around Laravel gates, kind of overriding them.

So while reviewing this project, I found that admin access is never actually used anywhere, so probably the author changed their mind about using that. And instead, if we go to `PermissionSeeder`, there's an interesting comment: "gets all permission via `Gate::before()` in `AuthServiceProvider`". And I would have kind of missed that comment, I saw that pretty accidentally. And then let's see what's inside of that `AuthServiceProvider`. So we create the role for super admin, but where does it get the permissions? `AuthServiceProvider`!

And if we go to the `boot()` method, this is the most important: `Gate::before()`. So we're overriding any gate. So `Gate::denies()` or `Gate::allows()` is overridden by this. So before checking any gate, we check the user with ability, which is any ability. If the user has a role of `super-admin`, we return any permission to `true`. Any gate, any ability, whatever management—if it's super admin, he has access to everything, to any permission. Otherwise, if it's not admin, then it's `null`, and then basically `Gate::before()` just is ignored, and then the regular permission system takes place, the one that we have just reviewed.

```php
<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::before(function (User $user, string $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });
    }
}
```

So it's an interesting hack how to override any permission or grant any permission to a certain role or even a certain user. So for example, you can do something like that. I wouldn't advise it, but you can assign full permission to a separate user ID or user name or user email or whatever.

And finally, we get to how to check the permissions. And `laravel-permission` package by Spatie is another layer on top of default Laravel behavior. So although you're using the package syntax like `givePermissionTo()` or `assignRole()`, under the hood it is saved in the gates, and then you can use the gate functionality from default Laravel, like for example `Gate::denies()`, or you can use `can`, `$user->can()`, or Blade directive `@can`. So default Laravel syntax, just the permissions are saved in the database.

Here's an example of `abort_if()`, so if `Gate::denies()`—so if `true`, then `abort_if()` with `403`. And there's a shorter way, even shorter way how to do that: you can just put `$this->authorize()` in the controller: `allergen_access`. So a bit shorter, which would perform basically the same thing. So `authorize()`, it would check the permission with Spatie package, and if it doesn't come through, then it would throw a `403` forbidden error.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AllergenController extends Controller
{
    public function index()
    {
        $this->authorize('allergen_access');

        return view('allergens.index');
    }
}
```

And that's basically all you need to know about Spatie permission package. Of course, you can dig deeper and read the documentation, but if you want to learn more about general roles and permissions in Laravel—so gates and policies and how it all works—I have a separate video, pretty recent video, but it went pretty popular with 25,000 views, so I advise you to watch that, and I will link that in the description below.

And also a thing to read: a really long time ago, almost four years now, I've written an article on Laravel News, but it's still pretty relevant, about the alternative for `laravel-permission` by Spatie. There's also a Bouncer package, and maybe there are more, but those two are probably the most popular in Laravel community. So you can check out Bouncer as well, it's also popular, supported, and well done by Joseph Silber.

And if you want more daily videos like this one on this channel, you can subscribe to the channel and support the channel financially by checking out one of the three products that you can see on the screen: QuickAdminPanel generator, Laravel Livewire Kit set of components, or one of my courses on Teachable, which is currently 19 courses at the moment. See you guys in other videos!

---

## Roles and Permissions in a School Management System with Policies and Super Admin Override

Hello guys, today we continue the mini-series of review of school management system, School. This is the video number three, if you missed the first ones, the playlist to all the videos will be in the description below. And topic of today is roles and permissions, and this project uses Spatie Laravel Permission package for permissions, and a few things on top of that, like policies and extra stuff for super admin. So let's take a look at all of that and see how it works.

So first, after installing the `laravel-permission`, of course, you need to get the permissions to the database somehow and then assign roles or abilities to users. So in the `User` model, it uses `HasRoles` here:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;
}
```

Then when seeding the users, there's `UserSeeder`. It creates, for example, admin user, and then `assignRole('admin')`, another user, `assignRole('teacher')`. So that's how roles are assigned to users:

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@school.com',
        ]);
        $admin->assignRole('admin');

        $teacher = User::factory()->create([
            'email' => 'teacher@school.com',
        ]);
        $teacher->assignRole('teacher');
    }
}
```

But then permissions are kind of the third level of all of that, and there is a `PermissionSeeder` seeding a lot of permissions. So for example, for class groups, four permissions like create, read, update, and delete, like a typical CRUD for all the entities. And then at the end of all of that, at the end of the `PermissionSeeder`, we have this: we get the role `admin` from the database and we set the permissions for the admin, including those created here above in the same file. Then the same thing for teacher, and for student, and for parent. So this is how roles and permissions are set in the database.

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
            'class_group_create',
            'class_group_read',
            'class_group_update',
            'class_group_delete',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        $adminRole = Role::findByName('admin');
        $adminRole->givePermissionTo($permissions);
    }
}
```

Now how do we check those? And this is an interesting kind of a trick: there is `authorizeResource()` in most of the constructors of the controllers, `authorizeResource()`, and I have a separate video on that and I'll link that in the description below. It allows you to set `authorizeResource()` once per controller if your controller follows a typical resourceful controller routing like `create()`, `store()`, `update()`, `destroy()`, `index()`, and all of that. So you `authorizeResource(AcademicYear::class, 'academic_year')`, and then you don't need to check authorization like `$user->can()` or `$this->authorize()` in each method separately. Instead, you have policies for that.

```php
<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;

class AcademicYearController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(AcademicYear::class, 'academic_year');
    }
}
```

So if we open, for example, `AcademicYearPolicy`, there is a policy file for that. Here's where we meet all the permissions that are set from the seeders. So `viewAny()` of the academic years, we check the ability for that. In fact, I would shorten it to just `return` without the `if`, so `return $user->can()`. It would return `true` or `false`, so I would shorten that to this:

```php
<?php

namespace App\Policies;

use App\Models\AcademicYear;
use App\Models\User;

class AcademicYearPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('academic_year_read');
    }

    public function view(User $user, AcademicYear $academicYear): bool
    {
        return $user->can('academic_year_read') && $user->school_id === $academicYear->school_id;
    }
}
```

And then in other methods, `view()`, you may also set `true` or `false` depending on those abilities checked by Spatie Permission package here. Also it checks for `school_id` as another check in the policy, but generally you use the policy, maybe not all the methods are filled because you don't check all of them and you don't have all the methods in the controller in a specific controller, but this is the general logic: `authorizeResource()` and then policies corresponding to the methods.

Except if you have more methods in the controller. So `create()`, `store()`, `show()`, `edit()`, `update()`, and `destroy()` are typical resource controllers, but then you have this `setAcademicYear()`, and then in addition to `authorizeResource()`, then you have another check: `$this->authorize()`. And this is the, it's called ability or permission. So if we search for `setAcademicYear` in the whole project, we have a specific policy method of `AcademicYearPolicy` related to that. So that's if you have additional policies, additional rules, additional methods in your controller.

```php
<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;

class AcademicYearController extends Controller
{
    public function setAcademicYear(AcademicYear $academicYear)
    {
        $this->authorize('setAcademicYear', $academicYear);

        // Logic to set academic year...
    }
}
```

And finally, there's kind of a trick to overwrite any of that with `super-admin` role. So for example, in the permission, they have `User::firstOrCreate()` with `super-admin` and `assignRole('super-admin')`, which is fine. But then how to perform the check that super admin has access to anything, whatever new feature you add in the future? For that, the trick is in `AppServiceProvider` for example, have this `Gate::after()`, which means after all the gates are checked and all the rules are passed or failed, then if the user has role of `super-admin`, you return `true` no matter what. I think it's a pretty cool trick:

```php
<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::after(function (User $user, string $ability, ?bool $result) {
            if ($user->hasRole('super-admin')) {
                return true;
            }

            return $result;
        });
    }
}
```

So this is a quick review how roles and permissions work in the school management software project. This was video number three of review on this project, there are two more videos ahead, so tomorrow we will continue with another topic. Stay tuned, subscribe to the channel!

---

## When to Use Spatie Laravel Permission vs Core Laravel Gates and Policies

Hello guys, I recently received this comment on YouTube. So the person is asking when to use Spatie Laravel Permission package over the default core gates and policies of Laravel. Valid question. So let me try to explain in this video.

So recently I've reshot the video version of roles and permissions in Laravel 12 course where I do talk about Spatie Laravel Permission and complex scenario. But I realized that the course is more about how to use the package, but I didn't fully answer the when. So let's look at a few examples in this video. And I've prepared kind of a presentation for you almost.

And let me take a look at a simple project with Laravel where you would not probably use Spatie Laravel Permission. Simple blog with three roles: `admin`, `author`, and `reader`. And the permissions are around the posts. So who can access what, the comments, and the user management. And the thing is that in most cases it's `true` or `false` based on the role. So it's not really dynamic. There are no more roles planned, no more permissions planned because it's a simple blog post. Everything is pretty static, and for that it would be totally fine to define these gates in `AppServiceProvider`.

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
            return $user->role === 'admin' || $user->id === $post->user_id;
        });

        Gate::define('delete-post', function (User $user, Post $post) {
            return $user->role === 'admin';
        });

        Gate::define('view-draft', function (User $user) {
            return in_array($user->role, ['admin', 'author']);
        });

        Gate::define('manage-users', function (User $user) {
            return $user->role === 'admin';
        });
    }
}
```

So who can edit post, who can delete post and for example who can view draft, and similarly a few lines about comments, who can do what, and a few lines about user management which may even be one role of who can manage users which will be the admin. That's it.

And then in the Blade for example here on the bottom, as you can see, you just call the name of that permission of that gate and that's it:

```blade
@can ('edit-post', $post)
    <a href="{{ route('posts.edit', $post) }}">Edit Post</a>
@endcan

@can ('manage-users')
    <a href="{{ route('users.index') }}">Manage Users</a>
@endcan
```

And you do the same in controller or wherever else you need to check the permission and that's it. So no policies and no Spatie package. In other words, simple project. Then the only thing you need to do is to add also a global scope. Do not forget to implement this part of roles and permissions matrix: own only. So authors would see only their posts by `author_id` for example:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('author', function (Builder $builder) {
            if (auth()->check() && auth()->user()->role === 'author') {
                $builder->where('user_id', auth()->id());
            }
        });
    }
}
```

Now imagine a more complex project for project management for example, where there are more roles: project manager, team lead, developer, client, and there is a potential for more roles like accountant or branch manager or something like that. And then there are more entities, objects, models to manage: projects, tasks, teams, reporting, communication for example, file management, and not everything is a CRUD here. So report is totally a separate logic with who can access what, and as you can see, it's more granular with more not just `true` or `false` but more complex logic.

So for that, if you try to define the gates like this in `AppServiceProvider`, that would be a huge file, and even if you divide them into policies, that logic would be pretty complex. So for that, you would want to use Spatie Laravel Permission package to store those permissions in the database instead of the code.

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;
}
```

And complexity of the project is just one metric, but another reason to use a package is dynamic behavior. So if you want some admin or different users to manage those permissions and assign them to different roles dynamically. So you would have some kind of admin panel, like one we had in recent project for example: you edit a user or edit a role, and then there are checkboxes for various permissions or roles or drop-downs, something like this. So manageable by admin dynamically, then by definition you cannot store that in the code, it would be in the database, right? So then Spatie Laravel Permission is your best choice.

Now speaking about the database, you would think that if you store the permissions in the database and check them every time on every page or every request, you would have performance issues, and you may be partially right. So if we visit any other page of the same project, and I've installed Laravel Debugbar, if we take a look at the queries to check the roles and permissions, Spatie package launches two queries to the database: first check for the role with `user_id` 1, and then check for permissions with `user_id` 1.

But then also, as you can see, `SELECT` from cache, and this is interesting. Not sure why, I don't know the answer, but it says in the documentation of Spatie Permission, roles and permission data are cached to speed up performance. But then my question is, in my testing, why those queries are performed? Because if we take a look at the cache, we have some data. I'm using database driver for caching. We have Spatie permission cache with quite a lot of JSON things. It's probably caching the roles and permissions, but doesn't cache the user data. So that's why we do need to requery by `model_id`. At least this is my understanding. Correct me if I'm wrong.

But also what cache helps with is to automatically reload the relationship if you do something like this. So if you do some assignment or revoking permissions, then cache would help you to avoid extra problems. But generally, this is kind of a correct approach in my opinion: to query the database on every page to check the permissions is a good security practice. Otherwise, if you take it from cache somewhere every time, you may bump into a situation where some access is revoked, but it's still accessible from the cache. I don't know, this is my opinion and my interpretation, we can discuss in the comments below.

And also finally, if you use Spatie Permission package like this, and the policy would have `hasPermissionTo()`, `hasPermissionTo()`, and others:

```php
<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->hasPermissionTo('edit posts') && $user->id === $post->user_id;
    }
}
```

You still need to add global scope for Eloquent queries for that model, because what package does is check the permission when the person is already visiting the page of edit post or list the post, but it doesn't filter the data. You need to take care of that yourself.

So this is where I get back to the image of global scope. So if you do want to give the access of the data to someone, only their posts or their records, do that for example in a global scope. You can do that in controllers as well, some filtering or in other ways, but Spatie Laravel Permission does not cover that part. This is just outside of their scope of what they want to do.

So yeah, what do you think about my kind of interpretation of when to use that package? Am I right here? Or maybe I missed something important? We can discuss in the comments below. And have you ever had a situation where you used that package but then regretted it? Or vice versa? Share your stories as well in the comments.

And again, if you want the overview of roles and permissions in Laravel, my recently refilmed, reshot 1-hour course is freshly available to you, and I will link that in the description below. That's it for this time and see you guys in other videos!

---

## 11 Laravel Packages for User Management – From Authorization to Impersonation

Hello guys, today I want to show you Laravel packages that add some functionality on top of the default user model in Laravel. So I will show you 11 different packages divided into five groups, and the first one you already see on the screen: well-known popular Spatie Laravel Permission to add authorization with roles and permissions. But with this first group related to authorization, did you know about other three alternatives? For example, there's Bouncer by Joseph Silber, which does pretty similar things, just in different syntax. So in case of Bouncer, it's `Bouncer::allow()`, `Bouncer::assign()`. In case of Spatie Permission, it's `$user->givePermissionTo()`, `$user->assignRole()`, and stuff like that, and in most cases, it's a personal preference which one to use. Both are good enough, but there are more alternatives. Two more packages which are pretty old: the first one is called Laratrust by Santiago Garcia from Colombia. And if you scroll down to `README`, as you can see, the first versions of Laratrust go way back to Laravel 5.0 and probably even before because that's Laratrust version 4. The functionality, it's pretty similar: adding roles and permissions and verification. So if we look at the docs of Laratrust again, it's pretty similar: `addRole()`, `givePermission()`, `hasRole()`, same thing, but with different syntax:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function assign(Request $request, User $user)
    {
        $user->addRole('admin');
        $user->givePermissionTo('edit-posts');

        if ($user->hasRole('admin')) {
            // ...
        }
    }
}
```

And another old package, but still working, is called Sentinel. Not sure if anyone of you has worked with Laravel 4 version, but at the times of Laravel 4 and even 3, there was Cartalyst, like the whole ecosystem of packages, paid packages at the time, and one of the most popular ones of them was Sentinel. So again, version 1 dates back to Laravel 4.1, but now it's still supported in Laravel 12, and you can still use Sentinel in your projects. But the documentation page looks pretty old, to be honest, and the package provides not only authorization, but also authentication. It's compared with Sentry, and not the Sentry that we know as a company for managing bugs. Again, back in Laravel 4 days, there was a Sentry package popular by Cartalyst, and you can read more about Sentinel in their docs, and I will put all the links in the description below.

But from what I've noticed, for roles and permissions, majority of developers now use Spatie as kind of a standard, and other three packages are used by people who started with those packages back in the day. So they still continue, they still work, and there's no point to refactor to another package. But generally, if you're starting a new project for roles and permissions, I would recommend either core functionality of Laravel, like gates, policies, and stuff like that, or if you want a package, probably go for Spatie Laravel Permission.

So that was the package group number one: authorization.

Next, two packages to log the activities of users. Again, one from Spatie: Laravel Activitylog. Also very popular, which basically allows you to log the activity by user with syntax like this:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function store(Request $request)
    {
        $post = Post::create($request->validated());

        activity()
            ->performedOn($post)
            ->causedBy($request->user())
            ->log('Post created');
    }
}
```

`performedOn()`, `causedBy()`, `log()`, and then you can get all the logs with other functions in this package.

And then another package, similar, but less scope, for just authentication log from Rappasoft. Anthony is a well-known creator of Laravel packages and projects, and he has Laravel Authentication Log, which if you install with `composer require`, will log all the events related to authentication. So who tried to log in from where, for example, it includes the location features with another separate package, and then it gives you something like this: user authentications, `last_login_at`, `last_login_ip`, and stuff like that. And there's even an example of displaying the logs with Livewire tables, for example. And it would look something like this: login attempt successful, not successful, and other data. So yeah, two packages for logging of user data, but with a bit different purpose, and you can use both for different functionality.

The next group of packages, two packages to log in as another user. And this is a tricky and sensitive topic, so you have to be really careful whether you're allowed to log in as another user to see their data. This depends on your legal stuff and GDPR, probably. But quite often developers need to log in as another user to fully see what happened, what was the bug or the situation, and to help to support to debug issues, because quite often we as developers don't see what actually happens for specific user in their specific situations, and user are really creative to get into some trouble situations that we as developers didn't even think about.

So Laravel Impersonate, which supports Laravel 12—and by the way, all the packages that I mentioned in this video seem to support Laravel 12 and have latest updates like months ago, which means Laravel 12—so Laravel Impersonate after you install and configure it, allows you to do something like this:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class ImpersonationController extends Controller
{
    public function impersonate(Request $request, User $user)
    {
        $request->user()->impersonate($user);

        return redirect()->route('dashboard');
    }

    public function leave(Request $request)
    {
        $request->user()->leaveImpersonation();

        return redirect()->route('admin.dashboard');
    }
}
```

`$user->impersonate()`, and then your session is switched to that user, and then you can leave impersonation to switch your session back to admin or something like that.

Another similar package called LaraPersonate also supports Laravel 12. And after the installation, you add `HasImpersonation` trait to `User` model. Also a few configurations available. And then basic usage is something like this:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class ImpersonateController extends Controller
{
    public function takeOver(User $user)
    {
        impersonate()->begin(auth()->user(), $user);

        return redirect()->route('home');
    }
}
```

`below`, `impersonate()->begin()`, or `admin impersonate`. So a bit different syntax and a bit different configuration, but basically the same idea: you log in as other user, and then after you debug the situation, you log back as administrator.

The next group of packages is two packages to manage avatars for users. So there's Laravel Avatar, which allows you to achieve something like this, like avatars with initials with letters. And this package is also pretty old, as you can see, Laravel 5.2 is mentioned, but it still supports Laravel 12, and usage is something like this:

```php
<?php

namespace App\Http\Controllers;

use Avatar;

class ProfileController extends Controller
{
    public function show()
    {
        $avatar = Avatar::create('John Doe')->toBase64();

        return view('profile', compact('avatar'));
    }
}
```

`Avatar::create()`, and you can use it directly in image source with `toBase64()`, or you can save as file.

And another package called Gravatar, which is for Gravatar specifically, and again dates back to Laravel 5. So you configure quite a lot of things, and then `Gravatar::get()` by email will provide you with the avatar from Gravatar, which identifies the user avatar by email:

```php
<?php

namespace App\Http\Controllers;

use Gravatar;

class ProfileController extends Controller
{
    public function show()
    {
        $url = Gravatar::get('user@example.com');

        return view('profile', compact('url'));
    }
}
```

And the last package that I want to show in this video is kind of like negative or angry package, Laravel Ban. That's why I saved it for last. It allows you to, well, ban users or ban actually any Eloquent model, so you can ban organizations, teams, groups, and others. So this is the installation and configuration, and in the usage, you use `Bannable` as a trait in the `User` model, for example:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Cog\Contracts\Ban\Bannable as BannableContract;
use Cog\Laravel\Ban\Traits\Bannable;

class User extends Authenticatable implements BannableContract
{
    use Bannable;
}
```

Also you need to have this timestamp in your migration, and then that's it! You do `$user->ban()` or `$user->ban()` with expiration date. Also you can do `unban()` and check `isBanned()`, and many related functions with different options, probably most useful for something like forums or social networks.

So yeah, these are 11 Laravel packages around Laravel `User` model and auth. And this comes from a bigger list that we have on Laravel Daily: we have a free resource. So in the resources, there's menu item "Best Laravel Packages", currently 220, and one of the groups of the packages is about auth. So there are a few packages which I haven't shown in this video around auth. So I will put the link to this page in the description below, and from here you get the links to all the GitHubs of all those packages.

If you know some packages that are missing from the list, then suggest them in the comments below. Keep in mind I'm trying to keep it best Laravel packages list, so I have a criteria of at least 100 GitHub stars, which is kind of a vague metric, but proves that the package is at least somewhat usable and popular, trusted by community basically. In the future, I'll probably make another video reviewing another group of packages, like code structure or admin panels. So subscribe to the channel to not miss any videos. That's it for this time and see you guys in other videos!

---
