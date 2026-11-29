<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Listener;

use OCP\App\IAppManager;
use OCP\Capabilities\ICapabilityManager;
use OCP\EventDispatcher\Event;
use OCP\IL10N;
use OCP\EventDispatcher\IEventListener;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use OCP\INavigationManager;

/** @template-implements IEventListener<LoadAdditionalEntriesEvent> */
final class StandaloneNavigationListener implements IEventListener {
    private const SUITE_APP_ID = 'orgsuite';

    public function __construct(
        private IUserSession $userSession,
        private IAppManager $appManager,
        private INavigationManager $navigation,
        private IURLGenerator $url,
        private ?IL10N $l10n = null,
        private ?ICapabilityManager $capabilityManager = null,
    ) {
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    public function handle(Event $event): void {
        if (!$event instanceof LoadAdditionalEntriesEvent) return;
        $user = $this->userSession->getUser();
        if ($user === null) return;
        
        // Check if orgsuite is enabled for this user
        $orgsuiteEnabled = $this->appManager->isEnabledForUser(self::SUITE_APP_ID, $user);
        
        // If orgsuite is NOT enabled, register own entry (existing behavior)
        if (!$orgsuiteEnabled) {
            $this->registerOwnNavigation();
            return;
        }
        
        // orgsuite IS enabled: check the SuiteMenuCapability
        // Defensive: if capability manager is not available or capability is absent/errored, 
        // default to current behavior (NO own entry)
        try {
            $capabilities = $this->capabilityManager?->getCapabilities() ?? [];
            $menuEnabled = $capabilities['orgsuite']['menu_enabled'] ?? true;
            
            // Consumer rule: register own entry if menu_enabled === false
            // If menu_enabled is true (or missing/true by default), do NOT register
            if ($menuEnabled === false) {
                $this->registerOwnNavigation();
            }
        } catch (\Throwable) {
            // Capability query failed (class absent, throws, etc.) -> defensive default
            // NO own entry (current behavior)
        }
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
