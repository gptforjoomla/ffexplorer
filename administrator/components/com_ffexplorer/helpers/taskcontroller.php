<?php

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
            $this->response('error', $error->getMessage(), $error->getCode());
        } catch (Throwable $error) {
            Log::addLogger(array('text_file' => 'com_ffexplorer.errors.php'), Log::ERROR, array('com_ffexplorer'));
            Log::add($error->getMessage(), Log::ERROR, 'com_ffexplorer');
            $this->response('error', 'The operation failed. Check the Joomla log.', 500);
        }
    }

    protected function authorize($area, $write = false)
    {
        if (!FfexplorerPermissions::allows($area, $write)) {
            throw new FfexplorerRequestException('You are not allowed to perform this operation.', 403);
        }

        if ($this->input->getMethod() !== 'POST' || !parent::checkToken('post', false)) {
            throw new FfexplorerRequestException('Invalid request token.', 403);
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
            $json = '{"error":"Could not encode the operation result."}';
            $status = 500;
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo $json;
        $this->app->close();
    }
}
