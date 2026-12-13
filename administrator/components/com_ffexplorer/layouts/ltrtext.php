<?php

use Joomla\CMS\Layout\LayoutHelper;

defined('_JEXEC') or die('Restricted access');

$displayData['dataAttribute'] = ($displayData['dataAttribute'] ?? '') . ' dir="ltr"';
echo LayoutHelper::render('joomla.form.field.text', $displayData);
