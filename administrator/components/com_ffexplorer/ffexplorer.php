<?php

/**
 * @package     FF Explorer
 * @subpackage  com_ffexplorer
 *
 * @copyright   https://github.com/trananhmanh89/ffexplorer
 * @license     MIT
 */


use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

defined('_JEXEC') or die('Restricted access');

$app = Factory::getApplication();
$app->getLanguage()->load('com_ffexplorer', __DIR__);

if (!Factory::getUser()->authorise('core.manage', 'com_ffexplorer')) 
{
    throw new Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
}

$controller = BaseController::getInstance('ffexplorer');
$controller->execute($app->input->get('task'));
$controller->redirect();
