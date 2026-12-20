<?php
declare(strict_types=1);

namespace JDZ\Obfuscator\Extension;

use JDZ\Obfuscator\Obfuscator;
use Twig\Extension\AbstractExtension as TwigAbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Twig access to an Obfuscator: the `obfuscate` filter and the `obfuscate_email`,
 * `obfuscate_html` and `obfuscate_script` functions (all HTML-safe).
 *
 * Give it the Obfuscator of the page, so the script prints the payloads of every template.
 */
class EmailObfuscatorTwigExtension extends TwigAbstractExtension
{
    public function __construct(protected Obfuscator $obfuscator)
    {
    }

    /**
     * A Twig 1 leftover: Twig 3 never calls it.
     *
     * @deprecated since 1.1.0, removed in 2.0.0.
     */
    public function getName(): string
    {
        return 'jdz.emailObfuscator';
    }

    /**
     * `{{ email|obfuscate }}`, `{{ email|obfuscate({ class: 'email' }) }}`.
     *
     * @return TwigFilter[]
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter(
                'obfuscate',
                fn (string $email, array $attrs = []): string => $this->obfuscator->obfuscate($email, null, $attrs),
                ['is_safe' => ['html']]
            ),
        ];
    }

    /**
     * `obfuscate_email(email, label = null, attrs = {})`, `obfuscate_html(html)` (trusted HTML only),
     * `obfuscate_script()`.
     *
     * @return TwigFunction[]
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'obfuscate_email',
                fn (string $email, ?string $label = null, array $attrs = []): string => $this->obfuscator->obfuscate($email, $label, $attrs),
                ['is_safe' => ['html']]
            ),
            new TwigFunction(
                'obfuscate_html',
                fn (string $html): string => $this->obfuscator->obfuscateHtml($html),
                ['is_safe' => ['html']]
            ),
            new TwigFunction(
                'obfuscate_script',
                fn (): string => $this->obfuscator->renderScript(),
                ['is_safe' => ['html']]
            ),
        ];
    }
}
