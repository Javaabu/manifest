<?php

namespace Javaabu\Manifest\Tests\Feature;

use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Javaabu\Manifest\AssetRequirements;
use Javaabu\Manifest\Facades\Manifest;
use Javaabu\Manifest\Http\Middleware\InjectAssets;
use Javaabu\Manifest\Manifest as ManifestRegistry;
use Javaabu\Manifest\Tests\Support\InteractsWithVite;
use Javaabu\Manifest\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Octane handles each request in a clone of the worker's app and makes the
 * clone the current container and facade application. These tests do the
 * same, with the Manifest singleton made in the base app as providers do.
 */
class OctaneTest extends TestCase
{
    use InteractsWithVite;

    protected Application $base;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useViteBuild();

        $this->base = $this->app;
        $this->base->make(ManifestRegistry::class);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->base);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->base);

        parent::tearDown();
    }

    protected function sandbox(): Application
    {
        $sandbox = clone $this->base;
        $sandbox->instance('app', $sandbox);
        $sandbox->instance(Container::class, $sandbox);

        Container::setInstance($sandbox);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($sandbox);

        // The kernel builds the middleware before the view renders.
        $sandbox->make(InjectAssets::class);

        return $sandbox;
    }

    #[Test]
    public function it_records_requirements_in_the_requests_sandbox(): void
    {
        $sandbox = $this->sandbox();

        Manifest::require('filters::filter-bar');

        $this->assertContains('filters::filter-bar', $sandbox->make(AssetRequirements::class)->ids());
        $this->assertContains('widgets::core', $sandbox->make(AssetRequirements::class)->ids());
        $this->assertEquals([], $this->base->make(AssetRequirements::class)->ids());
    }

    #[Test]
    public function the_next_request_starts_with_nothing_required(): void
    {
        $first = $this->sandbox();

        Manifest::require('filters::filter-bar');

        $first->make(AssetRequirements::class)->flush();

        $second = $this->sandbox();

        $this->assertEquals([], $second->make(AssetRequirements::class)->ids());
        $this->assertFalse(Manifest::isRequired('filters::filter-bar'));
    }

    #[Test]
    public function it_renders_what_the_sandbox_required(): void
    {
        $this->sandbox();

        Manifest::require('filters::filter-bar');

        $styles = Manifest::renderStyles()->toHtml();

        $this->assertStringContainsString('widgets-theme-abc123.css', $styles);
        $this->assertStringContainsString('filters-styles-abc123.css', $styles);
    }
}
