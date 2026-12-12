<?php

use Joomla\CMS\Factory;

defined('_JEXEC') or die('Restricted access');

final class FfexplorerPermissions
{
    public static function allows($area, $write = false)
    {
        $user = Factory::getUser();

        if (!$user->authorise('core.manage', 'com_ffexplorer')) {
            return false;
        }

        if ($user->authorise('core.admin')) {
            return true;
        }

        return !$write && $user->authorise($area . '.read', 'com_ffexplorer');
    }
}
