<?php

namespace GPTforJoomla\Component\FFExplorer\Administrator\Rule;

use GPTforJoomla\Component\FFExplorer\Administrator\Helper\Paths;
use GPTforJoomla\Component\FFExplorer\Administrator\Helper\RequestException;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;
use SimpleXMLElement;

defined('_JEXEC') or die('Restricted access');

class RootFolderRule extends FormRule
{
    public function test(SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null): bool
    {
        $value = $value ?? '';
        $current = ComponentHelper::getParams('com_ffexplorer')->get('root_folder', '');
        if ($value !== $current && !Factory::getApplication()->getIdentity()?->authorise('core.admin')) {
            return false;
        }

        try {
            Paths::fromSetting($value);

            return true;
        } catch (RequestException) {
            return false;
        }
    }
}
