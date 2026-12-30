# Upgrade Guide

## 0.3.0

The namespace has one lowercase segment for each word of the package name. Class names, methods and output did not
change.

| Before                     | After                       |
| -------------------------- | --------------------------- |
| `uiawesome\svgsanitizer\*` | `uiawesome\svg\sanitizer\*` |

Update the package and the imports of the project, here in `src` and `tests`:

```bash
composer require ui-awesome/svg-sanitizer:^0.3
grep -rlF --include='*.php' 'uiawesome\svgsanitizer\' src tests | xargs sed -i 's/uiawesome\\svgsanitizer\\/uiawesome\\svg\\sanitizer\\/g'
```
