<?php

declare(strict_types=1);

namespace App\Http\Controllers\Extensions;

use App\Http\Controllers\Controller;
use App\Http\Requests\Extensions\BulkRequest;
use App\Http\Requests\Extensions\ExtensionBulkRequest;
use App\Http\Requests\Extensions\CommandRequest;
use App\Http\Requests\Extensions\ExampleRequest;
use App\Http\Requests\Extensions\DiscardArchiveRequest;
use App\Http\Requests\Extensions\HistoryRequest;
use App\Http\Requests\Extensions\PluginRequest;
use App\Http\Requests\Extensions\PluginPreviewRequest;
use App\Http\Requests\Extensions\TableRequest;
use App\Services\Extensions\Extensions;
use App\Support\AdminAccess;
use App\Support\Layouts\SiteThemes;
use App\Support\Layouts\ThemePreviews;
use App\Support\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\View;
use JobMetric\Domi\Facades\Domi;
use JobMetric\Extension\Facades\ExtensionTypeRegistry;
use JobMetric\Extension\Facades\ExtensionRegistry;
use JobMetric\Extension\Models\Extension;
use JobMetric\Layout\Models\LayoutPage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Present extension management and map validated commands to the domain service.
 */
class ExtensionController extends Controller
{
    /**
     * Resolve the extension aggregate adapter.
     *
     * @param  Extensions  $extensions
     *
     * @return void
     */
    public function __construct(private readonly Extensions $extensions) {}

    /**
     * Render the shared empty table shell.
     *
     * @return View
     * @throws \Throwable
     */
    public function index(): View
    {
        if (request()->routeIs('admin.settings.themes.index')) {
            return $this->themes();
        }

        $this->prepare();
        Domi::setPlugins(['jquery', 'datatable', 'select2']);

        return view('extensions.index', [
            'types' => array_diff_key(ExtensionTypeRegistry::all(), ['Theme' => true]),
        ]);
    }

    /**
     * Return a bounded server-side table page.
     *
     * @param  TableRequest  $request
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function data(TableRequest $request): JsonResponse
    {
        return response()->json($this->extensions->table($request->validated(), $request->routeIs('admin.settings.themes.data')));
    }

    /**
     * Present the theme inventory as a paginated card grid.
     *
     * @return View
     * @throws \Throwable
     */
    private function themes(): View
    {
        $this->prepare(themes: true);
        Page::addLocalize('themeCards', trans('layouts.theme_cards'));
        $page = max(1, min(request()->integer('page', 1), 10000));
        $length = 10;
        $query = request()->query('search');
        $search = is_string($query) ? mb_substr(trim($query), 0, 100) : '';
        $filters = [
            'all' => [],
            'installed' => ['installation' => 'installed'],
            'available' => ['status' => 'available'],
            'updates' => ['updates' => 'available'],
        ];
        $requested = request()->query('filter');
        $filter = is_string($requested) && isset($filters[$requested]) ? $requested : 'all';
        $data = $this->extensions->table([
            'draw' => 1, 'start' => ($page - 1) * $length, 'length' => $length,
            'search' => ['value' => $search],
        ] + $filters[$filter], true)->data;
        $themes = new LengthAwarePaginator($data['data'], $data['recordsFiltered'], $length, $page, [
            'path' => route('admin.settings.themes.index'),
        ]);
        $themes->appends(['search' => $search, 'filter' => $filter]);
        $siteThemes = app(SiteThemes::class);
        $activeTheme = $siteThemes->active();
        $hasHomepage = $activeTheme && LayoutPage::query()->where('application', $siteThemes->key($activeTheme))
            ->where('page', 'home')->whereHas('layout', fn ($query) => $query->where('status', true))->exists();

        return view('themes.index', compact('themes', 'search', 'filters', 'filter', 'activeTheme', 'hasHomepage'));
    }

    /**
     * Serve a raster preview belonging to a registered website theme.
     *
     * @param  ThemePreviews  $previews
     * @param  string  $theme
     * @param  string  $file
     *
     * @return BinaryFileResponse
     */
    public function themePreview(ThemePreviews $previews, string $theme, string $file): BinaryFileResponse
    {
        foreach (ExtensionRegistry::values() as $namespace) {
            if (hash('sha256', $namespace) !== $theme || ($this->extensions->metadata($namespace)['extension'] ?? null) !== 'Theme') {
                continue;
            }

            $path = $previews->files($namespace)[$file] ?? null;
            abort_unless($path, 404);
            $mime = @getimagesize($path)['mime'] ?? null;
            abort_unless(in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true), 404);

            return response()->file($path, [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-cache',
            ]);
        }

        abort(404);
    }

    /**
     * Render an archive upload or upgrade form with an optimistic token.
     *
     * @param  CommandRequest  $request
     *
     * @return View
     * @throws \Throwable
     */
    public function create(CommandRequest $request): View
    {
        $themes = $request->routeIs('admin.settings.themes.*');
        if ($request->routeIs('admin.settings.themes.upgrade-form')) {
            abort_unless(Extension::whereNamespace($request->validated('namespace'))->where('extension', 'Theme')->exists(), 404);
        }
        $this->prepare(themes: $themes);
        Page::addStyle(Vite::asset('resources/css/extensions-upload.css', 'vuero/build'));

        return view('extensions.upload', $this->extensions->archivePage((string) ($request->validated()['namespace'] ?? ''),
            $request->routeIs('admin.settings.extensions.upgrade-form', 'admin.settings.themes.upgrade-form')) + ['themes' => $themes]);
    }

    /**
     * Execute the operation selected by the permission-protected route.
     *
     * @param  CommandRequest  $request
     * @param  string  $operation
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function command(CommandRequest $request, string $operation): JsonResponse
    {
        $result = $this->extensions->command($operation, $request->validated(), (int) $request->user()->id,
            $request->routeIs('admin.settings.themes.upgrade'));

        return response()->json($result, $result->status)->header('X-CSRF-TOKEN', csrf_token());
    }

    /**
     * Execute a route-authorized extension selection through the lifecycle service.
     *
     * @param ExtensionBulkRequest $request
     * @param string $operation
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function bulkExtensions(ExtensionBulkRequest $request, string $operation): JsonResponse
    {
        $result = $this->extensions->bulkExtensions($operation, $request->validated(), (int) $request->user()->id);

        return response()->json($result, $result->status)->header('X-CSRF-TOKEN', csrf_token());
    }

    /**
     * Download one named example for manual upload and lifecycle testing.
     *
     * @param  ExampleRequest  $request
     *
     * @return BinaryFileResponse
     * @throws \Throwable
     */
    public function exampleArchive(ExampleRequest $request): BinaryFileResponse
    {
        $result = $this->extensions->exampleArchive($request->validated());

        return response()->download($result->data['path']);
    }

    /**
     * Place the reviewed archive only after the actor explicitly confirms its ticket.
     *
     * @param  CommandRequest  $request
     * @param  string  $operation
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function confirmArchive(CommandRequest $request, string $operation): JsonResponse
    {
        $result = $this->extensions->confirmArchive($operation, $request->validated(), (int) $request->user()->id);

        return response()->json($result, $result->status)->header('X-CSRF-TOKEN', csrf_token());
    }

    /**
     * Remove the authenticated actor's abandoned upload or upgrade review.
     *
     * @param DiscardArchiveRequest $request
     * @param string $operation
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function discardArchive(DiscardArchiveRequest $request, string $operation): JsonResponse
    {
        $result = $this->extensions->discardArchive($operation, $request->validated(), (int) $request->user()->id);

        return response()->json($result, $result->status)->header('X-CSRF-TOKEN', csrf_token());
    }

    /**
     * Render an empty server-side instance table in the shared CRUD shell.
     *
     * @param  int  $extension
     *
     * @return View
     * @throws \Throwable
     */
    public function pluginIndex(int $extension): View
    {
        $page = $this->extensions->pluginPage($extension);
        $this->prepare($extension, $page['canCreate']);
        Domi::setPlugins(['jquery', 'datatable', 'select2']);

        return view('extensions.plugin-index', ['extension' => $page['extension'], 'back_url' => $page['back_url'], 'extension_active' => $page['extension_active']]);
    }

    /**
     * Return the validated instance table page.
     *
     * @param  TableRequest  $request
     * @param  int  $extension
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function pluginData(TableRequest $request, int $extension): JsonResponse
    {
        return response()->json($this->extensions->pluginTable($extension, $request->validated()));
    }

    /**
     * Apply an explicitly confirmed instance selection.
     *
     * @param  BulkRequest  $request
     * @param  int  $extension
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function bulkPlugins(BulkRequest $request, int $extension): JsonResponse
    {
        $result = $this->extensions->bulkPlugins($extension, $request->validated(), (int) $request->user()->id);

        return response()->json($result, $result->status)->header('X-CSRF-TOKEN', csrf_token());
    }

    /**
     * Apply a permission-protected instance command.
     *
     * @param  CommandRequest  $request
     * @param  int  $extension
     * @param  int  $plugin
     * @param  string  $operation
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function pluginCommand(CommandRequest $request, int $extension, int $plugin, string $operation): JsonResponse
    {
        $result = $this->extensions->pluginCommand($extension, $plugin, $operation, $request->validated(), (int) $request->user()->id);

        return response()->json($result, $result->status)->header('X-CSRF-TOKEN', csrf_token());
    }

    /**
     * Return bounded public instance history.
     *
     * @param  HistoryRequest  $request
     * @param  int  $extension
     * @param  int  $plugin
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function pluginHistory(HistoryRequest $request, int $extension, int $plugin): JsonResponse
    {
        return response()->json($this->extensions->pluginHistory($extension, $plugin, (int) ($request->validated()['page'] ?? 1)));
    }

    /**
     * Render package-defined plugin fields and the extension's instances.
     *
     * @param  int  $extension
     * @param  int|null  $plugin
     *
     * @return View
     * @throws \Throwable
     */
    public function plugins(int $extension, ?int $plugin = null): View
    {
        $page = $this->extensions->pluginPage($extension, $plugin);
        $this->prepare($extension, (bool) ($page['extension']->info['multiple'] ?? false));
        if (collect($page['form']->getAllCustomFields(true))->contains(fn ($field) => $field->params['file_manager'] ?? false)) {
            Page::addLocalize('fileManager', trans('file-manager'));
            Page::addLocalize('taxonomies', trans('taxonomies'));
        }
        $extensionRecord = $page['extension'];
        $metadata = $this->extensions->metadata($extensionRecord->namespace, $extensionRecord);
        $name = trans($metadata['title'] ?? $extensionRecord->name);
        $pluginTitles = [
            'create' => trans('extensions.plugin_create_title', ['extension' => $name]),
            'edit' => trans('extensions.plugin_edit_title', ['extension' => $name]),
        ];
        $page['pluginPageTitle'] = $pluginTitles[$plugin ? 'edit' : 'create'];
        Domi::setTitle($page['pluginPageTitle']);
        Page::addLocalize('pluginTitles', $pluginTitles);
        if (! ($page['extension']->info['multiple'] ?? false)) {
            Page::addLocalize('singleInstanceReturn', ['url' => $page['back_url']]);
        }
        abort_unless($plugin || $page['canCreate'], 409, trans('extensions.single_instance'));

        return view('extensions.plugins', $page);
    }

    /**
     * Save validated plugin fields through the package service.
     *
     * @param  PluginRequest  $request
     * @param  int  $extension
     * @param  int|null  $plugin
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function savePlugin(PluginRequest $request, int $extension, ?int $plugin = null): JsonResponse
    {
        $result = $this->extensions->savePlugin($extension, $plugin, $request->validated(), (int) $request->user()->id);

        return response()->json($result, $result->status)->header('X-CSRF-TOKEN', csrf_token());
    }

    /**
     * Return a read-only rendering of the submitted module settings.
     *
     * @param PluginPreviewRequest $request
     * @param int $extension
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function previewPlugin(PluginPreviewRequest $request, int $extension): JsonResponse
    {
        Page::prepare('plugin-preview');
        Page::addStyle('css/site-home.css');
        Page::addStyle('css/site-articles.css');
        Page::addScript('js/site-carousel.js');

        return response()->json($this->extensions->pluginPreview($extension, $request->validated()));
    }

    /**
     * Delete an explicitly confirmed plugin belonging to this extension.
     *
     * @param  CommandRequest  $request
     * @param  int  $extension
     * @param  int  $plugin
     *
     * @return JsonResponse
     * @throws \Throwable
     */
    public function deletePlugin(CommandRequest $request, int $extension, int $plugin): JsonResponse
    {
        $result = $this->extensions->savePlugin($extension, $plugin, $request->validated(), (int) $request->user()->id, true);

        return response()->json($result, $result->status)->header('X-CSRF-TOKEN', csrf_token());
    }

    /**
     * Register translated copy, public routes and access decisions through Domi.
     *
     * @param  int|null  $extensionId
     * @param  bool  $canCreate
     * @param  bool  $themes
     *
     * @return void
     * @throws \Throwable
     */
    private function prepare(?int $extensionId = null, bool $canCreate = false, bool $themes = false): void
    {
        Page::prepare($themes ? 'website-themes' : 'extensions');
        $copy = trans('extensions');
        $copy['manage_themes'] = trans('layouts.manage_themes');
        if ($themes) {
            $copy['help_title'] = trans('layouts.themes_title');
            $copy['help_intro'] = trans('layouts.themes_intro');
        }
        Page::addLocalize('extensions', $copy);
        Page::addLocalize('crudHelp', trans('crud.help_sections'));
        $inventory = $themes ? 'admin.settings.themes.' : 'admin.settings.extensions.';
        $routes = ['index' => route($inventory.'index'), 'data' => route($inventory.'data'),
            'themesIndex' => route('admin.settings.themes.index'), 'upgradeForm' => route($inventory.'upgrade-form')];
        foreach (['upload', 'install', 'activate', 'deactivate', 'upgrade', 'uninstall', 'delete'] as $operation) {
            $routes[$operation] = route('admin.settings.extensions.'.$operation);
        }
        $routes['bulkOperations'] = [];
        foreach (['activate', 'deactivate', 'delete'] as $operation) {
            $routes['bulkOperations'][$operation] = route('admin.settings.extensions.bulk.'.$operation);
        }
        if ($extensionId !== null) {
            $routes = ['index' => route('admin.settings.extensions.plugins', $extensionId),
                'data' => route('admin.settings.extensions.plugins.data', $extensionId),
                'bulk' => route('admin.settings.extensions.plugins.bulk', $extensionId),
                'create' => route('admin.settings.extensions.plugins.create', $extensionId)];
            Page::addLocalize('pluginContext', ['enabled' => true, 'canCreate' => $canCreate, 'backUrl' => route('admin.settings.extensions.index')]);
        }
        Page::addLocalize('extensionRoutes', $routes);
        $access = [];
        foreach (['view', 'upload', 'install', 'activate', 'deactivate', 'upgrade', 'uninstall', 'delete', 'plugins'] as $operation) {
            $access[$operation] = app(AdminAccess::class)->allows(auth()->user(), 'admin.settings.extensions.'.$operation);
        }
        Page::addLocalize('extensionAccess', $access);
    }
}
