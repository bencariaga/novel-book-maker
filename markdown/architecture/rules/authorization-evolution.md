# Evolving Authorization Architecture

Hello guys, in this video I want to demonstrate to you how a real Laravel project may evolve over time. So we will try to mimic the real-life scenario when the client changes their mind about something and how developers should react, how to change things, how to change features. An example is pretty simple, but quite realistic to mimic the real-life scenario. So imagine you have CRUD of posts, so someone may manage posts in a form, then in a table, and this is the first simple project CRUD. But then the client changes their mind, and here I have five pull requests in the repository about changes of the project.

So for example, first change is to introduce the admin user, so only admin can delete the post, other users can only manage but not delete. Next change is to have published feature, also a publisher role, so then you need to switch from just admin to `roles` table. Then third change, another developer or CTO advises to use policies for that, so refactoring of the code again. Then at some point, some other role appeared, for example editor or something, and then you want to switch from roles to the whole permission system, so roles and permissions. And final change, the client wants to manage the roles and permissions, so you want to introduce Spatie package for permissions. So how to do that step by step, and what are the pitfalls to avoid along the way, and how to make it not break the project along the way? Let's take a look.

The initial project that I've just shown you a minute ago is just a simple route resource for the post with middleware `auth`:

```php
<?php

use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::resource('posts', PostController::class);
});

```

The controller is just simple index, create, store, show, edit, update, destroy—typical Laravel resource controller:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index()
    {
        $posts = Post::all();

        return view('posts.index', compact('posts'));
    }

    public function create()
    {
        return view('posts.create');
    }

    public function store(Request $request)
    {
        // ...
    }

    public function show(Post $post)
    {
        return view('posts.show', compact('post'));
    }

    public function edit(Post $post)
    {
        return view('posts.edit', compact('post'));
    }

    public function update(Request $request, Post $post)
    {
        // ...
    }

    public function destroy(Post $post)
    {
        $post->delete();

        return redirect()->route('posts.index');
    }
}

```

And then I ask my colleague Nerijus to perform those five changes, and from here I will move to GitHub to show them to you.

So imagine a change that there's an admin role from now and they can delete the posts. So first we need to introduce the role admin, right? And the most simple case is just to add a boolean field `is_admin` for simplicity, because at this point the project isn't complex to add permissions or anything, so we go for the simplest solution: `is_admin`. And then in a seeder, you add probably admin user, right?

Then you need a middleware check for `is_admin` or not, and then you would add that middleware in your routes. So here's a middleware: if not admin, then `abort(403)`, which is forbidden:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->user()->is_admin) {
            abort(403);
        }

        return $next($request);
    }
}

```

Then you register that middleware in the `app/Http/Kernel.php` file, and then you add that `is_admin` to the controller, to the `__construct()` method of the controller: `middleware('is_admin')->only('destroy')`:

```php
<?php

namespace App\Http\Controllers;

class PostController extends Controller
{
    public function __construct()
    {
        $this->middleware('is_admin')->only('destroy');
    }

    // ...
}

```

And also you secure that not only from the back end, but from the front end, so if the user is admin, only then they see the delete button:

```blade
@if (auth()->user()->is_admin)
    <form action="{{ route('posts.destroy', $post) }}" method="POST">
        @csrf
        @method ('DELETE')
        <button type="submit">Delete</button>
    </form>
@endif
```

Okay, it's done. But now, how do you ensure that you didn't break anything? And at this point, you need to introduce automated testing. So if you need any restructuring of the code, especially for core features like permissions or something related to money, even worse, you need to absolutely have automated testing. And in this pull request, which is public on GitHub and you can check that out, we're introducing automated testing. Here's the test, `PostControllerTest`. It's a feature test, so we test only two things: `test_non_admin_user_cannot_delete_post` and `test_admin_user_can_delete_post`. And for that to prepare the automated testing, we need to use factories to create fake post and fake user. Then we're doing this `actingAs($user)` and try to call the specific route and see what the response is, forbidden or not:

```php
<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_user_cannot_delete_post(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $post = Post::factory()->create();

        $response = $this->actingAs($user)->delete(route('posts.destroy', $post));

        $response->assertStatus(403);
    }

    public function test_admin_user_can_delete_post(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create();

        $response = $this->actingAs($admin)->delete(route('posts.destroy', $post));

        $response->assertRedirect(route('posts.index'));
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }
}

```

For this example, we're using SQLite, so we change that in `phpunit.xml`, uncomment those lines which are commented by default. And also in the factories, we have `PostFactory` with fake data and `UserFactory` with admin as well to fake the admin. So if we go back to the test, here we have `User::factory()` as a simple user, and then `User::factory()->admin()` if we want to use admin. And this is our first pull request.

Let's move on to other change. Our second change and second pull request is introducing the publisher role and `is_published` field. So this is the migration, and I've zoomed in a bit the GitHub code: `is_published` is a new field in the `posts` table. But that's not the only change. You realize that then you need a publisher, and now you have three roles, so `is_admin` doesn't really work anymore. You need to introduce the `roles` database table and user's `role_id` as a foreign key. So all the changes in the database look like this: so create `roles` table, just `id` and `name`. Then you add a `role_id` to `users` table, and here you need to make the changes to the previous data. This is important if you have live project already somewhere on the server and you need to make the change: it's not only about changes in the database structure, but also the data. But you can luckily use the same migration file to do whatever you want, for example call the seed for roles, then update the admin user to a specific role that you wish, and then drop the column. So you can mix the data changes and the structure changes:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('id')->constrained();
        });

        // Seed roles data
        Artisan::call('db:seed', ['--class' => 'RoleSeeder']);

        // Migrate existing is_admin users to admin role ID
        DB::table('users')->where('is_admin', true)->update(['role_id' => 3]);
        DB::table('users')->where('is_admin', false)->update(['role_id' => 1]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};

```

Here's how `RoleSeeder` looks like. Then we have `UserSeeder` also changed, because we need specific seeder for admin and for publisher. Then changes in the models are as follows: so `Post` table has `is_published` a new field. `Role` is a totally different new `Role` model. And then in `User`, for convenience, we add constants which role is which, so `USER = 1`, `PUBLISHER = 2`, and `ADMIN = 3`:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLE_USER = 1;
    public const ROLE_PUBLISHER = 2;
    public const ROLE_ADMIN = 3;

    protected $fillable = ['name', 'email', 'password', 'role_id'];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}

```

So `IsAdmin` middleware already checks not `is_admin`, but `role_id` compared to this constant. And then in the form request of post create and update, you can use something like this, which basically means boolean rule for `is_published`, and when the user is role user, it's prohibited:

```php
<?php

namespace App\Http\Requests;

use App\Models\User;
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
            'body' => ['required', 'string'],
            'is_published' => [
                'nullable',
                'boolean',
                $this->user()->role_id === User::ROLE_USER ? 'prohibited' : 'sometimes',
            ],
        ];
    }
}

```

There are some more changes to the factory: so `Post` `is_published` `false` by default, `UserFactory` by default is `role_id` 1, also we need state for admin and for publisher in the factories. Then of course we change the views, the `create.blade.php`, so we show that `is_published` checkbox only if it's admin or publisher, same for post edit, and this is where we use those constants `ROLE_ADMIN` and `ROLE_PUBLISHER`. And also we use that constant in the `index.blade.php` to check if role is admin.

But the tests should not fail, it should still be green, and that's the whole purpose of automated tests. They should prove that the old functionality still work, that we didn't break anything for older users. But we add a few assertions, so `assertForbidden()` is a shorter way to this one `assertStatus(403)`, and also assert that there's still one post in the database. And then we add a few more tests: so test that user cannot see `is_published` checkbox on create post page—it's a long name for test function name, for method name, but that's the whole point of test, test specific scenario—and then test another one for edit post page, then test that admin user can see and publisher can see. Also a few checks for the back end, so cannot set, it's not just seeing the checkbox, but also if you're loading the URL manually, so you wouldn't be able to hack it. So tests cover both front-end and back-end logic. So that's it, our pull request number two is covered.

Our next change in pull request number three comes not from the client, but from your colleague developer, for example your manager developer or CTO or something, who says "I don't like this line, it's too long, it's not really flexible, so what if you add more lines and more roles? Let me use Laravel policies for that." So our pull request number three is for exactly that. So we introduced the permissions or gates called `publish`, and in the `boot()` method we have `publish` gate defined with `PostPolicy`. `PostPolicy` looks like this: so there's a method `publish()`, and it's more convenient there to use the publish everywhere, because there are a few places in the code where you need to check that on the back end and the front end. And then, for example, in the form request class, we can use `$this->user()->cannot('publish', Post::class)`, which is even more readable:

```php
<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function publish(User $user): bool
    {
        return in_array($user->role_id, [User::ROLE_ADMIN, User::ROLE_PUBLISHER]);
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->role_id === User::ROLE_ADMIN;
    }
}

```

Then in the controller, instead of doing `__construct()` for one method, we also use this `$this->authorize()`, which uses `delete` method from the policy of `PostPolicy`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;

class PostController extends Controller
{
    public function destroy(Post $post)
    {
        $this->authorize('delete', $post);

        $post->delete();

        return redirect()->route('posts.index');
    }
}

```

So this one, so only admin can delete. So it's basically just refactoring of the code, but no new features are introduced in this pull request. So everywhere in the blade files we change the `if` statements to `@can('publish')` or `@can('delete', $post)`. An important thing here that tests weren't changed, so tests should cover if you refactor something, for example `if` statements into policies, your tests, when you run `php artisan test`, they should be green. And at this point, you probably should thank your past self that you had written your automated tests.

Pull request number four and change number four now comes from the client, who says "Now we need another role called viewer, who would not be able to delete or create or anything, just view the table." And at this point, you yourself as a developer or your colleague manager says "Okay, screw it, roles are not enough, we need permissions here, because then in the future maybe the client will think about fifth role or sixth role or whoever or makes the role something like that." So you need to introduce permissions, and this is a pull request for that. I will not comment on all the changes, I will just run through them, because it would take quite a lot of time. Links to all the pull requests and repositories are in the description of this video, so you can check that out.

So database changes: we add `permissions` table, then we add `permission_role` table as a pivot table, and then we change the database seeder to add permissions seeder. And then viewer roles here, permissions here is just those five. So now we have not the `publish` and `destroy` as gates with policies, but actually the permissions. And for admin, we see the permissions of everything. For publisher, everything except delete. Cool. Then viewer role seeder is just seeding the role, but they have no permission for any management. And then everywhere in Blade, we use those permissions: `post_publish`, `post_create`, `post_delete`, and all of those. Also we use the same in the controller: `post_view`, `post_create`. And it's all now permissions and not directly the role, so it's much more flexible that you would have permission-role structure and would be able to add more roles in the future.

And we enable those by having `AuthServiceProvider` permission policies defined, just calling the method which in fact has a lot of `Gate::define()` statements inside:

```php
<?php

namespace App\Providers;

use App\Models\Permission;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerPolicies();

        if ($this->app->runningInConsole()) {
            return;
        }

        Permission::with('roles')->get()->each(function ($permission) {
            Gate::define($permission->name, function ($user) use ($permission) {
                return $permission->roles->contains($user->role_id);
            });
        });
    }
}

```

So if we have `permissions` table, that is important for not breaking the previous code: so for each of all permissions, if we have the role for that permission for the specific user we're logged in with, we `Gate::define()` it's true or false. So as a result, we'll have a lot of `Gate::define()` statements executed here.

Now, do we change the tests? No, the old tests should still be working. We just add new tests for the viewer: so test viewer can view posts list, and viewer can view post but doesn't see any buttons and cannot manage the post from the back end. And also we add permissions policy so they would be run in the `setUp()` method of the test case, because at this point the `AuthServiceProvider` is not run for the tests. So it's kind of like a hack or a workaround to reuse the same permissions policies defined for the testing as well.

Final pull request and final change comes from both client and your technical manager. For example, they sit down and discuss that in the future the client should be able to edit roles, edit permissions, so they would not disturb the developers anymore because the project is constantly changing. So then it would look something like this: so they would be able to edit some role and assign permission or delete permission or add a totally new role with more or less permissions. So for that, you introduce a package called `spatie/laravel-permission`, which allows you to assign permission pretty flexibly.

This change is probably the most massive so far that we had in this project, so you need to remove probably all the constants, all the relationships, because now they come from the package. And I will not comment all the pull requests again, the link is in the description below, but I will touch the main points. So now instead of having `role_id`, we have user assign role, which comes from the Spatie permissions. `permissions` table is much more filled with various features that also comes from the package. Then you need to clean up a separate migration transforming the `permission_role` values to the Spatie roles permission seeder, so you need to drop the foreign key, drop the tables, and then remove the database seeder, permission seeder, viewer roles seeder, and instead introduce Spatie roles permission seeder with those roles and those permissions:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SpatieRolesPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roleAdmin = Role::create(['name' => 'admin']);
        $rolePublisher = Role::create(['name' => 'publisher']);
        $roleViewer = Role::create(['name' => 'viewer']);

        $permissionView = Permission::create(['name' => 'post_view']);
        $permissionCreate = Permission::create(['name' => 'post_create']);
        $permissionPublish = Permission::create(['name' => 'post_publish']);
        $permissionDelete = Permission::create(['name' => 'post_delete']);

        $roleAdmin->givePermissionTo(Permission::all());
        $rolePublisher->givePermissionTo([$permissionView, $permissionCreate, $permissionPublish]);
        $roleViewer->givePermissionTo([$permissionView]);
    }
}

```

Then you create the role manager page that I've shown you visually, which is middlewared by `role:admin`, so accessible only by admin. And the tests again should get you covered, and nothing should break from the old features for user, publisher, viewer, or admin, or editor or whatever.

The only thing in this case that we needed to change with colleague Nerijus, apparently SQLite—and I didn't know that by the way—SQLite doesn't support dropping the foreign key, so there is kind of a hack thing to hotfix SQLite with resolving the connection in a bit different way. So that's not directly related to this lesson of refactoring, but you may be interested how to solve drop foreign for SQLite specifically.

So that's it! This long journey of five pull requests, and the goal here was to mimic the real-life scenario and how to think and how to cover everything with tests, so you would be more confident to refactor the code whatever that refactoring may be: data changes, structure changes, middleware changes, or whatever.

What do you think about this process? Is it realistic enough? What would you have done differently maybe? And if you want more stories like this one, I have a few courses which are exactly that: creating real projects which is live coding the Checklister project which is 6 hours long, or a more shorter version of real projects from Upwork which is Gesturing with Livewire or Mini Reddit from Laravel 8. So you can check those courses out or subscribe to yearly membership, which will give you all the courses, all the 21 courses which are available now and everything for a year ahead in the future. That's it for now, and see you guys in other videos!

---
