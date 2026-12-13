<?php

namespace GPTforJoomla\Component\FFExplorer\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\PluginHelper;
use Throwable;

defined('_JEXEC') or die('Restricted access');

final class Logs
{
    public static function action(string $messageKey, array $metadata): void
    {
        try {
            if (!(int) ComponentHelper::getParams('com_ffexplorer')->get('log_actions', 1)
                || !ComponentHelper::isEnabled('com_actionlogs')
                || !PluginHelper::isEnabled('system', 'actionlogs')) {
                return;
            }

            $app = Factory::getApplication();
            $userId = (int) $app->getIdentity()->id;
            $model = $app->bootComponent('com_actionlogs')
                ->getMVCFactory()->createModel('Actionlog', 'Administrator', ['ignore_request' => true]);
            $metadata = array_map(static fn (string $value): string => mb_scrub($value, 'UTF-8'), $metadata);
            $model->addLog([$metadata], $messageKey, 'com_ffexplorer', $userId);
        } catch (Throwable $error) {
            self::exception($error, 'Recording action ' . $messageKey);
        }
    }

    public static function exception(Throwable $error, string $operation): void
    {
        // Driver and filesystem exception messages can contain submitted data.
        self::error(sprintf(
            '%s: %s (%d) at %s:%d',
            $operation,
            get_debug_type($error),
            $error->getCode(),
            basename($error->getFile()),
            $error->getLine()
        ));
    }

    public static function error(string $message): void
    {
        try {
            Log::addLogger(['text_file' => 'com_ffexplorer.errors.php'], Log::ERROR, ['com_ffexplorer']);
            Log::add($message, Log::ERROR, 'com_ffexplorer');
        } catch (Throwable) {
            error_log('com_ffexplorer ' . $message);
        }
    }
}
