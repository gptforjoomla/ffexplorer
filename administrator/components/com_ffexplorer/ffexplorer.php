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

require_once __DIR__ . '/helpers/logs.php';

$app = Factory::getApplication();
$app->getLanguage()->load('com_ffexplorer', __DIR__);

if (!Factory::getUser()->authorise('core.manage', 'com_ffexplorer'))
{
    FfexplorerLogs::error('COM_FFEXPLORER_ERROR_NOT_ALLOWED (403)');
    throw new Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
}

try {
    $controller = BaseController::getInstance('ffexplorer');
    $controller->execute($app->input->get('task'));
    $controller->redirect();
} catch (Throwable $error) {
    FfexplorerLogs::exception($error, 'FF Explorer dispatch');
    throw $error;
}
