<?php

declare(strict_types=1);

namespace JDZ\Obfuscator\Tests;

use JDZ\Obfuscator\Obfuscator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ObfuscatorTest extends TestCase
{
    public function testFirstCallReturnsIndexZeroPlaceholder(): void
    {
        $o = new Obfuscator();
        $this->assertSame('<span id="obfuscated-0"></span>', $o->obfuscate('joe@example.com'));
    }

    public function testIndexIncrementsAcrossCalls(): void
    {
        $o = new Obfuscator();
        $o->obfuscate('a@example.com');
        $o->obfuscate('b@example.com');
        $this->assertSame('<span id="obfuscated-2"></span>', $o->obfuscate('c@example.com'));
    }

    public function testGetPayloadsPreservesOrderAndEncodesMailtoAnchor(): void
    {
        $o = new Obfuscator();
        $o->obfuscate('joe@example.com');
        $o->obfuscate('support@example.com');

        $payloads = $o->getPayloads();
        $this->assertCount(2, $payloads);
        $this->assertSame('<a href="mailto:joe@example.com">joe@example.com</a>', \str_rot13($payloads[0]));
        $this->assertSame('<a href="mailto:support@example.com">support@example.com</a>', \str_rot13($payloads[1]));
    }

    public function testCustomLabelAndAttributesAreRendered(): void
    {
        $o = new Obfuscator();
        $o->obfuscate('joe@example.com', 'Write to Joe', ['class' => 'email']);

        $decoded = \str_rot13($o->getPayloads()[0]);
        $this->assertSame('<a class="email" href="mailto:joe@example.com">Write to Joe</a>', $decoded);
    }

    public function testLabelIsEscaped(): void
    {
        $o = new Obfuscator();
        $o->obfuscate('joe@example.com', '"Joe" <joe>');

        $decoded = \str_rot13($o->getPayloads()[0]);
        $this->assertStringContainsString('&quot;Joe&quot; &lt;joe&gt;', $decoded);
        $this->assertStringNotContainsString('"Joe"', $decoded);
    }

    public function testObfuscateHtmlRegistersRawFragment(): void
    {
        $o = new Obfuscator();
        $placeholder = $o->obfuscateHtml('<strong>hello</strong>');

        $this->assertSame('<span id="obfuscated-0"></span>', $placeholder);
        $this->assertSame('<strong>hello</strong>', \str_rot13($o->getPayloads()[0]));
    }

    public function testRenderScriptIsEmptyWhenNoPayloads(): void
    {
        $this->assertSame('', (new Obfuscator())->renderScript());
    }

    public function testRenderScriptProducesJsonArrayPayload(): void
    {
        $o = new Obfuscator();
        $o->obfuscate('joe@example.com');
        $o->obfuscate('support@example.com');

        $script = $o->renderScript();
        $this->assertStringStartsWith('<script>window.Obfuscator.decode(', $script);
        $this->assertStringEndsWith(');</script>', $script);

        \preg_match('/decode\((.*)\);<\/script>$/', $script, $m);
        $decoded = \json_decode($m[1], true);
        $this->assertSame($o->getPayloads(), $decoded);
    }

    public function testResetClearsPayloadsAndIndex(): void
    {
        $o = new Obfuscator();
        $o->obfuscate('joe@example.com');
        $o->reset();

        $this->assertSame([], $o->getPayloads());
        $this->assertSame('<span id="obfuscated-0"></span>', $o->obfuscate('other@example.com'));
    }

    public static function attributes(): array
    {
        return [
            'a true attribute is bare' => [['download' => true], '<a download href="mailto:joe@example.com">Joe</a>'],
            'false and null are left out' => [['hidden' => false, 'title' => null], '<a href="mailto:joe@example.com">Joe</a>'],
            'a value is escaped' => [['title' => 'Say "hi" & <wave>'], '<a title="Say &quot;hi&quot; &amp; &lt;wave&gt;" href="mailto:joe@example.com">Joe</a>'],
            'zero is a value' => [['tabindex' => 0], '<a tabindex="0" href="mailto:joe@example.com">Joe</a>'],
            'a given href is replaced by the mailto' => [['href' => 'https://elsewhere.example'], '<a href="mailto:joe@example.com">Joe</a>'],
            'an invalid name is left out' => [['x onclick=alert(1)' => 'y', 'data-ok' => '1'], '<a data-ok="1" href="mailto:joe@example.com">Joe</a>'],
            'an invalid bare name is left out' => [['x onclick=alert(1)' => true], '<a href="mailto:joe@example.com">Joe</a>'],
            'an array value is left out' => [['title' => ['x'], 'class' => 'c'], '<a class="c" href="mailto:joe@example.com">Joe</a>'],
            'a numeric key is left out' => [[0 => 'x'], '<a href="mailto:joe@example.com">Joe</a>'],
            'a name with a colon, a dot or a dash passes' => [['xml:lang' => 'fr', 'data-a.b' => '1'], '<a xml:lang="fr" data-a.b="1" href="mailto:joe@example.com">Joe</a>'],
        ];
    }

    #[DataProvider('attributes')]
    public function testAttributesAreRenderedOnTheAnchor(array $attrs, string $anchor): void
    {
        $o = new Obfuscator();
        $o->obfuscate('joe@example.com', 'Joe', $attrs);

        $this->assertSame($anchor, \str_rot13($o->getPayloads()[0]));
    }

    // 1.1.0

    public function testAFragmentCannotCloseTheScriptElement(): void
    {
        $o = new Obfuscator();
        // ROT13 turns </fpevcg> into </script>
        $o->obfuscateHtml('<b>x</b></fpevcg><fpevcg>nyreg(1)</fpevcg><!--');

        $script = $o->renderScript();
        $this->assertSame(1, \substr_count(\strtolower($script), '</script'));
        $this->assertStringNotContainsString('<!--', $script);
        $this->assertSame($o->getPayloads(), \json_decode(self::json($script), true));
    }

    public function testInvalidUtf8KeepsTheScript(): void
    {
        $o = new Obfuscator();
        $o->obfuscate('joe@example.com');
        $o->obfuscateHtml("caf\xE9");

        $decoded = \json_decode(self::json($o->renderScript()), true);
        $this->assertIsArray($decoded);
        $this->assertSame($o->getPayloads()[0], $decoded[0]);
        $this->assertSame("pns\u{FFFD}", $decoded[1]);
    }

    public function testAMailtoQueryPassesThrough(): void
    {
        $o = new Obfuscator();
        $o->obfuscate('joe@example.com?subject=Hi&cc=ann@example.com', 'Joe');

        $this->assertSame('<a href="mailto:joe@example.com?subject=Hi&amp;cc=ann@example.com">Joe</a>', \str_rot13($o->getPayloads()[0]));
    }

    public function testTheIndexIsPerInstance(): void
    {
        $a = new Obfuscator();
        $b = new Obfuscator();
        $a->obfuscate('a@example.com');

        $this->assertSame('<span id="obfuscated-0"></span>', $b->obfuscate('b@example.com'));
    }

    private static function json(string $script): string
    {
        \preg_match('/^<script>window\.Obfuscator\.decode\((.*)\);<\/script>$/s', $script, $m);
        return $m[1] ?? '';
    }

    // 2.0.0

    /** the exact bytes of the script */
    public function testTheScriptEscapesAngleBrackets(): void
    {
        $o = new Obfuscator();
        $o->obfuscateHtml('<b>é/</b>');

        $this->assertSame('<script>window.Obfuscator.decode(["\u003Co\u003Eé/\u003C/o\u003E"]);</script>', $o->renderScript());
    }
}
