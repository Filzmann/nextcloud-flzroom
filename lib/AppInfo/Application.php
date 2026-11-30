<?php

declare(strict_types=1);

namespace OCA\FlzRooms\AppInfo;

use OCA\FlzRooms\Listener\IntegrationCapabilityQueryListener;
use OCA\FlzRooms\Listener\StandaloneNavigationListener;use OCA\FlzRooms\Listener\UserDeletedLayoutListener;

use OCA\FlzRooms\Notification\Notifier;
use OCA\FlzRooms\Privacy\RoomPrivacyProviderListener;
use OCA\FlzRooms\Privacy\RoomRetentionExecutionProviderListener;
use OCA\FlzRooms\Privacy\RoomPersonalDataProviderListener;
use OCA\FlzRooms\Privacy\RoomProcessingMetadataProviderListener;
use OCA\FlzRooms\Permission\RoomPermissionProviderListener;
use OCA\FlzRooms\Repository\TemporaryAdminAccessRepository;
use OCA\FlzRooms\Repository\TemporaryAdminAccessRepositoryInterface;
use OCA\FlzRooms\Service\TemporaryAdminAccessChecker;
use OCA\FlzRooms\Service\TemporaryAdminAccessService;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterRetentionProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V2\RegisterRetentionExecutionProvidersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilityQueryEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use OCP\User\Events\UserDeletedEvent;

/** Zweck: Registriert Raumfähigkeiten und Standalone-Navigation im Nextcloud-Bootstrap. */
final class Application extends App implements IBootstrap
{
    public const APP_ID = AppId::VALUE;

    public function __construct(array $urlParams = [])
    {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void
    {
        // Only register Organization provider event listeners if the provider classes exist
        // Standalone-Zustand: Provider fehlt -> Event-Registrierung überspringen
        if (class_exists(IntegrationCapabilityQueryEvent::class)) {
            $context->registerEventListener(
                IntegrationCapabilityQueryEvent::class,
                IntegrationCapabilityQueryListener::class
            );
        }

        $context->registerEventListener(
            RegisterPersonalDataProvidersEvent::class,
            RoomPersonalDataProviderListener::class
        );
        $context->registerEventListener(
            RegisterProcessingMetadataProvidersEvent::class,
            RoomProcessingMetadataProviderListener::class
        );
        $context->registerEventListener(
            RegisterPermissionProvidersEvent::class,
            RoomPermissionProviderListener::class
        );
        $context->registerEventListener(RegisterRetentionProvidersEvent::class, RoomPrivacyProviderListener::class);
        $context->registerEventListener(
            RegisterRetentionExecutionProvidersEvent::class,
            RoomRetentionExecutionProviderListener::class
        );
        $context->registerEventListener(
            LoadAdditionalEntriesEvent::class,
            StandaloneNavigationListener::class
        );
        $context->registerEventListener(UserDeletedEvent::class, UserDeletedLayoutListener::class);
        $context->registerNotifierService(Notifier::class);
        $context->registerServiceAlias(TemporaryAdminAccessChecker::class, TemporaryAdminAccessService::class);
        $context->registerServiceAlias(
            TemporaryAdminAccessRepositoryInterface::class,
            TemporaryAdminAccessRepository::class
        );
    }

    public function boot(IBootContext $context): void
    {
    }
}
