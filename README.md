# jdz/obfuscator

Server-side email obfuscation paired with the [jizy-obfuscator](https://github.com/joffreydemetz/jizy-obfuscator) JS client.

Emits indexed `<span id="obfuscated-N">` placeholders and ROT13-encoded HTML payloads; the JS client reveals the real markup in the DOM on page load.

## Installation

```bash
composer require jdz/obfuscator
```

## Requirements

- PHP 8.5 or higher (tested on 8.5 and 8.6); on PHP 8.2 to 8.4, use the 1.1 line (`^1.1`)
- twig/twig ^3.32.1 (the older releases have security advisories)

## Usage

Runnable samples live in `examples/` (`01-basic-usage.php`, `02-twig-integration.php`).

### PHP

```php
use JDZ\Obfuscator\Obfuscator;

$obfuscator = new Obfuscator();

echo $obfuscator->obfuscate('joe@example.com');
// <span id="obfuscated-0"></span>

echo $obfuscator->obfuscate('support@example.com', 'Write to support', ['class' => 'email']);
// <span id="obfuscated-1"></span>

echo $obfuscator->renderScript();
// <script>window.Obfuscator.decode(["...","..."]);</script>
```

### Twig

```php
use JDZ\Obfuscator\Extension\EmailObfuscatorTwigExtension;

$twig->addExtension(new EmailObfuscatorTwigExtension($obfuscator));
```

```twig
{{ 'joe@example.com'|obfuscate }}
{{ 'joe@example.com'|obfuscate({ class: 'email' }) }}
{{ obfuscate_email('joe@example.com', 'Write to Joe', { class: 'email' }) }}
{{ obfuscate_html('<strong>Hidden</strong>') }}

{# near </body> #}
{{ obfuscate_script() }}
```

## API

### `Obfuscator`

| Method | Returns |
|---|---|
| `obfuscate(string $email, ?string $label = null, array $attrs = [])` | placeholder `<span>` |
| `obfuscateHtml(string $html)` | placeholder `<span>` |
| `getPayloads(): string[]` | ROT13-encoded payloads, ordered by index |
| `renderScript(): string` | `<script>window.Obfuscator.decode([...])</script>` — empty when nothing registered |
| `reset(): void` | clears collected payloads |

The encoding itself is `JDZ\Obfuscator\Rot13::convert(string $s): string`.

#### The anchor

- `$label` is the link text, HTML-escaped; the address when `null`.
- `$attrs`: a value is HTML-escaped, `true` writes a bare attribute (`download`), `false` and `null` leave it out, `0` is a value, an array is left out. A given `href` is replaced by the `mailto:`. A key that is not an attribute name (letters, digits, `-`, `_`, `:`, `.`, not starting with a digit, `-` or `.`) is left out.
- The address goes after `mailto:` as is: `joe@example.com?subject=Hi` keeps its query (HTML-escaped, not URL-encoded).

#### One instance per page

Placeholder ids count from 0 per instance: two instances on one page both write `obfuscated-0`. Share one `Obfuscator` (and give the same one to the Twig extension), print `renderScript()` once after every placeholder, and call `reset()` only between pages.

#### Safety

- `obfuscateHtml()` / `obfuscate_html()` store the HTML as given: pass trusted HTML only.
- `renderScript()` writes `<` and `>` as `\u003C` / `\u003E`, so no payload can close the `<script>` element, and turns an invalid UTF-8 sequence into U+FFFD instead of dropping every payload. The JS receives the same strings.

### Twig extension

- Filter `obfuscate(attrs = {})`
- Function `obfuscate_email(email, label = null, attrs = {})`
- Function `obfuscate_html(html)`
- Function `obfuscate_script()`

All filter/function outputs are marked `is_safe: html`.

## Client-side

Install and load [jizy-obfuscator](https://www.npmjs.com/package/jizy-obfuscator). Placeholder ids (`#obfuscated-0`, `#obfuscated-1`, ...) match the order of the payloads array passed to `Obfuscator.decode`, which is exactly the order returned by `getPayloads()` here.

## Changelog and upgrade

See [CHANGELOG.md](CHANGELOG.md). Coming from 1.x: read [UPGRADE.md](UPGRADE.md).

## Testing

```bash
composer install
composer test
```

## License

MIT - see [LICENSE](LICENSE)
