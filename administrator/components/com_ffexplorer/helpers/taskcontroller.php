<?php

use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;

defined('_JEXEC') or die('Restricted access');

require_once __DIR__ . '/permissions.php';
require_once __DIR__ . '/requestexception.php';

abstract class FfexplorerTaskController extends BaseController
{
    public function execute($task)
    {
        try {
            return parent::execute($task);
        } catch (FfexplorerRequestException $error) {
            $this->response('error', Text::_($error->getMessage()), $error->getCode());
        } catch (Throwable $error) {
            $this->logError($error->getMessage());
            $this->response('error', Text::_('COM_FFEXPLORER_ERROR_OPERATION_FAILED'), 500);
        }
    }

    protected function logError(string $message): void
    {
        try {
            Log::addLogger(array('text_file' => 'com_ffexplorer.errors.php'), Log::ERROR, array('com_ffexplorer'));
            Log::add($message, Log::ERROR, 'com_ffexplorer');
        } catch (Throwable) {
            error_log('com_ffexplorer ' . $message);
        }
    }

    protected function authorize($area, $write = false)
    {
        if (!FfexplorerPermissions::allows($area, $write)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_NOT_ALLOWED', 403);
        }

        if ($this->input->getMethod() !== 'POST' || !parent::checkToken('post', false)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_TOKEN', 403);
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
            $json = json_encode(array('error' => Text::_('COM_FFEXPLORER_ERROR_JSON_ENCODE')), JSON_INVALID_UTF8_SUBSTITUTE);
            $status = 500;
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo $json;
        $this->app->close();
    }
}
