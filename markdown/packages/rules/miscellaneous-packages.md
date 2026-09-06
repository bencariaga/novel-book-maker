# Code Styling with Laravel Pint – PHP-CS-Fixer for Laravel Projects

Hello, guys! Today, I want to talk about PHP and Laravel code styling, specifically with a new tool called Laravel Pint, recently released by Laravel team member Nuno Maduro. In this video, I will quickly review Laravel Pint, show you how it works, and explain what code styling is in general.

And before you ask, yes, it's "Laravel Pint" (pronounced "pinned") and not a "pint" of beer—although the logo says differently! But the author himself, Nuno Maduro, explains that it's "PHP plus Lint", so "Pint" (pinned)—the same way Pest is "PHP plus test". He didn't even know the word "pint" in the English language before naming this tool, but you can call it "pint" if you wish. Officially, it's "pinned".

So, it helps with code styling for Laravel and PHP, and it is built on top of another awesome tool called PHP-CS-Fixer, which has been used for years by PHP developers. Laravel Pint adds another layer to make the UI and look-and-feel more "Laravel-ish", and just generally for easy installation into Laravel projects.

So, what does it do? It formats your code under certain rules, and that's the essence of code styling: it's a set of rules. The most popular standard in PHP currently is called PSR-12, but there are other code styles, and Laravel Pint uses a preset just called `laravel`. Those rules in general in code styling are about small things like braces on this line or that line, spaces between characters, spaces between lines, naming things, and stuff like that.

So, let me demonstrate it first on a totally fresh Laravel project. I've just installed a new Laravel project, and now we do:

```bash
composer require laravel/pint --dev
```

At the time of shooting this video, the version is `0.2.3`. Maybe if you're watching in the future, there may be significant changes (maybe version `1.0` officially). So we install it, and then all we need to do to run the check on all our Laravel files is to run the command. Let's open the documentation: `./vendor/bin/pint -v` to see the actual changes, but first we will run with `--test` so it would not actually change and format the files, but it would just show us in the terminal:

```bash
./vendor/bin/pint --test -v
```

Let's copy that, paste it, and let me see what happens. It checks quite a lot of files and shows four style issues: `no_unused_imports` in those files. If you want to make it even more clear, you can use another flag called `-v` for showing the actual errors.

So, what Laravel Pint is telling us is that, according to the standard, there should not be unused imports. For example, in the `User` model, there is `Illuminate\Contracts\Auth\MustVerifyEmail` on top, but it's never actually used:

```php
<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
}
```

That's another thing of code styling, and the same styling error is in other files. That is not necessarily wrong in this case for the framework; for Laravel, it does make sense to have those imported so people would have to only enable that in the actual class itself. So, if you want to enable email verification, for example, you don't need to add `use` on top—you just add `MustVerifyEmail` inside of the class as an `implements` interface or `use` trait. This styling issue is totally not a big deal and you can leave it without fixing.

But if you do want to fix that, let's open the `User` model—this is the line that Laravel Pint suggests to fix—and let's run `pint` again, this time without `--test`:

```bash
./vendor/bin/pint
```

It's roughly the same result, but the difference is that it actually edited the file:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
}
```

The idea is that you would run Laravel Pint, PHP-CS-Fixer, or another tool you prefer for code styling, and automatically fix your code issues with styling before you commit that code somewhere to the repository on GitHub.

In general, code styling helps from two sides, in my opinion:

1. **Code Readability:** It helps code readability so other developers would understand it clearly.
2. **Team Consistency:** Working in a team, it helps team members to avoid different styling. They agree that "we all use, for example, PSR-12" or "we all use Laravel Pint with the `laravel` preset", and then everyone writes the code in the same style. There are no misformattings between each other, or everyone uses the same tool as Laravel Pint and automates that so you don't have to even do anything. You can use Laravel Pint, for example, as a part of GitHub Actions—like automatically running tests on pull requests or on commit.

If we take a look at another, more complicated (much more complicated) Laravel project—I wouldn't even name the project because the goal is not to show that the code is styled wrong; it could be any of your projects, including my own projects—the idea is to test something more complicated.

If we run `pint` on a bigger project, as you can see, there are a lot of files. There are, for example, the same `no_unused_imports` rule, but then `trailing_comma_in_multiline`: Pint suggests the comma here at the end, although it's only one array element. Then `visibility_required`: for example, there should be `public function` instead of just `function`. Small things like that! But there are around like 100 rules or so checking things here and there:

* Braces on a new line.
* List syntax could be shortened (`[]` instead of `array()`).
* In the case of migrations, the order of imports could be different.
* `concat_space` should be `.` without space.
* `class_attributes_separation`: there should be a new line between the properties and methods, and stuff like that.

And you can easily configure Pint to disable or enable certain rules, or use a different preset. A preset is just a set of rules. By default, it uses a preset called `laravel`, which is, in fact, if we go to `resources/presets/laravel.php`, the naming of the rules are here. As I said, it's built on top of PHP-CS-Fixer, so it uses the names from there, and you can enable or disable some rules. In fact, it's more than 100—it's 170 rules!

For example, you can change to a different preset. Let's do exactly that in our default Laravel project. Let's create a `pint.json` file:

```json
{
    "preset": "psr12"
}
```

We copy `preset`: `"laravel"` and change that to another preset supported by Pint, which is `"psr12"`. Let's rerun `pint` with PSR-12. Okay, now it finds more things! For example, class definition for anonymous migrations should be with braces and also on the same line, so it flags migrations:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }
};
```

That's the thing about code styling: you just need to choose whichever you want. There's no right or wrong here; you just need to be consistent within your code and the code of your teammates.

If we scroll up, another thing, for example, that Pint flags with PSR-12 is `single_trait_insert_per_statement`. Laravel officially generates this code:

```php
use HasFactory, Notifiable;
```

This is fine according to Laravel code styling, but it's not fine if you use the PSR-12 standard, where it should be split into separate statements:

```php
use HasFactory;
use Notifiable;
```

You can read more about configuration, of course, in the official Laravel Pint README. You can, for example, enable or disable rules with JSON, or exclude folders or specific files:

```json
{
    "preset": "laravel",
    "rules": {
        "simplified_null_return": true,
        "braces": false,
        "new_with_braces": {
            "anonymous_class": false,
            "named_class": false
        }
    },
    "exclude": [
        "my-specific-folder"
    ]
}
```

Or, of course, you can read more in the official PHP-CS-Fixer GitHub repository or their documentation to see what is under the hood and how to customize that one. And, of course, you can use PHP-CS-Fixer without Laravel Pint, for example, for PHP non-Laravel projects.

If you want to find out first about more new tools coming up in the Laravel community, subscribe to the channel because I'm shooting daily videos, including new tools and news in the Laravel framework!

That's it for this time, and see you guys in other videos!

---
