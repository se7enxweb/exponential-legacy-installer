<?php
/**
 * File containing the ExponentialExtensionInstaller class.
 *
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 */

namespace eZ\Publish\Composer;

use Composer\Package\PackageInterface;

/**
 * Installer for Exponential (legacy) extensions.
 *
 * Places every package of type `exponential-extension` or `ezpublish-legacy-extension`
 * in <legacy dir>/extension/<name>. Both types are supported for good: `exponential-extension`
 * is the current name, `ezpublish-legacy-extension` the original one, and extensions of
 * either type install side by side in the same project.
 *
 * This class has its own name (rather than only a changed LegacyExtensionInstaller) on purpose:
 * when Composer updates this plugin from 2.2.5 or older in the same run that installs an
 * `exponential-extension`, the old LegacyExtensionInstaller class is already loaded and cannot be
 * replaced, while a class with a new name is loaded from the new version.
 */
class ExponentialExtensionInstaller extends LegacyInstaller
{
    /**
     * The Composer package types installed as extensions.
     */
    const PACKAGE_TYPES = array( 'exponential-extension', 'ezpublish-legacy-extension' );

    /**
     * The `extra` keys that name the extension directory, in order of precedence.
     */
    const EXTENSION_NAME_KEYS = array( 'exponential-extension-name', 'ezpublish-legacy-extension-name' );

    public function supports( $packageType )
    {
        return in_array( $packageType, self::PACKAGE_TYPES, true );
    }

    public function getInstallPath( PackageInterface $package )
    {
        $extensionName = null;
        $extra = $package->getExtra();
        foreach ( self::EXTENSION_NAME_KEYS as $key )
        {
            if ( isset( $extra[$key] ) && is_string( $extra[$key] ) && $extra[$key] !== '' )
            {
                $extensionName = $extra[$key];
                break;
            }
        }

        if ( $extensionName === null )
        {
            list( $vendor, $extensionName ) = explode( '/', $package->getPrettyName(), 2 );
        }

        $extensionInstallPath = parent::getInstallPath( $package ) . '/extension/' . $extensionName;
        if ( $this->io->isVerbose() )
        {
            $this->io->write( "Exponential extension directory is '$extensionInstallPath'" );
        }

        return $extensionInstallPath;
    }
}
