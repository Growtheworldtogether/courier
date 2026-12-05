<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Installer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    private string $lock;

    private string $keyFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lock = sys_get_temp_dir().'/cr-lock-'.uniqid();
        $this->keyFile = sys_get_temp_dir().'/cr-key-'.uniqid();
        config(['setup.lock' => $this->lock, 'setup.key_file' => $this->keyFile, 'setup.check_in_tests' => true]);
        Installer::forget();
    }

    protected function tearDown(): void
    {
        @unlink($this->lock);
        @unlink($this->keyFile);
        Installer::forget();
        parent::tearDown();
    }

    public function test_every_page_leads_to_setup_while_nothing_is_installed(): void
    {
        $this->get('/')->assertRedirect('/setup');
        $this->get('/admin/login')->assertRedirect('/setup');
        $this->get('/setup')->assertOk()->assertSee('Confirm you own this site');
    }

    public function test_a_site_that_already_has_an_account_counts_as_installed(): void
    {
        User::factory()->create();
        $this->get('/')->assertOk();
        $this->assertFileExists($this->lock);
        $this->get('/setup')->assertNotFound();
    }

    public function test_setup_disappears_once_the_lock_exists(): void
    {
        file_put_contents($this->lock, 'x');
        Installer::forget();
        $this->get('/setup/business')->assertNotFound();
        $this->post('/setup/key')->assertNotFound();
    }

    public function test_owner_key_is_required_away_from_the_server_itself(): void
    {
        $remote = ['REMOTE_ADDR' => '203.0.113.9'];
        $this->withServerVariables($remote)->get('/setup/key')->assertOk()->assertSee('install-key.txt');
        $this->withServerVariables($remote)->post('/setup/key', ['key' => 'WRONGKEY'])->assertSessionHasErrors('key');
        $this->withServerVariables($remote)->post('/setup/key', ['key' => strtolower(Installer::key())])->assertRedirect('/setup/check');
    }

    public function test_through_a_proxy_the_key_is_still_required_and_on_the_server_it_is_not(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->withHeader('X-Forwarded-For', '203.0.113.9')
            ->post('/setup/key', ['key' => 'WRONGKEY'])->assertSessionHasErrors('key');
        $this->flushHeaders();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post('/setup/key', [])->assertRedirect('/setup/check');
    }

    public function test_key_step_locks_after_five_wrong_tries(): void
    {
        $remote = ['REMOTE_ADDR' => '203.0.113.20'];
        foreach (range(1, 5) as $i) {
            $this->withServerVariables($remote)->post('/setup/key', ['key' => 'WRONGKEY'.$i]);
        }
        $this->withServerVariables($remote)->post('/setup/key', ['key' => Installer::key()])->assertSessionHasErrors('key');
        $this->assertStringContainsString('Too many tries', session('errors')->first('key'));
    }

    public function test_steps_open_only_in_order(): void
    {
        $this->get('/setup/admin')->assertRedirect('/setup/key');
        $this->post('/setup/admin', [])->assertForbidden();
    }

    public function test_business_answers_are_checked(): void
    {
        $this->withSession(['setup_done' => ['key' => true, 'check' => true]]);
        $good = ['name' => 'Harbor Express', 'legal_name' => 'Harbor Express LLC', 'url' => 'https://www.harbor.example', 'email' => 'hello@harbor.example',
            'brand_color' => '#351c15', 'brand_accent' => '#ffb500', 'tracking_prefix' => 'hx'];

        $this->post('/setup/business', [...$good, 'tracking_prefix' => 'H'])->assertSessionHasErrors('tracking_prefix');
        $this->post('/setup/business', [...$good, 'tracking_prefix' => 'H1 2'])->assertSessionHasErrors('tracking_prefix');
        $this->post('/setup/business', [...$good, 'brand_color' => 'brown'])->assertSessionHasErrors('brand_color');
        $this->post('/setup/business', [...$good, 'url' => 'not a url'])->assertSessionHasErrors('url');
        $this->post('/setup/business', $good)->assertRedirect('/setup/database');
    }

    public function test_administrator_password_rules(): void
    {
        $this->withSession(['setup_done' => ['key' => true, 'check' => true, 'business' => true, 'database' => true, 'email' => true]]);
        $this->post('/setup/admin', ['name' => 'Ana Ruiz', 'email' => 'ana@harbor.example', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post('/setup/admin', ['name' => 'Ana Ruiz', 'email' => 'ana@harbor.example', 'password' => 'Correct-Horse-9', 'password_confirmation' => 'Correct-Horse-9'])->assertRedirect('/setup/review');
    }

    public function test_the_env_writer_sets_adds_and_quotes_values(): void
    {
        $base = sys_get_temp_dir().'/cr-env-'.uniqid();
        mkdir($base);
        file_put_contents($base.'/.env', "APP_NAME=Old\n# MAIL_HOST=x\n");
        $this->app->setBasePath($base);
        try {
            Installer::writeEnv(['APP_NAME' => 'Harbor Express', 'MAIL_HOST' => 'smtp.example', 'DB_PASSWORD' => 'p@ss word$']);
            $env = file_get_contents($base.'/.env');
        } finally {
            $this->app->setBasePath(dirname(__DIR__, 2));
            @unlink($base.'/.env');
            @rmdir($base);
        }
        $this->assertStringContainsString('APP_NAME="Harbor Express"', $env);
        $this->assertStringContainsString('MAIL_HOST=smtp.example', $env);
        $this->assertStringNotContainsString('# MAIL_HOST', $env);
        $this->assertStringContainsString('DB_PASSWORD="p@ss word\$"', $env);
    }
}
