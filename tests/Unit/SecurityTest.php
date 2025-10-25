<?php

use PHPUnit\Framework\TestCase;

/**
 * Security Test Suite
 * 
 * Tests for security vulnerabilities and fixes in the TravianZ1 codebase
 */
class SecurityTest extends TestCase
{
    private $projectRoot;
    private $securityIssues = [];

    protected function setUp(): void
    {
        $this->projectRoot = dirname(dirname(__DIR__));
    }

    /**
     * Test that no preg_replace /e modifiers exist in the codebase
     */
    public function testNoPregReplaceEModifier()
    {
        $files = $this->getPhpFiles();
        $violations = [];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            
            // Check for /e modifier in preg_replace
            if (preg_match('/preg_replace\s*\([^)]*\/[gimxsuADUXJ]*e[gimxsuADUXJ]*[\'"]/', $content)) {
                $violations[] = $file;
            }
        }

        $this->assertEmpty($violations, 
            "Found preg_replace /e modifier vulnerabilities in: " . implode(', ', $violations)
        );
    }

    /**
     * Test that no get_magic_quotes functions are used
     */
    public function testNoMagicQuotesUsage()
    {
        $files = $this->getPhpFiles();
        $violations = [];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            
            if (preg_match('/get_magic_quotes_(gpc|runtime)\s*\(/', $content)) {
                $violations[] = $file;
            }
        }

        $this->assertEmpty($violations, 
            "Found deprecated magic quotes usage in: " . implode(', ', $violations)
        );
    }

    /**
     * Test that no each() function is used
     */
    public function testNoEachFunctionUsage()
    {
        $files = $this->getPhpFiles();
        $violations = [];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            
            if (preg_match('/\beach\s*\(/', $content)) {
                $violations[] = $file;
            }
        }

        $this->assertEmpty($violations, 
            "Found deprecated each() function usage in: " . implode(', ', $violations)
        );
    }

    /**
     * Test that SQL queries use parameterized statements
     */
    public function testParameterizedQueries()
    {
        $files = $this->getPhpFiles();
        $violations = [];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            
            // Look for potential SQL injection patterns
            if (preg_match('/mysql_query\s*\([^)]*\$/', $content) ||
                preg_match('/mysqli_query\s*\([^)]*\$[^)]*\)/', $content)) {
                $violations[] = $file;
            }
        }

        $this->assertEmpty($violations, 
            "Found potential SQL injection vulnerabilities in: " . implode(', ', $violations)
        );
    }

    /**
     * Test that sensitive files have proper access controls
     */
    public function testSensitiveFileAccess()
    {
        $sensitiveFiles = [
            '.env',
            'config/database.php',
            'GameEngine/config.php'
        ];

        foreach ($sensitiveFiles as $file) {
            $fullPath = $this->projectRoot . '/' . $file;
            
            if (file_exists($fullPath)) {
                $perms = fileperms($fullPath);
                $this->assertFalse($perms & 0004, 
                    "Sensitive file $file should not be world-readable"
                );
            }
        }
    }

    /**
     * Test that no hardcoded credentials exist
     */
    public function testNoHardcodedCredentials()
    {
        $files = $this->getPhpFiles();
        $violations = [];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            
            // Look for potential hardcoded passwords
            if (preg_match('/password\s*=\s*[\'"][^\'"\$][^\'"]*[\'"]/', $content) ||
                preg_match('/pass\s*=\s*[\'"][^\'"\$][^\'"]*[\'"]/', $content)) {
                
                // Skip test files and examples
                if (strpos($file, 'test') === false && 
                    strpos($file, 'example') === false) {
                    $violations[] = $file;
                }
            }
        }

        $this->assertEmpty($violations, 
            "Found potential hardcoded credentials in: " . implode(', ', $violations)
        );
    }

    /**
     * Test that CSRF protection is implemented
     */
    public function testCSRFProtection()
    {
        $securityFile = $this->projectRoot . '/Security/Security.class.php';
        
        if (file_exists($securityFile)) {
            $content = file_get_contents($securityFile);
            
            $this->assertStringContainsString('csrf', strtolower($content), 
                "CSRF protection should be implemented in Security class"
            );
        }
    }

    /**
     * Test that input validation is present
     */
    public function testInputValidation()
    {
        $files = $this->getPhpFiles();
        $hasValidation = false;

        foreach ($files as $file) {
            $content = file_get_contents($file);
            
            if (strpos($content, 'filter_var') !== false ||
                strpos($content, 'htmlspecialchars') !== false ||
                strpos($content, 'mysqli_real_escape_string') !== false) {
                $hasValidation = true;
                break;
            }
        }

        $this->assertTrue($hasValidation, 
            "Input validation functions should be present in the codebase"
        );
    }

    /**
     * Get all PHP files in the project
     */
    private function getPhpFiles()
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->projectRoot)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                // Skip vendor and test directories
                $path = $file->getPathname();
                if (strpos($path, 'vendor') === false && 
                    strpos($path, 'tests') === false) {
                    $files[] = $path;
                }
            }
        }

        return $files;
    }
}
