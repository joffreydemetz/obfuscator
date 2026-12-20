# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.1`: 1.1.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.1` branch.

### Requirements

- PHP 8.5 or later; twig/twig ^3.31.1.

### Removed

- `EmailObfuscatorTwigExtension::getName()`: Twig 3 never calls it.
