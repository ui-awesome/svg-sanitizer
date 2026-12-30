<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests\support;

use PHPUnit\Event\Test\{PreparationStarted, PreparationStartedSubscriber};
use PHPUnit\Runner\Extension\{Extension, Facade, ParameterCollection};
use PHPUnit\TextUI\Configuration\Configuration;
use Xepozz\InternalMocker\{Mocker, MockerState};

use function dirname;
use function getmypid;
use function unlink;

/**
 * Records the calls that `uiawesome\svg\sanitizer` makes to native functions it does not import.
 *
 * The recorded calls show which path a number took: {@see \uiawesome\svg\sanitizer\Geometry} extracts a token with a
 * three-argument `substr()` call only when the number needs the exact comparison.
 */
final class MockerExtension implements Extension
{
    /**
     * Namespace of the functions that record their calls.
     */
    public const string SOURCE_NAMESPACE = 'uiawesome\svg\sanitizer';

    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        // The functions must exist before the first call of the source: PHP binds an unqualified call on first use.
        self::load();

        $facade->registerSubscribers(
            new class implements PreparationStartedSubscriber {
                public function notify(PreparationStarted $event): void
                {
                    MockerState::resetState();
                }
            },
        );
    }

    public static function load(): void
    {
        // One file per process, inside the project: a process running in parallel, as under mutation testing, can read
        // a shared file while another one is writing it.
        $path = dirname(__DIR__, 2) . '/runtime/.phpunit.cache/function-mocks-' . getmypid() . '.php';

        $mocker = new Mocker($path, __DIR__ . '/internal-mocker-stubs.php');

        try {
            $mocker->load(
                [
                    [
                        'namespace' => self::SOURCE_NAMESPACE,
                        'name' => 'substr',
                    ],
                ],
            );
        } finally {
            unlink($path);
        }

        MockerState::saveState();
    }
}
