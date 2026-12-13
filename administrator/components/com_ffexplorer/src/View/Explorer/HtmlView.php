<?php

/**
 * @package     FF Explorer
 * @subpackage  com_ffexplorer
 *
 * @copyright   https://github.com/trananhmanh89/ffexplorer
 * @license     MIT
 */

namespace GPTforJoomla\Component\FFExplorer\Administrator\View\Explorer;

use GPTforJoomla\Component\FFExplorer\Administrator\Helper\Logs;
use GPTforJoomla\Component\FFExplorer\Administrator\Helper\Paths;
use GPTforJoomla\Component\FFExplorer\Administrator\Helper\Permissions;
use GPTforJoomla\Component\FFExplorer\Administrator\Helper\RequestException;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;

defined('_JEXEC') or die('Restricted access');

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $app = Factory::getApplication();
        $doc = $this->getDocument();
        ToolbarHelper::title(Text::_('COM_FFEXPLORER'));
        $doc->getToolbar()->preferences('com_ffexplorer');

        $assets = 'media/com_ffexplorer/explorer/';
        $assetUrl = Uri::root() . $assets;
        $assetDirectory = JPATH_PUBLIC . '/' . $assets;
        $doc->getWebAssetManager()
            ->useScript('jquery')
            ->useScript('jquery-noconflict')
            ->useScript('keepalive')
            ->registerAndUseStyle('com_ffexplorer.app', $assetUrl . 'app.css', [
                'version' => (string) filemtime($assetDirectory . 'app.css'),
            ])
            ->registerAndUseScript(
                'com_ffexplorer.app',
                $assetUrl . 'app.js',
                ['version' => (string) filemtime($assetDirectory . 'app.js')],
                ['defer' => true],
                ['core', 'jquery']
            );

        $csrfToken = $app->getFormToken();
        $language = $app->getLanguage();

        $english = LanguageHelper::parseIniFile(dirname(__DIR__, 3) . '/language/en-GB/com_ffexplorer.ini');
        foreach (array_keys($english) as $key) {
            if (str_starts_with($key, 'COM_FFEXPLORER_UI_')) {
                Text::script($key);
            }
        }

        $filesRead = Permissions::allows('files');
        $rootLabel = null;
        $rootId = '';

        if ($filesRead) {
            try {
                $paths = Paths::configured();
                $rootLabel = mb_scrub($paths->label(), 'UTF-8');
                $rootId = $paths->identifier($app->get('secret'));
            } catch (RequestException $error) {
                // Keep the database and component options available if the root is removed.
                Logs::error('Configured file root: ' . $error->getMessage());
            }
        }

        $data = array(
            'path' => array(
                'ajax' => Uri::base() . '?option=com_ffexplorer',
                'assets' => $assetUrl,
            ),
            'params' => array(
                $csrfToken => 1,
                'fileRoot' => $rootId,
            ),
            'permissions' => array(
                'filesRead' => $filesRead,
                'filesWrite' => Permissions::allows('files', true),
                'databaseRead' => Permissions::allows('database'),
                'databaseWrite' => Permissions::allows('database', true),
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
            'db' => $app->get('db'),
        );

        $doc->addScriptOptions('com_ffexplorer', $data);
        parent::display($tpl);
    }
}
