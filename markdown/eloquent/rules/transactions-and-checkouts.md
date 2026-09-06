# Transactions and Checkouts

Hello guys, today I'm answering another YouTube comment which I received quite a long time ago, a month ago, and I finally have the time to create that mini project about cart and checkout, and doing a lot of actions in the controller which are related to each other, like order products, calculating quantities, showing errors, and all of that.

And for that, I will use my own demo project from Livewire Kit, but this demo is not about Livewire, so Livewire is just for managing the dynamic part. So, for example, you can add to cart, you can change the quantities, and then at the end you can click checkout. And checkout will calculate the cart from the database and will perform a lot of actions.

And here we have a method of checkout, and here I've made a comment what we will accomplish. So this lesson is not about Livewire, it's about those things done in a step-by-step way with database transactions and error management.

So step-by-step, first, the situation before the checkout: so by clicking these buttons and quantities in the database, we have this one, so `product_id` and `quantity` and `user_id`. I'm logged in with `user_id` 1 currently. And by clicking checkout, we need to take the cart, process that, and then empty the cart.

And this checkout method could be a controller, so Laravel controller, like `store()` of order, something like that, but in this case I continued with Livewire method, but again, this lesson is not about Livewire, it could be a Laravel controller with request.

So what we need to do: check the product quantities. In the `products` table, there is a field called `quantity_left`, so we need to calculate the cart quantity and compare that with `quantity_left`. And if there is at least one quantity that is not enough, we need to throw an error before even creating the order, so some kind of validation, but instead of doing just validator of Laravel, we will do manual validation with error management.

So `$cart` would be `Cart::where('user_id', auth()->id())->get()`. Then we do `foreach` of the `$cart` as `$cartProduct`, for example, and we query the database for the actual product, so `$product = Product::find($cartProduct->product_id)`. And then if we have the product, and if `$product->quantity_left` is bigger or equals to `$cartProduct->quantity`, then it's okay, right?

But in fact, we need to do the opposite: so if there is no product, or if the product `$quantity_left` is less than `quantity`, then we should throw an error. In this case, we're using Livewire, just the variable of `$checkoutMessage` which will appear, and let's do exactly that: `$this->checkoutMessage = 'Error: Product not found in stock'`, something like that.

```php
<?php

namespace App\Livewire;

use App\Models\Cart;
use App\Models\Product;
use Livewire\Component;

class Checkout extends Component
{
    public string $checkoutMessage = '';

    public function checkout(): void
    {
        $cart = Cart::where('user_id', auth()->id())->get();

        foreach ($cart as $cartProduct) {
            $product = Product::find($cartProduct->product_id);

            if (! $product || $product->quantity_left < $cartProduct->quantity) {
                $this->checkoutMessage = 'Error: Product not found in stock';

                return;
            }
        }
    }
}
```

And let's try to simulate that. So, for example, let's change `quantity_left` of Barbie to 1, and in the carts we have that Barbie with quantity 1, or let's increase that to quantity 2, and let's click checkout and see what happens. Checkout, and "Error: Product not found in stock". But if we change the product's quantity back to 10, if we refresh the page and click the checkout, nothing happens, no error, and we will get to the actual success message.

But for now, the first validation is clear, the `$checkoutMessage`. What we can improve here: actually two things. First, we need to show which product is not found, so what is the problem. So product, and then we do `$cartProduct->product->name`—sorry, it doesn't fit, actually let's close the sidebar—so `$cartProduct->product->name`. And then we need to load with product, and this is a relationship, and in `Cart` model we have `product()` with `belongsTo()`.

So "Product not found in stock". Let's simulate that situation again, and if we refresh the page, we click checkout, and now "Product Barbie not found in stock". So that's one improvement.

And another thing I would like to improve is the amount of queries. So for each of the product, we make the query to the database, this is not ideal. Let's make one query to the database to get all the products with quantities: so `$products = Product::select(...)` only the fields that we need, so `select('id', 'quantity_left')` `get()`, and we can even filter only those products that are in cart, so `whereIn('id', ...)` equals, and what is the array of cart products? `$cart->pluck('product_id')`.

Actually, let's try it out, I'm not sure if it would work, let's edit that a bit. So now we have all products with `get()`, but we don't need `get()`, we need actually `pluck()`, `pluck('quantity_left', 'id')`, and let's `dd()` those products so you will show the result.

```php
<?php

$cart = Cart::where('user_id', auth()->id())->get();

$products = Product::whereIn('id', $cart->pluck('product_id'))
    ->pluck('quantity_left', 'id');

dd($products);
```

So refresh the page, checkout, and what is the value? I will zoom it in, so items `id` and quantity: 1, 2, and 4, only those that are in cart. So 1, 2, and 4 in the cart, we don't have product ID with `id` 3, so that is the correct result.

And we can compare now, so we don't need to have `Product::find()` here. Instead of `$product` here, we have `if (! isset($products[$cartProduct->product_id]))` from here, so if it doesn't exist, or in fact `if (! isset(...))` I think is the correct thing for the arrays, or `if ($products[$cartProduct->product_id] < $cartProduct->quantity)` like this. Instead of `$product`, we have `$products` with that index, so like this. And instead of having a lot of queries for each of the cart item, we have one query to the database—well, in fact two, to get the cart and to get all the products.

```php
<?php

namespace App\Livewire;

use App\Models\Cart;
use App\Models\Product;
use Livewire\Component;

class Checkout extends Component
{
    public string $checkoutMessage = '';

    public function checkout(): void
    {
        $cart = Cart::with('product')->where('user_id', auth()->id())->get();

        $products = Product::whereIn('id', $cart->pluck('product_id'))
            ->pluck('quantity_left', 'id');

        foreach ($cart as $cartProduct) {
            if (! isset($products[$cartProduct->product_id]) || $products[$cartProduct->product_id] < $cartProduct->quantity) {
                $this->checkoutMessage = "Product {$cartProduct->product->name} not found in stock";

                return;
            }
        }
    }
}
```

Let's try it out. If we refresh the page, checkout, "`quantity_left` of non-object"—oh, of course, we need to remove that, we don't have `quantity_left`, it's the value itself. So refresh again, checkout, "Product Barbie not found in stock". But if we change the quantity again back to 10, I think no error will appear. Refresh the page, no error, good.

So we improved the code that we have actually written just now. And this is, by the way, my philosophy of creating products: it depends, of course, on the budget, on your team, on a lot of things, but usually what I tend to do is first write the code that works, and then iteration number two, think how to improve it. So when you have something working, that will be the first milestone which will force you to think how to improve it. If you have no code, there's nothing to improve. And if you think in theory how it should be written in a better way, you will likely be stuck. But first write something, and then improve—that's my overall philosophy as a side note.

So we're finishing the check the product quantities, so that's kind of a validation. Then if it's all good, we create the order. And for the order, we have an `Order` model, `Order::create()`. And what are the fields? Let me show you in the `Order` model: there's `user_id` and `total_price`. For now, `total_price` will be zero, and we will recalculate it with a transaction. So `user_id` will be `auth()->id()`, and that's it for now. We don't have `total_price`, it will be zero. Now we have order, good.

Next, assign products to the order. So for each of the same cart, we can even copy `foreach` of the cart, `order->products()`. There's a `belongsToMany()` relationship `attach()`. In the order—not sure if you've seen that—`products()` `belongsToMany()`, and with pivot table, a few more fields: `quantity` and `price`. So product `attach()`, which is `$cartProduct->product_id`, and then array of pivot variables: `quantity` equals `$cartProduct->quantity` (different variable name), and then the price would be `'price' => $cartProduct->product->price`, like this.

```php
<?php

$order = Order::create([
    'user_id' => auth()->id(),
    'total_price' => 0,
]);

foreach ($cart as $cartProduct) {
    $order->products()->attach($cartProduct->product_id, [
        'quantity' => $cartProduct->quantity,
        'price' => $cartProduct->product->price,
    ]);
}
```

And let's see if it's successful. Let's try to place our order again. We refresh, and we checkout. "`total_price` doesn't have a default value"—okay, so let's assign `total_price` to 0. I thought I did it in the migrations, but apparently I didn't. `total_price` is 0 by default. Checkout. "`create()` is the array and given"—oh, of course it's not `create()`, it's `attach()`, sorry, `belongsToMany()`. I will intentionally not edit this out because you will see that I'm a human too, and I make errors, and I make some nonsense mistakes because I don't remember the method name in this case. Okay, checkout now, no error, and let's go to the database and we will immediately see the problem. `orders`: there are two orders, but for `order_product`, there are values only for the order ID 2.

So the first error left the order which doesn't have products, and that's why we need database transactions. So database transactions are for the cases that you need like five different queries executed at once, and if any of those fail, the whole transaction will be rolled back. So in this case, an ideal scenario, that order should have been deleted because `order_product` failed. So we will simulate that in a minute and we'll enter the code for the transactions.

But for now, let's continue what is left to do. Assign products to the order, this is correct. Then decrease quantities of the products, and we can actually do that within the same loop. So for each of the cart, we can do `Product::find()` by `$cartProduct->product_id`, and then there's a method, Eloquent method `decrement()`. There's `increment()` and `decrement()`. I'm not sure if it would work in this case, but let's try it out: `$cartProduct->quantity`. So decrement by quantity. Again, let's try it out. Refresh the page, do the checkout. "Column not found"—oh, of course, decrement which field? Again, I will not edit it out, probably some hard morning for me to shoot that video because I'm doing quite a lot of silly mistakes. So decrement the `quantity_left` by the amount of quantity.

```php
<?php

foreach ($cart as $cartProduct) {
    $order->products()->attach($cartProduct->product_id, [
        'quantity' => $cartProduct->quantity,
        'price' => $cartProduct->product->price,
    ]);

    Product::find($cartProduct->product_id)->decrement('quantity_left', $cartProduct->quantity);
}
```

Again, let's refresh, checkout, no error now. And let's see the `quantity_left` for our products here, refresh, it is decreased as it should be, so good. We are doing that in the same loop, and this is done.

Then empty the cart, so `Cart::where('user_id', auth()->id())->delete()`, like this. So that's another thing. And then show success message, which is the same: `$this->checkoutMessage = 'Success'`, and let's try the full thing out. Refresh again, we do the checkout, success, and as you can see, the cart is automatically emptied. This is Livewire thing to re-render that part, and let's see the orders: this is the order, the carts should be empty.

And what we've forgotten to do is to calculate the total price, so we should do that here: so `$order->increment('total_price', $cartProduct->quantity * $cartProduct->product->price)` like this.

```php
<?php

$order->increment('total_price', $cartProduct->quantity * $cartProduct->product->price);
```

And let's try it out again. Refresh the page, add something to cart, add something else to cart, checkout, success! And let's see if the order has total price, it does have the total price. It is in cents, so it's not a decimal, it's an integer, but this is probably the final thing that we should have done in that `foreach` case in that checkout method.

And now let me introduce transactions. For that, we open the official documentation of Laravel, and in the section of database transactions, in fact all we need to do to wrap up some sentences in a transaction is use facades `DB`. So on top of our Livewire component, or it could be controller again, we use `DB`, and then wrap everything here in `DB::transaction()`. Or in fact we don't need to wrap this one because it's a validation, but from here we do `DB::transaction(function () ...)` and then inside we do all of that stuff of checkout success message like this. Or in fact we do need to wrap up the cart, or we will add the cart as a variable: so `function () use ($cart)`. Because that `$cart` variable is outside of this callback function. What else we need to pass? I think nothing else, okay.

And let's make an error. Let's make some kind of a typo, for example, let's change the name of the variable and it will fail. So the order should have been created, but the product will fail, and it should be all rolled back. But we don't need to care about that, it will be rolled back automatically. Let's try it out. Refresh the page, add something to cart, checkout. It will be an error, "Unknown column `quantity_t`". But let's take a look at the database: is there an order placed? Refresh, there's no order record! So it was successfully rolled back, exactly what we expected.

But that's not all. We need to take care about one more thing: to gracefully handle the exception if anything happens in the database, like `QueryException`, for example, we need to add `try`-`catch` and show the error to the user instead of having this. Or in case of `APP_DEBUG=true`, for example, on `.env` file, if it's `APP_DEBUG=false` actually on production, they won't see that error. Let's see what will they see in case of that 500 server error, which is nothing useful, right?

So we need to wrap that `DB::transaction()` into `try`-`catch`. So `try`, then `catch` any `Exception` basically with `$this->checkoutMessage`. You can do just generally "Error happened", or you can include, if you're brave enough, you can include the message `$e->getMessage()`.

```php
<?php

namespace App\Livewire;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Checkout extends Component
{
    public string $checkoutMessage = '';

    public function checkout(): void
    {
        $cart = Cart::with('product')->where('user_id', auth()->id())->get();

        $products = Product::whereIn('id', $cart->pluck('product_id'))
            ->pluck('quantity_left', 'id');

        foreach ($cart as $cartProduct) {
            if (! isset($products[$cartProduct->product_id]) || $products[$cartProduct->product_id] < $cartProduct->quantity) {
                $this->checkoutMessage = "Product {$cartProduct->product->name} not found in stock";

                return;
            }
        }

        try {
            DB::transaction(function () use ($cart) {
                $order = Order::create([
                    'user_id' => auth()->id(),
                    'total_price' => 0,
                ]);

                foreach ($cart as $cartProduct) {
                    $order->products()->attach($cartProduct->product_id, [
                        'quantity' => $cartProduct->quantity,
                        'price' => $cartProduct->product->price,
                    ]);

                    Product::find($cartProduct->product_id)->decrement('quantity_left', $cartProduct->quantity);

                    $order->increment('total_price', $cartProduct->quantity * $cartProduct->product->price);
                }

                Cart::where('user_id', auth()->id())->delete();
            });

            $this->checkoutMessage = 'Success';
        } catch (\Exception $e) {
            $this->checkoutMessage = 'Error happened, try again or contact us';
        }
    }
}
```

And let's try it out now. So refresh, checkout, and "Error happened". Of course, you shouldn't show that SQL state and exactly SQL query, so probably you should do something like "Error happened, try again" just generally, or "happened try again or contact us", something like that.

So let's try it for final one more time: "Error happened, try again or contact us". So this is what can be achieved with database transaction: so if any of those fail, then everything will be rolled back, and with `try`-`catch` on top, we take care of the successful gracefully shown error message.

If you want more tips on Laravel and general related stuff, subscribe to the channel, and you can support my daily mission financially by checking out one of the three products that you can see on the screen. One of them is Livewire Kit, which has that component of checkout price calculator, which was the foundation of this demo project. Or you can check out other components also out of those three products: we have QuickAdminPanel generator and 20 courses on my Teachable account. And see you guys in other videos!

---
