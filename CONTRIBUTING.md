# Contributing to Product Price Reader

Thanks for helping. You don't need WordPress or Composer to work on this, only PHP 7.4 or newer.

## Before you start

- Look for an open issue first. If there is none, open one and say what you'd like to change, so we can agree on the approach before you spend time on it.
- **Claim an issue before you start.** Comment on it ("I'd like to take this"), and the maintainer will assign it to you. Please wait for that before opening a pull request, so two people don't do the same work. An issue that is already assigned is taken.
- If you can't continue, just say so in the issue. A claim with no update for 14 days may be passed to someone else.
- **good first issue** tasks are kept for people making their first contributions. If you have already had a pull request merged here, please leave them for newcomers and pick another issue.
- English or Persian (فارسی) is fine in issues and pull requests.

## Tests

```
php tests/test-extractor.php
php tests/test-currency.php
php tests/test-reader.php
```

Every test must pass. If you fix a bug, add a test that fails without your fix.

**Adding a test page** is a good first contribution, above all for a country or shop system that isn't covered yet. Put a short HTML file in `tests/fixtures/`:

- Write it yourself, or shorten a real page to the part that holds the price.
- Change the shop's name, the product text and the links. Use `shop.example` for addresses.
- Leave out dates such as `priceValidUntil`, because the test would start failing once the date has passed.

## Rules of the library

- It never downloads anything and has no dependencies.
- A wrong price is worse than no price. When a page is unclear, return null.
- It must work on PHP 7.4, so no `match`, enums, `readonly` or `str_contains()`.
- A huge or hostile page must not make it slow.
- `PriceReader`, `Result` and `Currency` are public. `Extractor` is internal and may change.

## Pull requests

- One topic per pull request, with a short description of what changed and why.
- Link the issue (`Fixes #12`).
- Make sure GitHub Actions is green.
- AI tools are fine to use. Say so in the pull request, and only describe what you have checked yourself. Pull requests from automated accounts or agents are welcome only on issues they were assigned. Others may be closed without review.

## Reporting a security problem

Please don't open a public issue. Use GitHub's **Report a vulnerability** button on the Security tab.

## License

By contributing, you agree that your contribution is licensed under GPLv2 or later, the same as the library.
