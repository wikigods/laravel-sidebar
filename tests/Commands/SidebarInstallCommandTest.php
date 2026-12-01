<?php

namespace Wikigods\Sidebar\Tests\Commands;

use Illuminate\Support\Facades\File;
use Wikigods\Sidebar\Tests\TestCase;

class SidebarInstallCommandTest extends TestCase
{
    protected function tearDown(): void
    {
        File::delete(config_path('sidebar.php'));
        File::deleteDirectory(app_path('Sidebars'));

        parent::tearDown();
    }

    public function test_it_generates_the_sidebar_class_and_configuration(): void
    {
        $this->artisan('sidebar:install', [
            '--cache' => '1',
            '--duration' => '30',
            '--template' => '1',
            '--permissions' => '2',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $class = File::get(app_path('Sidebars/AdminSidebar.php'));
        $config = File::get(config_path('sidebar.php'));

        $this->assertStringContainsString('namespace App\\Sidebars;', $class);
        $this->assertStringContainsString('use Wikigods\\Sidebar\\Sidebar;', $class);
        $this->assertStringContainsString("'method' => 'static'", $config);
        $this->assertStringContainsString("'duration' => 30", $config);
        $this->assertStringContainsString("'view' => 'AdminLTE3'", $config);
        $this->assertStringContainsString("'driver' => 'none'", $config);
        $this->assertStringContainsString('\\App\\Sidebars\\AdminSidebar::class', $config);
    }

    public function test_it_accepts_names_and_the_adminlv_template(): void
    {
        $this->artisan('sidebar:install', [
            '--cache' => 'null',
            '--template' => 'AdminLV',
            '--permissions' => 'spatie',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $this->assertStringContainsString("'view' => 'AdminLV'", File::get(config_path('sidebar.php')));

        File::delete(config_path('sidebar.php'));

        $this->artisan('sidebar:install', ['--template' => '2', '--no-interaction' => true])->assertSuccessful();

        $this->assertStringContainsString("'view' => 'AdminLV'", File::get(config_path('sidebar.php')));
    }

    public function test_it_preserves_existing_files_unless_forced(): void
    {
        File::put(config_path('sidebar.php'), '<?php return ["my-marker-123" => true];');

        $this->artisan('sidebar:install', ['--no-interaction' => true])->assertSuccessful();
        $this->assertStringContainsString("my-marker-123", File::get(config_path("sidebar.php")));

        $this->artisan('sidebar:install', ['--force' => true, '--no-interaction' => true])->assertSuccessful();
        $this->assertStringNotContainsString("my-marker-123", File::get(config_path("sidebar.php")));
        $this->assertStringContainsString("my-marker-123", File::get(config_path("sidebar.php.bak")));

        File::delete(config_path('sidebar.php.bak'));
    }

    public function test_it_refuses_user_based_cache_without_cache_tags(): void
    {
        config()->set('cache.default', 'file');

        $this->artisan('sidebar:install', ['--cache' => 'user-based', '--no-interaction' => true])->assertFailed();
    }

    public function test_it_publishes_the_selected_template(): void
    {
        File::deleteDirectory(resource_path('views/vendor/sidebar'));

        $this->artisan('sidebar:install', ['--template' => 'AdminLV', '--publish-views' => true, '--no-interaction' => true])
            ->assertSuccessful();

        $this->assertStringContainsString('bg-secondary', File::get(resource_path('views/vendor/sidebar/badge.blade.php')));

        File::deleteDirectory(resource_path('views/vendor/sidebar'));
    }

    public function test_it_rejects_invalid_selections(): void
    {
        $this->artisan('sidebar:install', [
            '--cache' => '9',
            '--no-interaction' => true,
        ])->assertFailed();
    }
}
