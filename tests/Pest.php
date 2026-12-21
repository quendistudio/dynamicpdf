<?php

use Backend\Facades\BackendAuth;
use Backend\Models\User;
use Quendistudio\DynamicPDF\Tests\TestCase;

pest()->extend(TestCase::class)
    ->beforeEach(fn () => $this->setUpOctoberPlugin())
    ->afterEach(function () {
        try {
            BackendAuth::logout();
        } finally {
            $this->tearDownOctoberPlugin();
        }
    })
    ->in(__DIR__);

/**
 * @param  array<int, string>  $permissions  codes without the plugin prefix
 */
function actingAsPdfUserWith(array $permissions): User
{
    $granted = ['general.backend' => 1];

    foreach ($permissions as $permission) {
        $granted['quendistudio.dynamicpdf.' . $permission] = 1;
    }

    /** @var User $user */
    $user = User::create([
        'login' => 'permissions-' . uniqid(),
        'email' => uniqid() . '@example.com',
        'password' => 'Password!123456',
        'password_confirmation' => 'Password!123456',
        'first_name' => 'Permission',
        'last_name' => 'Tests',
        'permissions' => $granted,
    ]);

    BackendAuth::login($user);

    return $user;
}

function useLegacyDynamicPdfTables(): void
{
    (new Quendistudio\DynamicPDF\Updates\LegacyDynamicPdfSchema())->renameTablesToLegacy();
}

function applyQuendistudioDynamicPdfSchema(): void
{
    dynamicPdfUpdate('20261221_0001_quendistudio_schema_identity.php')->up();
}

function dynamicPdfUpdate(string $script): object
{
    return (new \Winter\Storm\Database\Updater)->resolve(
        plugins_path('quendistudio/dynamicpdf/updates/' . $script)
    );
}

/**
 * @param  array<int, string>  $except  codes without the plugin prefix
 */
function actingAsPdfManager(array $except = []): User
{
    return actingAsPdfUserWith(array_diff([
        'manage_templates',
        'manage_templates.create',
        'manage_templates.update',
        'manage_templates.delete',
        'manage_templates.preview',
        'manage_layouts',
        'manage_layouts.create',
        'manage_layouts.update',
        'manage_layouts.delete',
        'manage_layouts.preview',
    ], $except));
}
