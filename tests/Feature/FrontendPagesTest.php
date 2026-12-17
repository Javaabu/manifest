<?php

namespace Javaabu\Manifest\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\View\FileViewFinder;
use Javaabu\Manifest\Enums\Frontends;
use Javaabu\Manifest\Enums\NpmScopes;
use Javaabu\Manifest\Exceptions\InvalidAssetException;
use Javaabu\Manifest\Manifest;
use Javaabu\Manifest\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class FrontendPagesTest extends TestCase
{
    protected function tearDown(): void
    {
        File::delete(base_path('package.json'));
        File::delete(base_path('bootstrap/cache/manifest.json'));
        File::deleteDirectory(resource_path('vendor'));

        parent::tearDown();
    }

    protected function installs(string ...$packages): void
    {
        File::put(base_path('package.json'), json_encode(['dependencies' => array_fill_keys($packages, '^3.0')]));
    }

    protected function manifest(): Manifest
    {
        return app(Manifest::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function discover(): array
    {
        $this->artisan('manifest:discover')->assertSuccessful();

        return json_decode(File::get(base_path('bootstrap/cache/manifest.json')), true);
    }

    /**
     * @return array<string, array{0: string, 1: Frontends}>
     */
    public static function adapters(): array
    {
        return [
            'react' => ['@inertiajs/react', Frontends::REACT],
            'vue' => ['@inertiajs/vue3', Frontends::VUE],
            'svelte' => ['@inertiajs/svelte', Frontends::SVELTE],
        ];
    }

    #[Test]
    #[DataProvider('adapters')]
    public function it_detects_the_frontend_from_the_inertia_adapter(string $adapter, Frontends $frontend): void
    {
        // A React app can have vue for a widget: only the adapter counts.
        $this->installs($adapter, 'react', 'vue', 'svelte');

        $this->assertEquals($frontend, $this->manifest()->frontend());
    }

    #[Test]
    public function it_has_no_frontend_without_an_adapter_or_with_several(): void
    {
        $this->assertNull($this->manifest()->frontend());
        $this->assertEquals([], $this->manifest()->frontends());

        $this->installs('@inertiajs/react', '@inertiajs/vue3');

        $this->assertNull($this->manifest()->frontend());
        $this->assertEquals([Frontends::REACT, Frontends::VUE], $this->manifest()->frontends());
    }

    #[Test]
    public function it_uses_the_configured_frontend_over_the_detected_one(): void
    {
        $this->installs('@inertiajs/react', '@inertiajs/vue3');

        config(['manifest.frontend' => 'vue']);

        $this->assertEquals(Frontends::VUE, $this->manifest()->frontend());
        $this->assertEquals('js/Pages/Vue', $this->manifest()->package('widgets')->pagesPath());
    }

    #[Test]
    public function it_rejects_an_unknown_configured_frontend(): void
    {
        config(['manifest.frontend' => 'angular']);

        $this->expectException(InvalidAssetException::class);
        $this->expectExceptionMessage('Invalid frontend [angular]. Use react, vue or svelte.');

        $this->manifest()->frontend();
    }

    #[Test]
    public function it_resolves_the_same_page_name_to_the_apps_frontend(): void
    {
        $this->installs('@inertiajs/react');

        $this->assertEquals(
            base_path('vendor/acme/widgets/resources/js/Pages/React/Board.tsx'),
            $this->manifest()->pages()['widgets::Board'],
        );

        $this->installs('@inertiajs/vue3');

        $pages = $this->manifest()->pages();

        $this->assertEquals(base_path('vendor/acme/widgets/resources/js/Pages/Vue/Board.vue'), $pages['widgets::Board']);
        // A package with one pages folder keeps it, whatever the app uses.
        $this->assertArrayHasKey('filters::Index', $pages);
    }

    #[Test]
    public function it_applies_overrides_to_the_apps_frontend(): void
    {
        $this->installs('@inertiajs/vue3');

        File::ensureDirectoryExists(resource_path('vendor/widgets/js/Pages/Vue'));
        File::put(resource_path('vendor/widgets/js/Pages/Vue/Board.vue'), '<template>ބޯޑު</template>');

        $this->assertEquals(resource_path('vendor/widgets/js/Pages/Vue/Board.vue'), $this->manifest()->pages()['widgets::Board']);
    }

    #[Test]
    public function it_lets_inertia_find_the_page_for_the_apps_frontend(): void
    {
        $this->installs('@inertiajs/vue3');

        $this->app->bind('inertia.view-finder', fn ($app) => new FileViewFinder(
            $app['files'],
            [resource_path('js/pages')],
            ['tsx', 'vue'],
        ));

        $this->assertEquals(
            base_path('vendor/acme/widgets/resources/js/Pages/Vue/Board.vue'),
            $this->app->make('inertia.view-finder')->find('widgets::Board'),
        );
    }

    #[Test]
    public function it_tells_the_vite_plugin_which_pages_to_use(): void
    {
        $this->installs('@inertiajs/vue3');

        $data = $this->discover();

        $this->assertEquals(['vue'], $data['frontends']);
        $this->assertEquals('js/Pages/Vue', $data['packages']['widgets']['pages']);
        $this->assertEquals(['react', 'vue'], $data['packages']['widgets']['pageFrontends']);
        $this->assertArrayHasKey('@inertiajs/vue3', $data['packages']['widgets']['peerDependencies']);
        $this->assertArrayNotHasKey('@inertiajs/react', $data['packages']['widgets']['peerDependencies']);
    }

    #[Test]
    public function it_still_discovers_when_it_can_not_choose(): void
    {
        $this->installs('@inertiajs/react', '@inertiajs/vue3');

        $data = $this->discover();

        $this->assertEquals(['react', 'vue'], $data['frontends']);
        $this->assertNull($data['packages']['widgets']['pages']);
        $this->assertEquals('js/Pages', $data['packages']['filters']['pages']);
    }

    #[Test]
    public function it_only_needs_the_apps_frontends_npm_packages(): void
    {
        $widgets = $this->manifest()->package('widgets');

        $this->assertEquals([], $widgets->npmPeerDependencies(NpmScopes::PAGES));

        $this->installs('@inertiajs/vue3');

        $this->assertEquals(['@inertiajs/vue3' => '^2.0 || ^3.0'], $widgets->npmPeerDependencies(NpmScopes::PAGES));
        $this->assertEquals(['vue' => '^3.5'], $widgets->npmPeerDependencies(NpmScopes::ASSETS));
        $this->assertEquals(['vue' => '^3.5', '@inertiajs/vue3' => '^2.0 || ^3.0'], $widgets->npmPeerDependencies());
    }

    #[Test]
    public function it_warns_in_manifest_check_about_pages_the_app_can_not_use(): void
    {
        $this->installs('@inertiajs/svelte');
        Artisan::call('manifest:check');

        $this->assertStringContainsString('The widgets package has Inertia pages for react, vue, but the app uses svelte.', $this->commandOutput());

        $this->installs('@inertiajs/react', '@inertiajs/vue3');
        Artisan::call('manifest:check');

        $this->assertStringContainsString('package.json has several Inertia adapters (react, vue)', $this->commandOutput());

        $this->installs();
        Artisan::call('manifest:check', ['--scope' => ['pages']]);

        $this->assertStringContainsString('package.json has no Inertia adapter', $this->commandOutput());
    }

    #[Test]
    public function it_does_not_warn_when_the_pages_are_available_or_not_checked(): void
    {
        $this->installs('@inertiajs/react');
        Artisan::call('manifest:check');

        $this->assertStringNotContainsString('has Inertia pages for', $this->commandOutput());

        $this->installs();
        Artisan::call('manifest:check');

        $this->assertStringNotContainsString('has Inertia pages for', $this->commandOutput());
    }

    #[Test]
    public function it_warns_in_dhivehi(): void
    {
        app()->setLocale('dv');

        $this->installs('@inertiajs/svelte');
        Artisan::call('manifest:check');

        $this->assertStringContainsString('widgets ޕެކޭޖުގައި Inertia ޕޭޖުތައް ހުރީ react, vue އަށް', $this->commandOutput());
    }

    /**
     * The last command's output, without the console's line wrapping.
     */
    protected function commandOutput(): string
    {
        return preg_replace('/\s+/', ' ', Artisan::output());
    }
}
