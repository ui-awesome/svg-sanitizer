# Upgrade Guide

Each release lists first what every project has to do, then the cases that apply only to some projects. When upgrading
across several releases, apply them in order, oldest first.

## 0.3.0

### Every project (0.3.0)

1. Update the package and rename the namespace in the imports of the project, here in `src` and `tests`. Class names,
   methods and output did not change.

   ```bash
   composer require ui-awesome/svg-sanitizer:^0.3
   find src tests -name '*.php' -exec perl -pi -e 's/uiawesome\\svgsanitizer/uiawesome\\svg\\sanitizer/g' {} +
   ```

   | Before                     | After                       |
   | -------------------------- | --------------------------- |
   | `uiawesome\svgsanitizer\*` | `uiawesome\svg\sanitizer\*` |
