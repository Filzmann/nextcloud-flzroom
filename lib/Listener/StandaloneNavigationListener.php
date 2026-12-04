<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Listener;

use OCA\FlzRooms\AppInfo\AppId;
use OCP\App\IAppManager;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use OCP\INavigationManager;
use OCP\Server;
use Throwable;

/** @template-implements IEventListener<LoadAdditionalEntriesEvent> */
final class StandaloneNavigationListener implements IEventListener {
    private const SUITE_APP_ID = 'orgsuite';
    private const SUITE = 'flz';

    public function __construct(
        private IUserSession $userSession,
        private IAppManager $appManager,
        private INavigationManager $navigation,
        private IURLGenerator $url,
        private IL10N $l10n,
    ) {
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n->t($text);
    }

    public function handle(Event $event): void {
        if (!$event instanceof LoadAdditionalEntriesEvent) return;
        $user = $this->userSession->getUser();
        if ($user === null) return;
        
        // If orgsuite is NOT enabled for this user, show our own navigation entry
        if (!$this->appManager->isEnabledForUser(self::SUITE_APP_ID, $user)) {
            $this->registerOwnNavigation();
            return;
        }

        // OrgSuite IS enabled for this user
        // Check the SuiteMenuCapability: if menu_enabled === false, show our own entry
        // If capability is missing or throws, default to current behavior (no entry)
        try {
            /** @var \OC\CapabilitiesManager $manager */
            $manager = Server::get('\OC\CapabilitiesManager');
            $capabilities = $manager->getCapabilities();
            
            // Defensively check for the orgsuite capability and menu_enabled flag
            if (isset($capabilities['orgsuite']['menu_enabled'])
                && $capabilities['orgsuite']['menu_enabled'] === false) {
                $this->registerOwnNavigation();
                return;
            }

            // menu_apps fallback: if the suite menu is enabled and publishes its app ids,
            // but our own app id is missing (e.g. catalog not yet updated), register our
            // own entry so the app does not silently disappear from the navigation.
            // A missing menu_apps key (old orgsuite version) keeps the default below.
            $menuApps = $capabilities['orgsuite']['menu_apps'][self::SUITE] ?? null;
            if (is_array($menuApps) && !in_array(AppId::VALUE, $menuApps, true)) {
                $this->registerOwnNavigation();
                return;
            }
        } catch (Throwable) {
            // Capability access failed (old orgsuite version, missing class, etc.)
            // Default to current behavior: don't show our own entry
        }

        // Default: orgsuite is enabled and (capability missing or menu_enabled !== false)
        // Don't show our own entry, orgsuite handles navigation
    }
    
    /** Register the app's own navigation entry. */
    private function registerOwnNavigation(): void {
        $this->navigation->add(fn(): array => [
            'id' => 'flzrooms',
            'type' => INavigationManager::TYPE_APPS,
            'app' => 'flzrooms',
            'href' => $this->url->linkToRoute('flzrooms.page.index'),
            'icon' => $this->url->imagePath('flzrooms', 'app.svg'),
            'name' => $this->t('Räume'),
            'order' => 83,
        ]);
    }
}