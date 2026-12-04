# Multi-Tenancy

Hello guys! Recently, I released a video—a demo project about tenants and asset management—and I compiled it into a 10-minute short video explaining some parts of the code. But initially, the plan was that it would be a full course of me live coding the whole project. So I've shot 3 videos of that and realized it would be just too long, so I stopped shooting the course and instead shot this 10-minute video.

But one of the followers in YouTube comments suggested, "I'd really like to see those three videos, it still would be useful," and two likes for that comment! So I thought, okay! So in this video, you will see around 40 minutes of me live coding a simple tenant management system. And there is a GitHub repository public with three commits:

- First commit is creating new Laravel project and seeding the administrator user to log in, and I use `laravel/ui` for the auth scaffolding.
- Then second lesson would be managing the tenants, so it's basically a CRUD: add a tenant user, edit, and delete or soft delete.
- And then third lesson is the invitation of that tenant user: so sending emails, confirmation of the email, setting the password, and actually activating the user.

So this all is upcoming in the 40-minute video after I finish talking here, and the link to the repository is in the description of this video. Enjoy!

---

So let's begin our project. And the first goal in the first lesson is to generate a new Laravel project, generate some design with `laravel/ui` (I will choose the old way, `laravel/ui`, for the design), and then seed an administrator user, log in with that user, and create some menu item which will be empty for now. We will also use the seeders for roles in our system. We'll have three roles: `administrator`, `company`, and simple `user`.

Let's begin from `laravel new project`. `project` will be a folder. In that folder, Laravel will download the project and run `composer install` and everything. Let's wait for a few minutes.

Okay, we have a new project. `cd project`, and let me try it in the browser. I have a domain prepared, `project.test`, and it's a default Laravel landing page.

Now, let's generate an administrator user with the role `administrator`. First, we need to create a model called `Role`:

```bash
php artisan make:model Role -m -s
```

`-m` for migration and also `-s` for seeder. Everything created successfully!

Now let's open PHPStorm. So we have the migration for the `roles` table, and all we need is one field, `$table->string('name');`—so role name. And also we should make it fillable in `app/Models/Role.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $fillable = ['name'];
}
```

And now let's seed the three roles. So we go to `database/seeders/RoleSeeder.php` and let's just run three sentences:

```php
<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::create(['name' => 'administrator']);
        Role::create(['name' => 'company']);
        Role::create(['name' => 'user']);
    }
}
```

Now let's add that seeder into `DatabaseSeeder.php` for the whole project. We add this call:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
    }
}
```

Okay, so we will seed the roles. And now let's seed one more user, which will be an administrator user. Let's do file "Save As" here in `RoleSeeder` to `AdminUserSeeder.php`, for example. Let's rename the class, and in here:

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'administrator',
            'email' => 'admin@admin.com',
            'password' => bcrypt('secret'),
            'role_id' => 1,
        ]);
    }
}
```

So for now, let's add a `role_id` field, which will be equal to `1`, and `1` is our role for the administrator. So we will seed the `AdminUserSeeder`. We don't need `Role` anymore here, and we will add `AdminUserSeeder` into `DatabaseSeeder` here:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
```

And now we need to create that `role_id` field, so we go:

```bash
php artisan make:migration add_role_id_to_users_table
```

Okay, and we go:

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
            $table->foreignId('role_id')->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropColumn('role_id');
        });
    }
};
```

This is a syntax that appeared in Laravel 7, so `foreignId('role_id')->constrained()`. This means that it will create a `role_id` field and also a foreign key to the database table `roles`.

And then we need to open the `User` model and make that fillable as well—so the `User` model, which comes from Laravel by default, `role_id` as another field:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
    ];
}
```

And in `DatabaseSeeder`, let's remove this line. And now let's re-migrate and re-seed all the database:

```bash
php artisan migrate:fresh --seed
```

Successful! Let's check the database. Refresh the tables, `users` content, and we have our administrator user.

Final step in this lesson: let's install `laravel/ui` and try to log in with that user. So:

```bash
composer require laravel/ui
```

If we open the `laravel/ui` documentation, we will generate a simple Bootstrap design with scaffolding with auth:

```bash
php artisan ui bootstrap --auth
```

Okay, so we copy this and paste it into our terminal. Now we need to run:

```bash
npm install && npm run dev
```

And we should be ready. Paste, and let's wait for a minute.

Okay, build successful! Let's refresh our page, and we should see "Login" and "Register" here. And if we click "Login", we should be successfully logged in with `admin@admin.com` and `secret`. Let's try... and we are in!

So this was our goal for this lesson: to log in as administrator and seed that administrator as a user so we wouldn't need to create that manually every time. In the next lesson, we will work on managing the tenants—so role ID number 2, companies.

---

In this lesson, let's create a management system for role number 2, for tenants or companies. Tenants and companies will be the same throughout all this project, and they are also users. So a user will just have `role_id` 2 and another database field called `domain`. So every tenant will be created with their own domain or subdomain.

So let's create that field:

```bash
php artisan make:migration add_domain_to_users_table
```

Okay:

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
            $table->string('domain')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('domain');
        });
    }
};
```

And also `nullable()`, because only those types of users will have that domain; otherwise, it will be `NULL` for everyone else. And in the `User` model, we need to make that fillable: `domain`.

Now let's create a menu item here for the administrator to manage tenants. So we go to our `app.blade.php` in the layouts, scroll down to the navigation bar, and here we have from `laravel/ui` an empty placeholder for any menu items that you may need. So let's add a menu item: it should be class `nav-item`, and then we have a link with class `nav-link`, "Tenants", and the route will be `route('tenants.index')`.

For now, it doesn't exist. Let's create that in `routes/web.php`. We will have:

```php
<?php

use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

Route::resource('tenants', TenantController::class);
```

And let's generate that controller:

```bash
php artisan make:controller TenantController --resource
```

Okay, so `TenantController` is ready, `index` is ready, and for now let's return just some text: `"success"`.

And let's refresh our page. French... we have "Tenants" here. If we click, `TenantController` does not exist. Probably we need to change that to instead of `'TenantController'`, we need to have `TenantController::class` like this. The logic has changed in Laravel 8! Yeah, that was exactly the change.

So now we have the page, and instead of returning `"success"`, let's return the view `tenants.index`, and the tenants will be `User::where('role_id', 2)->get()`. All tenants! And then we'll pass that to the index like this:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;

class TenantController extends Controller
{
    public function index()
    {
        $tenants = User::where('role_id', 2)->get();

        return view('tenants.index', compact('tenants'));
    }
}
```

And in the index, `tenants.index`, it doesn't exist yet, so let's take the default `laravel/ui` `resources/views/home.blade.php` and let's do file "Save As" to `resources/views/tenants/index.blade.php`. And let's delete everything here: so "Tenants" card body, and in here we will have a table—so table Bootstrap class `table`, then head of the table, and columns: Name, Email, Domain, and then Actions.

Now we have the table body and `@foreach ($tenants as $tenant)`... `@endforeach` like this. Auto format with PHPStorm, and then each tenant is aligned with `$tenant->name`, and duplicate, duplicate: `$tenant->email`, `$tenant->domain`. And then we will have some actions, but we will get to them later.

And also what I like to use is instead of `@foreach`, use `@forelse`. So instead of adding `if ($tenants->count())` or something and then an empty line, I do `@forelse` like this:

```blade
@forelse ($tenants as $tenant)
    <tr>
        <td>{{ $tenant->name }}</td>
        <td>{{ $tenant->email }}</td>
        <td>{{ $tenant->domain }}</td>
        <td>
            <!-- Actions -->
        </td>
    </tr>
@empty
    <tr>
        <td colspan="4">No tenants</td>
    </tr>
@endforelse
```

And inside of that `@empty`, I can put the HTML for the condition of empty tenants—so 0 tenants. And I have this empty, so it will show with `colspan="4"` "No tenants". Let's reformat again and let's refresh the page: Home -> Tenants, and there we go! We have a table, an empty table with no tenants yet.

Let's create one above the table. Let's create a button or link to `route('tenants.create')` with class `btn btn-primary`, for example, "Add new tenant". `<br>`.

Let's test how it looks. Refresh... yeah, we have "Add new tenant". Actually, one more new line is required. "Add new tenant".

For now, it doesn't show anything because that method is empty, so `TenantController::create()`:

```php
<?php

public function create()
{
    return view('tenants.create');
}
```

So we need to create a form. Let's open `tenants/index.blade.php`, file "Save As" to `tenants/create.blade.php`. And inside of that `create`, we need "Add new tenant", and in card body it will be a form. So instead of that table, we will have a form: `action="{{ route('tenants.store') }}"`. Then we need `@csrf` hidden input field for security.

Now let's copy some stuff from another page, which is `auth/login.blade.php`. It has everything that we need: form group row with all the validation here. So this will be one field. Okay, so we have the field for the email exactly as it should be from the registration form. Now let's copy, and above the email we should have a `name` field—so `name` field, `label for="name"`. I will quickly do the editing.

Okay, so we have the `name` field ready, and let's copy and paste it into below space for the `domain`, the third field. And also I'll quickly do the editing.

Okay, and final thing what we need to do is a submit button. We take it from `login.blade.php`, just copy and paste another block. We don't need this, but we do need the button: `<button type="submit">Save tenant</button>`.

Okay, let's refresh the page, and we have this "Add new tenant" form: Tenants -> Add new tenant, and we have the form.

Now let me take care of the submit. Let's make a validation request:

```bash
php artisan make:request StoreTenantRequest
```

And what will be the rules for our request? So `StoreTenantRequest`: `authorize()` will be `true` by default (we will take care of the roles and permissions in later videos), but for the rules for validation, we have:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required'],
            'email' => ['required', 'email', 'unique:users'],
            'domain' => ['required', 'unique:users'],
        ];
    }
}
```

So we cannot assign the same domain to another tenant.

And in our `store()` method in `TenantController`, instead of `Request`, we do `StoreTenantRequest`. Then we create that user: `User::create($request->validated())`. `validated()`—it's not `$request->all()`, it's only the request variables that will come after validation, so all of those three. It's kind of a security measure that no one would actually pass anything malicious. So `$request->validated()`, and also we need to add `role_id`. `role_id` will be `2` in this case.

And not only that, we also need the password, and password for now let it be something like this: `'secret'`, because we will send the email to the tenant and they will create the password themselves.

And the result of that will be `return redirect()->route('tenants.index');`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTenantRequest;
use App\Models\User;

class TenantController extends Controller
{
    public function store(StoreTenantRequest $request)
    {
        User::create($request->validated() + [
            'role_id' => 2,
            'password' => bcrypt('secret'),
        ]);

        return redirect()->route('tenants.index');
    }
}
```

Let's try it out! Refresh the page, fill in the form with Fake Filler Chrome extension, "Save tenant"... and for some reason, we don't have any tenants. Let's check the database: `users`, nothing.

The reason is—I've noticed only later—in the URL we have the token, the name, and all of that, so we didn't pass the `method="POST"` here! In `create.blade.php`, at the very top in the form, we need to add `method="POST"`. I intentionally won't edit that out because you will see the actual errors, how to debug them and how to fix them.

So now we fill that in, we save the tenant... "Unknown column 'domain'". We didn't migrate!

```bash
php artisan migrate
```

Now refresh, and now we see the new tenant with name, email, and domain!

Okay, now we need to continue managing the tenants with edit and delete actions, so to have full CRUD.

So let's add an Edit button here in the list. In `index.blade.php`, we add in this empty column a link to `route('tenants.edit', $tenant->id)` or parameter should be `$tenant->id`. That `tenants.edit` comes from `Route::resource()` as an `edit` method. So we have `edit` here. Let's add a class: class `btn btn-sm btn-info`, for example, "Edit".

Refresh the page, and we have the Edit button. For now, it doesn't do anything. Let's fill in the `edit()` method in the controller. Let's close everything else. We need to add... actually `show()` we won't have the `show()` here, we will have `edit()`:

```php
<?php

public function edit(User $tenant)
{
    return view('tenants.edit', compact('tenant'));
}
```

That tenant may come from the `find()` inside of that method, or we can use so-called route model binding: `User` will be the class name and object variable will be `$tenant`, and that `$tenant` automatically goes here. And let's fix the PHPDoc block as well: `@param User $tenant`.

And we have opened `create.blade.php` for tenants, and we do file "Save As" to `edit.blade.php`. And that edit will change "Edit tenant". The action will be `route('tenants.update', $tenant->id)`, `method="POST"`, but then we need to add `@method('PUT')`. And then in `tenants.update`, that should be also a variable `$tenant->id`.

And then in the values of all the fields, there should be instead of `old()`—there should be `$tenant->name`, `$tenant->email`, and `$tenant->domain` like this. "Save tenant". Everything else should be fine.

Let's refresh the page, and there we go! We have "Edit tenant" form with three fields filled in and with "Save tenant" leading to the `update()` method.

Let's fill in the `update()` method. So in the controller, it should be pretty similar to `store()`, and we may reuse the same form request. It will be identical, actually, in the `store()` or in the `update()`; these rules should be identical.

Let's try it out! So `update()`, instead of `Request`, with `StoreTenantRequest`, and instead of `$id`, we will do also route model binding: `User $tenant`. And let's try! Let's change that as well:

```php
<?php

public function update(StoreTenantRequest $request, User $tenant)
{
    $tenant->update($request->validated());

    return redirect()->route('tenants.index');
}
```

That's it! Let's try it out. I'm not sure if it works, but let's see.

So let's add `...`, "Save tenant", and we have a problem: validation rules, after all, they cannot be the same, because `email` and `domain` have already been taken by the same record! So we need to change the update rules to exclude the ID that is currently being edited.

So we just go `StoreTenantRequest`, save as `UpdateTenantRequest` like this. Rename the file class `UpdateTenantRequest`, and we will change that `email` to... we need to change that to add a custom rule. So instead of that being a string, we will have an array of rules. First rule will be `'email'`, next rule will be `'required'`, and then instead of `'unique:users'`, we will have `Rule::unique('users')->ignore($this->tenant)`. And we pass this `$this->tenant` as an full `User` object which comes from here, from `$tenant`.

And behind the scenes, I've changed in `update()` `UpdateTenantRequest`, and in `store()` we will have `StoreTenantRequest`.

And let's finish it up with a `domain`. So also array: `'required'`, and instead of `'unique:users'`, we will have—copy this line, paste here—`Rule::unique('users')->ignore($this->tenant)`. So same thing:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($this->tenant)],
            'domain' => ['required', Rule::unique('users')->ignore($this->tenant)],
        ];
    }
}
```

Let's try it out! Let's refresh the page, change something... and we have successfully edited!

Now let's add the delete, and for that we will add soft deletes. I like personally to use soft deletes everywhere, just in case, in all models. So let's add soft deletes:

```bash
php artisan make:migration add_soft_deletes_to_users_table
```

So add soft deletes to `users` table: `$table->softDeletes();`.

And in the model of `User`, we need to add them: `use SoftDeletes;`. And they probably should be added here automatically by PHPStorm. Yes, correct!

And now in the `index.blade.php` of tenants, let's add the form to delete:

```blade
<form action="{{ route('tenants.destroy', $tenant->id) }}" method="POST" style="display: inline-block;">
    @csrf
    @method ('DELETE')
    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
</form>
```

I don't remember if it's `delete` or `destroy`—let's add `destroy()` method, `method="POST"`. In here, we have `@csrf` and also `@method('DELETE')`, and submit button: `<button type="submit" class="btn btn-sm btn-danger">Delete</button>`. And also we need to add `onclick` confirmation, so let's just add it as a simple JavaScript: `onclick="return confirm('Are you sure?')"`.

Refresh the page, and of course we forgot to migrate:

```bash
php artisan migrate
```

Okay, refresh the page... missing parameters. Of course, `destroy()` what? So it should be `$tenant->id` like this, and we have the button.

Let's make it in the same line. So in the form, let's have some styling—it's just inline style: `style="display: inline-block;"`, from what I remember, like this. Refresh, and we have it in the same line!

Now if we delete and cancel, nothing will happen. But if we delete and confirm, then it will load the `destroy()` method by controller here, this one. We do `User` here, so also route model binding: `User $tenant`. And then we do `$tenant->delete();` and `return redirect()->route('tenants.index');`. If the tenant is not found, then it will throw a 404 page.

```php
<?php

public function destroy(User $tenant)
{
    $tenant->delete();

    return redirect()->route('tenants.index');
}
```

Let's refresh, continue... and as you can see, no tenants! So again: "Add new tenant", Fake Filler, "Save tenant". Let's add one more form, "Save tenant". Let's edit something, "Save tenant". And let's delete! Okay, one should be renamed.

So now we have 4 CRUDs for tenant, and next should be the invitation for the tenant: so to set the password, they would receive an email and then confirm their username.

---

In this lesson, let's send email invitation to tenants. But first, there are a few cleanup things I've noticed from a previous lesson. Not sure if you've noticed, but menu item "Tenants" is accessible not only by admin, but for anyone! So I'm not logged in currently, but I still see the tenant and I can manage the tenants.

So let's fix that by doing a route group. So in this `Route::resource()`, that `Route::resource()` should have a middleware of `auth`. But instead of doing that, let's start creating a route group which would be protected by middleware:

```php
<?php

use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::resource('tenants', TenantController::class);
});
```

The first parameter is array of various parameters for route group, and we will have `middleware('auth')`. And then second is a callback function like this, and then we can get that `Route::resource()` for tenants inside of that `auth`.

And now if we refresh the page, I should be redirected to login, as you can see. And then if I'm logged in as admin with `secret`, "Add new tenant" is accessible to me.

And not only that: we need to hide the "Tenants" menu item. So if I click login, this should not be visible, right? So we go to `app.blade.php`, and we will have `@auth` here:

```blade
@auth
    <li class="nav-item">
        <a class="nav-link" href="{{ route('tenants.index') }}">Tenants</a>
    </li>
@endauth
```

So this menu item (and maybe more) will be accessible only for logged-in users. Refresh the page, and this is not visible anymore!

And another thing I wanted to fix is that domain name should not contain spaces. So imagine domain or subdomain in our case, or `test.something.project.test`—something should be only alphanumeric. And let's add that to the validation errors.

So `StoreTenantRequest` validation rule: sorry, `domain` required. I think it's `alpha_num` like this. Now, actually I've checked the documentation: it's `alpha_dash` or `alpha_num` like this one. So in here, and then in `UpdateTenantRequest`, same thing: `'required'`, `'domain'`, `'alpha_num'`.

And now let's try to add the incorrect domain. So we fake filler, "Save tenant"... and the domain may contain only letters and numbers, so no spaces. Okay, so those two fixes!

And now let's send the email invitation to tenants. So we will create a notification class to invite the tenant:

```bash
php artisan make:notification TenantInviteNotification
```

Like this. And let's open it up: `app/Notifications/TenantInviteNotification.php`. Default email notification: return `MailMessage`, to mail line... the introduction to the notification. Instead of that, let's do: `"You have been invited as a tenant"`. And then the action will be `"Accept invitation"`, and URL will be not the core URL, it will be a URL specifically for that notification. And we will have it as a private variable here inside of the notification: `private $url`.

And we will pass that in the constructor: `$url`. And then we assign that to private property: `$this->url = $url;`. And we will pass that when creating the notification. And then we pass that here as `$this->url`:

```php
<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantInviteNotification extends Notification
{
    use Queueable;

    private string $url;

    public function __construct(string $url)
    {
        $this->url = $url;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('You have been invited as a tenant.')
            ->action('Accept invitation', $this->url);
    }
}
```

And now we call that notification in `TenantController`. When we create the tenant in `store()`, we create the user and we need the result of that call. Let's actually make it two lines, and then we need to notify that user:

```php
$user->notify(new TenantInviteNotification($url));
```

And for that URL, let's use a Laravel function called signed routes. So there's a function in facade of `URL`: `URL::signedRoute('invitation', $user)`. Name `'invitation'`, for example, and parameters let it be `$user` object as a parameter like this:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTenantRequest;
use App\Models\User;
use App\Notifications\TenantInviteNotification;
use Illuminate\Support\Facades\URL;

class TenantController extends Controller
{
    public function store(StoreTenantRequest $request)
    {
        $user = User::create($request->validated() + [
            'role_id' => 2,
            'password' => bcrypt('secret'),
        ]);

        $url = URL::signedRoute('invitation', $user);

        $user->notify(new TenantInviteNotification($url));

        return redirect()->route('tenants.index');
    }
}
```

To test the sending of emails, I will use a service called Mailtrap. I use it for all email testing, and I need to copy username and password to my `.env` file in the section of `MAIL_USERNAME` and `MAIL_PASSWORD` from here. Mailtrap is, by the way, configured by default from default Laravel. And also we need to specify `MAIL_FROM_ADDRESS`, otherwise it wouldn't work.

Finally, to make it all work: in `TenantController`, we created a signed route for invitation, and we need to create that route in `routes/web.php`. So we go to `routes/web.php`, and it will be a public route:

```php
<?php

use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

Route::get('/invitation/{user}', [TenantController::class, 'invitation'])->name('invitation');
```

And we will use the same `TenantController`, just another method, `invitation`, and we will assign name `'invitation'`. In fact, the syntax is a bit different: it should be an array. I'm still getting used to Laravel 8 new syntax of routes! So controller class and method name.

And now let's try to send an email. We open the form, fill it in with fake filler, let's make the domain something in one word. We save the tenant, and let's see if the email has been sent. The tenant created successfully!

If we look at Mailtrap, we have a new email: "Hello! You have been invited as a tenant. Accept invitation", and here's the link that we have just created. So that signed route is `invitation/{user_id}` and then you have the signature—so the signature for making sure that that URL is unique.

And now we will create that route and controller, check that signature, and log in as that tenant.

So we specified that inside of that controller, we will create `invitation()` method. Let's do exactly that:

```php
<?php

public function invitation(Request $request, User $user)
{
    if (! $request->hasValidSignature() || $user->password !== 'secret') {
        abort(401);
    }

    auth()->login($user);

    return redirect()->route('home');
}
```

The parameter will be `User $user`. We will use route model binding, and then we need to check the request for signed URL. And if the signed URL is incorrect, we will abort with 401, which means unauthenticated.

So if `! $request->hasValidSignature()` or if the password is already set, then we will abort 401: `$user->password !== 'secret'`. Remember, we're storing `'secret'` as the first password by default. So if any of those conditions are true, then we abort with 401. It will just show our page with 401 code.

Otherwise, if everything is good with request signature, we log in with that user: `auth()->login($user);` and redirect to home: `return redirect()->route('home');` like this.

Let's try it out! Let's log out as administrator, and let's click the link in the email, "Accept the invitation". And as you can see, we're automatically logged in as that user and redirected back to home!

So basically, we accepted the invitation, but now we need to add one more step: that tenant needs to set their own password. And until they do that, we will redirect back to the setting password page.

So we will create a middleware of checking the password, and if the password is `'secret'`—so while the password is `'secret'`—then it keeps redirecting to "Set your password" page.

So first, let me create that password setting page, and then we will protect that by middleware. So we generate the controller:

```bash
php artisan make:controller SetPasswordController
```

And inside of that `SetPasswordController`, we'll have two methods: `create()` for the form, and it will return view `auth.set_password`, for example.

And let's open something from `resources/views/auth/login.blade.php`, and let's do file "Save As" and do `set_password.blade.php`. And we change this to "Set password" or "Set your password".

And the form will be to action `route('set_password.store')`—so store the password. And then we need only one field. Actually, let's copy from `register`: there are two fields for `password` and `password_confirmation`. So we need those exactly as they are without any changes. So we copy from there and paste here: `password` like this. And instead of "Login", "Save password" like this. We don't need this route, and it should be good!

Now in `routes/web.php`, we create that route `GET` inside of the `auth` middleware, because I'm already logged in to set my password:

```php
<?php

use App\Http\Controllers\SetPasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/set-password', [SetPasswordController::class, 'create'])->name('set_password');
    Route::post('/set-password', [SetPasswordController::class, 'store'])->name('set_password.store');
});
```

Let's try it out! The URL `/set-password` instead of `/home`. And of course, we haven't defined `set_password.store`, so let's define that: duplicate the line, and then `POST` to `/set-password` will fire `SetPasswordController::class`, `store` method, and let's call it `set_password.store`.

Okay, and now we have that form. Now let's set that in `store()`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePasswordRequest;

class SetPasswordController extends Controller
{
    public function create()
    {
        return view('auth.set_password');
    }

    public function store(StorePasswordRequest $request)
    {
        auth()->user()->update([
            'password' => bcrypt($request->password),
        ]);

        return redirect()->route('home')->with('status', 'Password set successfully.');
    }
}
```

We update the password: `auth()->user()->update(['password' => bcrypt($request->password)]);`, and then we redirect back: `return redirect()->route('home');` with message "Password set successful" like this. Let's make it two lines.

And now in our route `home`, in the `home.blade.php`, we will add one more line. Actually, we will use the same `session('status')`, so we don't need any message: `status` will be visible and show here in class `alert` of Bootstrap.

Let's try it out! Let's set the password to something. We save the password, and "Password set successfully"!

But of course, we need to validate that password, right? So if we come back to `SetPasswordController`, the request should be not just `Request` in here, it should be specific `StorePasswordRequest`. So let's create that:

```bash
php artisan make:request StorePasswordRequest
```

Like this: `StorePasswordRequest`. And what should be the rules? The only field is `password`, and it needs to be set: minimum, for example, 6 characters, string, and it also needs to be confirmed. So there should be another field `password_confirmation`. I think it's called—let's double check—name `password_confirmation`. So it should be identical values between `password` and `password_confirmation`.

So let's use our `StorePasswordRequest` now instead of just `Request`: `StorePasswordRequest`.

And now if we enter something invalid in here, for example, too short password... and of course I forgot to set not just the rules, but the `authorize()` should be `true`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }
}
```

And now if we enter something invalid in this form, it should throw some validation error: "Password confirmation does not match".

So now let's try again, and we save the password.

Final thing: let's add a middleware to redirect to the `set_password` page until it's actually set. So we create a new middleware:

```bash
php artisan make:middleware IsPasswordSetMiddleware
```

Like this. And then inside of that `IsPasswordSetMiddleware`, we check if the user is logged in:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class IsPasswordSetMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && auth()->user()->password === 'secret' && ! $request->is('set-password')) {
            return redirect()->route('set_password');
        }

        return $next($request);
    }
}
```

So if `auth()->check()`, but the password is `auth()->user()->password === 'secret'`, and there's no password being passed to the request—so not `$request->is('set-password')`—then we redirect: `return redirect()->route('set_password');`. Which means on all the pages, until the password is not `'secret'`, we will continuously redirect to "Set password".

Then we need to register that middleware in the kernel. `app/Http/Kernel.php`: we need to assign some kind of name, and we will assign that middleware to all the pages in `web` group. So on every page, it will be checking `IsPasswordSetMiddleware::class`.

Let's try it out! Let's refresh the home, and it won't redirect anywhere. But now let's change that password to `'secret'` directly in the database like this. And now if we launch home, we should be redirected to set password, which was successful, but it redirected too many times!

So probably we need to set another condition: so if `! $request->is('set-password')`—so the URL is not `set-password` like this—then we redirect back.

Refresh... yeah! We had set password, but if we go to tenants, we are redirected back again. And if we choose to go to home, then we're still redirected back until we set the password.

Let's do that! Set the password and save... and now we are in home! We access tenants or whatever menu item we want.

So now we officially have set our password as a tenant, and we are logged in as a verified user!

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

Hello guys! Today we will talk about inserting a lot of data into the database, usually for testing, or how to do it quicker to optimize that.

So this is a typical scenario on one of our demo projects. We worked on such a database table, `salaries`, and we had to seed that with 50,000 rows for testing. And this was the most straightforward scenario: so populate the array of 50,000 rows with some random data, and then for each of those rows, we do `Salary::create()` with Eloquent model, right?

```php
<?php

namespace Database\Seeders;

use App\Models\Salary;
use Illuminate\Database\Seeder;

class SalarySeeder extends Seeder
{
    public function run(): void
    {
        $salaries = [];

        for ($i = 0; $i < 50000; $i++) {
            $salaries[] = [
                'user_id' => rand(1, 100),
                'amount' => rand(1000, 5000),
            ];
        }

        foreach ($salaries as $salary) {
            Salary::create($salary);
        }
    }
}
```

And the result of that, if I do `php artisan migrate:fresh --seed`, is all of the other tables are seeded really quickly, and `salaries` takes longer. So 50,000 rows, let's see how much it gets. Okay, it has finished (I've cut down some of the video to save you time). So, it's 39 seconds, and remember, it's quite a small table with four fields or so.

So we need to do something to optimize that, right?

So first thing you can do is to change `create()` into `insert()`, because `Salary::create()`, if you look at Laravel Eloquent documentation, `create()` does a lot of things under the hood. So checks the `$fillable`, adds `created_at` and `updated_at` values, and a lot of logic with Eloquent. But if you do `insert()`, it doesn't check any of that.

So `Salary::insert()`, but then you need to manually add the timestamps, which is fine: so `created_at` add `now()->toDateTimeString()`, and `updated_at` add as well. These are default values anyway.

```php
<?php

namespace Database\Seeders;

use App\Models\Salary;
use Illuminate\Database\Seeder;

class SalarySeeder extends Seeder
{
    public function run(): void
    {
        $salaries = [];
        $now = now()->toDateTimeString();

        for ($i = 0; $i < 50000; $i++) {
            $salaries[] = [
                'user_id' => rand(1, 100),
                'amount' => rand(1000, 5000),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach ($salaries as $salary) {
            Salary::insert($salary);
        }
    }
}
```

Okay, and now let's rerun that. We do `php artisan migrate:fresh --seed`. I remind you, 39 seconds before, and now let's take a look at current result. Okay, done in 29 seconds! So you see, just from that, we cut like 20-30 percent of the time. So on big amounts of data, it's pretty significant.

But what would work even better is so-called chunking: so chunk the array into slices and then process them in batch in slices. Here's how it looks. I prepared the code already, so `array_chunk()` is a chunk function—it's PHP function, not Laravel—so we're just manipulating the arrays. So this is array of arrays, and then for each of those chunks, this is array, so this contains 5,000 rows (this is the parameter). And Eloquent method `insert()` can accept the array, and it will insert all of that data:

```php
<?php

namespace Database\Seeders;

use App\Models\Salary;
use Illuminate\Database\Seeder;

class SalarySeeder extends Seeder
{
    public function run(): void
    {
        $salaries = [];
        $now = now()->toDateTimeString();

        for ($i = 0; $i < 50000; $i++) {
            $salaries[] = [
                'user_id' => rand(1, 100),
                'amount' => rand(1000, 5000),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $chunks = array_chunk($salaries, 5000);

        foreach ($chunks as $chunk) {
            Salary::insert($chunk);
        }
    }
}
```

And let's try that, running the same `fresh --seed`: 2.56 seconds!

Let's check if it was successful. So yes, `salaries` 50,000 rows, nothing missing, everything is correct.

And you know why it happened so quickly? Because we change the logic of SQL query. So if we do `foreach` for every record, we have one SQL query for `INSERT` for each record. In this case, this one is one SQL query, so we're doing `insert` on array, and it transforms that into `INSERT INTO` the table and then the list of arrays, which makes it one SQL query for 5,000 rows. So in reality, instead of 50,000 SQL calls, we're doing 10 SQL calls, each of them is big, but overall it makes a huge difference in performance!

Now this parameter, you need to experiment with that, and you may run into some issues with too much data here, so you may need to make this size lower. So experiment with the chunking, but overall, I hope it helps you to seed the data faster!

And speaking of seeding data, I have another video for you if you want to continue learning how to seed the data, how to generate those seeds from existing database, and there is a package for that called `iSeed`. I've shot a separate video to demo how it works. In the corner, you should see the link to that video, and I hope to see you guys in other videos!

---

Hello, guys! This is Povilas from Laravel Daily, and in today's video, we will create a demo project with multi-tenancy in Laravel.

What is multi-tenancy? I have an example for you: we have an admin panel, a management system for hotels and bookings, and let's imagine we have two agents, John and Brian, or John and Sally, whatever. And each of them should manage their own hotels and their own bookings. So currently, we have two bookings by John and two hotels by John and two hotels by Brian. So what if inside of the organization John works with Hilton Hotels and Brian works with Radisson Hotels or vice versa, and same with bookings: so one would add booking and only the person who added the booking actually sees that, and the other agent doesn't see? So that is kind of a multi-tenancy, which means basically every user sees only their own entries and not others. You have examples like Laravel Forge or any, actually, any website with a huge domain, huge database, but you have only your own part, your own mini database with your stuff, and that is multi-tenancy.

So currently, I have a project generated. Actually, that's the first public project generated with QuickAdminPanel new version 2019. I will put that on GitHub so you can see the code generated, but it is not multi-tenant. So it's just a CRUD for hotels and CRUD for bookings, which is empty for now. That is my local machine, and now we will make it multi-tenant without QuickAdminPanel, with just coding, with observers.

So there are a few ways to do that multi-tenant thing, and I will show you the straightforward way with observers and Global Scopes in Eloquent, and then we will make it better, flexible with traits so we will reuse it for bookings. Let's begin!

So for now, hotels don't have any field for who created that hotel in the database. If we see the database, it looks like this. So first, what we need to do is `created_by_user_id`. We add that field and we do the migration:

```bash
php artisan make:migration add_created_by_user_id_to_hotels_table
```

Okay, we are in PhpStorm, and we need to add that field into our migration: so unsigned integer `created_by_user_id`, `nullable` because we do have records already. So in order for migration not to fail, we make them nullable now, but we will change that later. And then we add foreign key: so foreign on the same field references `id` on table `users`, which is default Laravel table on `users`.

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            $table->unsignedInteger('created_by_user_id')->nullable();
            $table->foreign('created_by_user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            $table->dropForeign(['created_by_user_id']);
            $table->dropColumn('created_by_user_id');
        });
    }
};
```

Okay, and then we need to add that field as a fillable in the model. So `Hotel`, our model, and `$fillable` we add `created_by_user_id`. And then let's create a relationship as well in Eloquent just in case, maybe we will need it in the future: so `belongsTo()` `User` class with a field `created_by_user_id`.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hotel extends Model
{
    protected $fillable = [
        'name',
        'created_by_user_id',
    ];

    public function created_by(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
```

Okay, and we launch the migration here, we do `php artisan migrate` successfully, and we should have new field `created_by_user_id`. Okay, that's step one!

Now we need to make that field automatically filled in with new hotel. So for that, we create an observer:

```bash
php artisan make:observer HotelObserver
```

That's one way of doing the multi-tenancy. I repeat, first is with observers, and then I will show you how to do that with traits more flexibly.

So we add an observer, it should generate the file `app/Observers/HotelObserver.php`, and we're interested in `creating` thing. So `creating`: `$hotel->created_by_user_id = auth()->id()`, and let's check if `auth()` actually exists just in case:

```php
<?php

namespace App\Observers;

use App\Models\Hotel;

class HotelObserver
{
    public function creating(Hotel $hotel): void
    {
        if (auth()->check()) {
            $hotel->created_by_user_id = auth()->id();
        }
    }
}
```

Next step is to register our observer in `AppServiceProvider`. I think the syntax is this from what I remember: `Hotel::observe(HotelObserver::class)`.

```php
<?php

namespace App\Providers;

use App\Models\Hotel;
use App\Observers\HotelObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Hotel::observe(HotelObserver::class);
    }
}
```

And now let's try it out in the web. We go to our hotels form, let's try form filler, just random stuff, submit, we have our hotel, and let's see if that actually is filled. Yep, we have `created_by_user_id` equals 2.

So now the first step is done: we are actually observing the new hotels and assigning the current user ID for the hotels.

Next step is to filter the data. And to filter by user, we return to the model `Hotel`, and we need to add `boot()` method: so `public static function boot()`. Every model has a `boot()` method. First, we need to call `parent::boot()`, and then we can do whatever. Next thing is `static::addGlobalScope()`, and we will add Global Scope with name `created_by_user_id` for example, and add function `Builder $builder` with `return $builder->where('created_by_user_id', auth()->id())`. Again, let's check that if `auth()->check()`, then we'll return it.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Hotel extends Model
{
    protected static function boot(): void
    {
        parent::boot();

        if (auth()->check()) {
            static::addGlobalScope('created_by_user_id', function (Builder $builder) {
                $builder->where('created_by_user_id', auth()->id());
            });
        }
    }
}
```

Okay, final thing here is this function should be static, I almost forgot. And now this should filter any query by hotels by user ID. So let's refresh our page with hotels list. So currently, we have five hotels, but only one of them is with our user. Let's refresh, and we should see only one, as you can see.

So now even if I try to launch `hotels/1` for example, I would get probably 404. Yep, 404! So I don't have access to any hotel which I haven't launched myself, haven't edited myself. But if I change that to `created_by_user_id` to like for example, this is my hotel, then I do access that, probably. Yep, it is working!

So in the list, there should be two entries now. So let's assign Radisson to user ID 2 and Hilton to user ID 3, which is different. So now we have filtered the entries, and the observer works.

Now what I wanted to show you later is make it more flexible. So now we need to add it to bookings. So booking should be also filterable by user. So if we do it the same way as hotels, we do `created_by_user_id`, then we do the observer, and then we do `boot()` method in the model—so three things, right? What if we add a trait that it would work for any amount of models? This is exactly what we will do.

So we will add a trait. Let's make a folder called `Traits`, and then let's add a trait like `MultiTenantable`:

```php
<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait MultiTenantable
{
    public static function bootMultiTenantable(): void
    {
        if (auth()->check()) {
            static::creating(function (Model $model) {
                $model->created_by_user_id = auth()->id();
            });

            static::addGlobalScope('created_by_user_id', function (Builder $builder) {
                $builder->where('created_by_user_id', auth()->id());
            });
        }
    }
}
```

And then we will make different models that we want multi-tenantable: so `trait MultiTenantable`, and then we add a method called `bootMultiTenantable()`. It will actually serve as kind of a constructor to that trait, if you will. And then instead of doing this, we will do the same thing in a trait: so actually, we will copy `static::addGlobalScope()`. So that's on query, `static::addGlobalScope()`, and let's make it more flexible: rename the scope name to be `created_by_user_id` for any model. And also we need to add `Builder` to the `use` section, or actually `use ($builder)`, I think this will be more elegant, use `Builder` and then `Builder` here. Okay, that should be good.

And then also we can add the same thing on `static::creating()` function: `static::creating(function ($model)`. This is a little different syntax than observer, but it will do the same thing: `$model->created_by_user_id = auth()->id()`. And let's wrap that all with `if (auth()->check())` to avoid misunderstandings. `if (auth()->check())` then we do both things. So we copied both things, this is from observer and this is from model `boot()` Global Scope, and let's delete them both from here. So we don't need `boot()` model anymore, and we don't need Global Scope in observer. So `AppServiceProvider`, we don't need that observer anymore because it will be served by trait, and those two are not needed.

What we need to do is to add `MultiTenantable` trait to our `Hotel` models: so `use MultiTenantable;` and then `use MultiTenantable;`. And probably we need to add namespace: `namespace App\Traits;`. List of hotels `Trait 'MultiTenantable' not found`, of course, because it should be `MultiTenantable` with `App\Traits`. Now it has namespace, let's launch that again. `Forward static call`, of course, it should be `public static`.

Next, and we have our three hotels, so it works! Let's try to add number four, and let's see if creating actually works. Creating works, we have four hotels out of six, I think, in the database. So total we have six, but only four of them are visible to us.

And now if we want to add multi-tenancy to bookings, all we need to do is, well, create the field `created_by_user_id`. Actually, let's do it again:

```bash
php artisan make:migration add_created_by_user_id_to_bookings_table
```

So that is again the migration created to `bookings` table. We will copy and paste the whole code here because it's the same:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('created_by_user_id')->nullable();
            $table->foreign('created_by_user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['created_by_user_id']);
            $table->dropColumn('created_by_user_id');
        });
    }
};
```

So `created_by_user_id`. Also in `Booking` model, we add that to our fillables: so `Booking` `$fillable`, `created_by_user_id` here, and also let's add `user` Eloquent relationship with `created_by_user_id` field.

```php
<?php

namespace App\Models;

use App\Traits\MultiTenantable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use MultiTenantable;

    protected $fillable = [
        'hotel_id',
        'start_time',
        'end_time',
        'created_by_user_id',
    ];

    public function created_by(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
```

And all we need to do now is in the `Booking` we should add that trait. So this model will be also multi-tenantable: `use MultiTenantable;` and here `use MultiTenantable;`.

And now let's try to add a booking, and let's see if it actually... oh, we need to launch migration, of course:

```bash
php artisan migrate
```

Okay, we add a field, and then let's add something: booking from time, from date, from today to Friday, we submit. Actually, notice the list of hotels: it gives four, it doesn't give six, so even in drop-down! So every query, every Eloquent query, every Builder query would actually launch that the same filter.

So we submit, and we have our first booking. But if we log in as other user—I have that in Firefox, let me open Firefox—bookings, that's another user, it should be empty. The list is empty because no data is available, because it's not my booking. My booking for a user is this one, and in the database, if we see `bookings` table, that is `created_by_user_id` equals 2.

So in this way, I will recap now: so we created a trait `MultiTenantable`, which does both things that we did before with observers, so we don't need observers anymore, so this should be deleted as well. And we have a trait, and if we want to make some CRUD, some model multi-tenantable, we'll just add it here and here, and that's it! So you can... of course, you need to add `created_by_user_id` to all those models.

I hope this video was helpful, and multi-tenancy is a much deeper subject, so I think I will create more videos on that, like how to create multi-tenant teams, maybe we'll review some packages of multi-tenancy. So see you in the next videos of YouTube channel, and please subscribe to be notified of the next videos!

---
