<?php
/**
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */

namespace eZ\Publish\Composer\Tests;

use Composer\Composer;
use Composer\Config;
use Composer\Downloader\DownloadManager;
use Composer\Installer\InstallationManager;
use Composer\IO\NullIO;
use Composer\Package\Package;
use Composer\Package\RootPackage;
use Composer\Util\HttpDownloader;
use Composer\Util\Loop;
use eZ\Publish\Composer\ExponentialExtensionInstaller;
use eZ\Publish\Composer\InstallerPlugin;
use eZ\Publish\Composer\LegacyExtensionInstaller;
use eZ\Publish\Composer\LegacyKernelInstaller;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExponentialExtensionInstallerTest extends TestCase
{
    private $cwd;
    private $dir;

    protected function setUp(): void
    {
        $this->cwd = getcwd();
        $this->dir = sys_get_temp_dir() . '/' . uniqid( 'exp_installer_test_' );
        mkdir( $this->dir );
        chdir( $this->dir );
    }

    protected function tearDown(): void
    {
        chdir( $this->cwd );
        @rmdir( $this->dir );
    }

    private function composer( array $rootExtra = array() )
    {
        $composer = new Composer();
        $config = new Config( false, $this->dir );
        $config->merge( array( 'config' => array( 'vendor-dir' => $this->dir . '/vendor' ) ) );
        $composer->setConfig( $config );
        $root = new RootPackage( 'acme/project', '1.0.0.0', '1.0.0' );
        $root->setExtra( $rootExtra );
        $composer->setPackage( $root );
        $io = new NullIO();
        $composer->setDownloadManager( new DownloadManager( $io ) );
        $loop = new Loop( new HttpDownloader( $io, $config ) );
        $composer->setLoop( $loop );
        $composer->setInstallationManager( new InstallationManager( $loop, $io ) );

        return $composer;
    }

    private function package( $name, $type, array $extra = array() )
    {
        $package = new Package( $name, '1.0.0.0', '1.0.0' );
        $package->setType( $type );
        $package->setExtra( $extra );

        return $package;
    }

    public static function typeProvider()
    {
        return array(
            'new type' => array( 'exponential-extension', true ),
            'original type' => array( 'ezpublish-legacy-extension', true ),
            'kernel type' => array( 'ezpublish-legacy', false ),
            'library' => array( 'library', false ),
            'near miss' => array( 'exponential-extensions', false ),
            'empty' => array( '', false ),
        );
    }

    /**
     * @dataProvider typeProvider
     */
    #[DataProvider('typeProvider')]
    public function testSupportsBothExtensionTypes( $type, $expected )
    {
        $installer = new ExponentialExtensionInstaller( new NullIO(), $this->composer() );
        $this->assertSame( $expected, $installer->supports( $type ) );
    }

    /**
     * @dataProvider typeProvider
     */
    #[DataProvider('typeProvider')]
    public function testLegacyClassNameBehavesTheSame( $type, $expected )
    {
        $installer = new LegacyExtensionInstaller( new NullIO(), $this->composer() );
        $this->assertSame( $expected, $installer->supports( $type ) );
    }

    public function testKernelInstallerStillSupportsOnlyTheKernelType()
    {
        $installer = new LegacyKernelInstaller( new NullIO(), $this->composer() );
        $this->assertTrue( $installer->supports( 'ezpublish-legacy' ) );
        $this->assertFalse( $installer->supports( 'exponential-extension' ) );
        $this->assertFalse( $installer->supports( 'ezpublish-legacy-extension' ) );
    }

    public function testBothTypesInstallIntoTheSameExtensionFolder()
    {
        $installer = new ExponentialExtensionInstaller( new NullIO(), $this->composer() );
        $this->assertSame( './extension/newext', $installer->getInstallPath( $this->package( 'acme/newext', 'exponential-extension' ) ) );
        $this->assertSame( './extension/oldext', $installer->getInstallPath( $this->package( 'acme/oldext', 'ezpublish-legacy-extension' ) ) );
    }

    public function testLegacyDirIsHonouredForBothTypes()
    {
        $installer = new ExponentialExtensionInstaller( new NullIO(), $this->composer( array( 'ezpublish-legacy-dir' => 'ezpublish_legacy/' ) ) );
        $this->assertSame( 'ezpublish_legacy/extension/newext', $installer->getInstallPath( $this->package( 'acme/newext', 'exponential-extension' ) ) );
        $this->assertSame( 'ezpublish_legacy/extension/oldext', $installer->getInstallPath( $this->package( 'acme/oldext', 'ezpublish-legacy-extension' ) ) );
    }

    public function testSymfonyProjectDefaultsToEzpublishLegacy()
    {
        $installer = new ExponentialExtensionInstaller( new NullIO(), $this->composer( array( 'symfony' => array( 'allow-contrib' => false ) ) ) );
        $this->assertSame( 'ezpublish_legacy/extension/newext', $installer->getInstallPath( $this->package( 'acme/newext', 'exponential-extension' ) ) );
    }

    public function testExtensionNameKeys()
    {
        $installer = new ExponentialExtensionInstaller( new NullIO(), $this->composer() );
        $this->assertSame( './extension/ezfind', $installer->getInstallPath(
            $this->package( 'acme/ezfind-ls', 'ezpublish-legacy-extension', array( 'ezpublish-legacy-extension-name' => 'ezfind' ) ) ) );
        $this->assertSame( './extension/ezfind', $installer->getInstallPath(
            $this->package( 'acme/ezfind-ls', 'exponential-extension', array( 'ezpublish-legacy-extension-name' => 'ezfind' ) ) ) );
        $this->assertSame( './extension/expfind', $installer->getInstallPath(
            $this->package( 'acme/ezfind-ls', 'exponential-extension', array( 'exponential-extension-name' => 'expfind' ) ) ) );
        $this->assertSame( './extension/expfind', $installer->getInstallPath(
            $this->package( 'acme/ezfind-ls', 'exponential-extension', array(
                'exponential-extension-name' => 'expfind', 'ezpublish-legacy-extension-name' => 'ezfind' ) ) ) );
    }

    public function testPluginRegistersAnInstallerForEveryType()
    {
        $composer = $this->composer();
        $plugin = new InstallerPlugin();
        $plugin->activate( $composer, new NullIO() );
        $manager = $composer->getInstallationManager();
        $this->assertInstanceOf( ExponentialExtensionInstaller::class, $manager->getInstaller( 'exponential-extension' ) );
        $this->assertInstanceOf( ExponentialExtensionInstaller::class, $manager->getInstaller( 'ezpublish-legacy-extension' ) );
        $this->assertInstanceOf( LegacyKernelInstaller::class, $manager->getInstaller( 'ezpublish-legacy' ) );
    }
}
