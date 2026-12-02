<?php
/**
 * File containing the LegacyExtensionInstaller class.
 *
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 */

namespace eZ\Publish\Composer;

/**
 * Installer for legacy extensions, kept under its original name for code that refers to it.
 *
 * It behaves exactly like ExponentialExtensionInstaller: it supports both the
 * `exponential-extension` and the `ezpublish-legacy-extension` package types and places
 * them in the legacy extension folder.
 */
class LegacyExtensionInstaller extends ExponentialExtensionInstaller
{
}
