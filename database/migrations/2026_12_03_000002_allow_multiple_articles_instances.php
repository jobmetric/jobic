<?php

use App\Extensions\Module\JobicStarterArticles\JobicStarterArticles;
use App\Support\Extensions\Runtime;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use JobMetric\Extension\Facades\InstalledExtensionsFile;
use JobMetric\Extension\Kernel\ExtensionKernel;
use JobMetric\Extension\Models\Extension;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        app(Runtime::class)->locked(function (): void {
            $installed = DB::transaction(function (): bool {
                $extension = Extension::whereNamespace(JobicStarterArticles::class)->lockForUpdate()->first();
                if ($extension === null) {
                    return false;
                }

                $info = $extension->info->getArrayCopy();
                if (! ($info['multiple'] ?? false)) {
                    $extension->update(['info' => array_replace($info, ['multiple' => true])]);
                    foreach (['en', 'fa'] as $locale) {
                        $extension->plugins()->where('name', trans('site.content_module.sample_heading', [], $locale))
                            ->update(['name' => trans('site.extensions.articles', [], $locale)]);
                    }
                }

                return true;
            });

            if ($installed) {
                InstalledExtensionsFile::syncFromDatabase(app());
                ExtensionKernel::clearDiscoverCache();
            }
        });
    }

    public function down(): void
    {
        // Preserve independently configured instances and their layout placements.
    }
};
