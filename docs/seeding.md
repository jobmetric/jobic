# Database seeders

The default `DatabaseSeeder` creates the bootstrap languages, bundled homepage extensions, slideshow media and banner, both theme layouts, and the development administrator (`admin@jobic.test`). The installation wizard creates the administrator with the password chosen by the owner.

```sh
php artisan db:seed
```

### Fresh installation with test data

Set `JOBIC_DEMO_DATA=true` in the local test environment before opening the installer. The wizard loads the test data after creating the owner account. It creates no extra administrator. The same variable enables the profile for `php artisan db:seed` after migrating a disposable development database, including when seeding a fresh database through `migrate:fresh --seed`. Leave the variable false on ordinary installations.

The profile covers:

- Posts and pages with bilingual Editor.js content, published records and a draft, linked categories and tags, and a featured image.
- Media folders, a published banner with two image assets, a configured slideshow, and the Rozaneh and Parto homepage layouts.
- A bilingual nested menu and menu module instance wired to the Rozaneh header, plus a content module populated with the published demo post and page.
- The preinstalled languages, sample SEO settings with indexing disabled, a limited content-editor role, and an inactive editor account with a random password.
- A three-stage publication workflow and an editorial Kanban board for the installation owner. Automatic activation is limited to a new workflow on a site containing only demo posts.

Use the regular CMS screens to test SMTP delivery, Redis, cache operations, and system health with your local services.

### Add sample records to a migrated development database

To add the sample records explicitly, run:

```sh
php artisan db:seed --class='Database\Seeders\Demo\DemoSeeder'
```

Without `JOBIC_DEMO_DATA`, the explicit seeder saves the workflow as a draft. If the bundled website is already installed, it also connects the demo menu and content to unset homepage options.

The sample records have internal `jobic_demo_key` markers. Re-running the seeder skips those records, preserving subsequent edits and existing SEO settings. The image is placed in the normal file-manager storage tree, and the post references it through the normal media relation. The demo menu links to routes on the current application.

The demo seeder does not erase existing data, but its sample post is published immediately when there is no active advanced workflow. Do not run it on production, staging, or any database with valuable content. For a fresh disposable development database, `migrate:fresh --seed` is allowed only after confirming the connection and database name; it is never an upgrade path for an existing deployment.
