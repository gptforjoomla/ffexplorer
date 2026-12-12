<?php

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\Database\DatabaseInterface;

defined('_JEXEC') or die('Restricted access');

return new class implements InstallerScriptInterface {
    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $legacy = 'https://raw.githubusercontent.com/trananhmanh89/ff-update-server/master/com_ffexplorer.xml';

        $query = $db->getQuery(true)
            ->select($db->quoteName('extension_id'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_ffexplorer'));
        $extensionId = (int) $db->setQuery($query)->loadResult();

        $query = $db->getQuery(true)
            ->select($db->quoteName('update_site_id'))
            ->from($db->quoteName('#__update_sites'))
            ->where($db->quoteName('location') . ' = ' . $db->quote($legacy));
        $sites = $db->setQuery($query)->loadColumn();

        if (!$extensionId || !$sites) {
            return true;
        }

        $db->transactionStart();

        try {
            foreach (['#__updates', '#__update_sites_extensions'] as $table) {
                $query = $db->getQuery(true)
                    ->delete($db->quoteName($table))
                    ->where($db->quoteName('extension_id') . ' = ' . $extensionId)
                    ->whereIn($db->quoteName('update_site_id'), $sites);
                $db->setQuery($query)->execute();
            }

            // Joomla checks enabled sites even if they have no linked extensions.
            $linkedSites = $db->getQuery(true)
                ->select($db->quoteName('update_site_id'))
                ->from($db->quoteName('#__update_sites_extensions'));
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__update_sites'))
                ->set($db->quoteName('enabled') . ' = 0')
                ->whereIn($db->quoteName('update_site_id'), $sites)
                ->where($db->quoteName('update_site_id') . ' NOT IN (' . $linkedSites . ')');
            $db->setQuery($query)->execute();

            $db->transactionCommit();
        } catch (Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }

        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }
};
