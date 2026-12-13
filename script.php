<?php

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Version;

defined('_JEXEC') or die('Restricted access');

return new class implements InstallerScriptInterface {
    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type !== 'uninstall' && !(new Version())->isCompatible('6.0.0')) {
            $app = Factory::getApplication();
            $folder = (string) $adapter->getManifest()->administration->files['folder'];
            $app->getLanguage()->load('com_ffexplorer.sys', $adapter->getParent()->getPath('source') . '/' . $folder);
            $app->enqueueMessage(Text::_('COM_FFEXPLORER_ERROR_JOOMLA_VERSION'), 'error');

            return false;
        }

        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }
};
