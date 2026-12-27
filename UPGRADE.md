# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5** and runs on 8.6, with twig/twig ^3.32.1. The placeholders, the payloads and the script do
not change. On PHP 8.2 to 8.4, stay on the 1.1 line (`^1.1`): it still gets fixes.

Nothing to change in your templates, nor where you build the `Obfuscator` and its Twig extension.

### Removed

- `EmailObfuscatorTwigExtension::getName()`. Twig 3 never calls it. If your code asks Twig for the extension by name,
  use its class: `$twig->getExtension(EmailObfuscatorTwigExtension::class)`.
