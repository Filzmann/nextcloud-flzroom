<?php

declare(strict_types=1);

namespace OCP\EventDispatcher { 
	class Event {}
	interface IEventListener { public function handle(Event $event): void; }
}

namespace OCP\Navigation\Events { 
	class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {}
}

namespace OCP { 
	interface IUser {}
	interface IUserSession { public function getUser(): ?IUser; }
	interface IURLGenerator { 
		public function linkToRoute(string $routeName, array $arguments = []): string; 
		public function imagePath(string $appName, string $file): string; 
	}
	interface IL10N { 
		public function t(string $text, array $parameters = []): string; 
	}
	interface INavigationManager { 
		public const TYPE_APPS = 'link';
		public function add(callable $entry): void; 
	}
	
	// Mock Server class for testing
	class Server {
		private static array $services = [];
		
		public static function setService(string $name, $service): void {
			self::$services[$name] = $service;
		}
		
		public static function get(string $name) {
			if (isset(self::$services[$name])) {
				return self::$services[$name];
			}
			throw new \RuntimeException("Service $name not found");
		}
	}
}

namespace OCP\App { 
	interface IAppManager { 
		public function isEnabledForUser($appId, $user = null); 
	}
}

namespace OCP\Capabilities { 
	interface ICapability { 
		public function getCapabilities(): array; 
	}
	
	class CapabilitiesManager {
		public function __construct(private array $capabilities) {}
		public function getCapabilities(): array { 
			return $this->capabilities;
		}
	}
	
	interface ICapabilityManager { 
		public function getCapabilities(): array; 
	}
}

namespace {
	use OCA\FlzRooms\Listener\StandaloneNavigationListener;
	use OCP\App\IAppManager;
	use OCP\Capabilities\CapabilitiesManager;
	use OCP\IL10N;
	use OCP\INavigationManager;
	use OCP\IURLGenerator;
	use OCP\IUser;
	use OCP\IUserSession;
	use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
	use OCP\Server;

	// Test fixtures
	$user = new class implements IUser {};
	$session = new class($user) implements IUserSession { 
		public function __construct(private IUser $user) {} 
		public function getUser(): ?IUser { return $this->user; } 
	};
	$url = new class implements IURLGenerator {
		public function linkToRoute(string $routeName, array $arguments = []): string { return $routeName; }
		public function imagePath(string $appName, string $file): string { return "$appName/$file"; }
	};
	$l10n = new class implements IL10N { 
		public function t(string $text, array $parameters = []): string { 
			return $text;
		} 
	};

	/**
	 * Helper to create an app manager mock
	 */
	function createAppManager(bool $orgsuiteEnabled): IAppManager {
		return new class($orgsuiteEnabled) implements IAppManager {
			public function __construct(private bool $enabled) {}
			public function isEnabledForUser($appId, $user = null): bool { 
				return $this->enabled && $appId === 'orgsuite';
			}
		};
	}

	/**
	 * Helper to create a navigation manager mock
	 */
	function createNavigationManager(): INavigationManager {
		return new class implements INavigationManager {
			public array $entries = [];
			public function add(callable $entry): void { 
				$this->entries[] = $entry; 
			}
		};
	}

	/**
	 * Helper to set up Server with a CapabilitiesManager
	 */
	function setupServerWithCapabilities(array $capabilities): void {
		Server::setService('\OC\CapabilitiesManager', new CapabilitiesManager($capabilities));
	}

	/**
	 * Helper to clear Server services
	 */
	function clearServer(): void {
		// Since Server is static, we'll just reset it by setting empty services
		// This is a simple mock, so we can just re-set it
	}

	/**
	 * Assert that navigation has expected entries
	 */
	function assertNavigationCount(INavigationManager $nav, int $expectedCount, string $testName): void {
		if (count($nav->entries) !== $expectedCount) {
			throw new RuntimeException("$testName: Expected $expectedCount entries, got " . count($nav->entries));
		}
	}

	/**
	 * Assert navigation entry details
	 */
	function assertNavigationEntry(INavigationManager $nav, int $index, array $expected, string $testName): void {
		if (!isset($nav->entries[$index])) {
			throw new RuntimeException("$testName: Entry at index $index not found");
		}
		$entry = ($nav->entries[$index])();
		foreach ($expected as $key => $value) {
			if (($entry[$key] ?? null) !== $value) {
				throw new RuntimeException("$testName: Entry[$key] expected '$value', got '" . ($entry[$key] ?? 'null') . "'");
			}
		}
	}

	// Test case (a): orgsuite disabled -> own entry registered (existing behavior)
	$nav_a = createNavigationManager();
	$apps_a = createAppManager(false);
	$listener_a = new StandaloneNavigationListener($session, $apps_a, $nav_a, $url, $l10n);
	$listener_a->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_a, 1, 'Test (a)');
	assertNavigationEntry($nav_a, 0, ['id' => 'flzrooms', 'name' => 'Räume', 'href' => 'flzrooms.page.index'], 'Test (a)');

	// Test case (b): orgsuite enabled + capability menu_enabled=true -> NO own entry
	$nav_b = createNavigationManager();
	$apps_b = createAppManager(true);
	setupServerWithCapabilities(['orgsuite' => ['menu_enabled' => true]]);
	$listener_b = new StandaloneNavigationListener($session, $apps_b, $nav_b, $url, $l10n);
	$listener_b->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_b, 0, 'Test (b)');

	// Test case (c): orgsuite enabled + capability menu_enabled=false -> own entry registered (NEW)
	$nav_c = createNavigationManager();
	$apps_c = createAppManager(true);
	setupServerWithCapabilities(['orgsuite' => ['menu_enabled' => false]]);
	$listener_c = new StandaloneNavigationListener($session, $apps_c, $nav_c, $url, $l10n);
	$listener_c->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_c, 1, 'Test (c)');
	assertNavigationEntry($nav_c, 0, ['id' => 'flzrooms', 'name' => 'Räume', 'href' => 'flzrooms.page.index'], 'Test (c)');

	// Test case (d): orgsuite enabled + Server::get throws -> NO own entry (defensive default)
	$nav_d = createNavigationManager();
	$apps_d = createAppManager(true);
	// Clear Server to make it throw
	Server::setService('\OC\CapabilitiesManager', null);
	$listener_d = new StandaloneNavigationListener($session, $apps_d, $nav_d, $url, $l10n);
	$listener_d->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_d, 0, 'Test (d)');

	// Test case (e): orgsuite enabled + menu_enabled=true + menu_apps enthaelt flzrooms -> NO own entry
	$nav_e = createNavigationManager();
	$apps_e = createAppManager(true);
	setupServerWithCapabilities(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzcalendar', 'flzrooms'], 'br' => ['brtop']]]]);
	$listener_e = new StandaloneNavigationListener($session, $apps_e, $nav_e, $url, $l10n);
	$listener_e->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_e, 0, 'Test (e)');

	// Test case (f): orgsuite enabled + menu_enabled=true + menu_apps ohne flzrooms -> eigener Eintrag (Fallback gegen stilles Verschwinden)
	$nav_f = createNavigationManager();
	$apps_f = createAppManager(true);
	setupServerWithCapabilities(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzcalendar', 'flzplaner'], 'br' => ['brtop']]]]);
	$listener_f = new StandaloneNavigationListener($session, $apps_f, $nav_f, $url, $l10n);
	$listener_f->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_f, 1, 'Test (f)');
	assertNavigationEntry($nav_f, 0, ['id' => 'flzrooms', 'name' => 'Räume', 'href' => 'flzrooms.page.index'], 'Test (f)');

	// Test case (g): orgsuite enabled + menu_enabled=true + menu_apps fehlt (alte OrgSuite) -> NO own entry (Abwaertskompatibilitaet)
	$nav_g = createNavigationManager();
	$apps_g = createAppManager(true);
	setupServerWithCapabilities(['orgsuite' => ['menu_enabled' => true]]);
	$listener_g = new StandaloneNavigationListener($session, $apps_g, $nav_g, $url, $l10n);
	$listener_g->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_g, 0, 'Test (g)');

	echo "StandaloneNavigationListener tests passed\n";
}
