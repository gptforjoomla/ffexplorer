<?php

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;

defined('_JEXEC') or die('Restricted access');

require_once __DIR__ . '/paths.php';

class JFormRuleFfexplorerroot extends FormRule
{
    public function test(SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        $value = $value ?? '';
        $current = ComponentHelper::getParams('com_ffexplorer')->get('root_folder', '');
        if ($value !== $current && !Factory::getUser()->authorise('core.admin')) {
            return false;
        }

        try {
            FfexplorerPaths::fromSetting($value);

            return true;
        } catch (FfexplorerRequestException $error) {
            return false;
        }
    }
}
