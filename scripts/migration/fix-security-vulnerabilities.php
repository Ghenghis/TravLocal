<?php
/**
 * TravianZ1 Security Vulnerability Fix Script
 * 
 * This script fixes critical security vulnerabilities identified in the migration report:
 * - preg_replace /e modifier vulnerabilities
 * - get_magic_quotes deprecated function calls
 * - each() function deprecation
 * - call_time_pass_by_ref issues
 * 
 * @version 1.0
 * @author TravianZ1 Security Team
 */

class SecurityVulnerabilityFixer
{
    private $projectRoot;
    private $logFile;
    private $fixedFiles = [];
    private $errors = [];

    public function __construct($projectRoot)
    {
        $this->projectRoot = rtrim($projectRoot, '/\\');
        $this->logFile = $this->projectRoot . '/logs/security-fixes-' . date('Y-m-d-H-i-s') . '.log';
        
        // Ensure logs directory exists
        if (!is_dir(dirname($this->logFile))) {
            mkdir(dirname($this->logFile), 0755, true);
        }
    }

    /**
     * Main execution method
     */
    public function run()
    {
        $this->log("Starting security vulnerability fixes...");
        
        // Read the migration report to get affected files
        $reportFile = $this->projectRoot . '/Migration_Reports/php_compat_report.csv';
        if (!file_exists($reportFile)) {
            $this->error("Migration report not found: $reportFile");
            return false;
        }

        $affectedFiles = $this->parseReport($reportFile);
        
        foreach ($affectedFiles as $file => $issues) {
            $this->fixFile($file, $issues);
        }

        $this->generateReport();
        return true;
    }

    /**
     * Parse the migration report CSV
     */
    private function parseReport($reportFile)
    {
        $files = [];
        $handle = fopen($reportFile, 'r');
        
        // Skip header
        fgetcsv($handle);
        
        while (($data = fgetcsv($handle)) !== false) {
            if (!empty($data[1])) { // has detected issues
                $files[$data[0]] = explode(',', $data[1]);
            }
        }
        
        fclose($handle);
        return $files;
    }

    /**
     * Fix security issues in a specific file
     */
    private function fixFile($filename, $issues)
    {
        $filepath = $this->projectRoot . '/' . $filename;
        
        if (!file_exists($filepath)) {
            $this->error("File not found: $filepath");
            return;
        }

        $this->log("Processing file: $filename");
        $content = file_get_contents($filepath);
        $originalContent = $content;
        $fixesApplied = [];

        foreach ($issues as $issue) {
            switch (trim($issue)) {
                case 'preg_replace_e':
                    $content = $this->fixPregReplaceE($content, $fixesApplied);
                    break;
                case 'get_magic_quotes':
                    $content = $this->fixGetMagicQuotes($content, $fixesApplied);
                    break;
                case 'each_function':
                    $content = $this->fixEachFunction($content, $fixesApplied);
                    break;
                case 'call_time_pass_by_ref':
                    $content = $this->fixCallTimePassByRef($content, $fixesApplied);
                    break;
            }
        }

        if ($content !== $originalContent) {
            // Create backup
            $backupFile = $filepath . '.backup-' . date('Y-m-d-H-i-s');
            copy($filepath, $backupFile);
            
            // Write fixed content
            file_put_contents($filepath, $content);
            
            $this->fixedFiles[$filename] = $fixesApplied;
            $this->log("Fixed $filename - Applied: " . implode(', ', $fixesApplied));
        } else {
            $this->log("No changes needed for $filename");
        }
    }

    /**
     * Fix preg_replace /e modifier vulnerabilities
     */
    private function fixPregReplaceE($content, &$fixesApplied)
    {
        // Remove TODO comments that were already added
        $pattern = '/\/\* TODO: remove \/e and use preg_replace_callback \*\/ /';
        if (preg_match($pattern, $content)) {
            $content = preg_replace($pattern, '', $content);
            $fixesApplied[] = 'Removed preg_replace /e TODO comments';
        }

        // Look for actual /e modifiers and fix them
        $pattern = '/preg_replace\s*\(\s*[\'"]([^\'"]*)\/([gimxsuADUXJ]*)e([gimxsuADUXJ]*)[\'"],\s*([^,]+),\s*([^)]+)\)/';
        
        $content = preg_replace_callback($pattern, function($matches) use (&$fixesApplied) {
            $pattern = $matches[1];
            $modifiers = $matches[2] . $matches[3]; // Combine modifiers without 'e'
            $replacement = $matches[4];
            $subject = $matches[5];
            
            // Convert to preg_replace_callback
            $callback = "function(\$matches) { return $replacement; }";
            $fixesApplied[] = 'Converted preg_replace /e to preg_replace_callback';
            
            return "preg_replace_callback('/$pattern/$modifiers', $callback, $subject)";
        }, $content);

        return $content;
    }

    /**
     * Fix get_magic_quotes deprecated function calls
     */
    private function fixGetMagicQuotes($content, &$fixesApplied)
    {
        // Remove get_magic_quotes_gpc() calls
        $patterns = [
            '/get_magic_quotes_gpc\s*\(\s*\)/' => 'false',
            '/get_magic_quotes_runtime\s*\(\s*\)/' => 'false',
            '/if\s*\(\s*get_magic_quotes_gpc\s*\(\s*\)\s*\)\s*{[^}]*}/' => '',
            '/if\s*\(\s*!get_magic_quotes_gpc\s*\(\s*\)\s*\)\s*{[^}]*}/' => ''
        ];

        foreach ($patterns as $pattern => $replacement) {
            if (preg_match($pattern, $content)) {
                $content = preg_replace($pattern, $replacement, $content);
                $fixesApplied[] = 'Removed get_magic_quotes function calls';
            }
        }

        return $content;
    }

    /**
     * Fix each() function deprecation
     */
    private function fixEachFunction($content, &$fixesApplied)
    {
        // Convert each() to foreach or key()/current()
        $pattern = '/while\s*\(\s*list\s*\(\s*([^,]+),\s*([^)]+)\s*\)\s*=\s*each\s*\(\s*([^)]+)\s*\)\s*\)/';
        
        $content = preg_replace_callback($pattern, function($matches) use (&$fixesApplied) {
            $key = trim($matches[1]);
            $value = trim($matches[2]);
            $array = trim($matches[3]);
            
            $fixesApplied[] = 'Converted each() to foreach';
            return "foreach ($array as $key => $value)";
        }, $content);

        return $content;
    }

    /**
     * Fix call-time pass-by-reference
     */
    private function fixCallTimePassByRef($content, &$fixesApplied)
    {
        // Remove & from function calls (this is a basic fix)
        $pattern = '/([a-zA-Z_][a-zA-Z0-9_]*)\s*\(\s*&\s*([^)]+)\)/';
        
        $content = preg_replace_callback($pattern, function($matches) use (&$fixesApplied) {
            $function = $matches[1];
            $params = $matches[2];
            
            $fixesApplied[] = 'Removed call-time pass-by-reference';
            return "$function($params)";
        }, $content);

        return $content;
    }

    /**
     * Generate a comprehensive report
     */
    private function generateReport()
    {
        $reportContent = "# Security Vulnerability Fix Report\n\n";
        $reportContent .= "Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        $reportContent .= "## Summary\n";
        $reportContent .= "- Files processed: " . count($this->fixedFiles) . "\n";
        $reportContent .= "- Errors encountered: " . count($this->errors) . "\n\n";
        
        if (!empty($this->fixedFiles)) {
            $reportContent .= "## Fixed Files\n\n";
            foreach ($this->fixedFiles as $file => $fixes) {
                $reportContent .= "### $file\n";
                foreach ($fixes as $fix) {
                    $reportContent .= "- $fix\n";
                }
                $reportContent .= "\n";
            }
        }
        
        if (!empty($this->errors)) {
            $reportContent .= "## Errors\n\n";
            foreach ($this->errors as $error) {
                $reportContent .= "- $error\n";
            }
        }
        
        $reportFile = $this->projectRoot . '/Migration_Reports/security-fixes-report.md';
        file_put_contents($reportFile, $reportContent);
        
        $this->log("Security fix report generated: $reportFile");
    }

    /**
     * Log a message
     */
    private function log($message)
    {
        $logEntry = "[" . date('Y-m-d H:i:s') . "] $message\n";
        file_put_contents($this->logFile, $logEntry, FILE_APPEND);
        echo $logEntry;
    }

    /**
     * Log an error
     */
    private function error($message)
    {
        $this->errors[] = $message;
        $this->log("ERROR: $message");
    }
}

// Execute the script
if (php_sapi_name() === 'cli') {
    $projectRoot = dirname(dirname(__DIR__));
    $fixer = new SecurityVulnerabilityFixer($projectRoot);
    
    echo "TravianZ1 Security Vulnerability Fixer\n";
    echo "=====================================\n\n";
    
    if ($fixer->run()) {
        echo "\nSecurity fixes completed successfully!\n";
        exit(0);
    } else {
        echo "\nSecurity fixes failed. Check the log for details.\n";
        exit(1);
    }
}
?>
