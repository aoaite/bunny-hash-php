# BunnyHash for PHP

BunnyHash turns a number, such as an order's id, into a short code that people
can read, say and type, and turns the code back into the number.

Two people compare an order on the phone. "4385943, do you have that?" The
other one is looking at 4385843, hears almost the same number, and says yes.
With BunnyHash the two orders have codes that look nothing alike:

| Order | Code |
|---|---|
| 4385943 | `93RGHW` |
| 4385843 | `855VXR` |

The same helps in a web address: `/orders/93RGHW` doesn't show at a glance how
many orders there are or which one comes next, as `/orders/4385943` does.

What makes it handy in an application:

- **Nothing to store.** The code is worked out from the number, and the number
  from the code. You need no extra column and no table of codes.
- **No two numbers share a code.** Random codes clash sooner or later; these
  can't.
- **Always the same length,** which you choose.

Despite its name it is not a hash like SHA-256, which nobody can turn back: here
turning it back is the point. **It is not a protection either.** Read
[what it does not do](#what-it-does-not-do) before you rely on a code being
hard to guess.

BunnyHash was devised by Cedric Riechers, who
[wrote it in Java](https://github.com/MrDroetsch/BunnyHash). This is the version
for PHP.

## Install

You need PHP 8.4 or later with the `bcmath` extension.

```bash
composer require aoaite/bunny-hash-php
```

This also installs [Base Encoders](https://github.com/aoaite/base-encoders-php),
the package BunnyHash writes its codes with.

## Use

```php
use Aoaite\BaseEncoders\Encoders\Base28UnambiguousEncoder;
use Aoaite\BunnyHash\BunnyHash;

$bunny = new BunnyHash('318211273', new Base28UnambiguousEncoder(6), '97351842');

$bunny->hash(4385943);     // '93RGHW'
$bunny->reverse('93RGHW'); // '4385943'
```

The two numbers are your application's own. The first is the **multiplier**,
the second the **offset**; [choose your own](#choose-your-numbers) rather than
these. They are strings because they may be larger than PHP's integers, and
`reverse()` returns a string for the same reason. Give `hash()` an integer or a
string of digits, never a float: PHP itself cuts `5.5` to 5 before BunnyHash sees
it, with no more than a deprecation notice, and you get the code of 5.

The encoder decides what a code looks like and how long it is. This one uses
letters and digits without look-alikes such as `0` and `O`, and reads small
letters as well. Others write emoji or the words used on the radio; the
[README of Base Encoders](https://github.com/aoaite/base-encoders-php#the-encoders)
lists them.

To show a code one symbol at a time, or to spell it out:

```php
foreach ($bunny->hashToSymbols(4385943) as $symbol) {
    echo $symbol->getName(), ' ';
}

// Nine Three Romeo Golf Hotel Whiskey
```

## Choose your numbers

Do this once, before the first code is given out:

```php
$encoder = new Base28UnambiguousEncoder(6);
$capacity = (int) $encoder->getCapacity(); // 481890304

do {
    $multiplier = random_int(intdiv($capacity, 10), intdiv($capacity, 10) * 9);
} while ($multiplier % 2 === 0 || $multiplier % 7 === 0);

$offset = random_int(0, $capacity - 1);

echo $multiplier, ' ', $offset;
```

**Then keep them with your settings, and never change them.** The multiplier,
the offset, the encoder and its length make the code together. Change one, and
every code already given out leads to another number, or to none.

What to know about each:

- **The length** decides how many numbers fit. The capacity is that number of
  numbers: six symbols of `Base28UnambiguousEncoder` hold the numbers from 0 to
  481,890,303. Leave room, as you can't make the codes longer later.
- **The multiplier** must have no divisor in common with the capacity, or two
  numbers would get the same code. `BunnyHash` checks that and refuses it. For
  the encoders of Base Encoders it means:

  | Encoder | The multiplier can't be divided by |
  |---|---|
  | `Base25NoVowelsEncoder` | 5 |
  | `Base26AlphaEncoder` | 2, 13 |
  | `Base28UnambiguousEncoder` | 2, 7 |
  | `Base31UnambiguousEncoder` | 31 |
  | `Base64UrlEncoder` | 2, 31 |
  | `Base64EmojiEncoder` | 2 |
  | `NatoPhoneticEncoder` | 2, 3 |

  It should also lie well inside the capacity, near neither end, as in the
  example above. This is not checked. With a multiplier near 0 or near the
  capacity, neighbouring numbers get codes that begin alike, and with `'1'` the
  codes simply count up.
- **The offset** moves every code by the same amount, and must be below the
  capacity. Without one it is `'0'`, and the number 0 becomes `222222`. With
  `null` it is half the capacity. An empty string is refused, so that a setting
  you forgot is noticed before the first code is given out.

The example uses PHP's integers, which is enough for up to 13 symbols of
`Base28UnambiguousEncoder`.

## In a Laravel application

Keep the two numbers in a config file, `config/codes.php`:

```php
return [
    'multiplier' => env('CODES_MULTIPLIER'),
    'offset' => env('CODES_OFFSET'),
];
```

Register one `BunnyHash` in a service provider's `register()`:

```php
$this->app->singleton(BunnyHash::class, fn () => new BunnyHash(
    (string) config('codes.multiplier'),
    new Base28UnambiguousEncoder(6),
    (string) config('codes.offset'),
));
```

And use it in a route:

```php
use Aoaite\BunnyHash\BunnyHash;
use Aoaite\BunnyHash\Exceptions\InvalidHashException;

Route::get('/orders/{code}', function (string $code, BunnyHash $bunny) {
    try {
        $id = $bunny->reverse($code);
    } catch (InvalidHashException) {
        abort(404);
    }

    $order = Order::findOrFail($id);

    Gate::authorize('view', $order);

    return view('orders.show', ['order' => $order]);
});
```

`findOrFail()` is needed even though the code was read: a code can be well
formed and belong to no order. So is the check of who may see it.

## What is refused

| Thrown | When |
|---|---|
| `InvalidHashException` | `reverse()` gets a code of the wrong length or with a character outside the alphabet |
| `ArithmeticError` | `hash()` gets a number that is negative or not below the capacity, or a string that is not a whole number, such as `'5.5'`; or the multiplier or the offset can't be used |

`ArithmeticError` is one of PHP's own errors, and `InvalidHashException` extends
it. Neither is an `Exception`, so `catch (Exception)` doesn't catch them.

## What it does not do

- **It does not keep anything secret.** Whoever has the codes of two numbers in
  a row, say from two orders placed one right after the other, can work out the
  code of the next number, and of every one after it, and so go through all your
  orders. They can also tell how many numbers lie between any two codes. A code
  must never be the only thing that protects a page: check who is asking, as you
  would with the plain number.
- **It does not notice typing mistakes.** There is no check digit. `93RGHY`
  instead of `93RGHW` is the valid code of 162367369. In practice such a number
  mostly belongs to no record, as long as far fewer numbers are in use than fit.
- **It does not promise that every two codes differ from the first symbol on.**
  Neighbouring numbers do with a good multiplier, but some pairs of numbers
  still begin alike.

## How it works

The number is multiplied by the multiplier, the offset is added, and what goes
beyond the capacity starts again from 0, like the hand of a clock:

```
code = (number × multiplier + offset) mod capacity
```

As the multiplier has no divisor in common with the capacity, each number lands
on a place of its own, and there is exactly one way back. The encoder then
writes the result in its alphabet.

## Coming from 1.0

Codes made with 1.0 stay the same. `reverse()` now refuses what 1.0 misread: a
small letter given to `Base26AlphaEncoder`, for example, led to a wrong number
and is now an `InvalidHashException`. Strings that are not whole numbers, such as
`'5.5'`, and an empty offset are refused as well. The [changelog](CHANGELOG.md)
lists every change.

## Licence

[MIT](LICENSE)
