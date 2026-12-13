<?php

namespace GPTforJoomla\Component\FFExplorer\Administrator\Dispatcher;

use GPTforJoomla\Component\FFExplorer\Administrator\Helper\Logs;
use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Dispatcher\ComponentDispatcher;
use Joomla\CMS\Language\Text;
use Throwable;

defined('_JEXEC') or die('Restricted access');

final class Dispatcher extends ComponentDispatcher
{
    protected $option = 'com_ffexplorer';

    protected function checkAccess(): void
    {
        if (!$this->app->isClient('administrator')) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        parent::checkAccess();
    }

    public function dispatch(): void
    {
        try {
            parent::dispatch();
        } catch (NotAllowed $error) {
            Logs::error('COM_FFEXPLORER_ERROR_NOT_ALLOWED (403)');
            throw $error;
        } catch (Throwable $error) {
            Logs::exception($error, 'FF Explorer dispatch');
            throw $error;
        }
    }
}
