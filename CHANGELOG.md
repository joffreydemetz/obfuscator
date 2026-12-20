# Changelog

## 1.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- `renderScript()` writes `<` and `>` as `<` / `>`: a fragment given to `obfuscateHtml()` holding `</fpevcg>` (ROT13 for `</script>`) or `<!--` could end the script element. The JS receives the same strings.
- `renderScript()` turns an invalid UTF-8 sequence into U+FFFD. `json_encode()` failed and the script called `decode()` with nothing: every placeholder of the page stayed empty.
- `obfuscate()` leaves out an attribute whose key is not an attribute name (`x onclick=…`, a numeric key); only values were escaped. A value that is not a scalar or a Stringable (an array) is left out too: it was written `Array`, with a warning.
- `EmailObfuscatorTwigExtension::getName()` is deprecated (a Twig 1 leftover; removed in 2.0.0).
- twig/twig `^3.31.1`, the fixed release of the 2026-12 advisories.
- Docblocks on every class and method. README: the anchor rules (escaping, bare and skipped attributes, the replaced `href`, the mailto query), one instance per page, trusted HTML only.
- Tests for the anchor attributes; PHPUnit fails on a deprecation.

## 1.0.0 — 2026-04-20

- First release: `Obfuscator` (ROT13 payloads, `<span id="obfuscated-N">` placeholders, the decode script) and the Twig extension.
