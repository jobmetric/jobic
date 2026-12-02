# Interface language registry

Validation uses the request locale. Form requests and dynamic forms supply translated field labels for their context. The shared validator uses `validation.attributes` for common fields and a translated generic label for unknown fields, including nested input. Error keys retain their original paths for field binding and API clients. Add new field labels and rule wording to the supported locale catalogs.

`App\Support\LocaleCatalog` reads active `jobmetric/laravel-language` rows for names, locale codes, direction and flag labels. Admin preferences, guest authentication/legal language requests, shared selectors and document direction use this catalog. Existing preferences pointing at inactive/deleted locales resolve to an active fallback. `config/localization.php` sets the translation fallback to English; missing catalogs fall back to those messages, not invented translations.

The additive migration `2026_09_17_000001_seed_initial_interface_languages` inserts English and Persian only when absent. It preserves existing records and never recreates them during requests. Registry mutations cannot remove/deactivate the final active language; all rows are locked in a consistent order before the check and persistence. Direct external database writes must preserve the same invariant.

Before installation completes or before the language table exists, the catalog uses `localization.bootstrap`; a fresh installer cannot require a working database to choose its language. A database connection failure on an installed site is not silently treated as an empty registry.

Adding a language enables its identity and direction, but does not translate product text: provide matching Laravel lang files. Localized UI messages go through Page::addLocalize and Domi. Database names and flags are escaped; flags unsupported by the local CSS render a locale badge rather than an arbitrary remote image.

The public homepage resolves the visitor's `site_locale` session preference through the same active registry. This preference is independent of the guest authentication language and admin preferences. Rozaneh displays a language picker in its header by default when at least two languages are active. The theme's Header settings can hide it.

Product selects use Domi's jquery/select2 registration and `common/selects.js`. Dialogs attach their dropdown inside the dialog top layer. Rebuild Select2 on AJAX locale/direction changes; preserve native values and form submission semantics. Installation retains its own existing initialization.

Publish official flags with `php artisan vendor:publish --tag=laravel-language-assets --force`. Selectors and the language form use the package `getFlags()` registry, not remote URLs or hand-built flags. `LocaleCatalog::flagUrl()` allows only published registry values, maps legacy `us`/`ir` to `united-states.svg`/`iran.svg`, and otherwise shows the locale badge. The shared language chooser renders accessible selectable tiles.

Human-facing date output uses `App\Support\LocalizedDate`, which reads the active language's `calendar` and converts Gregorian storage through `jobmetric/multi-calendar`. AJAX tables and history return a localized display value from the server and rerender after `cms:presentation-refreshed`; ISO timestamps remain available only for machine semantics. Date inputs must use the calendar-aware cast and validation supplied by `jobmetric/laravel-language`, while persistence stays Gregorian.
