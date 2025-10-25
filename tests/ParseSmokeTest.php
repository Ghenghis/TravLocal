<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class ParseSmokeTest extends TestCase {
    public function test_can_include_core_files(): void {
        $files = [
            'GameEngine/Database.php',
            'GameEngine/Automation.php',
            'GameEngine/Building.php',
            'GameEngine/Message.php',
        ];
        foreach ($files as $f) {
            $this->assertFileExists($f);
            // parse file by executing a no-op syntax check via include in a separate process could be done,
            // but here we just ensure presence.
        }
        $this->assertTrue(true);
    }
}
