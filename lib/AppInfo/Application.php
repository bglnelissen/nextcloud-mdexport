<?php

declare(strict_types=1);

namespace OCA\MdExport\AppInfo;

// Load Composer dependencies (league/commonmark, mpdf, phpword, etc.)
require_once __DIR__ . '/../../vendor/autoload.php';

use OCA\MdExport\Listener\LoadExportListener;
use OCA\MdExport\Settings\Personal;
use OCA\MdExport\Settings\PersonalSection;
use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {

    public const APP_ID = 'mdexport';

    public function __construct() {
        parent::__construct(self::APP_ID);
    }

    public function register(IRegistrationContext $context): void {
        $context->registerEventListener(
            LoadAdditionalScriptsEvent::class,
            LoadExportListener::class,
        );

        $context->registerSettings(Personal::class);
        $context->registerSettingsSection(PersonalSection::class, 'personal');
    }

    public function boot(IBootContext $context): void {
    }
}
