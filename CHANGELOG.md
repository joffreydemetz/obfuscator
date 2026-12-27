# Changelog

## 2.0.0 — 2026-12-27

PHP >= 8.5, tested on 8.5 and 8.6. The placeholders, the payloads and the script are the same, byte for byte. The
1.1 line stays open for fixes on PHP 8.2 to 8.4. How to move: [UPGRADE.md](UPGRADE.md).

- Removed: `EmailObfuscatorTwigExtension::getName()`, which Twig 3 never called.
- twig/twig `^3.32.1`: the older releases have security advisories.
- README: how `renderScript()` writes `<` and `>` (`\u003C`, `\u003E`; the escapes were missing from the text).
- PHPUnit 13.

## 1.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- `renderScript()` writes `<` and `>` as `\u003C` / `\u003E`: a fragment given to `obfuscateHtml()` holding `</fpevcg>` (ROT13 for `</script>`) or `<!--` could end the script element. The JS receives the same strings.
- `renderScript()` turns an invalid UTF-8 sequence into U+FFFD. `json_encode()` failed and the script called `decode()` with nothing: every placeholder of the page stayed empty.
- `obfuscate()` leaves out an attribute whose key is not an attribute name (`x onclick=…`, a numeric key); only values were escaped. A value that is not a scalar or a Stringable (an array) is left out too: it was written `Array`, with a warning.
- `EmailObfuscatorTwigExtension::getName()` is deprecated (a Twig 1 leftover; removed in 2.0.0).
- twig/twig `^3.31.1`, the fixed release of the 2026-12 advisories.
- Docblocks on every class and method. README: the anchor rules (escaping, bare and skipped attributes, the replaced `href`, the mailto query), one instance per page, trusted HTML only.
- Tests for the anchor attributes; PHPUnit fails on a deprecation.

## 1.0.0 — 2026-04-20

- First release: `Obfuscator` (ROT13 payloads, `<span id="obfuscated-N">` placeholders, the decode script) and the Twig extension.
