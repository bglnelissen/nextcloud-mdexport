<?php

declare(strict_types=1);

namespace OCA\MdExport\Listener;

use OCA\MdExport\AppInfo\Application;
use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Util;

/** @implements IEventListener<LoadAdditionalScriptsEvent> */
class LoadExportListener implements IEventListener {

    public function handle(Event $event): void {
        if (!$event instanceof LoadAdditionalScriptsEvent) {
            return;
        }

        Util::addScript(Application::APP_ID, 'mdexport-main', 'files');
        Util::addStyle(Application::APP_ID, 'mdexport-main');
    }
}
