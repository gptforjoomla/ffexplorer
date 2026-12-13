<?php

namespace GPTforJoomla\Component\FFExplorer\Administrator\Helper;

use Joomla\CMS\Factory;

defined('_JEXEC') or die('Restricted access');

final class Permissions
{
    public static function allows($area, $write = false)
    {
        $user = Factory::getApplication()->getIdentity();

        if (!$user?->authorise('core.manage', 'com_ffexplorer')) {
            return false;
        }

        if ($user->authorise('core.admin')) {
            return true;
        }

        return !$write && $user->authorise($area . '.read', 'com_ffexplorer');
    }
}
