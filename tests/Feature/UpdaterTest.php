<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Updater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class UpdaterTest extends TestCase
{
    use RefreshDatabase;

    /** A throwaway site: [base, public]. public_html puts the public files in a folder beside the app. */
    private function fakeSite(bool $publicHtml = false): array
    {
        $root = sys_get_temp_dir().'/cr-site-'.uniqid();
        $base = $publicHtml ? $root.'/app' : $root;
        $public = $publicHtml ? $root.'/public_html' : $root.'/public';
        foreach ([$base.'/app', $base.'/storage/app', $public, $base.'/bootstrap/cache', $base.'/public'] as $d) {
            File::ensureDirectoryExists($d);
        }
        file_put_contents($base.'/.env', 'APP_KEY=keep-me');
        file_put_contents($base.'/app/Same.php', 'same');
        file_put_contents($base.'/app/Old.php', 'old');
        file_put_contents($base.'/storage/app/upload.txt', 'customer upload');
        file_put_contents($base.'/version.json', json_encode(['tag' => 'release-20260101-000000']));

        return [$base, $public];
    }

    private function fakeZip(array $files): string
    {
        $path = sys_get_temp_dir().'/cr-zip-'.uniqid().'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        foreach ($files as $name => $body) {
            $zip->addFromString($name, $body);
        }
        $zip->close();

        return $path;
    }

    private function admin(): User
    {
        $u = User::factory()->create(['password' => 'secret-password-1']);
        $u->forceFill(['is_admin' => true])->save();

        return $u;
    }

    public function test_installs_a_package_keeps_settings_uploads_and_database_and_can_undo_it(): void
    {
        [$base, $public] = $this->fakeSite();
        file_put_contents($base.'/database.sqlite', 'data');
        $zip = $this->fakeZip([
            'artisan' => '#!php', 'vendor/autoload.php' => '<?php', 'version.json' => json_encode(['tag' => 'release-20260201-000000']),
            'app/Same.php' => 'same', 'app/Old.php' => 'new', 'app/Added.php' => 'added',
            '.env' => 'APP_KEY=attacker', 'storage/app/upload.txt' => 'overwritten', 'database.sqlite' => 'wiped', 'public/index.php' => 'idx',
        ]);
        $u = new Updater($base, $public);

        $r = $u->install($zip);

        $this->assertSame('release-20260201-000000', $r['to']);
        $this->assertSame('new', file_get_contents($base.'/app/Old.php'));
        $this->assertSame('added', file_get_contents($base.'/app/Added.php'));
        $this->assertSame('APP_KEY=keep-me', file_get_contents($base.'/.env'));
        $this->assertSame('customer upload', file_get_contents($base.'/storage/app/upload.txt'));
        $this->assertSame('data', file_get_contents($base.'/database.sqlite'));
        $this->assertSame('idx', file_get_contents($public.'/index.php'));
        $this->assertSame('release-20260201-000000', $u->current()['tag']);

        $u->restore($r['backup']);
        $this->assertSame('old', file_get_contents($base.'/app/Old.php'));
        $this->assertFileDoesNotExist($base.'/app/Added.php');
        $this->assertSame('release-20260101-000000', $u->current()['tag']);
    }

    public function test_refuses_a_package_that_is_not_a_release_unsafe_or_for_another_layout(): void
    {
        [$base, $public] = $this->fakeSite();
        $u = new Updater($base, $public);
        $bad = [
            ['no version information', ['artisan' => 'x', 'vendor/autoload.php' => 'x'], null],
            ['folder layout', ['version.json' => '{"tag":"t"}', 'vendor/autoload.php' => 'x'], null],
            ['unsafe', ['version.json' => '{"tag":"t"}', 'artisan' => 'x', 'vendor/autoload.php' => 'x', 'app/../../evil.php' => 'x'], null],
            ['not other-tag', ['version.json' => '{"tag":"t"}', 'artisan' => 'x', 'vendor/autoload.php' => 'x'], 'other-tag'],
        ];
        foreach ($bad as [$message, $files, $tag]) {
            try {
                $u->inspect($this->fakeZip($files), $tag);
                $this->fail("Accepted a package that should fail with: {$message}");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function test_public_html_layout_places_files_and_keeps_the_hosts_htaccess(): void
    {
        [$base, $public] = $this->fakeSite(true);
        file_put_contents($public.'/.htaccess', 'cpanel php handler');
        $zip = $this->fakeZip([
            'app/artisan' => 'x', 'app/vendor/autoload.php' => '<?php', 'app/version.json' => json_encode(['tag' => 'release-20260201-000000']),
            'app/app/Old.php' => 'new', 'app/public/index.php' => 'must-not-land', 'public_html/index.php' => 'front', 'public_html/.htaccess' => 'laravel rules', 'public_html/css/a.css' => 'a{}',
        ]);
        $u = new Updater($base, $public);

        $this->assertSame('public_html', $u->layout());
        $this->assertSame('courier-release-public_html.zip', $u->assetName());
        $u->install($zip);

        $this->assertSame('new', file_get_contents($base.'/app/Old.php'));
        $this->assertSame('front', file_get_contents($public.'/index.php'));
        $this->assertSame('a{}', file_get_contents($public.'/css/a.css'));
        $this->assertSame('cpanel php handler', file_get_contents($public.'/.htaccess'));
        $this->assertFileDoesNotExist($base.'/public/index.php');
    }

    public function test_rolls_back_when_a_file_cannot_be_written(): void
    {
        [$base, $public] = $this->fakeSite();
        mkdir($base.'/app/Old.php.gw-new');   // a directory where the temporary file must go
        $zip = $this->fakeZip(['artisan' => 'x', 'vendor/autoload.php' => '<?php', 'version.json' => '{"tag":"release-20260201-000000"}', 'app/Added.php' => 'added', 'app/Old.php' => 'new']);
        $u = new Updater($base, $public);

        try {
            $u->install($zip);
            $this->fail('The install should have failed.');
        } catch (\Throwable) {
        }
        $this->assertSame('old', file_get_contents($base.'/app/Old.php'));
        $this->assertFileDoesNotExist($base.'/app/Added.php');
        $this->assertNull($u->job());
    }

    public function test_reads_the_newest_release_picks_this_layouts_asset_and_checks_the_fingerprint(): void
    {
        [$base, $public] = $this->fakeSite();
        $body = file_get_contents($this->fakeZip(['artisan' => 'x', 'vendor/autoload.php' => '<?php', 'version.json' => '{"tag":"release-20260201-000000"}']));
        Http::fake([
            'api.github.com/repos/*/releases/latest' => Http::response(['tag_name' => 'release-20260201-000000', 'name' => 'v', 'body' => 'notes', 'assets' => [
                ['id' => 7, 'name' => 'courier-release.zip', 'size' => strlen($body), 'digest' => 'sha256:'.hash('sha256', $body)],
                ['id' => 8, 'name' => 'courier-release-public_html.zip', 'size' => 1],
            ]]),
            'api.github.com/repos/*/releases/assets/7' => Http::response($body),
        ]);
        $u = new Updater($base, $public);

        $latest = $u->latest();
        $this->assertSame(7, $latest['asset_id']);
        $this->assertTrue($u->isNewer($latest));
        $this->assertSame('release-20260201-000000.zip', basename($u->download($latest)));

        $latest['digest'] = str_repeat('0', 64);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('fingerprint');
        $u->download($latest);
    }

    public function test_says_clearly_when_github_has_no_release_yet(): void
    {
        [$base, $public] = $this->fakeSite();
        Http::fake(['api.github.com/*' => Http::response([], 404)]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No releases were found');
        (new Updater($base, $public))->latest();
    }

    public function test_only_a_signed_in_admin_opens_the_system_page(): void
    {
        $this->get('/admin/system')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/system')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/system')->assertOk()->assertSee('Check for updates');
    }

    public function test_check_start_and_cancel_from_the_page_without_touching_real_files(): void
    {
        [$base, $public] = $this->fakeSite();
        $this->app->bind(Updater::class, fn () => new Updater($base, $public));
        Cache::forget('updates.latest');
        Http::fake(['api.github.com/repos/*/releases/latest' => Http::response(['tag_name' => 'release-20260301-120000', 'assets' => [['id' => 1, 'name' => 'courier-release.zip', 'size' => 1]]])]);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/system/check')->assertSessionHas('ok');
        $this->actingAs($admin)->get('/admin/system')->assertSee('A new version is ready');

        // Installing needs the admin's own password.
        $this->actingAs($admin)->post('/admin/system/update', ['password' => 'wrong'])->assertSessionHas('error');
        $this->assertNull((new Updater($base, $public))->job());

        $this->actingAs($admin)->post('/admin/system/update', ['password' => 'secret-password-1'])->assertRedirect('/admin/system/progress');
        $this->assertSame('download', (new Updater($base, $public))->job()['phase']);

        $this->actingAs($admin)->post('/admin/system/cancel')->assertRedirect('/admin/system');
        $this->assertNull((new Updater($base, $public))->job());
    }
}
