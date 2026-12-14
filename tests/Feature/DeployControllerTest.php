<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DeployControllerTest extends TestCase
{
    protected function tearDown(): void
    {
        // config:cache/route:cache below write real files under bootstrap/cache/ —
        // clear them so a test run never leaves the local dev app running on
        // cached (and DEPLOY_KEY-testing-env-flavored) config afterwards.
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');

        putenv('DEPLOY_KEY');
        unset($_ENV['DEPLOY_KEY'], $_SERVER['DEPLOY_KEY']);

        parent::tearDown();
    }

    public function test_route_does_not_exist_without_a_deploy_key_configured(): void
    {
        // Default test environment has no DEPLOY_KEY set.
        $response = $this->get('/__deploy/whatever');

        $response->assertNotFound();
    }

    public function test_wrong_key_is_rejected(): void
    {
        putenv('DEPLOY_KEY=correct-key');
        $_ENV['DEPLOY_KEY'] = 'correct-key';
        $this->refreshApplication();

        $response = $this->get('/__deploy/wrong-key');

        $response->assertNotFound();
    }

    public function test_correct_key_runs_the_deploy_steps(): void
    {
        putenv('DEPLOY_KEY=correct-key');
        $_ENV['DEPLOY_KEY'] = 'correct-key';
        $this->refreshApplication();

        $response = $this->get('/__deploy/correct-key');

        $response->assertOk();
        $response->assertSee('php artisan migrate', false);
        $response->assertSee('php artisan db:seed', false);
        $response->assertSee('php artisan config:cache', false);
        $response->assertSee('php artisan route:cache', false);
        $response->assertSee('php artisan view:cache', false);
    }
}
