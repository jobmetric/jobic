<?php

use App\Support\Extensions\Runtime;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use JobMetric\Extension\Facades\InstalledExtensionsFile;
use JobMetric\Extension\Kernel\ExtensionKernel;
use JobMetric\Extension\Models\Extension;

return new class extends Migration
{
    public $withinTransaction = false;

    private const THEMES = ['JobicStarterTheme' => 'Rozaneh', 'JobicFlatTheme' => 'Parto'];

    public function up(): void
    {
        $this->rename(self::THEMES);
    }

    public function down(): void
    {
        $this->rename(array_flip(self::THEMES));
    }

    private function rename(array $names): void
    {
        $runtime = app(Runtime::class);
        $runtime->locked(function () use ($runtime, $names): void {
            $sync = DB::transaction(function () use ($runtime, $names): bool {
                $changes = [];
                $sync = false;
                foreach ($names as $old => $new) {
                    $prefix = 'App\\Extensions\\Theme\\';
                    $oldNamespace = $prefix.$old.'\\'.$old;
                    $newNamespace = $prefix.$new.'\\'.$new;
                    $extension = Extension::whereNamespace($oldNamespace)->first();
                    $targetExists = Extension::whereNamespace($newNamespace)->exists();
                    $sync = $sync || $targetExists || $extension !== null;
                    if ($extension === null) {
                        continue;
                    }
                    if ($targetExists) {
                        throw new RuntimeException("Cannot rename theme to an already installed identity: ".$newNamespace);
                    }

                    $info = $extension->info->getArrayCopy();
                    $info['name'] = $new;
                    $extension->forceFill(['name' => $new, 'namespace' => $newNamespace, 'info' => $info])->save();
                    $changes[$newNamespace] = $runtime->requested($oldNamespace);
                }
                if ($changes !== []) {
                    $runtime->setMany($changes);
                }

                return $sync;
            });

            if ($sync) {
                InstalledExtensionsFile::syncFromDatabase(app());
                ExtensionKernel::clearDiscoverCache();
            }
        });
    }
};
