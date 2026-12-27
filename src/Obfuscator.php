<?php

declare(strict_types=1);

namespace JDZ\Obfuscator;

/**
 * The server half of the jizy-obfuscator JS client.
 *
 * Each obfuscate*() call stores its HTML ROT13-encoded and returns an empty
 * `<span id="obfuscated-N">` placeholder; renderScript() hands every payload to
 * `window.Obfuscator.decode()`, which writes each fragment back into its
 * placeholder. Use one instance per page: N counts from 0 per instance.
 */
class Obfuscator
{
    /** @var string[] */
    protected array $payloads = [];

    /**
     * A `mailto:` anchor.
     *
     * The address goes after `mailto:` as is (HTML-escaped, not URL-encoded), so a
     * query such as `?subject=Hi` passes through.
     *
     * @param string|null  $label  the link text, escaped; the address when null
     * @param array<array-key, mixed>  $attrs  anchor attributes: a value is escaped, `true` writes
     *                                   a bare attribute, `false` and `null` leave it out, a given `href` is
     *                                   replaced by the mailto. A key that is not an attribute name (letters,
     *                                   digits, `-`, `_`, `:`, `.`, not starting with a digit, `-` or `.`)
     *                                   is left out, and so is a value that is not a scalar or a Stringable
     *                                   (1.1.0).
     * @return string the placeholder
     */
    public function obfuscate(string $email, ?string $label = null, array $attrs = []): string
    {
        $label ??= $email;

        $attrs['href'] = 'mailto:' . $email;

        $html = '<a' . $this->renderAttributes($attrs) . '>' . $this->escape($label) . '</a>';

        return $this->registerHtml($html);
    }

    /**
     * Any HTML fragment, stored as given: it is not escaped, so pass only trusted HTML.
     *
     * @return string the placeholder
     */
    public function obfuscateHtml(string $html): string
    {
        return $this->registerHtml($html);
    }

    /**
     * The payloads registered so far, ROT13-encoded, in placeholder order.
     *
     * @return string[]
     */
    public function getPayloads(): array
    {
        return $this->payloads;
    }

    /**
     * The `<script>` that decodes the payloads ('' when there is none); print it once,
     * after the jizy-obfuscator script and every placeholder.
     *
     * `<` and `>` are written `<` / `>` (1.1.0), so no payload can close the
     * script element; an invalid UTF-8 sequence becomes U+FFFD instead of emptying the
     * whole array. The JS receives the same strings.
     */
    public function renderScript(): string
    {
        if ([] === $this->payloads) {
            return '';
        }

        $json = \json_encode(
            $this->payloads,
            \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_HEX_TAG | \JSON_INVALID_UTF8_SUBSTITUTE,
        );

        return '<script>window.Obfuscator.decode(' . $json . ');</script>';
    }

    /**
     * Forget the payloads: the next placeholder is `obfuscated-0` again. Only between pages.
     */
    public function reset(): void
    {
        $this->payloads = [];
    }

    /**
     * Store a fragment ROT13-encoded and return its placeholder.
     */
    protected function registerHtml(string $html): string
    {
        $index = \count($this->payloads);
        $this->payloads[] = Rot13::convert($html);

        return '<span id="obfuscated-' . $index . '"></span>';
    }

    /**
     * @param array<array-key, mixed>  $attrs
     */
    protected function renderAttributes(array $attrs): string
    {
        $out = '';
        foreach ($attrs as $key => $value) {
            if (false === $value || null === $value) {
                continue;
            }
            if (!\is_string($key) || 1 !== \preg_match('/^[A-Za-z_:][-A-Za-z0-9_:.]*$/D', $key)) {
                continue;
            }
            if (true === $value) {
                $out .= ' ' . $key;
                continue;
            }
            if (!\is_scalar($value) && !$value instanceof \Stringable) {
                continue;
            }
            $out .= ' ' . $key . '="' . $this->escape((string) $value) . '"';
        }
        return $out;
    }

    /**
     * HTML-escape a value (quotes included, UTF-8).
     */
    protected function escape(string $s): string
    {
        return \htmlspecialchars($s, \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
    }
}
