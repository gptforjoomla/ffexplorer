<?php

namespace GPTforJoomla\Component\FFExplorer\Administrator\Controller;

use GPTforJoomla\Component\FFExplorer\Administrator\Helper\Logs;
use GPTforJoomla\Component\FFExplorer\Administrator\Helper\Permissions;
use GPTforJoomla\Component\FFExplorer\Administrator\Helper\RequestException;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Throwable;

defined('_JEXEC') or die('Restricted access');

abstract class TaskController extends BaseController
{
    public function execute($task)
    {
        try {
            return parent::execute($task);
        } catch (RequestException $error) {
            $status = $error->getCode() ?: 400;
            Logs::error(sprintf(
                '%s::%s: %s (%d)',
                static::class,
                $this->doTask ?? 'execute',
                $error->getMessage(),
                $status
            ));
            $this->response('error', Text::_($error->getMessage()), $status);
        } catch (Throwable $error) {
            Logs::exception($error, static::class . '::' . ($this->doTask ?? 'execute'));
            $this->response('error', Text::_('COM_FFEXPLORER_ERROR_OPERATION_FAILED'), 500);
        }
    }

    protected function authorize($area, $write = false)
    {
        if (!Permissions::allows($area, $write)) {
            throw new RequestException('COM_FFEXPLORER_ERROR_NOT_ALLOWED', 403);
        }

        if ($this->input->getMethod() !== 'POST' || !parent::checkToken('post', false)) {
            throw new RequestException('COM_FFEXPLORER_ERROR_INVALID_TOKEN', 403);
        }
    }

    protected function response($type, $data, $status = 200)
    {
        $this->sendJson(array($type => $data), $status ?: 400);
    }

    protected function sendJson($data, $status = 200)
    {
        $json = json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);

        if ($json === false) {
            Logs::error('COM_FFEXPLORER_ERROR_JSON_ENCODE');
            $json = json_encode(array('error' => Text::_('COM_FFEXPLORER_ERROR_JSON_ENCODE')), JSON_INVALID_UTF8_SUBSTITUTE);
            $status = 500;
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo $json;
        $this->app->close();
    }
}
