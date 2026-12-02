<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PatrimonialExternalSyncSafetyTest extends TestCase
{
    public function testGlobalErrorHandlerRespectsSuppressedWarnings(): void
    {
        $index = (string)file_get_contents(__DIR__ . '/../../index.php');

        self::assertStringContainsString('(error_reporting() & $errno) === 0', $index);
        self::assertStringNotContainsString('if (error_reporting() === 0) return false;', $index);
    }

    public function testIpcSynchronizationKeepsLocalDataWhenRemoteSourceFails(): void
    {
        $controller = (string)file_get_contents(__DIR__ . '/../../controllers/PatrimonialController.php');

        self::assertStringContainsString('catch (Throwable $errorConexion)', $controller);
        self::assertStringContainsString('Se conserva la informacion local.', $controller);
        self::assertStringContainsString('catch (Throwable) {', $controller);
        self::assertStringContainsString('return null;', $controller);
    }

    public function testMasterSynchronizationAlsoContainsTheNetworkFailure(): void
    {
        $model = (string)file_get_contents(__DIR__ . '/../../models/PatrimonialMaestro.php');

        self::assertStringContainsString('try {', $model);
        self::assertStringContainsString('$raw = @file_get_contents($url, false, $ctx);', $model);
        self::assertStringContainsString('catch (Throwable) {', $model);
    }
}
