# Database seeders

The default `DatabaseSeeder` creates the bootstrap languages, bundled homepage extensions, slideshow media and banner, both theme layouts, and the development administrator (`admin@jobic.test`). The installation wizard creates the administrator with the password chosen by the owner.

```sh
php artisan db:seed
```

### Choose a starting website in the web installer

The last step offers **Empty website** and **Digital website**. Empty is the default and prepares the theme with empty homepage and blog layouts. Digital adds eight bilingual articles, two bilingual pages, a homepage slideshow, and a main menu linking Home, Blog, About us, and Contact us. The homepage module and the `/blog` archive list the articles. Each article is available at `/blog/{slug}`.

The installer remembers the confirmed selection for retries. During finalization it imports the selected website, adds its twelve images to the Jobic file-manager folder, and applies the profile’s homepage module settings, social links, and sharing image. Each sample article belongs to the Digital life and work category and has either the Digital products or Digital work practices tag, depending on its topic. It uses the installation owner as the sample author.

### Development fixtures from the command line

`JOBIC_DEMO_DATA=true` enables the development fixture pack for `php artisan db:seed`. It includes the editorial content plus a CMS welcome article, a draft, categories, tags, sample SEO settings, an inactive editor account, and editorial workflow fixtures. Leave the variable false for ordinary installations.

Use the regular CMS screens to test SMTP delivery, Redis, cache operations, and system health with your local services.

### Add sample records to a migrated development database

To add the sample records explicitly, run:

```sh
php artisan db:seed --class='Database\Seeders\Demo\DemoSeeder'
```

Without `JOBIC_DEMO_DATA`, the explicit seeder saves the workflow as a draft. If the bundled website is already installed, it also connects the demo menu and content to unset homepage options.

The sample records have internal `jobic_demo_key` markers. Re-running the seeder skips those records, preserving subsequent edits and existing SEO settings. The image is placed in the normal file-manager storage tree, and the post references it through the normal media relation. The demo menu links to routes on the current application.

To add only the two sample pages to a configured development site, run `php artisan db:seed --class=SamplePagesSeeder`. They use the Pages content type and are available at `/about-us` and `/contact-us` once published. The seeder preserves existing pages with the same markers or slugs. The contact page includes placeholder copy without a fabricated address, phone number or email.

The demo seeder does not erase existing data, but its sample post is published immediately when there is no active advanced workflow. Do not run it on production, staging, or any database with valuable content. For a fresh disposable development database, `migrate:fresh --seed` is allowed only after confirming the connection and database name; it is never an upgrade path for an existing deployment.
