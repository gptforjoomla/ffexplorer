<?php

/**
 * @package     FF Explorer
 * @subpackage  com_ffexplorer
 *
 * @copyright   https://github.com/trananhmanh89/ffexplorer
 * @license     MIT
 */

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;

defined('_JEXEC') or die('Restricted access');

require_once __DIR__ . '/../../helpers/permissions.php';
require_once __DIR__ . '/../../helpers/paths.php';
require_once __DIR__ . '/../../helpers/logs.php';

class FfexplorerViewExplorer extends HtmlView
{
    public function display($tpl = null)
    {
        ToolbarHelper::title(Text::_('COM_FFEXPLORER'));
        ToolbarHelper::preferences('com_ffexplorer');

        HTMLHelper::_('jquery.framework');
        HTMLHelper::_('behavior.core');
        HTMLHelper::_('behavior.keepalive');

        $xml = simplexml_load_file(JPATH_ADMINISTRATOR . '/components/com_ffexplorer/ffexplorer.xml');

        HTMLHelper::script('administrator/components/com_ffexplorer/assets/explorer/dist/app.js', array('version' => (string) $xml->version));
        HTMLHelper::stylesheet('administrator/components/com_ffexplorer/assets/explorer/dist/app.css', array('version' => (string) $xml->version));
        $doc = $this->document;
        $doc->addScriptOptions('ffexplorer_max_file_size_upload', ini_get('upload_max_filesize'));

        $csrfToken = Session::getFormToken();
        
        $language = Factory::getApplication()->getLanguage();

        $english = LanguageHelper::parseIniFile(dirname(__DIR__, 2) . '/language/en-GB/com_ffexplorer.ini');
        foreach (array_keys($english) as $key) {
            if (str_starts_with($key, 'COM_FFEXPLORER_UI_')) {
                Text::script($key);
            }
        }

        $config = Factory::getConfig();
        $filesRead = FfexplorerPermissions::allows('files');
        $rootLabel = null;
        $rootId = '';

        if ($filesRead) {
            try {
                $paths = FfexplorerPaths::configured();
                $rootLabel = $paths->label();
                $rootId = $paths->identifier($config->get('secret'));
            } catch (FfexplorerRequestException $error) {
                // Keep the database and component options available if the root is removed.
                FfexplorerLogs::error('Configured file root: ' . $error->getMessage());
            }
        }

        $data = array(
            'path' => array(
                'ajax' => Uri::base() . '?option=com_ffexplorer',
                'root' => Uri::root(),
            ),
            'params' => array(
                $csrfToken => 1,
                'fileRoot' => $rootId,
            ),
            'permissions' => array(
                'filesRead' => $filesRead,
                'filesWrite' => FfexplorerPermissions::allows('files', true),
                'databaseRead' => FfexplorerPermissions::allows('database'),
                'databaseWrite' => FfexplorerPermissions::allows('database', true),
            ),
            'fileRootLabel' => $rootLabel,
            'maxFileSizeUpload' => ini_get('upload_max_filesize'),
            'uploadForm' => implode('', array(
                '<form class="context-download-file d-none" action="' . Uri::base() . '?option=com_ffexplorer" method="post">',
                    '<input type="hidden" name="option" value="com_ffexplorer">',
                    '<input type="hidden" name="task" value="explorer.download">',
                    '<input type="hidden" name="path" value="" class="file-path">',
                    '<input type="hidden" name="fileRoot" value="' . $rootId . '">',
                    '<input type="hidden" name="'.$csrfToken.'" value="1">',
                '</form>',
            )),
            'locale' => $language->getTag(),
            'db' => $config->get('db'),
        );

        $doc->addScriptDeclaration(';var FF_EXPLORER_DATA = ' . json_encode($data, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) . ';');
        parent::display($tpl);
    }
}
