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
	interface ICapabilityManager { 
		public function getCapabilities(): array; 
	}
}

namespace {
	use OCA\FlzRooms\Listener\StandaloneNavigationListener;
	use OCP\App\IAppManager;
	use OCP\Capabilities\ICapabilityManager;
	use OCP\IL10N;
	use OCP\INavigationManager;
	use OCP\IURLGenerator;
	use OCP\IUser;
	use OCP\IUserSession;
	use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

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
	 * Helper to create a capability manager mock
	 */
	function createCapabilityManager(array $capabilities): ICapabilityManager {
		return new class($capabilities) implements ICapabilityManager {
			public function __construct(private array $caps) {}
			public function getCapabilities(): array { 
				return $this->caps;
			}
		};
	}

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
	$capManager_a = createCapabilityManager([]);
	$listener_a = new StandaloneNavigationListener($session, $apps_a, $nav_a, $url, $l10n, $capManager_a);
	$listener_a->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_a, 1, 'Test (a)');
	assertNavigationEntry($nav_a, 0, ['id' => 'flzrooms', 'name' => 'Räume', 'href' => 'flzrooms.page.index'], 'Test (a)');

	// Test case (b): orgsuite enabled + capability menu_enabled=true -> NO own entry (current behavior)
	$nav_b = createNavigationManager();
	$apps_b = createAppManager(true);
	$capManager_b = createCapabilityManager(['orgsuite' => ['menu_enabled' => true]]);
	$listener_b = new StandaloneNavigationListener($session, $apps_b, $nav_b, $url, $l10n, $capManager_b);
	$listener_b->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_b, 0, 'Test (b)');

	// Test case (c): orgsuite enabled + capability menu_enabled=false -> own entry registered (NEW)
	$nav_c = createNavigationManager();
	$apps_c = createAppManager(true);
	$capManager_c = createCapabilityManager(['orgsuite' => ['menu_enabled' => false]]);
	$listener_c = new StandaloneNavigationListener($session, $apps_c, $nav_c, $url, $l10n, $capManager_c);
	$listener_c->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_c, 1, 'Test (c)');
	assertNavigationEntry($nav_c, 0, ['id' => 'flzrooms', 'name' => 'Räume', 'href' => 'flzrooms.page.index'], 'Test (c)');

	// Test case (d): orgsuite enabled + capability class absent -> NO own entry (defensive default = current behavior)
	$nav_d = createNavigationManager();
	$apps_d = createAppManager(true);
	$capManager_d = createCapabilityManager([]);
	$listener_d = new StandaloneNavigationListener($session, $apps_d, $nav_d, $url, $l10n, $capManager_d);
	$listener_d->handle(new LoadAdditionalEntriesEvent());
	assertNavigationCount($nav_d, 0, 'Test (d)');

	echo "StandaloneNavigationListener tests passed\n";
}
